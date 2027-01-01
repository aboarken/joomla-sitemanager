<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Actions\DatabaseActions;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\FileService;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\FileTypes;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretValues;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SqlGuard;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Passwords, keys and tokens never leave the site: not by name, not by value, not through a copy, a search, a zip,
 * a log or a database query.
 */
final class SecretsTest extends TestCase
{
    private string $root;

    private TestServices $s;

    private FileService $fs;

    private Context $ctx;

    protected function setUp(): void
    {
        $this->root = Fs::tempDir('secrets') . '/site';
        mkdir($this->root . '/images', 0777, true);
        mkdir($this->root . '/tmp');
        mkdir($this->root . '/libraries');
        mkdir($this->root . '/administrator/logs', 0777, true);
        mkdir($this->root . '/administrator/language/en-GB', 0777, true);
        mkdir($this->root . '/administrator/manifests/packages', 0777, true);
        file_put_contents($this->root . '/configuration.php', "<?php\nclass JConfig {\n\tpublic \$sitename = 'My Site';\n\tpublic \$password = 'dbPassw0rd-123';\n"
            . "\tpublic \$secret = 'siteSecret4567';\n\tpublic \$smtppass = 'mailPassw0rd!';\n\tpublic \$smtp_oauth2_client_secret = 'oauthClient99';\n"
            . "\tpublic \$custom_api_key = 'customKey-abcdef';\n\tpublic \$log_path = '" . $this->root . "/administrator/logs';\n}\n");
        file_put_contents($this->root . '/administrator/language/en-GB/com_sitemanager.ini', "A=\"b\"\n");
        file_put_contents($this->root . '/administrator/manifests/packages/pkg_sitemanager.xml', '<extension/>');

        $this->s = TestServices::make([], [], $this->root);
        $db      = $this->s->db();
        $db->setQuery('CREATE TABLE jos_extensions (extension_id INTEGER PRIMARY KEY, name TEXT, type TEXT, element TEXT, client_id INT, params TEXT)')->execute();
        $db->setQuery('CREATE TABLE jos_template_styles (id INTEGER PRIMARY KEY, template TEXT, client_id INT, home TEXT, params TEXT)')->execute();
        $db->setQuery('CREATE TABLE jos_modules (id INTEGER PRIMARY KEY, params TEXT)')->execute();
        $db->setQuery("INSERT INTO jos_extensions VALUES (1,'cassiopeia','template','cassiopeia',0,'{}')")->execute();
        $db->setQuery("INSERT INTO jos_extensions VALUES (2,'ldap','plugin','ldap',0," . $db->quote('{"host":"ldap.example.com","ldap_password":"ldapPassw0rd-77","smtp":{"pwd":"nestedPwd-8888"}}') . ')')->execute();
        $db->setQuery("INSERT INTO jos_template_styles VALUES (1,'cassiopeia',0,'1','{}')")->execute();
        $db->setQuery('INSERT INTO jos_modules VALUES (1,' . $db->quote('{"api_key":"moduleKey-555555","layout":"default"}') . ')')->execute();

        $this->fs  = $this->s->files();
        $this->ctx = TestServices::context();
        $this->s->enable(['files' => Features::WRITE, 'wholesite' => Features::WRITE, 'php' => Features::WRITE, 'templates' => Features::OFF]);
    }

    private function refused(callable $fn, string $code): void
    {
        try {
            $fn();
        } catch (ApiException $e) {
            self::assertSame($code, $e->errorCode, $e->getMessage());

            return;
        }

        self::fail('Expected a refusal with code ' . $code);
    }

    // ------------------------------------------------------------------ by name

    #[DataProvider('names')]
    public function testSecretNames(string $name, bool $secret): void
    {
        self::assertSame($secret, SecretMask::isSecretKey($name), $name);
    }

    public static function names(): array
    {
        $out = [];

        foreach (
            ['password', 'smtppass', 'pwd', 'smtp_pwd', 'salt', 'authKey', 'apikey', 'api_key', 'bearer', 'dsn', 'connection_string',
            'webhook_url', 'passcode', 'pin', 'encryption_iv', 'client_secret', 'access_token', 'private_key', 'licence', 'downloadid'] as $n
        ) {
            $out[$n] = [$n, true];
        }

        foreach (
            ['metakey', 'sitename', 'smtpauth', 'layout', 'spinner', 'shipping', 'keywords', 'show_title', 'captcha', 'smtpsecure',
            'author', 'bypass', 'username', 'host'] as $n
        ) {
            $out[$n] = [$n, false];
        }

        return $out;
    }

    public function testConfigurationSecretsByName(): void
    {
        $masked = FileService::maskConfiguration((string) file_get_contents($this->root . '/configuration.php'));

        foreach (['dbPassw0rd-123', 'siteSecret4567', 'mailPassw0rd!', 'oauthClient99', 'customKey-abcdef'] as $secret) {
            self::assertStringNotContainsString($secret, $masked);
        }

        self::assertStringContainsString("\$sitename = 'My Site'", $masked);
        self::assertStringContainsString("\$custom_api_key = 'set'", $masked);
    }

    public function testLogLinesAreScrubbed(): void
    {
        $line = SecretMask::scrubLine("ERROR login failed password=abc123 token: ZZZ9 user=bob Authorization: Bearer abcdefghijk mysql://u:pw@host/db");
        self::assertSame('ERROR login failed password=[secret] token: [secret] user=bob Authorization: [secret] [secret] mysql://[secret]@host/db', $line);

        $trace = SecretMask::scrubLine("#0 /site/Db.php(42): PDO->__construct('mysql:host=x', 'root', 'hunter2pass', Array) #1 /site/y.php(3): Foo::bar(\"a b\", 3)");
        self::assertStringNotContainsString('hunter2pass', $trace);
        self::assertStringContainsString('Foo::bar(', $trace);

        $plain = '2026-12-12 INFO User admin saved article 12 (title: Hello world)';
        self::assertSame($plain, SecretMask::scrubLine($plain));
    }

    public function testSecretsInCodeAreHiddenAndPutBackOnSave(): void
    {
        $php = "<?php\n\$apiSecret = 'live_abcdef';\n\$config = ['db_password' => 's3cr3tvalue', 'title' => 'Hello world'];\ndefine('SMTP_PASS', 'mailpass99');\n"
            . "\$this->token = 'tok_live_1234';\n\$settings['api_key'] = 'k_12345678';\nif (\$password == 'comparison') {}\n\$label = 'Password field';\n";
        $masked = SecretMask::maskCode($php);

        foreach (['live_abcdef', 's3cr3tvalue', 'mailpass99', 'tok_live_1234', 'k_12345678'] as $secret) {
            self::assertStringNotContainsString($secret, $masked);
        }

        // Comparisons, labels and other settings stay readable
        self::assertStringContainsString("== 'comparison'", $masked);
        self::assertStringContainsString("'Password field'", $masked);
        self::assertStringContainsString("'title' => 'Hello world'", $masked);

        // Saving the masked file with a change elsewhere keeps the real values
        self::assertSame(str_replace('Hello world', 'Hello there', $php), SecretMask::restoreCode(str_replace('Hello world', 'Hello there', $masked), $php));

        $json = SecretMask::maskCode('{"api_key": "abcdef123456", "name": "visible-name", "smtp": {"password": "p4ssw0rd!"}}');
        self::assertSame('{"api_key": "[secret]", "name": "visible-name", "smtp": {"password": "[secret]"}}', $json);
    }

    // ------------------------------------------------------------------ by value

    public function testKnownValuesAreReplacedHoweverTheyAreWritten(): void
    {
        $values = SecretValues::of(['dbPassw0rd-123', 'short', 'disabled']);

        self::assertSame(['dbPassw0rd-123'], $values->values(), 'short values and plain settings are not secrets');
        self::assertSame('x [secret] y', $values->redactText('x dbPassw0rd-123 y'));
        self::assertSame('[secret]', $values->redactText('DBPASSW0RD-123'), 'another letter case');
        self::assertSame('[secret]', $values->redactText(strrev('dbPassw0rd-123')), 'backwards');
        self::assertSame('[secret]', $values->redactText(bin2hex('dbPassw0rd-123')), 'hexadecimal');
        self::assertSame(['a' => ['b' => 'is [secret]'], 'n' => 5], $values->redact(['a' => ['b' => 'is dbPassw0rd-123'], 'n' => 5]));
        self::assertTrue($values->contains('...dbPassw0rd-123...'));
        self::assertFalse($values->contains('nothing here'));
    }

    public function testTheSitesSecretsAreCollected(): void
    {
        $values = $this->s->secretValues()->values();

        foreach (['dbPassw0rd-123', 'siteSecret4567', 'mailPassw0rd!', 'oauthClient99', 'customKey-abcdef', 'ldapPassw0rd-77', 'nestedPwd-8888', 'moduleKey-555555'] as $secret) {
            self::assertContains($secret, $values);
        }

        // Plain words, names and numbers under a secret-looking name are left to the masks by name
        $likely = (new \ReflectionMethod(SecretValues::class, 'looksRandom'));

        foreach (['ordering' => false, 'cassiopeia_extended' => false, '12345678' => false, 'Some Sentence here' => false, 'k_12345678' => true, 'p@ssword!' => true] as $value => $random) {
            self::assertSame($random, $likely->invoke(null, (string) $value), (string) $value);
        }

        self::assertNotContains('ldap.example.com', $values);
        self::assertNotContains('My Site', $values);
    }

    // ------------------------------------------------------------------ files

    public function testACopyOfTheConfigurationIsMaskedToo(): void
    {
        copy($this->root . '/configuration.php', $this->root . '/configuration.bak.txt');
        copy($this->root . '/configuration.php', $this->root . '/libraries/old-config.php');

        foreach (['configuration.bak.txt', 'libraries/old-config.php'] as $path) {
            $read = $this->fs->readFile($this->ctx, $path, 'files');
            self::assertStringNotContainsString('dbPassw0rd-123', $read['content'], $path);
            self::assertStringContainsString("\$password = 'set'", $read['content'], $path);
            self::assertTrue($read['secrets_hidden']);

            // As base64 the content is masked before it is encoded
            $raw = (string) base64_decode($this->fs->readFile($this->ctx, $path, 'files', 'base64')['content']);
            self::assertStringNotContainsString('dbPassw0rd-123', $raw, $path);
        }
    }

    public function testASearchDoesNotShowWhatAReadHides(): void
    {
        copy($this->root . '/configuration.php', $this->root . '/configuration.bak.txt');
        file_put_contents($this->root . '/libraries/conf.php', "<?php\n\$apiSecret = 'live_abcdef';\n");
        file_put_contents($this->root . '/images/note.txt', "the database password is dbPassw0rd-123\n");

        foreach (['dbPassw0rd-123', 'live_abcdef', 'siteSecret4567'] as $needle) {
            self::assertSame([], $this->fs->search($this->ctx, '', $needle, 'files')['matches'], $needle);
        }

        $hits = json_encode($this->fs->search($this->ctx, '', 'password', 'files')['matches']);
        self::assertStringNotContainsString('dbPassw0rd-123', (string) $hits);
        self::assertStringContainsString('[secret]', (string) $hits);
    }

    public function testLogFilesAreScrubbedAndLeftOutOfZips(): void
    {
        file_put_contents($this->root . '/administrator/logs/error.php', "#\n#<?php die('Forbidden.'); ?>\n2026-12-12 ERROR login failed password=unknownPass1 for bob\n");

        $read = $this->fs->readFile($this->ctx, 'administrator/logs/error.php', 'files')['content'];
        self::assertStringNotContainsString('unknownPass1', $read);
        self::assertStringContainsString('password=[secret]', $read);

        $zip = new \ZipArchive();
        $zip->open($this->fs->zipFolder($this->ctx, 'administrator/logs', 'files')->file);
        self::assertFalse($zip->locateName('error.php'));
    }

    public function testCredentialFilesAreNeverRead(): void
    {
        file_put_contents($this->root . '/libraries/auth.json', '{"http-basic": {}}');
        file_put_contents($this->root . '/libraries/composer.json', '{"name": "x/y"}');

        self::assertTrue(FileTypes::isCredentialsFile('administrator/secrets.json'));
        self::assertTrue(FileTypes::isCredentialsFile('.env.local'));
        self::assertFalse(FileTypes::isCredentialsFile('composer.json'));
        $this->refused(fn () => $this->fs->readFile($this->ctx, 'libraries/auth.json', 'files'), 'credentials_file');
        self::assertSame('{"name": "x/y"}', $this->fs->readFile($this->ctx, 'libraries/composer.json', 'files')['content']);
    }

    public function testAZipWithAConfigurationInsideIsNotHandedOut(): void
    {
        $zip = new \ZipArchive();
        $zip->open($this->root . '/images/backup.zip', \ZipArchive::CREATE);
        $zip->addFromString('site/configuration.php', (string) file_get_contents($this->root . '/configuration.php'));
        $zip->close();

        $zip = new \ZipArchive();
        $zip->open($this->root . '/images/photos.zip', \ZipArchive::CREATE);
        $zip->addFromString('readme.txt', 'holiday photos');
        $zip->close();

        $this->refused(fn () => $this->fs->readFile($this->ctx, 'images/backup.zip', 'files'), 'protected_archive');
        self::assertSame('base64', $this->fs->readFile($this->ctx, 'images/photos.zip', 'files')['encoding']);
    }

    public function testAMaskedFileKeepsItsSecretsWhenItIsSaved(): void
    {
        $file = $this->root . '/libraries/conf.php';
        file_put_contents($file, "<?php\n\$apiSecret = 'live_abcdef';\n\$title = 'Old';\n");

        $shown = $this->fs->readFile($this->ctx, 'libraries/conf.php', 'php')['content'];
        self::assertStringContainsString("\$apiSecret = '[secret]'", $shown);

        $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', str_replace('Old', 'New', $shown));
        self::assertSame("<?php\n\$apiSecret = 'live_abcdef';\n\$title = 'New';\n", file_get_contents($file));

        // A hidden value that cannot be put back stops the write
        file_put_contents($this->root . '/images/note.txt', "the database password is dbPassw0rd-123\n");
        $shown = $this->fs->readFile($this->ctx, 'images/note.txt', 'files')['content'];
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/note.txt', 'files', $shown . "more\n"), 'secrets_hidden');
        self::assertStringContainsString('dbPassw0rd-123', (string) file_get_contents($this->root . '/images/note.txt'));
    }

    // ------------------------------------------------------------------ database

    // ------------------------------------------------------------------ found by the review of 0.3.10

    public function testManySecretsAndOddBytesDoNotBreakTheFilter(): void
    {
        $many = [];

        for ($i = 0; $i < 1500; $i++) {
            $many[] = 'k' . $i . '_' . bin2hex(random_bytes(20));
        }

        $values = SecretValues::of($many);
        self::assertStringNotContainsString($many[1499], $values->redactText('x ' . $many[1499] . ' y'), 'no size limit, and never the text as it was');

        // A secret that is not valid UTF-8 must not match everywhere, and one with letters outside ASCII is found backwards
        $odd = SecretValues::of(["p\xE4ssw0rd-99", 'pässwörd-12']);
        self::assertSame('Hello world', $odd->redactText('Hello world'));
        self::assertSame('[secret] [secret]', $odd->redactText("p\xE4ssw0rd-99 21-dröwssäp"));
    }

    public function testNamesInCodeFilesAreNarrowerThanInSettings(): void
    {
        $json = '{"license": "GPL-2.0-or-later", "key": "listkey1", "license_key": "abc-123456"}';
        self::assertSame('{"license": "GPL-2.0-or-later", "key": "listkey1", "license_key": "[secret]"}', SecretMask::maskCode($json));

        $yaml = "api_key: abc123def\nname: visible\npassword: \"quoted99\"\ntitle: some long title here\n";
        self::assertSame("api_key: [secret]\nname: visible\npassword: \"[secret]\"\ntitle: some long title here\n", SecretMask::maskCode($yaml, true));
        self::assertSame($yaml, SecretMask::restoreCode(SecretMask::maskCode($yaml, true), $yaml, true));

        self::assertSame('x [secret] y', SecretMask::maskPrivateKeys("x -----BEGIN RSA PRIVATE KEY-----\nabc\n-----END RSA PRIVATE KEY----- y"));
    }

    public function testHiddenValuesAreNotGuessedIntoPlaceWhenLinesWereRemoved(): void
    {
        $old    = "<?php\n\$a['token'] = 'first111';\n\$b['token'] = 'second22';\n";
        $masked = SecretMask::maskCode($old);

        self::assertSame($old, SecretMask::restoreCode($masked, $old));

        // The first line removed: the remaining "[secret]" must not get the first value
        $edited = "<?php\n\$b['token'] = '[secret]';\n";
        self::assertSame($edited, SecretMask::restoreCode($edited, $old));
    }

    public function testOldStyleConfigurationPropertiesAreMasked(): void
    {
        $masked = FileService::maskConfiguration("<?php\nclass JConfig {\n\tvar \$password = 'oldStylePass1';\n\tpublic string \$secret = 'typedSecret22';\n}\n");

        self::assertStringNotContainsString('oldStylePass1', $masked);
        self::assertStringNotContainsString('typedSecret22', $masked);
    }

    public function testACopyOrMoveCannotMakeAFileShowMore(): void
    {
        file_put_contents($this->root . '/libraries/auth.json', '{"github-oauth": {"github.com": "ghp_abcdef123456"}}');
        file_put_contents($this->root . '/libraries/app.json', '{"api_key": "k_12345678"}');
        file_put_contents($this->root . '/administrator/logs/x.txt', "login failed password=unknownPass1\n");
        file_put_contents($this->root . '/images/plain.txt', "nothing secret\n");

        $this->refused(fn () => $this->fs->copy($this->ctx, 'libraries/auth.json', 'images/a.txt', 'files', false), 'credentials_file');
        $this->refused(fn () => $this->fs->move($this->ctx, 'libraries/auth.json', 'images/b.json', 'files', false), 'credentials_file');
        $this->refused(fn () => $this->fs->copy($this->ctx, 'libraries/app.json', 'images/app.txt', 'files', false), 'secrets_hidden');
        $this->refused(fn () => $this->fs->move($this->ctx, 'libraries/app.json', 'images/app.txt', 'files', false), 'secrets_hidden');
        $this->refused(fn () => $this->fs->copy($this->ctx, 'administrator/logs/x.txt', 'images/l.txt', 'files', false), 'secrets_hidden');
        $this->refused(fn () => $this->fs->copy($this->ctx, 'libraries', 'images/lib', 'files', true), 'credentials_file');

        foreach (['a.txt', 'b.json', 'app.txt', 'l.txt', 'lib'] as $name) {
            self::assertFileDoesNotExist($this->root . '/images/' . $name);
        }

        // Kept as the same kind of file, the copy shows no more than the original
        $this->fs->copy($this->ctx, 'libraries/app.json', 'images/app2.json', 'files', false);
        self::assertStringNotContainsString('k_12345678', $this->fs->readFile($this->ctx, 'images/app2.json', 'files')['content']);
        $this->fs->copy($this->ctx, 'images/plain.txt', 'images/plain2.txt', 'files', false);
        self::assertFileExists($this->root . '/images/plain2.txt');
    }

    public function testTheCodeMaskCannotBeSwitchedOffFromInsideTheFile(): void
    {
        // A marker that makes the file look like a configuration, and padding past two megabytes
        file_put_contents($this->root . '/libraries/a.json', '{"n":"class JConfig","api_key":"k_12345678"}');
        file_put_contents($this->root . '/libraries/big.json', '{"pad":"' . str_repeat('x', 2200000) . '","api_key":"k_87654321"}');

        self::assertStringNotContainsString('k_12345678', $this->fs->readFile($this->ctx, 'libraries/a.json', 'files')['content']);
        self::assertStringNotContainsString('k_87654321', $this->fs->protectedContent($this->root . '/libraries/big.json', (string) file_get_contents($this->root . '/libraries/big.json')));
    }

    public function testArchivesAreCheckedByContentAndNestedArchivesRefused(): void
    {
        $make = function (string $name, array $entries): void {
            $zip = new \ZipArchive();
            $zip->open($this->root . '/images/' . $name, \ZipArchive::CREATE);

            foreach ($entries as $entry => $content) {
                $zip->addFromString($entry, $content);
            }

            $zip->close();
        };
        $config = (string) file_get_contents($this->root . '/configuration.php');

        $make('renamed.zip', ['conf.bak' => $config]);
        $make('nested.zip', ['inner.zip' => 'PK']);
        $make('large.zip', ['notes.txt' => str_repeat('a', 1500000) . $config]);

        foreach (['renamed.zip', 'nested.zip', 'large.zip'] as $name) {
            $this->refused(fn () => $this->fs->readFile($this->ctx, 'images/' . $name, 'files'), 'protected_archive');
        }

        // A large text file with a secret in it is left out of a zip made here
        file_put_contents($this->root . '/images/big.txt', str_repeat("line\n", 1200000) . 'dbPassw0rd-123');
        $zip = new \ZipArchive();
        $zip->open($this->fs->zipFolder($this->ctx, 'images', 'files')->file);
        self::assertFalse($zip->locateName('big.txt'));
    }

    public function testTheHashOfAMaskedReadIsAcceptedOnWrite(): void
    {
        $file = $this->root . '/libraries/conf.php';
        file_put_contents($file, "<?php\n\$apiSecret = 'live_abcdef';\n\$title = 'Old';\n");

        $read  = $this->fs->readFile($this->ctx, 'libraries/conf.php', 'php');
        $saved = $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', str_replace('Old', 'New', $read['content']), true, $read['sha256']);

        self::assertSame("<?php\n\$apiSecret = 'live_abcdef';\n\$title = 'New';\n", file_get_contents($file));
        self::assertTrue($saved['secrets_kept']);
        self::assertArrayNotHasKey('diff', $saved);
        self::assertSame($this->fs->readFile($this->ctx, 'libraries/conf.php', 'php')['sha256'], $saved['sha256'], 'the hash of what a read shows');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', 'x', true, str_repeat('0', 64)), 'changed');
    }

    public function testSettingsColumnsAreNotReachedThroughTheDatabase(): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_modules', 'jos_menu', 'jos_content', 'jos_template_styles', 'jos_categories'], ['public']);
        $check = static function (string $sql) use ($guard): bool {
            [, $tokens] = $guard->tokenize($sql);

            try {
                DatabaseActions::checkSettingsTables($tokens, 'jos_', static fn () => ['id', 'title', 'position', 'published', 'ordering', 'params', 'link', 'menutype']);
            } catch (ApiException $e) {
                self::assertSame('column_protected', $e->errorCode);

                return false;
            }

            return true;
        };

        foreach (
            [
            'SELECT id, title, position FROM #__modules WHERE published = 1',
            'SELECT m.id, m.title FROM #__modules m JOIN #__content c ON c.id = m.id',
            'SELECT COUNT(*) FROM #__menu',
            "SELECT id, link FROM #__menu WHERE link LIKE '%id=5%'",
            'SELECT * FROM #__content',
            'SELECT id*2 FROM #__modules',
            "UPDATE #__modules SET title='x' WHERE id=1",
            'SELECT params FROM #__categories',
            // Other tables of the same statement keep their "*" and their own params
            'SELECT c.* FROM #__content c JOIN #__menu m ON m.id=c.id',
            'SELECT c.params, m.title FROM #__categories c JOIN #__menu m ON m.id=c.id',
            'SELECT s.* FROM (SELECT id, title FROM #__modules) s',
            ] as $sql
        ) {
            self::assertTrue($check($sql), $sql);
        }

        foreach (
            [
            'SELECT * FROM #__modules',
            'SELECT params AS p FROM #__modules',
            "SELECT CONCAT(' ',params) FROM #__modules",
            'SELECT SUBSTRING(params,1,25) a, SUBSTRING(params,26,25) b FROM #__modules',
            'SELECT m.* FROM #__modules m',
            'SELECT row_to_json(m) FROM #__modules m',
            'SELECT m::text FROM #__modules m',
            'TABLE #__modules',
            'SELECT title FROM #__content UNION ALL SELECT params FROM #__modules',
            'SELECT x FROM (SELECT * FROM #__modules) s',
            "SELECT id FROM #__modules WHERE params LIKE '%a%'",
            'UPDATE #__content SET metadesc=(SELECT params FROM #__modules WHERE id=1) WHERE id=1',
            'UPDATE #__modules SET title=params WHERE id=1',
            'SELECT jos_modules FROM jos_modules',
            'SELECT t.* FROM #__template_styles t',
            "UPDATE #__modules SET title='x' WHERE id=1 RETURNING *",
            // PostgreSQL: new names for every column, and a function written as a column of the row
            'SELECT x.c16 FROM #__modules AS x(c1,c2,c16) WHERE x.c1=110',
            'SELECT x.c2 FROM #__modules x(c1,c2)',
            'SELECT m.row_to_json FROM #__modules m',
            'SELECT m.params FROM #__modules m',
            'SELECT c.title, params FROM #__categories c JOIN #__menu m ON 1=1',
            'SELECT * FROM #__content c JOIN #__menu m ON m.id=c.id',
            ] as $sql
        ) {
            self::assertFalse($check($sql), $sql);
        }
    }

    // ------------------------------------------------------------------ found by the second review

    public function testAValueEndingInABackslashDoesNotHideTheNextSetting(): void
    {
        $php = "<?php\nclass JConfig {\n\tpublic \$tmp_path = 'C:\\\\site\\\\tmp\\\\';\n\tpublic \$secret = 'TopSecret12345';\n\tpublic \$password = \"p\\\"q;rs-12345\";\n}\n";

        $masked = FileService::maskConfiguration($php);
        self::assertStringNotContainsString('TopSecret12345', $masked);
        self::assertStringNotContainsString('rs-12345', $masked);
        self::assertStringContainsString("\$tmp_path = 'C:\\\\site\\\\tmp\\\\'", $masked);

        $properties = SecretValues::properties($php);
        self::assertSame('TopSecret12345', $properties['secret']);
        self::assertSame('p"q;rs-12345', $properties['password']);
        self::assertSame('C:\\site\\tmp\\', $properties['tmp_path']);
    }

    public function testAFileThatCannotBeCheckedIsNotShown(): void
    {
        // One enormous value makes the pattern give up on the whole file: the rest is still masked line by line
        $php    = "<?php\nclass JConfig {\n\tpublic \$helpurl = '" . str_repeat('ab ', 500000) . "';\n\tpublic \$password = 'dbPassw0rd-123';\n}\n";
        $masked = FileService::maskConfiguration($php);
        self::assertStringNotContainsString('dbPassw0rd-123', $masked);
        self::assertSame('dbPassw0rd-123', SecretValues::properties($php)['password']);

        // A YAML file built to exhaust the pattern is not handed back as it was
        $yaml   = 'a:' . str_repeat(' ', 1500000) . "x\napi_key: abcdef123456\n";
        $shown  = SecretMask::maskCode($yaml, true);
        self::assertStringNotContainsString('abcdef123456', $shown);
    }

    public function testYamlAndJsonEdgeCases(): void
    {
        self::assertSame("api_key: [secret]\r\npassword: [secret] # live\nname: visible\n", SecretMask::maskCode("api_key: abcdef123456\r\npassword: abcdef123456 # live\nname: visible\n", true));
        self::assertSame('{"password": "[secret]", "n": "x"}', SecretMask::maskCode('{"password": "abcdef\\"ghiSECRETTAIL", "n": "x"}'));
    }

    public function testObjectsInAResponseAreFilteredToo(): void
    {
        $layout                 = new \stdClass();
        $layout->props          = new \stdClass();
        $layout->props->api_key = 'k_12345678';
        $layout->children       = [(object) ['text' => 'is dbPassw0rd-123']];

        $out = SecretValues::of(['dbPassw0rd-123'])->redact(['content' => $layout]);
        self::assertSame('is [secret]', $out['content']->children[0]->text);
        self::assertSame('is dbPassw0rd-123', $layout->children[0]->text, 'the original is left as it was');
        self::assertEquals(new \stdClass(), SecretValues::of(['dbPassw0rd-123'])->redact(new \stdClass()), 'an empty object stays an object');

        $masked = SecretMask::mask(['params' => $layout]);
        self::assertSame(SecretMask::MASK, $masked['params']->props->api_key);
    }

    public function testAnArchiveInsideAFolderIsNotZippedOut(): void
    {
        mkdir($this->root . '/images/sub');
        $zip = new \ZipArchive();
        $zip->open($this->root . '/images/sub/oldsite.zip', \ZipArchive::CREATE);
        $zip->addFromString('configuration.php', (string) file_get_contents($this->root . '/configuration.php'));
        $zip->close();
        $zip = new \ZipArchive();
        $zip->open($this->root . '/images/sub/photos.zip', \ZipArchive::CREATE);
        $zip->addFromString('readme.txt', 'holiday photos');
        $zip->close();
        file_put_contents($this->root . '/images/sub/broken.zip', 'not a zip at all');

        $out = new \ZipArchive();
        $out->open($this->fs->zipFolder($this->ctx, 'images', 'files')->file);
        self::assertFalse($out->locateName('sub/oldsite.zip'));
        self::assertFalse($out->locateName('sub/broken.zip'), 'what cannot be opened cannot be checked');
        self::assertNotFalse($out->locateName('sub/photos.zip'));
    }

    public function testASaveDoesNotConfirmAGuessOfAHiddenValue(): void
    {
        $file = $this->root . '/libraries/conf.php';
        $real = "<?php\n\$apiSecret = 'live_abcdef';\n\$title = 'Old';\n";
        file_put_contents($file, $real);
        $this->ctx->dryRun = true;

        // The whole file with the right guess in it, and with a wrong one: the answers must not differ
        $right = $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', $real);
        $wrong = $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', str_replace('live_abcdef', 'live_zzzzzz', $real));

        foreach ([$right, $wrong] as $answer) {
            self::assertTrue($answer['changed']);
            self::assertTrue($answer['secrets_hidden']);
            self::assertArrayNotHasKey('diff', $answer);
            self::assertArrayNotHasKey('previous_size', $answer);
        }

        self::assertSame($right['sha256'], $wrong['sha256']);
        self::assertSame($right['size'], $wrong['size']);

        // The hash of the real content is not accepted for a file with hidden values
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'libraries/conf.php', 'php', $real, true, hash('sha256', $real)), 'changed');
        $this->ctx->dryRun = false;
    }

    public function testOneTableCannotCrowdOutTheSecretsOfTheOthers(): void
    {
        $db    = $this->s->db();
        $fakes = [];

        for ($i = 0; $i < 3500; $i++) {
            $fakes['f' . $i . '_key'] = 'fake' . $i . '-' . bin2hex(random_bytes(4));
        }

        $db->setQuery('UPDATE jos_modules SET params = ' . $db->quote((string) json_encode($fakes + ['api_key' => 'moduleKey-555555-long-enough-to-be-kept'])) . ' WHERE id = 1')->execute();
        $values = (new SecretValues($this->root, $db))->values();

        self::assertContains('ldapPassw0rd-77', $values, 'the secrets of other tables are still tracked');
        self::assertContains('dbPassw0rd-123', $values);
        self::assertContains('moduleKey-555555-long-enough-to-be-kept', $values, 'the longest values of a table are kept first');
        self::assertLessThanOrEqual(SecretValues::MAX_PER_TABLE + 20, \count($values));
    }

    public function testDownloadKeysOfUpdatesAreTracked(): void
    {
        $db = $this->s->db();
        $db->setQuery('CREATE TABLE jos_update_sites (update_site_id INTEGER PRIMARY KEY, extra_query TEXT)')->execute();
        $db->setQuery("INSERT INTO jos_update_sites VALUES (1, 'dlid=abc123def456ghi789&x=1')")->execute();

        self::assertContains('abc123def456ghi789', (new SecretValues($this->root, $db))->values());
    }

    public function testTheAssistantTokenIsTheOneJoomlaShows(): void
    {
        // The same formula as Joomla's "User - Joomla API Token" plugin: base64("sha256:<user id>:<hmac of the seed>")
        $seed  = base64_encode('0123456789abcdef0123456789abcdef');
        $token = \Aboarken\Component\Sitemanager\Administrator\Admin\AssistantAccount::tokenFor(42, $seed, 'siteSecret');

        self::assertSame('sha256:42:' . hash_hmac('sha256', '0123456789abcdef0123456789abcdef', 'siteSecret'), base64_decode($token));
    }

    public function testSettingsAreMaskedInAnyColumnOfAQueryResult(): void
    {
        $row = DatabaseActions::cleanRow(['p' => '{"api_key":"moduleKey-555555","layout":"default"}', 'title' => 'Plain text']);

        self::assertSame('{"api_key":"********","layout":"default"}', $row['p']);
        self::assertSame('Plain text', $row['title']);
    }

    public function testMailTemplatesAndTasksAreNotReadThroughTheDatabase(): void
    {
        self::assertContains('mail_templates', DatabaseActions::NO_READ);
        self::assertContains('scheduler_tasks', DatabaseActions::NO_READ);
        self::assertSame(['modules', 'menu', 'template_styles'], DatabaseActions::SETTINGS_TABLES);
        // Pending updates carry the download keys of paid extensions
        self::assertContains('updates', DatabaseActions::NO_READ);
    }

    public function testEncodingFunctionsAreRefused(): void
    {
        $guard = new SqlGuard('joomla', 'jos_', ['jos_modules'], ['public']);

        foreach (["SELECT encode(params::bytea, 'hex') FROM #__modules", 'SELECT HEX(params) FROM #__modules', 'SELECT TO_BASE64(params) FROM #__modules'] as $sql) {
            try {
                $guard->analyse($sql, false);
                self::fail('Not refused: ' . $sql);
            } catch (ApiException $e) {
                self::assertSame('sql_rejected', $e->errorCode);
            }
        }
    }

    public function testACopyInAnotherEncodingIsMaskedToo(): void
    {
        $conf = (string) file_get_contents($this->root . '/configuration.php');

        foreach (['UTF-16LE' => "\xFF\xFE", 'UTF-16BE' => "\xFE\xFF", 'UTF-16LE no mark' => ''] as $name => $mark) {
            $data = $mark . mb_convert_encoding($conf, substr($name, 0, 8), 'UTF-8');
            $out  = str_replace("\0", '', $this->fs->protectedContent($this->root . '/images/conf16.txt', $data));

            foreach (['dbPassw0rd-123', 'siteSecret4567', 'mailPassw0rd!'] as $secret) {
                self::assertStringNotContainsString($secret, $out, $name);
            }

            self::assertStringContainsString('My Site', $out, $name);
        }

        // A file in that encoding without anything to hide stays as it is
        $plain = "\xFF\xFE" . mb_convert_encoding("hello\nworld\n", 'UTF-16LE', 'UTF-8');
        self::assertSame($plain, $this->fs->protectedContent($this->root . '/images/plain16.txt', $plain));
    }

    public function testASecretInAnAddressHtmlOrBase64IsReplaced(): void
    {
        $secret = 'mailPassw0rd!';
        $text   = implode("\n", ['url ' . rawurlencode($secret) . ' end', 'html ' . htmlspecialchars("dbPassw0rd-123<") . ' end', 'b64 ' . base64_encode($secret) . ' end',
            'dump {\\"smtppass\\":\\"' . addslashes(substr((string) json_encode($secret), 1, -1)) . '\\"}']);
        $out    = $this->fs->protectedContent($this->root . '/images/notes.txt', $text);

        foreach ([rawurlencode($secret), base64_encode($secret), 'dbPassw0rd-123', $secret] as $needle) {
            self::assertStringNotContainsString($needle, $out);
        }

        self::assertStringContainsString('url [secret] end', $out);
    }

    public function testACopyOfTheConfigurationWithARenamedClassIsMaskedByName(): void
    {
        $copy = "<?php\nclass JConfigOld {\n\tpublic \$sitename = 'S';\n\tpublic \$dbtype = 'mysqli';\n\tpublic \$password = 'abc12';\n\tpublic \$secret = 'x1';\n}\n";
        $out  = $this->fs->protectedContent($this->root . '/images/cfg.txt', $copy);
        self::assertStringNotContainsString('abc12', $out);
        self::assertStringNotContainsString("'x1'", $out);

        $noClass = "var \$sitename = 'S';\nvar \$dbprefix = 'j_';\nvar \$password = 'abc12';\nvar \$smtppass = 'zz9';\n";
        self::assertStringNotContainsString('abc12', $this->fs->protectedContent($this->root . '/images/vars.txt', $noClass));
    }

    public function testMoreLogLinePatterns(): void
    {
        foreach (
            [
            'Authorization: Token tok_live_ABCDEF123456'        => 'tok_live_ABCDEF123456',
            'Cookie: 0f3a9c=sessIDvalue1234567890abcd; b=2'      => 'sessIDvalue1234567890abcd',
            'X-Auth-Token: abcdef123456'                        => 'abcdef123456',
            'Warning: password_verify("PlainPw99", $hash) failed' => 'PlainPw99',
            "Fatal: \$db->connect('host', 'root', 'hunter22x') in x.php" => 'hunter22x',
            ] as $line => $secret
        ) {
            self::assertStringNotContainsString($secret, SecretMask::scrubLine($line), $line);
        }

        $plain = 'INFO 2026-01-01 user bob saved article 5 (cookie consent module loaded)';
        self::assertSame($plain, SecretMask::scrubLine($plain));
    }

    public function testTheListFromTheSettingsTablesIsKeptEncryptedAndDropped(): void
    {
        $values = $this->s->secretValues()->values();
        self::assertContains('ldapPassw0rd-77', $values);

        $kept = (string) $this->s->state()->get('secret_values', '');
        self::assertNotSame('', $kept, 'Kept for the next request');
        self::assertStringNotContainsString('ldapPassw0rd-77', $kept);
        self::assertStringNotContainsString(base64_encode('ldapPassw0rd-77'), $kept);

        // The next request reads the kept list: a value that changed in the table meanwhile is still the old one…
        $db = $this->s->db();
        $db->setQuery("UPDATE jos_modules SET params = " . $db->quote('{"api_key":"brandNewKey-999999"}'))->execute();
        $registry = new \Joomla\Registry\Registry(['confirm_mode' => 'code']);
        $next     = new TestServices($db, $registry, $this->root, []);
        self::assertContains('moduleKey-555555', $next->secretValues()->values());

        // …until settings are saved: then the tables are read again
        $next->forgetSecrets();
        $after = new TestServices($db, $registry, $this->root, []);
        self::assertContains('brandNewKey-999999', $after->secretValues()->values());
    }
}

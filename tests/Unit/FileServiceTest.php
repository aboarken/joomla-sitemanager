<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\FileService;
use Aboarken\Component\Sitemanager\Tests\Support\Fs;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

/**
 * The file tools against a temporary site folder: what the switches allow, and what no switch allows.
 */
final class FileServiceTest extends TestCase
{
    private string $root;

    private TestServices $s;

    private FileService $fs;

    private Context $ctx;

    protected function setUp(): void
    {
        $this->root = Fs::tempDir('files') . '/site';
        mkdir($this->root . '/images', 0777, true);
        mkdir($this->root . '/tmp');
        mkdir($this->root . '/templates/cassiopeia/html', 0777, true);
        mkdir($this->root . '/administrator/language/en-GB', 0777, true);
        mkdir($this->root . '/administrator/manifests/packages', 0777, true);
        file_put_contents($this->root . '/configuration.php', "<?php\nclass JConfig {\n\tpublic \$password = 'dbsecret';\n\tpublic \$secret = 'abc';\n}\n");
        file_put_contents($this->root . '/administrator/language/en-GB/com_sitemanager.ini', "A=\"b\"\n");
        file_put_contents($this->root . '/administrator/manifests/packages/pkg_sitemanager.xml', '<extension/>');

        $this->s = TestServices::make([], [], $this->root);
        $db      = $this->s->db();
        $db->setQuery('CREATE TABLE jos_extensions (extension_id INTEGER PRIMARY KEY, name TEXT, type TEXT, element TEXT, client_id INT)')->execute();
        $db->setQuery('CREATE TABLE jos_template_styles (id INTEGER PRIMARY KEY, template TEXT, client_id INT, home TEXT)')->execute();
        $db->setQuery("INSERT INTO jos_extensions VALUES (1,'cassiopeia','template','cassiopeia',0)")->execute();
        $db->setQuery("INSERT INTO jos_template_styles VALUES (1,'cassiopeia',0,'1')")->execute();

        $this->fs  = $this->s->files();
        $this->ctx = TestServices::context();
    }

    private function modes(array $modes): void
    {
        $this->s->enable($modes + ['files' => Features::OFF, 'templates' => Features::OFF, 'php' => Features::OFF, 'wholesite' => Features::OFF]);
    }

    private function refused(callable $fn, ?string $code = null): ApiException
    {
        try {
            $fn();
        } catch (ApiException $e) {
            if ($code !== null) {
                self::assertSame($code, $e->errorCode, $e->getMessage());
            }

            return $e;
        }

        self::fail('Not refused');
    }

    // ------------------------------------------------------------------ permissions limited to items

    public function testFilesCanBeLimitedToChosenFolders(): void
    {
        // Files: Read and write, but only in images/
        $this->s->enable(['files' => Features::WRITE, 'templates' => Features::OFF], [8], ['files' => ['media']]);

        self::assertSame('images/a.txt', $this->fs->resolve($this->ctx, 'images/a.txt', 'files', true)['rel']);
        $this->refused(fn () => $this->fs->resolve($this->ctx, 'templates/cassiopeia/a.css', 'files', false), 'outside_areas');
        self::assertSame(['media'], array_keys($this->fs->areasFor($this->ctx, 'files', false)));

        // Another group of the same user reaches the template folder, Read only
        $this->s->enable(['files' => Features::READ], [6], ['files' => ['template:cassiopeia']]);
        $both = TestServices::context([6, 8]);
        self::assertSame('templates/cassiopeia/a.css', $this->fs->resolve($both, 'templates/cassiopeia/a.css', 'files', false)['rel']);
        $this->refused(fn () => $this->fs->resolve($both, 'templates/cassiopeia/a.css', 'files', true), 'outside_areas');
        $info = array_column($this->fs->areasInfo($both, 'files')['areas'], 'writable', 'id');
        self::assertFalse($info['template:cassiopeia']);
    }

    public function testTemplateFilesFollowTheChosenTemplates(): void
    {
        $this->s->enable(['templates' => Features::WRITE, 'files' => Features::OFF], [8], ['templates' => ['othertheme']]);
        $this->refused(fn () => $this->fs->resolve($this->ctx, 'templates/cassiopeia/a.css', 'templates', false), 'outside_areas');

        $this->s->enable(['templates' => Features::WRITE], [8], ['templates' => ['Cassiopeia']]);
        self::assertSame('templates/cassiopeia/a.css', $this->fs->resolve($this->ctx, 'templates/cassiopeia/a.css', 'templates', true)['rel']);
    }

    public function testPhpFilesFollowTheChosenFolders(): void
    {
        // PHP files: Read and write, but only inside templates/cassiopeia/html (and the folders in it)
        $this->s->enable(['files' => Features::WRITE, 'php' => Features::WRITE, 'templates' => Features::OFF, 'wholesite' => Features::OFF], [8], ['php' => ['templates/cassiopeia/html']]);
        mkdir($this->root . '/templates/cassiopeia/html/com_content', 0777, true);

        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/html/com_content/ok.php', 'files', '<?php echo 1;');
        self::assertFileExists($this->root . '/templates/cassiopeia/html/com_content/ok.php');

        // Next to the chosen folder: PHP-type files are refused, other files are not
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'templates/cassiopeia/index.php', 'files', '<?php echo 1;'), 'type_php');
        self::assertFileDoesNotExist($this->root . '/templates/cassiopeia/index.php');
        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/a.css', 'files', 'a{}');

        // Through the PHP tools too
        $this->refused(fn () => $this->fs->resolve($this->ctx, 'templates/cassiopeia/index.php', 'php', false), 'outside_permission');
        self::assertSame('templates/cassiopeia/html/x.php', $this->fs->resolve($this->ctx, 'templates/cassiopeia/html/x.php', 'php', true)['rel']);
    }

    public function testPhpFilesCannotBeCopiedOutOfANonChosenFolder(): void
    {
        // PHP files only in images/; the whole site may be read and written
        mkdir($this->root . '/cli/sub', 0777, true);
        file_put_contents($this->root . '/cli/sub/tool.php', '<?php echo 1;');
        $this->s->enable(['files' => Features::WRITE, 'php' => Features::WRITE, 'wholesite' => Features::WRITE, 'templates' => Features::OFF], [8], ['php' => ['images']]);

        $this->refused(fn () => $this->fs->copy($this->ctx, 'cli/sub', 'images/sub', 'files', true), 'type_php');
        self::assertFileDoesNotExist($this->root . '/images/sub/tool.php');
        $this->refused(fn () => $this->fs->move($this->ctx, 'cli/sub', 'images/sub', 'files', true), 'type_php');
        self::assertFileExists($this->root . '/cli/sub/tool.php');
    }

    public function testWholeSiteLimitedToFoldersAllowsPhpOnlyThere(): void
    {
        mkdir($this->root . '/cli');
        // Whole-site access only in cli/; PHP files on. Without Whole-site, PHP files exist only in template folders.
        $this->s->enable(['files' => Features::WRITE, 'php' => Features::WRITE, 'wholesite' => Features::WRITE, 'templates' => Features::OFF], [8], ['wholesite' => ['cli']]);

        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/x.php', 'files', '<?php echo 1;'));
        self::assertFileDoesNotExist($this->root . '/images/x.php');

        $this->fs->writeFile($this->ctx, 'cli/x.php', 'files', '<?php echo 1;');
        self::assertFileExists($this->root . '/cli/x.php');
    }

    public function testALinkCannotLeadOutOfTheChosenFolders(): void
    {
        mkdir($this->root . '/cli');
        mkdir($this->root . '/secret');
        file_put_contents($this->root . '/secret/a.txt', 's');
        symlink($this->root . '/secret', $this->root . '/cli/link');

        $this->s->enable(['files' => Features::WRITE, 'wholesite' => Features::WRITE, 'templates' => Features::OFF, 'php' => Features::OFF], [8], ['wholesite' => ['cli']]);

        $this->refused(fn () => $this->fs->readFile($this->ctx, 'cli/link/a.txt', 'files', 'utf8'), 'outside_permission');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'cli/link/b.txt', 'files', 'x'), 'outside_permission');
        self::assertFileDoesNotExist($this->root . '/secret/b.txt');

        // Once the real folder is chosen too, the link works
        $this->s->enable(['wholesite' => Features::WRITE], [8], ['wholesite' => ['cli', 'secret']]);
        self::assertSame('s', $this->fs->readFile($this->ctx, 'cli/link/a.txt', 'files', 'utf8')['content']);
    }

    public function testWholeSiteFollowsTheChosenFolders(): void
    {
        mkdir($this->root . '/cli');
        file_put_contents($this->root . '/cli/a.txt', 'a');
        file_put_contents($this->root . '/robots.txt', 'r');

        $this->s->enable(['files' => Features::READ, 'wholesite' => Features::READ, 'templates' => Features::OFF, 'php' => Features::OFF], [8], ['wholesite' => ['cli']]);

        self::assertSame('a', $this->fs->readFile($this->ctx, 'cli/a.txt', 'files', 'utf8')['content']);
        $this->refused(fn () => $this->fs->readFile($this->ctx, 'robots.txt', 'files', 'utf8'), 'outside_permission');
        $this->refused(fn () => $this->fs->resolve($this->ctx, 'administrator/language/en-GB/com_sitemanager.ini', 'files', false), 'outside_permission');

        // The allowed areas (here images/) are not limited by this list
        self::assertSame('images/x.png', $this->fs->resolve($this->ctx, 'images/x.png', 'files', false)['rel']);

        // "/" is only the files directly in the main folder; the whole tree needs every folder
        $this->s->enable(['wholesite' => Features::READ], [8], ['wholesite' => ['/']]);
        self::assertSame('r', $this->fs->readFile($this->ctx, 'robots.txt', 'files', 'utf8')['content']);
        $this->refused(fn () => $this->fs->readFile($this->ctx, 'cli/a.txt', 'files', 'utf8'), 'outside_permission');
        $this->refused(fn () => $this->fs->listFolder($this->ctx, '', 'files', true), 'outside_permission');
        self::assertNotEmpty($this->fs->listFolder($this->ctx, '', 'files', false)['items']);
    }

    // ------------------------------------------------------------------ configuration.php

    public function testConfigurationIsMaskedAndCannotBeCopied(): void
    {
        $this->modes(['files' => Features::WRITE, 'wholesite' => Features::READ, 'php' => Features::READ]);

        $content = $this->fs->readFile($this->ctx, 'configuration.php', 'files')['content'];
        self::assertStringNotContainsString('dbsecret', $content);
        self::assertStringContainsString("\$password = 'set'", $content);

        $this->refused(fn () => $this->fs->copy($this->ctx, 'configuration.php', 'images/c.txt', 'files', false), 'never_write');
        self::assertFileDoesNotExist($this->root . '/images/c.txt');

        // Nor as part of a folder copy, a zip or a search
        $this->refused(fn () => $this->fs->copy($this->ctx, '', 'images/all', 'files', true));
        $zip = new \ZipArchive();
        $zip->open($this->fs->zipFolder($this->ctx, '', 'files')->file);
        self::assertFalse($zip->locateName('configuration.php'));
        self::assertSame([], $this->fs->search($this->ctx, '', 'dbsecret', 'files')['matches']);
    }

    // ------------------------------------------------------------------ PHP only where the PHP feature reaches

    public function testPhpFilesOnlyInTemplateFoldersWithoutWholeSite(): void
    {
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);

        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/shell.php', 'files', '<?php echo 1;'), 'type_php');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/.htaccess', 'files', 'AddType x .jpg'), 'never_write');
        self::assertFileDoesNotExist($this->root . '/images/shell.php');

        // The template folder is where PHP files live
        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/html/ok.php', 'files', '<?php echo 1;');
        self::assertFileExists($this->root . '/templates/cassiopeia/html/ok.php');

        // ...and they cannot be moved or copied out of it
        $this->refused(fn () => $this->fs->move($this->ctx, 'templates/cassiopeia/html/ok.php', 'images/ok.php', 'files', false), 'type_php');
        $this->refused(fn () => $this->fs->copy($this->ctx, 'templates/cassiopeia/html', 'images/html', 'files', true), 'type_php');

        // With the whole Joomla folder switched on as well, PHP is possible everywhere
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE, 'wholesite' => Features::WRITE]);
        $this->fs->writeFile($this->ctx, 'images/tool.php', 'files', '<?php echo 1;');
        self::assertFileExists($this->root . '/images/tool.php');
    }

    // ------------------------------------------------------------------ move and copy are uploads under a new name

    public function testRenameToSvgIsCleaned(): void
    {
        $this->modes(['files' => Features::WRITE]);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script><rect width="1" height="1"/></svg>';
        $this->fs->writeFile($this->ctx, 'images/b.txt', 'files', $svg);

        $r = $this->fs->move($this->ctx, 'images/b.txt', 'images/b.svg', 'files', false);
        self::assertArrayHasKey('svg_removed_items', $r);
        $stored = (string) file_get_contents($this->root . '/images/b.svg');
        self::assertStringNotContainsString('script', $stored);
        self::assertStringNotContainsString('onload', $stored);
        self::assertStringContainsString('rect', $stored);

        $this->fs->writeFile($this->ctx, 'images/c.txt', 'files', $svg);
        $this->fs->copy($this->ctx, 'images/c.txt', 'images/c.svg', 'files', false);
        self::assertStringNotContainsString('script', (string) file_get_contents($this->root . '/images/c.svg'));
    }

    public function testRenameToPhpIsSyntaxChecked(): void
    {
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);
        file_put_contents($this->root . '/templates/cassiopeia/bad.txt', 'this is ((( not php');
        file_put_contents($this->root . '/templates/cassiopeia/pic.txt', 'plain text');

        // A picture name needs picture content
        $this->refused(fn () => $this->fs->move($this->ctx, 'templates/cassiopeia/pic.txt', 'templates/cassiopeia/pic.png', 'files', false), 'mime_mismatch');

        file_put_contents($this->root . '/templates/cassiopeia/broken.txt', "<?php this is ((( broken");
        $e = $this->refused(fn () => $this->fs->move($this->ctx, 'templates/cassiopeia/broken.txt', 'templates/cassiopeia/broken.php', 'files', false));
        self::assertContains($e->errorCode, ['php_syntax_error', 'mime_mismatch']);
        self::assertFileDoesNotExist($this->root . '/templates/cassiopeia/broken.php');
    }

    public function testPhpCodeInsideOtherFileTypesIsRefused(): void
    {
        $this->modes(['files' => Features::WRITE]);
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/x.css', 'files', "/* x */\n<?php system(\$_GET['c']); ?>"), 'mime_mismatch');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/x.txt', 'files', 'a <?= 1 ?>'), 'mime_mismatch');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/p.jpg', 'files', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00<? system(1); ?>\xFF\xD9"), 'mime_mismatch');

        // XML is a code-level type (Joomla's forms are XML): only with PHP files on, and then its declaration is not PHP
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/ok.xml', 'files', "<?xml version=\"1.0\"?>\n<a/>"), 'type_php');
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);
        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/ok.xml', 'files', "<?xml version=\"1.0\"?>\n<a/>");
        self::assertFileExists($this->root . '/templates/cassiopeia/ok.xml');
    }

    // ------------------------------------------------------------------ zip follows the read rules

    public function testZipLeavesOutWhatCannotBeReadAlone(): void
    {
        $this->modes(['files' => Features::READ]);
        file_put_contents($this->root . '/images/a.txt', 'hello');
        file_put_contents($this->root . '/images/dump.sql', 'INSERT secret');
        file_put_contents($this->root . '/images/old.php.bak', '<?php $pw="x";');
        file_put_contents($this->root . '/images/.env', 'KEY=1');
        file_put_contents($this->root . '/images/.htpasswd', 'u:h');

        $zip = new \ZipArchive();
        $zip->open($this->fs->zipFolder($this->ctx, 'images', 'files')->file);
        $names = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }

        self::assertSame(['a.txt'], $names);
    }

    // ------------------------------------------------------------------ unzip

    private function zip(array $files): string
    {
        $file = Fs::tempDir('zip') . '/t.zip';
        $zip  = new \ZipArchive();
        $zip->open($file, \ZipArchive::CREATE);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        $zip->close();

        return base64_encode((string) file_get_contents($file));
    }

    public function testUnzipChecksPhpSyntaxAndWorksInAnAreaFolder(): void
    {
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);

        $this->refused(fn () => $this->fs->unzip($this->ctx, null, $this->zip(['index.php' => '<?php this is ((( broken']), 'templates/cassiopeia/html', 'files', true), 'zip_rejected');
        self::assertFileDoesNotExist($this->root . '/templates/cassiopeia/html/index.php');

        // PHP files do not come into the media folder inside a zip either
        $this->refused(fn () => $this->fs->unzip($this->ctx, null, $this->zip(['a.php' => '<?php echo 1;']), 'images', 'files', true), 'zip_rejected');

        // Extracting straight into the top folder of an area is fine
        $r = $this->fs->unzip($this->ctx, null, $this->zip(['one.txt' => 'one', 'sub/two.txt' => 'two']), 'images', 'files', true);
        self::assertSame(2, $r['written']);
        self::assertSame('two', file_get_contents($this->root . '/images/sub/two.txt'));
    }

    // ------------------------------------------------------------------ own files

    public function testFoldersWithThisPackagesFilesCannotBeMovedOrDeleted(): void
    {
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE, 'wholesite' => Features::WRITE]);

        $this->refused(fn () => $this->fs->move($this->ctx, 'administrator/language', 'images/lang', 'files', true), 'never_write');
        $this->refused(fn () => $this->fs->move($this->ctx, 'administrator/language/en-GB', 'images/lang', 'files', true), 'never_write');
        $this->refused(fn () => $this->fs->deleteFolder($this->ctx, 'administrator/manifests', 'files', true), 'never_write');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'administrator/manifests/packages/sitemanager/script.php', 'files', '<?php echo 1;'), 'never_write');
        self::assertFileExists($this->root . '/administrator/language/en-GB/com_sitemanager.ini');
        self::assertFileExists($this->root . '/administrator/manifests/packages/pkg_sitemanager.xml');
    }

    public function testWebPagesAreWrittenInTemplateFoldersOnly(): void
    {
        $this->modes(['files' => Features::WRITE]);
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/x.html', 'files', '<script>alert(1)</script>'), 'type_area');
        $this->refused(fn () => $this->fs->writeFile($this->ctx, 'images/x.js', 'files', 'alert(1)'), 'type_area');
        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/js/x.js', 'files', 'console.log(1);');
        $this->fs->writeFile($this->ctx, 'templates/cassiopeia/offline.html', 'files', '<p>x</p>');
        self::assertFileExists($this->root . '/templates/cassiopeia/offline.html');
    }

    public function testAFileThatIsNeverReadIsNotWritten(): void
    {
        $this->modes(['files' => Features::WRITE]);
        $ctx         = TestServices::context();
        $ctx->dryRun = true;
        file_put_contents($this->root . '/images/credentials.txt', 'ftp pass: Hunter2-FTP');

        foreach (['images/credentials.txt', 'images/.env.txt', 'images/auth.json'] as $path) {
            $this->refused(fn () => $this->fs->writeFile($ctx, $path, 'files', 'x'), 'credentials_file');
        }
    }

    // ------------------------------------------------------------------ Undo follows today's switches

    public function testRestoreIsRefusedWhenTheFileCouldNotBeWrittenToday(): void
    {
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);
        $ctx          = TestServices::context();
        $ctx->feature = 'files';
        $ctx->action  = 'files_write';
        $this->fs->writeFile($ctx, 'templates/cassiopeia/html/t.php', 'files', '<?php echo 1;');
        $this->fs->writeFile($ctx, 'templates/cassiopeia/html/t.php', 'files', '<?php echo 2;');
        $backupId = (int) end($ctx->backupIds);
        unlink($this->root . '/templates/cassiopeia/html/t.php');

        // PHP files switched off: the old version must not come back through Undo
        $this->modes(['files' => Features::WRITE]);
        $this->refused(fn () => $this->s->backups()->restore($backupId, TestServices::context()), 'type_php');
        self::assertFileDoesNotExist($this->root . '/templates/cassiopeia/html/t.php');

        // Switched on again: Undo works, and the backup made by the Undo keeps the original feature
        $this->modes(['files' => Features::WRITE, 'php' => Features::WRITE]);
        $undo          = TestServices::context();
        $undo->feature = 'system';
        $undo->action  = 'log_restore';
        $this->s->backups()->restore($backupId, $undo);
        self::assertSame('<?php echo 1;', file_get_contents($this->root . '/templates/cassiopeia/html/t.php'));
        self::assertSame('system', $undo->feature);
        self::assertSame('files', $this->s->backups()->get((int) end($undo->backupIds))->feature);
    }

    public function testFolderRestoreWithMissingArchiveChangesNothing(): void
    {
        $this->modes(['files' => Features::WRITE]);
        mkdir($this->root . '/images/gal');
        file_put_contents($this->root . '/images/gal/a.txt', 'a');
        $ctx          = TestServices::context();
        $ctx->feature = 'files';
        $this->s->backups()->backupFolder($ctx, $this->root . '/images/gal', 'images/gal');
        $backup   = $this->s->backups()->get((int) end($ctx->backupIds));
        unlink($this->s->backups()->absolutePath($backup));

        file_put_contents($this->root . '/images/gal/new.txt', 'new');
        $this->refused(fn () => $this->s->backups()->restore((int) $backup->id, TestServices::context()), 'not_restorable');
        self::assertFileExists($this->root . '/images/gal/new.txt');
    }
}

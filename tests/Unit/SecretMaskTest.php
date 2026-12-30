<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecretMaskTest extends TestCase
{
    #[DataProvider('secretKeys')]
    public function testSecretKeys(string $key): void
    {
        self::assertTrue(SecretMask::isSecretKey($key), $key);
    }

    public static function secretKeys(): array
    {
        return array_map(static fn ($k) => [$k], [
            'joomshaper_license_key', 'licence', 'license', 'api_key', 'apikey', 'gmap_api_key', 'private_key', 'secret',
            'client_secret', 'password', 'smtppass', 'access_token', 'token', 'dlid', 'download_id', 'key',
            'authorization', 'params.joomshaper_license_key', 'credentials',
        ]);
    }

    #[DataProvider('plainKeys')]
    public function testPlainKeys(string $key): void
    {
        self::assertFalse(SecretMask::isSecretKey($key), $key);
    }

    public static function plainKeys(): array
    {
        return array_map(static fn ($k) => [$k], [
            'author', 'logo_image', 'header_height', 'keywords', 'menu', 'layout', 'joomshaper_email', 'title',
            'passage', 'keyboard', 'author_email', 'show_author', 'sticky_header',
        ]);
    }

    public function testSettingsAreMaskedAndTheRestIsLeftAlone(): void
    {
        $data = [
            'id'     => 21,
            'title'  => 'Default',
            'token'  => 'not a setting',
            'params' => [
                'logo_image'             => 'images/logo.png',
                'joomshaper_email'       => 'someone@example.com',
                'joomshaper_license_key' => 'abcdef0123456789',
                'gfont_api'              => '',
                'api_key'                => '',
                'nested'                 => ['smtp' => ['password' => 'pw', 'host' => 'mail.example.com']],
            ],
        ];
        $out = SecretMask::mask($data);

        self::assertSame(SecretMask::MASK, $out['params']['joomshaper_license_key']);
        self::assertSame(SecretMask::MASK, $out['params']['nested']['smtp']['password']);
        self::assertSame('mail.example.com', $out['params']['nested']['smtp']['host']);
        self::assertSame('', $out['params']['api_key'], 'an empty secret stays empty, so "not set" is visible');
        self::assertSame('images/logo.png', $out['params']['logo_image']);
        self::assertSame('someone@example.com', $out['params']['joomshaper_email']);
        self::assertSame('not a setting', $out['token'], 'only settings are masked');
        self::assertStringNotContainsString('abcdef0123456789', json_encode($out));
    }

    public function testChangeListsAreMasked(): void
    {
        $out = SecretMask::mask(['changes' => [
            'params.joomshaper_license_key' => ['from' => 'old-key', 'to' => 'new-key'],
            'params.logo_height'            => ['from' => '97', 'to' => '50'],
            'params'                        => ['api_key' => ['from' => null, 'to' => 'k']],
        ]]);

        self::assertSame(['from' => SecretMask::MASK, 'to' => SecretMask::MASK], $out['changes']['params.joomshaper_license_key']);
        self::assertSame(['from' => '97', 'to' => '50'], $out['changes']['params.logo_height']);
        self::assertSame(['from' => null, 'to' => SecretMask::MASK], $out['changes']['params']['api_key']);
    }

    public function testSettingsStoredAsJsonTextAreMasked(): void
    {
        $out = SecretMask::mask(['rows' => [['id' => 1, 'params' => '{"license_key":"abc","menu":"mainmenu"}']]]);

        self::assertSame('{"license_key":"' . SecretMask::MASK . '","menu":"mainmenu"}', $out['rows'][0]['params']);
    }

    public function testPageAndFileContentIsNotTouched(): void
    {
        $data = ['content' => [['settings' => ['api_key' => 'map-key']]], 'params' => ['x' => 1]];

        self::assertSame($data, SecretMask::mask($data));
    }

    public function testMaskedValueSentBackKeepsTheStoredOne(): void
    {
        $stored  = ['params' => ['joomshaper_license_key' => 'real-key', 'logo_height' => '97']];
        $changes = ['params' => ['joomshaper_license_key' => SecretMask::MASK, 'logo_height' => '50', 'api_key' => SecretMask::MASK]];

        self::assertSame(
            ['params' => ['joomshaper_license_key' => 'real-key', 'logo_height' => '50']],
            SecretMask::restore($changes, $stored)
        );
    }

    public function testNewSecretAndPlainStarsAreKept(): void
    {
        $stored = ['params' => ['api_key' => 'old', 'title' => 'x']];

        self::assertSame(['params' => ['api_key' => 'new']], SecretMask::restore(['params' => ['api_key' => 'new']], $stored));
        self::assertSame(['params' => ['api_key' => '']], SecretMask::restore(['params' => ['api_key' => '']], $stored), 'emptying a secret is allowed');
        self::assertSame(['params' => ['title' => SecretMask::MASK]], SecretMask::restore(['params' => ['title' => SecretMask::MASK]], $stored), 'stars in a normal setting are a real value');
    }
}

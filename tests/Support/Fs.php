<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Support;

/**
 * Temporary folders for tests.
 */
final class Fs
{
    public static function tempDir(string $name = 'case'): string
    {
        $dir = SM_TEST_TMP . '/' . $name . '-' . bin2hex(random_bytes(4));
        mkdir($dir, 0777, true);

        return (string) realpath($dir);
    }

    public static function put(string $file, string $content): void
    {
        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0777, true);
        }

        file_put_contents($file, $content);
    }

    public static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (!is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $item) {
            if ($item !== '.' && $item !== '..') {
                self::remove($path . '/' . $item);
            }
        }

        @rmdir($path);
    }
}

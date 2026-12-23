<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
/**
 * Syntax-checks PHP code before it is written, so a typo cannot take the site down.
 *
 * Uses "php -l" when a PHP command line binary can be started (without a shell), otherwise PHP's own parser
 * through token_get_all(TOKEN_PARSE).
 */
final class PhpLinter
{
    public function __construct(private readonly string $phpBinary = '', private readonly string $tmpDir = '')
    {
    }

    /**
     * @return array{ok: bool, error: ?string, line: ?int, method: string}
     */
    public function lint(string $code): array
    {
        $binary = $this->binary();

        if ($binary !== null) {
            $result = $this->lintWithBinary($binary, $code);

            if ($result !== null) {
                return $result;
            }
        }

        return self::lintWithTokenizer($code);
    }

    /**
     * @return array{ok: bool, error: ?string, line: ?int, method: string}
     */
    public static function lintWithTokenizer(string $code): array
    {
        try {
            token_get_all($code, TOKEN_PARSE);
        } catch (\ParseError $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'line' => $e->getLine(), 'method' => 'token_get_all'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'line' => null, 'method' => 'token_get_all'];
        }

        return ['ok' => true, 'error' => null, 'line' => null, 'method' => 'token_get_all'];
    }

    private function binary(): ?string
    {
        if (!\function_exists('proc_open') || \in_array('proc_open', array_map('trim', explode(',', (string) \ini_get('disable_functions'))), true)) {
            return null;
        }

        $candidates = [];

        if ($this->phpBinary !== '') {
            $candidates[] = $this->phpBinary;
        }

        if (PHP_SAPI === 'cli' && PHP_BINARY !== '') {
            $candidates[] = PHP_BINARY;
        }

        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php');

        foreach ($candidates as $c) {
            if (@is_file($c) && @is_executable($c) && !preg_match('/php-?fpm|php-cgi|httpd|apache/i', basename($c))) {
                return $c;
            }
        }

        return null;
    }

    /**
     * @return array{ok: bool, error: ?string, line: ?int, method: string}|null  null when the binary could not run
     */
    private function lintWithBinary(string $binary, string $code): ?array
    {
        $dir  = $this->tmpDir !== '' && is_dir($this->tmpDir) && is_writable($this->tmpDir) ? $this->tmpDir : sys_get_temp_dir();
        $file = tempnam($dir, 'smlint');

        if ($file === false) {
            return null;
        }

        try {
            file_put_contents($file, $code);
            $pipes   = [];
            $process = @proc_open([$binary, '-n', '-l', $file], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

            if (!\is_resource($process)) {
                return null;
            }

            $out  = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = proc_close($process);

            if ($exit === 0) {
                return ['ok' => true, 'error' => null, 'line' => null, 'method' => 'php -l'];
            }

            if (!str_contains($out, 'error')) {
                // The binary did not behave like php -l
                return null;
            }

            $line = preg_match('/on line (\d+)/', $out, $m) ? (int) $m[1] : null;
            $msg  = trim((string) preg_replace('/\s+in\s+\S+\s+on line \d+/', '', strtok(trim($out, " \f\n\r\t\v\0"), "\n") ?: $out), " \f\n\r\t\v\0");
            $msg  = str_replace($file, 'file', $msg);

            return ['ok' => false, 'error' => $msg, 'line' => $line, 'method' => 'php -l'];
        } finally {
            @unlink($file);
        }
    }
}

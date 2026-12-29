<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ConsoleCommands;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Joomla\CMS\Factory;

/**
 * Feature 23 - Joomla console commands (Critical).
 *
 * Runs commands of Joomla's own command line (cli/joomla.php), chosen from the list the admin ticked in the settings.
 * The command is started without a shell (argument array), with an allowlist of arguments and options per command.
 * No free shell commands, ever.
 */
final class ConsoleActions extends AbstractActions
{
    public const TIMEOUT = 120;

    public const MAX_OUTPUT = 200000;

    public function actions(): array
    {
        $commandParams = [
            'command'   => S::str('The command, e.g. cache:clean. See console_list.'),
            'arguments' => S::obj('Arguments by name, e.g. {"expired": true} for cache:clean.'),
            'options'   => S::obj('Options by name, e.g. {"type": "plugin"} or {"id": 3}. Flags take true.'),
            'timeout'   => S::int('Seconds before the command is stopped (default 120, maximum 300).'),
        ];

        return [
            $this->action('console_list', 'console', false, 'GET', 'console/commands', 'List the Joomla console commands the administrator allows, whether each only reads or changes something, and their arguments and options.', [], [], [$this, 'list']),
            $this->action('console_read', 'console', false, 'POST', 'console/read', 'Run an allowed console command that only reads (e.g. extension:list, core:update:check, scheduler:list).', $commandParams, ['command'], [$this, 'runRead'], ['target' => 'command']),
            $this->action('console_run', 'console', true, 'POST', 'console/run', 'Run any allowed console command, also those that change something (e.g. cache:clean, site:down, scheduler:run). Always needs two-step confirmation; dry_run shows the exact command line.', $commandParams, ['command'], [$this, 'runWrite'], ['target' => 'command', 'destructive' => true]),
        ];
    }

    /**
     * @return list<string>
     */
    private function allowed(): array
    {
        return array_values(array_filter($this->services->settings()->consoleCommands(), [ConsoleCommands::class, 'exists']));
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        $canWrite = $this->services->gateway()->allows($ctx, 'console', Features::WRITE);
        $out      = [];

        foreach ($this->allowed() as $command) {
            // "Limited to": only the chosen commands
            if (!$this->services->gateway()->allowsItem($ctx, 'console', Features::READ, $command)) {
                continue;
            }

            $def   = ConsoleCommands::COMMANDS[$command];
            $out[] = [
                'command'   => $command,
                'changes_something' => $def['write'],
                'tool'      => $def['write'] ? 'console_run' : 'console_read (or console_run)',
                'usable'    => !$def['write'] || ($canWrite && $this->services->gateway()->allowsItem($ctx, 'console', Features::WRITE, $command)),
                'arguments' => array_keys($def['args']),
                'options'   => array_map(static fn ($r) => $r === true ? 'flag' : 'value', $def['options']),
                'write_options' => $def['write_options'] ?? [],
            ];
        }

        return ['commands' => $out, 'proc_open' => self::procOpenAvailable()];
    }

    /**
     * @return array<string, mixed>
     */
    public function runRead(array $p, Context $ctx): array
    {
        $command = (string) $p['command'];
        $options = (array) ($p['options'] ?? []);

        if (!\in_array($command, $this->allowed(), true)) {
            throw new ApiException(403, 'command_not_allowed', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_NOT_ALLOWED', $command));
        }

        if (ConsoleCommands::isWrite($command, $options)) {
            throw new ApiException(403, 'feature_read_only', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_WRITE_TOOL', $command));
        }

        $this->requireTaskLimit($ctx, $command, $options, Features::READ);

        return $this->run($p, $ctx);
    }

    /**
     * @return array<string, mixed>
     */
    public function runWrite(array $p, Context $ctx): array
    {
        $result = $this->run($p, $ctx);

        // site:down / site:up can be undone with the opposite command
        $undo = ConsoleCommands::COMMANDS[(string) $p['command']]['undo'] ?? null;

        if (!$ctx->dryRun && $undo !== null && ($result['exit_code'] ?? 1) === 0) {
            $this->services->backups()->backupAction($ctx, (string) $p['command'], 'console_run', ['command' => $undo]);
        }

        return $result;
    }

    /**
     * The scheduler commands reach scheduled tasks: when the Scheduled tasks permission is limited to some tasks for
     * this user, a command must name one of them.
     *
     * @param  array<string, mixed>  $options
     */
    private function requireTaskLimit(Context $ctx, string $command, array $options, int $mode): void
    {
        $perms = $this->services->permissions();

        // The user commands show accounts: only for someone who may read them with the Users permission
        if (str_starts_with($command, 'user:')) {
            $this->requireFeature($ctx, 'users', ConsoleCommands::isWrite($command, $options) ? Features::WRITE : Features::READ);
        }

        if (
            !str_starts_with($command, 'scheduler:') || $perms->mode($ctx->groups, 'tasks') === Features::OFF
            || $perms->items($ctx->groups, 'tasks', min($mode, $perms->mode($ctx->groups, 'tasks'))) === null
        ) {
            return;
        }

        $id = (string) (int) ($options['id'] ?? 0);
        $this->services->gateway()->requireItem($ctx, 'tasks', min($mode, $perms->mode($ctx->groups, 'tasks')), $id, '#' . $id);
    }

    /**
     * @return array<string, mixed>
     */
    private function run(array $p, Context $ctx): array
    {
        $command = (string) $p['command'];

        if (!\in_array($command, $this->allowed(), true)) {
            throw new ApiException(403, 'command_not_allowed', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_NOT_ALLOWED', $command));
        }

        $this->services->gateway()->requireItem($ctx, 'console', ConsoleCommands::isWrite($command, (array) ($p['options'] ?? [])) ? Features::WRITE : Features::READ, $command);

        $this->requireTaskLimit($ctx, $command, (array) ($p['options'] ?? []), Features::WRITE);

        $args    = ConsoleCommands::buildArgs($command, (array) ($p['arguments'] ?? []), (array) ($p['options'] ?? []));
        $timeout = max(1, min(300, (int) ($p['timeout'] ?? self::TIMEOUT)));
        $script  = JPATH_ROOT . '/cli/joomla.php';
        $tail    = array_merge([$command], $args, ['--no-interaction', '--no-ansi']);
        $shown   = 'php cli/joomla.php ' . implode(' ', $tail);

        if ($ctx->dryRun) {
            return ['would_run' => $shown, 'argv' => array_merge(['php', 'cli/joomla.php'], $tail), 'timeout' => $timeout];
        }

        if (!self::procOpenAvailable()) {
            throw new ApiException(501, 'proc_open_unavailable', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_PROC_OPEN'));
        }

        $php = $this->phpBinary();

        if ($php === null) {
            throw new ApiException(501, 'php_cli_missing', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_PHP_CLI'));
        }

        if (!is_file($script)) {
            throw new ApiException(501, 'cli_missing', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_PHP_CLI'));
        }

        @set_time_limit($timeout + 30);
        $argv  = array_merge([$php, $script], $tail);
        $pipes = [];
        $start = microtime(true);
        // An argument array: no shell is involved, nothing in the arguments can start another program
        $proc = @proc_open($argv, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, JPATH_ROOT, $this->environment());

        if (!\is_resource($proc)) {
            throw new ApiException(500, 'console_failed', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_START'));
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $out      = '';
        $err      = '';
        $timedOut = false;
        $cut      = false;

        while (true) {
            $read   = [$pipes[1], $pipes[2]];
            $write  = null;
            $except = null;

            if (@stream_select($read, $write, $except, 1) === false) {
                break;
            }

            foreach ($read as $r) {
                $chunk = (string) fread($r, 65536);

                if ($r === $pipes[1]) {
                    $out .= $chunk;
                } else {
                    $err .= $chunk;
                }
            }

            if (\strlen($out) + \strlen($err) > self::MAX_OUTPUT) {
                $cut = true;
                proc_terminate($proc, 9);
                break;
            }

            $status = proc_get_status($proc);

            if (!$status['running']) {
                $out .= (string) stream_get_contents($pipes[1]);
                $err .= (string) stream_get_contents($pipes[2]);
                break;
            }

            if (microtime(true) - $start > $timeout) {
                $timedOut = true;
                proc_terminate($proc, 9);
                break;
            }
        }

        $status = proc_get_status($proc);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        $exit = $status['running'] ? $exit : ($status['exitcode'] >= 0 ? $status['exitcode'] : $exit);

        return [
            'command'     => $shown,
            'exit_code'   => $timedOut ? null : $exit,
            'timed_out'   => $timedOut,
            'output_cut'  => $cut,
            'duration_ms' => (int) round((microtime(true) - $start) * 1000),
            'output'      => $this->clean($out),
            'errors'      => $this->clean($err),
        ];
    }

    private function clean(string $text): string
    {
        $text = mb_substr($text, 0, self::MAX_OUTPUT);
        $text = (string) preg_replace('/\e\[[0-9;]*[A-Za-z]/', '', $text);
        $text = PathGuard::maskPaths($text, JPATH_ROOT, \dirname(JPATH_ROOT));
        $app  = Factory::getApplication();

        foreach (LockoutGuard::SECRET_CONFIG as $key) {
            $v = (string) $app->get($key, '');

            if (\strlen($v) >= 4) {
                $text = str_replace($v, '[secret]', $text);
            }
        }

        return trim($text, " \f\n\r\t\v\0");
    }

    /**
     * Minimal environment for the child process (no web server variables).
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        $env = ['PATH' => (string) (getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin')];

        foreach (['SystemRoot', 'TEMP', 'TMP', 'HOME', 'LANG'] as $k) {
            $v = getenv($k);

            if ($v !== false) {
                $env[$k] = (string) $v;
            }
        }

        return $env;
    }

    public static function procOpenAvailable(): bool
    {
        $disabled = array_map('trim', explode(',', (string) \ini_get('disable_functions')));

        return \function_exists('proc_open') && !\in_array('proc_open', $disabled, true)
            && \function_exists('proc_get_status') && !\in_array('proc_get_status', $disabled, true);
    }

    /**
     * The PHP command line binary: the setting, or the one next to the running PHP. Never php-fpm or php-cgi.
     */
    private function phpBinary(): ?string
    {
        $candidates = [];
        $setting    = $this->services->settings()->phpCli();

        if ($setting !== '') {
            $candidates[] = $setting;
        }

        if (PHP_SAPI === 'cli' && PHP_BINARY !== '') {
            $candidates[] = PHP_BINARY;
        }

        $exe = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . $exe;
        $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

        foreach ($candidates as $c) {
            if (@is_file($c) && @is_executable($c) && !preg_match('/php-?fpm|php-cgi|httpd|apache|lsphp/i', basename($c))) {
                return $c;
            }
        }

        return null;
    }
}

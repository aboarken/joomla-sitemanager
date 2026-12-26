<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Joomla\CMS\Factory;

/**
 * Feature 2 - Health check (read only): Joomla's own checks and recent errors.
 */
final class HealthActions extends AbstractActions
{
    public const MAX_LINES = 200;

    /** End of security support per PHP branch */
    private const PHP_EOL = ['8.1' => '2025-12-31', '8.2' => '2026-12-31', '8.3' => '2027-12-31', '8.4' => '2028-12-31', '8.5' => '2029-12-31'];

    public function actions(): array
    {
        return [
            $this->action('health_check', 'health', false, 'GET', 'health', 'Run Joomla\'s own health checks: PHP settings warnings, database schema problems, folder permission problems, outdated extensions (from the last update check), unread post-installation messages and PHP version support.', [
                'checks' => S::arr('Only these checks: warnings, database, permissions, updates, postinstall, php.'),
            ], [], [$this, 'check']),
            $this->action('health_errors', 'health', false, 'GET', 'health/errors', 'Last lines (at most 200) of the PHP error log and of Joomla\'s own logs. Server paths are masked.', [
                'lines'  => S::int('Number of lines per log (default 50, maximum 200).'),
                'source' => S::enum('Which log (default all).', ['all', 'php', 'joomla']),
            ], [], [$this, 'errors']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function check(array $p, Context $ctx): array
    {
        $all    = ['warnings', 'database', 'permissions', 'updates', 'postinstall', 'php'];
        $checks = !empty($p['checks']) ? array_values(array_intersect($all, (array) $p['checks'])) : $all;
        $out    = [];
        $issues = 0;

        foreach ($checks as $check) {
            try {
                $result = match ($check) {
                    'warnings'    => $this->warnings(),
                    'database'    => $this->database(),
                    'permissions' => $this->permissions(),
                    'updates'     => $this->updates(),
                    'postinstall' => $this->postinstall(),
                    'php'         => $this->php(),
                };
            } catch (\Throwable $e) {
                $result = ['ok' => null, 'error' => PathGuard::maskPaths($e->getMessage(), JPATH_ROOT)];
            }

            $issues += (int) ($result['issues'] ?? 0);
            $out[$check] = $result;
        }

        return ['issues' => $issues, 'checks' => $out];
    }

    /**
     * @return array<string, mixed>
     */
    private function warnings(): array
    {
        $items = (array) $this->model('com_installer', 'Warnings')->getItems();
        $list  = array_map(static fn ($m) => [
            'message'     => strip_tags((string) ($m['message'] ?? '')),
            'description' => PathGuard::maskPaths(strip_tags((string) ($m['description'] ?? '')), JPATH_ROOT),
        ], $items);

        return ['issues' => \count($list), 'items' => $list];
    }

    /**
     * @return array<string, mixed>
     */
    private function database(): array
    {
        $model = $this->model('com_installer', 'Database');
        $model->getState();
        $model->setState('list.limit', 0);
        $items = (array) $model->getItems();
        $list  = [];

        foreach ($items as $item) {
            if ((int) ($item['errorsCount'] ?? 0) === 0) {
                continue;
            }

            $ext    = $item['extension'] ?? null;
            $list[] = [
                'extension' => \is_object($ext) ? (string) $ext->name : '',
                'type'      => \is_object($ext) ? (string) $ext->type : '',
                'problems'  => (int) $item['errorsCount'],
                'messages'  => array_map(static fn ($m) => strip_tags((string) $m), (array) ($item['errorsMessage'] ?? [])),
            ];
        }

        return ['issues' => \count($list), 'items' => $list, 'extensions_checked' => \count($items)];
    }

    /**
     * @return array<string, mixed>
     */
    private function permissions(): array
    {
        $model = $this->model('com_admin', 'Sysinfo');
        $list  = [];

        foreach ($model->getDirectory(true) as $path => $d) {
            if (empty($d['writable'])) {
                $list[] = ['path' => PathGuard::maskPaths((string) $path, JPATH_ROOT), 'writable' => false];
            }
        }

        return ['issues' => \count($list), 'not_writable' => $list];
    }

    /**
     * Outdated extensions, from the last update check (no network access here).
     *
     * @return array<string, mixed>
     */
    private function updates(): array
    {
        $db    = $this->services->db();
        $query = $db->createQuery()
            ->select($db->quoteName(['u.update_id', 'u.extension_id', 'u.name', 'u.element', 'u.type', 'u.folder', 'u.version', 'e.manifest_cache']))
            ->from($db->quoteName('#__updates', 'u'))
            ->join('LEFT', $db->quoteName('#__extensions', 'e'), $db->quoteName('e.extension_id') . ' = ' . $db->quoteName('u.extension_id'))
            ->where($db->quoteName('u.extension_id') . ' > 0');
        $rows = $db->setQuery($query)->loadObjectList();
        $list = [];

        foreach ($rows as $r) {
            $manifest = json_decode((string) $r->manifest_cache, true) ?: [];
            $list[]   = [
                'extension_id'      => (int) $r->extension_id,
                'name'              => (string) $r->name,
                'type'              => (string) $r->type,
                'element'           => (string) $r->element,
                'installed_version' => (string) ($manifest['version'] ?? ''),
                'new_version'       => (string) $r->version,
                'core'              => (string) $r->element === 'joomla',
            ];
        }

        $last = $db->setQuery(
            $db->createQuery()->select('MAX(' . $db->quoteName('last_check_timestamp') . ')')->from($db->quoteName('#__update_sites'))
        )->loadResult();

        return [
            'issues'     => \count($list),
            'items'      => $list,
            'last_check' => $last ? gmdate('c', (int) $last) : null,
            'note'       => 'Run the updates feature (or Joomla\'s update check) to refresh this list.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function postinstall(): array
    {
        $db    = $this->services->db();
        $query = $db->createQuery()
            ->select($db->quoteName(['title_key', 'language_extension', 'language_client_id', 'type']))
            ->from($db->quoteName('#__postinstall_messages'))
            ->where($db->quoteName('enabled') . ' = 1');
        $rows = $db->setQuery($query)->loadObjectList();
        $lang = Factory::getApplication()->getLanguage();
        $list = [];

        foreach ($rows as $r) {
            $lang->load((string) $r->language_extension, (int) $r->language_client_id === 1 ? JPATH_ADMINISTRATOR : JPATH_SITE);
            $list[] = ['title' => strip_tags($lang->_((string) $r->title_key)), 'type' => (string) $r->type];
        }

        return ['issues' => 0, 'unread' => \count($list), 'items' => $list];
    }

    /**
     * @return array<string, mixed>
     */
    private function php(): array
    {
        $branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $eol    = self::PHP_EOL[$branch] ?? null;
        $hints  = [];

        if ($eol !== null && strtotime($eol) < time()) {
            $hints[] = 'PHP ' . $branch . ' no longer receives security updates (since ' . $eol . '). Upgrade PHP.';
        } elseif ($eol !== null && strtotime($eol) < time() + 180 * 86400) {
            $hints[] = 'PHP ' . $branch . ' receives security updates only until ' . $eol . '. Plan a PHP upgrade.';
        }

        if ((bool) Factory::getApplication()->get('debug')) {
            $hints[] = 'Debug mode is on. Turn it off on a live site.';
        }

        if ((string) Factory::getApplication()->get('error_reporting') === 'maximum' || (string) Factory::getApplication()->get('error_reporting') === 'development') {
            $hints[] = 'Error reporting is set to show all errors. Use "System Default" or "None" on a live site.';
        }

        if ((bool) \ini_get('display_errors')) {
            $hints[] = 'PHP display_errors is on. Errors can reveal server details to visitors.';
        }

        return [
            'issues'              => \count($hints),
            'version'             => PHP_VERSION,
            'security_support_until' => $eol,
            'hints'               => $hints,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function errors(array $p, Context $ctx): array
    {
        $lines  = max(1, min(self::MAX_LINES, (int) ($p['lines'] ?? 50)));
        $source = (string) ($p['source'] ?? 'all');
        $logs   = [];

        if ($source === 'all' || $source === 'php') {
            $file = (string) \ini_get('error_log');

            if ($file !== '' && !\in_array($file, ['syslog', 'stderr'], true) && @is_file($file) && @is_readable($file)) {
                $logs[] = ['log' => 'php_error_log', 'lines' => $this->tail($file, $lines)];
            } else {
                $logs[] = ['log' => 'php_error_log', 'lines' => [], 'note' => 'The PHP error log is not a readable file (error_log is empty, syslog or stderr).'];
            }
        }

        if ($source === 'all' || $source === 'joomla') {
            $dir = (string) Factory::getApplication()->get('log_path', JPATH_ADMINISTRATOR . '/logs');

            foreach (['error.php', 'everything.php', 'joomla_update.php', 'deprecated.php'] as $name) {
                $file = rtrim($dir, '/\\') . '/' . $name;

                if (@is_file($file) && @is_readable($file)) {
                    $logs[] = ['log' => $name, 'lines' => $this->tail($file, $lines)];
                }
            }
        }

        return ['logs' => $logs];
    }

    /**
     * The last lines of a file, without reading the whole file, with paths and secrets masked.
     *
     * @return list<string>
     */
    private function tail(string $file, int $lines): array
    {
        $fh = @fopen($file, 'rb');

        if (!$fh) {
            return [];
        }

        $size  = (int) filesize($file);
        $chunk = 8192;
        $data  = '';
        $pos   = $size;

        while ($pos > 0 && substr_count($data, "\n") <= $lines) {
            $read = min($chunk, $pos);
            $pos -= $read;
            fseek($fh, $pos);
            $data = fread($fh, $read) . $data;

            if (\strlen($data) > 4194304) {
                break;
            }
        }

        fclose($fh);

        $out = \array_slice(array_values(array_filter(explode("\n", $data), static fn ($l) => trim($l, " \f\n\r\t\v\0") !== '' && !str_starts_with(ltrim($l, " \f\n\r\t\v\0"), '#<?php'))), -$lines);
        $app = Factory::getApplication();
        $secrets = [];

        foreach (LockoutGuard::SECRET_CONFIG as $key) {
            $v = (string) $app->get($key, '');

            if (\strlen($v) >= 4) {
                $secrets[] = $v;
            }
        }

        return array_map(static function ($l) use ($secrets) {
            // "password=...", "token: ...", Bearer headers and addresses with a password in them: on the whole line,
            // then shortened, so a secret at the cut is not left half shown
            $l = SecretMask::scrubLine(PathGuard::maskPaths($l, JPATH_ROOT, \dirname(JPATH_ROOT)));
            $l = $secrets ? str_replace($secrets, '[secret]', $l) : $l;
            $l = mb_substr($l, 0, 2000);

            return $secrets ? str_replace($secrets, '[secret]', $l) : $l;
        }, $out);
    }
}

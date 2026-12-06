<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Admin;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserHelper;
use Joomla\Utilities\IpHelper;

/**
 * Admin-only helpers around the shared service layer.
 */
final class AdminSupport
{
    public static function services(): Services
    {
        return Services::joomla();
    }

    /**
     * Context for actions started from the Joomla administrator.
     */
    public static function context(string $feature = 'system', string $action = 'admin'): Context
    {
        $user = Factory::getApplication()->getIdentity();
        $ctx  = new Context(
            userId: (int) $user->id,
            username: (string) $user->username,
            groups: array_values(array_map('intval', $user->getAuthorisedGroups())),
            ip: (string) IpHelper::getIp(),
            transport: 'admin',
            tokenHash: '',
            https: Uri::getInstance()->isSsl()
        );
        $ctx->internal = true;
        $ctx->feature  = $feature;
        $ctx->action   = $action;

        return $ctx;
    }

    /**
     * Write an admin action to the activity log.
     */
    public static function log(string $action, string $target = '', string $result = 'ok', string $feature = 'system', string $error = '', int $backupId = 0): int
    {
        $user = Factory::getApplication()->getIdentity();

        return self::services()->log()->write([
            'user_id'   => (int) $user->id,
            'username'  => (string) $user->username,
            'ip'        => (string) IpHelper::getIp(),
            'transport' => 'admin',
            'feature'   => $feature,
            'action'    => $action,
            'target'    => $target,
            'result'    => $result,
            'status'    => $result === 'ok' ? 200 : 400,
            'error'     => $error,
            'backup_id' => $backupId,
        ]);
    }

    /** Wrong passwords in a row before the password question is locked */
    public const PASSWORD_TRIES = 5;

    /** Seconds the password question stays locked */
    public const PASSWORD_LOCK = 900;

    /**
     * Site-wide administrator rights (Super User), not only "may configure this component".
     * Needed for everything that can expose or change the whole site.
     */
    public static function isSuperUser(): bool
    {
        $user = Factory::getApplication()->getIdentity();

        return $user !== null && (bool) $user->authorise('core.admin');
    }

    public static function requireSuperUser(): void
    {
        if (!self::isSuperUser()) {
            throw new \RuntimeException(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    /**
     * The password question is locked after too many wrong answers (an unattended or stolen session must not
     * be able to guess).
     */
    public static function passwordLocked(): bool
    {
        $fails = (array) Factory::getApplication()->getSession()->get('com_sitemanager.pwfails', []);

        return (int) ($fails['count'] ?? 0) >= self::PASSWORD_TRIES && (int) ($fails['time'] ?? 0) > time() - self::PASSWORD_LOCK;
    }

    public static function verifyPassword(string $password): bool
    {
        $app  = Factory::getApplication();
        $user = $app->getIdentity();

        if ($password === '' || !$user || !$user->id || self::passwordLocked()) {
            return false;
        }

        $session = $app->getSession();

        if (UserHelper::verifyPassword($password, (string) $user->password, (int) $user->id)) {
            $session->set('com_sitemanager.pwfails', []);

            return true;
        }

        $fails = (array) $session->get('com_sitemanager.pwfails', []);
        $count = ((int) ($fails['time'] ?? 0) > time() - self::PASSWORD_LOCK ? (int) ($fails['count'] ?? 0) : 0) + 1;
        $session->set('com_sitemanager.pwfails', ['count' => $count, 'time' => time()]);

        if ($count === self::PASSWORD_TRIES) {
            self::log('password_locked', (string) $user->username, 'refused', 'system', 'password');

            try {
                self::services()->alerts()->send('COM_SITEMANAGER_ALERT_PASSWORD_SUBJECT', 'COM_SITEMANAGER_ALERT_PASSWORD_BODY', (string) $user->username, (string) IpHelper::getIp());
            } catch (\Throwable) {
            }
        }

        return false;
    }

    /**
     * REST and MCP URLs of this site.
     *
     * @return array{rest: string, mcp: string, https: bool}
     */
    public static function urls(): array
    {
        $root = rtrim(Uri::root(), '/');
        $rest = $root . '/api/index.php/v1/sitemanager/';

        return ['rest' => $rest, 'mcp' => $rest . 'mcp', 'https' => str_starts_with($root, 'https://')];
    }

    /**
     * State of the two token plugins.
     *
     * @return list<array{folder: string, element: string, name: string, enabled: bool, id: int}>
     */
    public static function tokenPlugins(): array
    {
        $db  = self::services()->db();
        $out = [];

        foreach ([['api-authentication', 'token', 'PLG_API-AUTHENTICATION_TOKEN'], ['user', 'token', 'PLG_USER_TOKEN']] as [$folder, $element, $name]) {
            $row = $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName(['extension_id', 'enabled']))
                    ->from($db->quoteName('#__extensions'))
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('folder') . ' = ' . $db->quote($folder))
                    ->where($db->quoteName('element') . ' = ' . $db->quote($element))
            )->loadObject();

            // The plugin's name lives in its own .sys.ini file.
            Factory::getApplication()->getLanguage()->load('plg_' . $folder . '_' . $element . '.sys', JPATH_ADMINISTRATOR);

            $out[] = [
                'folder'  => $folder,
                'element' => $element,
                'name'    => $name,
                'enabled' => $row && (int) $row->enabled === 1,
                'id'      => $row ? (int) $row->extension_id : 0,
            ];
        }

        return $out;
    }

    /**
     * Restore every backup of a log entry, newest first.
     *
     * @return array{restored: int, errors: list<string>}
     */
    public static function restoreLog(int $logId): array
    {
        $services = self::services();
        $entry    = $services->log()->get($logId);
        $done     = 0;
        $errors   = [];

        if (!$entry) {
            return ['restored' => 0, 'errors' => ['not found']];
        }

        $ctx = self::context((string) $entry->feature, 'admin_restore');
        $ctx->target = 'log=' . $logId;

        foreach ($services->backups()->forLog($logId) as $b) {
            if (!$services->backups()->isRestorable($b)) {
                continue;
            }

            try {
                $services->backups()->restore((int) $b->id, $ctx);
                $done++;
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($done > 0 && !$errors) {
            $services->log()->markRestored($logId);
        }

        $newLog = self::log('admin_restore', 'log=' . $logId, $errors ? 'error' : 'ok', (string) $entry->feature, implode(' ', $errors), $ctx->backupIds[0] ?? 0);
        $services->backups()->linkToLog($ctx->backupIds, $newLog);

        return ['restored' => $done, 'errors' => $errors];
    }

    /**
     * Restorable backups of a set of log ids.
     *
     * @param  list<int>  $logIds
     *
     * @return array<int, bool>
     */
    public static function restorableLogs(array $logIds): array
    {
        $out = [];

        if (!$logIds) {
            return $out;
        }

        $db   = self::services()->db();
        $rows = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['log_id', 'type', 'restored']))
                ->from($db->quoteName('#__sitemanager_backups'))
                ->whereIn($db->quoteName('log_id'), array_map('intval', $logIds))
        )->loadObjectList();

        foreach ($rows as $r) {
            if (\in_array($r->type, ['file', 'folder', 'rows', 'action'], true) && empty($r->restored)) {
                $out[(int) $r->log_id] = true;
            }
        }

        return $out;
    }

    public static function riskClass(string $risk): string
    {
        return match ($risk) {
            Features::RISK_LOW      => 'success',
            Features::RISK_MEDIUM   => 'info',
            Features::RISK_HIGH     => 'warning',
            default                 => 'danger',
        };
    }

    public static function modeClass(int $mode): string
    {
        return match ($mode) {
            Features::WRITE => 'warning',
            Features::READ  => 'info',
            default         => 'secondary',
        };
    }

    public static function date(?string $sql): string
    {
        if (!$sql || Clock::fromSql($sql) === 0) {
            return '';
        }

        return \Joomla\CMS\HTML\HTMLHelper::_('date', $sql, 'Y-m-d H:i:s');
    }
}

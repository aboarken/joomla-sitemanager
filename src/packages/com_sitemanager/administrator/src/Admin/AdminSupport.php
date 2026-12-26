<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Admin;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiAddress;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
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
     * Whether a user is a Super User.
     */
    public static function userIsSuper(int $userId): bool
    {
        return (bool) Access::check($userId, 'core.admin');
    }

    /**
     * Whether Joomla lets this user use the Site Manager API: Super User, or the permission
     * "Use the Site Manager API and MCP server" (core.api) on the component.
     */
    public static function canUseApi(int $userId): bool
    {
        return Access::check($userId, 'core.admin') || Access::check($userId, 'core.api', 'com_sitemanager');
    }

    /**
     * Joomla's "Web Services Login" permission (Global Configuration): without it Joomla refuses the API token.
     */
    public static function canLoginApi(int $userId): bool
    {
        return Access::check($userId, 'core.admin') || Access::check($userId, 'core.login.api');
    }

    /**
     * The Super User groups: every group with Joomla's core.admin right (groups under Super Users included).
     *
     * @return list<int>
     */
    public static function superGroups(): array
    {
        $out = [];

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            if (Access::checkGroup((int) $g->id, 'core.admin')) {
                $out[] = (int) $g->id;
            }
        }

        return $out;
    }

    /**
     * Every user group with its parent: id => parent id (0 for the root).
     *
     * @return array<int, int>
     */
    public static function groupParents(): array
    {
        $out = [];

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            $out[(int) $g->id] = (int) $g->parent_id;
        }

        return $out;
    }

    /**
     * REST and MCP URLs of this site: without index.php when "Use URL Rewriting" is on and the site's .htaccess
     * rewrites /api/ (see ApiAddress), otherwise with it. "long" is always the form with index.php, which works
     * on every server.
     *
     * @return array{rest: string, mcp: string, long: string, https: bool}
     */
    public static function urls(): array
    {
        $root     = rtrim(Uri::root(), '/');
        $file     = JPATH_ROOT . '/.htaccess';
        $htaccess = is_file($file) && is_readable($file) ? (string) file_get_contents($file) : null;
        $rest     = ApiAddress::rest($root, (bool) Factory::getApplication()->get('sef_rewrite', 0), $htaccess);

        return [
            'rest'  => $rest,
            'mcp'   => $rest . 'mcp',
            'long'  => ApiAddress::rest($root, false, null),
            'https' => str_starts_with($root, 'https://'),
        ];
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

    /**
     * Four badges: how many permissions are Off, Read, Write and Modify. The numbers carry data-count-mode, so the
     * Permissions screen can update them while positions are changed.
     *
     * @param  iterable<int>  $modes    One position per permission
     * @param  bool           $compact  Narrow badges, for a table cell
     */
    public static function modeCounts(iterable $modes, bool $compact = false): string
    {
        $counts = [Features::OFF => 0, Features::READ => 0, Features::WRITE => 0, Features::MODIFY => 0];

        foreach ($modes as $mode) {
            $counts[(int) $mode] = ($counts[(int) $mode] ?? 0) + 1;
        }

        $html = '';

        foreach ($counts as $mode => $count) {
            $class = match ($mode) {
                Features::OFF   => 'bg-secondary',
                Features::READ  => 'bg-info',
                Features::WRITE => 'bg-warning text-dark',
                default         => 'bg-danger',
            };
            // No white space inside the badge: it would push the text off-centre
            $html .= '<span class="badge sm-count-badge ' . ($compact ? 'sm-count-compact ' : '') . $class . '">' . Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName($mode)))
                . ': <span data-count-mode="' . $mode . '">' . (int) $count . '</span></span>';
        }

        return '<span class="d-inline-flex flex-wrap align-items-center ' . ($compact ? 'gap-1' : 'gap-2') . ' sm-mode-counts" role="status" aria-label="'
            . htmlspecialchars(Text::_('COM_SITEMANAGER_PERMS_COUNTS'), ENT_QUOTES, 'UTF-8') . '">' . $html . '</span>';
    }

    /** A permission's name as the screens show it; the key itself for anything unknown (e.g. "system") */
    public static function featureLabel(string $feature): string
    {
        $key  = 'COM_SITEMANAGER_FEATURE_' . strtoupper($feature);
        $text = Text::_($key);

        return $text === $key ? $feature : $text;
    }

    public static function modeClass(int $mode): string
    {
        return match ($mode) {
            Features::MODIFY => 'danger',
            Features::WRITE  => 'warning',
            Features::READ   => 'info',
            default          => 'secondary',
        };
    }

    /** How dates are shown on the admin screens: DD-MM-YYYY, in the user's time zone */
    /**
     * A date of the filter as yyyy-mm-dd. The screen shows and sends dd-mm-yyyy; yyyy-mm-dd is accepted too.
     */
    public static function filterDate(string $value): string
    {
        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $value, $m)) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } else {
            return '';
        }

        return checkdate($month, $day, $year) ? \sprintf('%04d-%02d-%02d', $year, $month, $day) : '';
    }

    /**
     * The days of a date filter are the days the screen shows (the administrator's time zone); the log is kept in UTC.
     *
     * @param  array<string, mixed>  $filters  With "from" and "to" as YYYY-MM-DD
     *
     * @return array<string, mixed>
     */
    public static function dayBounds(array $filters): array
    {
        $user = \Joomla\CMS\Factory::getApplication()->getIdentity();
        $zone = $user ? $user->getTimezone() : new \DateTimeZone('UTC');

        foreach (['from' => ' 00:00:00', 'to' => ' 23:59:59'] as $key => $time) {
            if (!empty($filters[$key]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filters[$key])) {
                $filters[$key] = (new \DateTimeImmutable($filters[$key] . $time, $zone))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s') . ' UTC';
            }
        }

        return $filters;
    }

    public const DATE_FORMAT = 'd-m-Y H:i:s';

    public static function date(?string $sql): string
    {
        if (!$sql || Clock::fromSql($sql) === 0) {
            return '';
        }

        return \Joomla\CMS\HTML\HTMLHelper::_('date', $sql, self::DATE_FORMAT);
    }

    /**
     * Where the backups are stored, for the admin screens.
     *
     * @return array{dir: string, inside: ?bool, root: string, preferred: string}
     */
    public static function backupLocation(): array
    {
        $root = rtrim(str_replace('\\', '/', (string) (realpath(JPATH_ROOT) ?: JPATH_ROOT)), '/');
        $info = ['dir' => '', 'inside' => null, 'root' => $root, 'preferred' => \dirname($root) . '/sitemanager'];

        try {
            $b                 = self::services()->backups();
            $info['preferred'] = $b->preferredDir();
            $info['dir']       = $b->dir();
            $info['inside']    = $b->isInsideWebRoot();
        } catch (\Throwable) {
        }

        return $info;
    }

    /**
     * The "Backup folder" line of the Dashboard and Backups screens.
     */
    public static function backupLocationHtml(): string
    {
        $i = self::backupLocation();
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

        $html = '<code>' . $e($i['dir'] !== '' ? $i['dir'] : '–') . '</code> ';

        if ($i['inside'] === true) {
            $html .= '<span class="badge bg-warning text-dark">' . Text::_('COM_SITEMANAGER_BACKUP_INSIDE') . '</span>';
        } elseif ($i['inside'] === false) {
            $html .= '<span class="badge bg-success">' . Text::_('COM_SITEMANAGER_BACKUP_OUTSIDE') . '</span>';
        }

        if ($i['dir'] !== '' && $i['dir'] !== $i['preferred']) {
            $html .= '<div class="alert alert-warning mt-2 mb-0">'
                . Text::sprintf('COM_SITEMANAGER_BACKUP_FALLBACK', '<code>' . $e($i['preferred']) . '</code>')
                . '</div>';
        }

        return $html;
    }

    // ------------------------------------------------------------------ shared page parts (one design on every screen)

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    private static function copyButton(string $id, bool $small = true): string
    {
        return '<button type="button" class="btn ' . ($small ? 'btn-sm ' : '') . 'btn-outline-secondary sm-copy" data-sm-copy="' . self::e($id) . '" data-sm-copied="'
            . self::e('<span class="icon-check" aria-hidden="true"></span> ' . Text::_('COM_SITEMANAGER_CONNECT_COPIED')) . '" data-sm-copied-text="' . self::e(Text::_('COM_SITEMANAGER_CONNECT_COPIED')) . '">'
            . '<span class="icon-copy" aria-hidden="true"></span> ' . Text::_('COM_SITEMANAGER_CONNECT_COPY') . '</button>';
    }

    /**
     * A one-line value with a Copy button (an address, a header, a token).
     */
    public static function copyField(string $id, string $value, string $label = ''): string
    {
        return ($label !== '' ? '<label class="form-label small fw-bold" for="' . self::e($id) . '">' . $label . '</label>' : '')
            . '<div class="input-group input-group-sm"><input type="text" class="form-control font-monospace" id="' . self::e($id) . '" value="' . self::e($value) . '" readonly>'
            . self::copyButton($id, false) . '</div>';
    }

    /**
     * A block of code or text with a Copy button in its corner (a command, a settings file).
     */
    public static function codeBlock(string $id, string $text): string
    {
        return '<div class="sm-code">' . self::copyButton($id) . '<pre class="sm-pre mb-0" id="' . self::e($id) . '">' . self::e($text) . '</pre></div>';
    }

    /**
     * The header of a card, as Joomla's own dashboard modules have it: an icon and a title, with optional extra HTML on
     * the right (a button, a count). Comes before the card's body, table or list.
     */
    public static function cardHeader(string $icon, string $title, string $right = '', string $class = ''): string
    {
        return '<div class="card-header flex-wrap align-items-center gap-2' . ($class !== '' ? ' ' . self::e($class) : '') . '"><h2><span class="icon-' . self::e($icon) . '" aria-hidden="true"></span> '
            . $title . '</h2>' . ($right !== '' ? '<div class="sm-card-actions">' . $right . '</div>' : '') . '</div>';
    }

    /**
     * One tile of Joomla's quick icons: an icon, a value and a name, all one link.
     */
    public static function quickIcon(string $icon, string $value, string $label, string $link, string $class = ''): string
    {
        return '<li class="quickicon quickicon-single"><a href="' . $link . '"><div class="quickicon-info"><div class="quickicon-icon"><span class="icon-' . self::e($icon) . '" aria-hidden="true"></span></div>'
            . '<div class="quickicon-amount' . ($class !== '' ? ' ' . self::e($class) : '') . '">' . self::e($value) . '</div></div>'
            . '<div class="quickicon-name d-flex align-items-end">' . $label . '</div></a></li>';
    }

    /**
     * What a list screen shows when it is empty, as Joomla's own lists do.
     */
    public static function noItems(string $text): string
    {
        return '<div class="alert alert-info"><span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden">' . Text::_('INFO') . '</span> ' . $text . '</div>';
    }

    /**
     * The sentence at the top of a screen that says what it is for.
     */
    public static function intro(string $text): string
    {
        return '<p class="sm-intro">' . $text . '</p>';
    }

    /**
     * A friendly "nothing here yet" in place of an empty list.
     */
    public static function emptyState(string $icon, string $text): string
    {
        return '<p class="sm-empty text-center text-muted fw-bold mb-0 py-2"><span class="icon-' . self::e($icon) . '" aria-hidden="true"></span> ' . $text . '</p>';
    }

    /**
     * A line of a checklist: a green tick or a red cross before the text.
     */
    public static function checkItem(bool $fine, string $label): string
    {
        return '<li class="' . ($fine ? '' : 'text-muted') . '"><span class="icon-' . ($fine ? 'check text-success' : 'times text-danger') . '" aria-hidden="true"></span> '
            . '<span class="visually-hidden">' . Text::_($fine ? 'COM_SITEMANAGER_CHECK_DONE' : 'COM_SITEMANAGER_CHECK_MISSING') . ': </span>' . $label . '</li>';
    }

    /**
     * Longer help that folds away: a summary line, opened on demand.
     */
    public static function help(string $summary, string $body, string $class = 'mt-3'): string
    {
        return '<details class="sm-help ' . self::e($class) . '"><summary>' . $summary . '</summary><div class="mt-2">' . $body . '</div></details>';
    }
}

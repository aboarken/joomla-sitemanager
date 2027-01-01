<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Permissions;
use Joomla\CMS\Helper\UserGroupsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Permissions per user group: save one group's permissions.
 */
class FeaturesController extends BaseController
{
    /** Most items a permission can be limited to */
    private const MAX_ITEMS = 5000;

    private function guard(): void
    {
        if (!Session::checkToken()) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        if (!$this->app->getIdentity()->authorise('core.admin', 'com_sitemanager')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    public function save(): void
    {
        $this->guard();
        $group  = $this->input->post->getInt('group', 0);
        $back   = Route::_('index.php?option=com_sitemanager&view=features&group=' . $group, false);
        $groups = array_map(static fn ($g) => (int) $g->id, UserGroupsHelper::getInstance()->getAll());

        if (!\in_array($group, $groups, true)) {
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features', false));

            return;
        }

        $posted  = (array) $this->input->post->get('permissions', [], 'array');
        $new     = [];
        $current = AdminSupport::services()->permissions()->forGroup($group);
        $catalog = AdminSupport::services()->catalog()->byFeature();

        foreach (Features::keys() as $key) {
            $p    = isset($posted[$key]) && \is_array($posted[$key]) ? $posted[$key] : [];
            $mode = Features::clampMode($key, (int) ($p['mode'] ?? Features::OFF));

            $scope = null;

            if (Permissions::isScoped($key) && ($p['limit'] ?? 'all') === 'some') {
                $scope = \array_slice(array_values(array_filter(array_map(
                    static fn ($i) => \is_scalar($i) ? mb_substr(trim((string) $i, " \f\n\r\t\v\0"), 0, 255) : '',
                    (array) ($p['items'] ?? [])
                ), static fn ($i) => $i !== '')), 0, self::MAX_ITEMS);
            }

            $new[$key] = ['mode' => $mode, 'scope' => $scope, 'approval' => Features::clampApproval($key, (string) ($p['approval'] ?? ''))];

            // Only some of the permission's actions
            $new[$key]['actions'] = null;

            if (Permissions::kind($key) !== 'actions' && ($p['acts'] ?? 'all') === 'some') {
                // Only actions the chosen position allows: a delete action is not kept with Write, nor a change with Read
                $names                = array_map(static fn ($def): string => $def->name, array_filter($catalog[$key] ?? [], static fn ($def): bool => $def->baseLevel() <= $mode));
                $new[$key]['actions'] = array_values(array_intersect($names, array_filter((array) ($p['actions'] ?? []), 'is_string')));
            }

            // The time limit: kept as it is, none, or a new one counted from now
            $expire = (string) ($p['expire'] ?? 'keep');

            // The permission turned itself off after the page was opened: "keep" keeps it off, it is not turned on
            // again without a time limit by a form that still shows it as on
            if ($expire === 'keep' && !empty($current[$key]['expired']) && (int) ($p['seen_until'] ?? 0) === (int) $current[$key]['expired']) {
                $mode              = Features::OFF;
                $new[$key]['mode'] = Features::OFF;
            }

            $new[$key]['until'] = (int) $current[$key]['until'];

            if ($expire !== 'keep' && \in_array((int) $expire, DashboardController::DURATIONS, true)) {
                $new[$key]['until'] = (int) $expire > 0 ? Clock::now() + (int) $expire : 0;
            }

            if ($mode === Features::OFF) {
                $new[$key]['until'] = 0;
            }
        }

        $ownOnly = $this->input->post->getInt('own_only_shown', 0) === 1 ? $this->input->post->getInt('own_only', 0) === 1 : null;
        $this->apply($group, $new, (string) $this->input->post->get('password', '', 'raw'), $ownOnly);
        $this->setRedirect($back);
    }

    /**
     * Turn every permission of one group off, at once. What was typed in the form and not saved is not used.
     */
    /**
     * The switch of one user group: on (for a time, like the master switch) or off.
     */
    public function groupOn(): void
    {
        $this->switchGroup(true);
    }

    public function groupOff(): void
    {
        $this->switchGroup(false);
    }

    private function switchGroup(bool $on): void
    {
        $this->guard();
        $group = $this->input->post->getInt('group', 0);
        $all   = UserGroupsHelper::getInstance()->getAll();

        if (!isset($all[$group])) {
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features', false));

            return;
        }

        $duration = $this->input->post->getInt('duration', 0);

        if (!\in_array($duration, DashboardController::DURATIONS, true)) {
            $duration = 3600;
        }

        $title = (string) $all[$group]->title;
        $perms = AdminSupport::services()->permissions();

        // Turning on a group that holds a permission only a Super User may give is for Super Users too
        $guarded = array_keys(array_filter($perms->forGroup($group), static fn (array $p, string $key): bool => $p['mode'] > Features::OFF && Features::needsPassword($key), ARRAY_FILTER_USE_BOTH));

        if ($on && $guarded && !AdminSupport::isSuperUser()) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_SUPER_USER_REQUIRED'), 'error');
            AdminSupport::log('group_on', 'group=' . $title . ' ' . implode(',', $guarded), 'refused', 'system', 'super_user');
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features&group=' . $group, false));

            return;
        }

        $perms->switchGroup($group, $on, $duration);

        if ($on) {
            $label = Text::_('COM_SITEMANAGER_DURATION_' . $duration);
            AdminSupport::services()->alerts()->send('COM_SITEMANAGER_ALERT_GROUP_ON_SUBJECT', 'COM_SITEMANAGER_ALERT_GROUP_ON_BODY', $title, (string) $this->app->getIdentity()->username, $label);
            AdminSupport::log('group_on', 'group=' . $title . ' duration=' . $label);
            $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_GROUP_ON', htmlspecialchars($title, ENT_QUOTES, 'UTF-8'), $label));
        } else {
            AdminSupport::log('group_off', 'group=' . $title);
            $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_GROUP_OFF', htmlspecialchars($title, ENT_QUOTES, 'UTF-8')));
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features&group=' . $group, false));
    }

    /**
     * One click on a finding from the activity log: lower a permission that was not used (Off) or was only read (Read).
     * It only ever lowers.
     */
    public function tighten(): void
    {
        $this->guard();
        $group = $this->input->post->getInt('group', 0);
        [$key, $mode] = array_pad(explode(':', (string) $this->input->post->getString('tighten', ''), 2), 2, '');
        $all   = UserGroupsHelper::getInstance()->getAll();
        $perms = AdminSupport::services()->permissions();

        if (isset($all[$group]) && Features::exists($key) && \in_array((int) $mode, [Features::OFF, Features::READ], true)) {
            $current = $perms->forGroup($group);

            if ((int) $mode < $current[$key]['mode']) {
                $was                   = $current[$key]['mode'];
                $current[$key]['mode'] = (int) $mode;
                $perms->saveGroup($group, $current);
                AdminSupport::log('permissions_save', 'group=' . $group . ' ' . $key . ':' . Features::modeName($was) . '>' . Features::modeName((int) $mode) . ' (not used)');
                $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_TIGHTENED', Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($key)), Text::_('COM_SITEMANAGER_MODE_' . strtoupper(Features::modeName((int) $mode)))));
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features&group=' . $group, false));
    }

    public function allOff(): void
    {
        $this->guard();
        $group = $this->input->post->getInt('group', 0);
        $path  = [];
        $all   = UserGroupsHelper::getInstance()->getAll();

        if (!isset($all[$group])) {
            $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features', false));

            return;
        }

        $perms = AdminSupport::services()->permissions();
        $new   = array_map(static fn (array $p): array => ['mode' => Features::OFF, 'scope' => $p['scope'], 'approval' => $p['approval']], $perms->forGroup($group));

        if ($this->apply($group, $new, '')) {
            // Users also get what the groups above theirs have: say so, or "off" would promise too much
            for ($g = (int) $all[$group]->parent_id; $g > 0 && isset($all[$g]) && !isset($path[$g]); $g = (int) $all[$g]->parent_id) {
                $path[$g] = array_filter($perms->forGroup($g), static fn (array $p): bool => $p['mode'] > Features::OFF) ? (string) $all[$g]->title : '';
            }

            if ($path = array_filter($path)) {
                $this->app->enqueueMessage(Text::sprintf('COM_SITEMANAGER_MSG_ALL_OFF_INHERITED', htmlspecialchars(implode(', ', $path), ENT_QUOTES, 'UTF-8')), 'warning');
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_sitemanager&view=features&group=' . $group, false));
    }

    /**
     * @param  array<string, array{mode: int, scope: ?list<string>, approval: string}>  $new
     */
    private function apply(int $group, array $new, string $password, ?bool $ownOnly = null): bool
    {
        $services = AdminSupport::services();
        $perms    = $services->permissions();
        $current  = $perms->forGroup($group);
        $raised   = [];
        $diff     = [];

        foreach ($new as $key => $n) {
            $old = $current[$key];
            $n  += ['actions' => $old['actions'], 'until' => $n['mode'] > Features::OFF ? $old['until'] : 0];
            $new[$key] = $n;

            if ($n['mode'] !== $old['mode']) {
                $diff[] = $key . ':' . Features::modeName($old['mode']) . '>' . Features::modeName($n['mode']);
            }

            $scopeChanged = $n['mode'] > Features::OFF && $n['scope'] !== $old['scope'];

            if ($scopeChanged) {
                $diff[] = $key . ':' . ($n['scope'] === null ? 'all' : \count($n['scope']) . '_items');
            }

            // Turning on a Critical permission, raising it, or letting it reach more items needs the password
            $wider = $old['mode'] > Features::OFF && $old['scope'] !== null
                && ($n['scope'] === null || array_diff($n['scope'], $old['scope']));

            if (Features::needsPassword($key) && ($n['mode'] > $old['mode'] || ($n['mode'] > Features::OFF && $wider))) {
                $raised[] = $key;
            }

            // Every item of a High or Critical permission is never given by accident: "All" needs the password
            if (
                $n['mode'] > Features::OFF && $n['scope'] === null && Permissions::isScoped($key)
                && \in_array(Features::risk($key), [Features::RISK_HIGH, Features::RISK_CRITICAL], true)
                && !($old['mode'] > Features::OFF && $old['scope'] === null)
            ) {
                $raised[] = $key;
            }

            // Allowed actions, and the time limit
            if ($n['mode'] > Features::OFF && $n['actions'] !== $old['actions']) {
                $diff[] = $key . ':' . ($n['actions'] === null ? 'all_actions' : \count($n['actions']) . '_actions');

                if (Features::needsPassword($key) && $old['mode'] > Features::OFF && $old['actions'] !== null && ($n['actions'] === null || array_diff($n['actions'], $old['actions']))) {
                    $raised[] = $key;
                }
            }

            if ($n['mode'] > Features::OFF && $n['until'] !== $old['until']) {
                $diff[] = $key . ':' . ($n['until'] > 0 ? 'until_' . gmdate('Y-m-d\\TH:i\\Z', $n['until']) : 'no_time_limit');

                // A Critical permission that stays on longer than was decided
                if (Features::needsPassword($key) && $old['mode'] > Features::OFF && $old['until'] > 0 && ($n['until'] === 0 || $n['until'] > $old['until'])) {
                    $raised[] = $key;
                }
            }

            $oldApproval = $old['approval'] ?? Features::APPROVAL_DEFAULT;

            if ($n['mode'] > Features::OFF && $n['approval'] !== $oldApproval) {
                $diff[] = $key . ':approval_' . $n['approval'];
            }

            // Asking for approval less often on a permission that needs the password is a raise too
            if (
                Features::needsPassword($key) && $n['mode'] >= Features::WRITE && $old['mode'] >= Features::WRITE
                && Features::approvalRank($n['approval']) < Features::approvalRank((string) $oldApproval)
            ) {
                $raised[] = $key;
            }

            // Letting changes through without any approval also needs the password
            if (
                $n['mode'] >= Features::WRITE && $n['approval'] === Features::APPROVAL_NONE
                && ($oldApproval !== Features::APPROVAL_NONE || $old['mode'] < Features::WRITE)
            ) {
                $raised[] = $key;
            }
        }

        $target = 'group=' . $group;

        // The group's permissions reach the groups under it again
        if ($ownOnly !== null && $ownOnly !== $perms->isOwnOnly($group)) {
            $diff[] = 'groups_under_it:' . ($ownOnly ? 'no' : 'yes');

            if (!$ownOnly) {
                $raised = array_merge($raised, array_keys(array_filter($new, static fn (array $n, string $key): bool => $n['mode'] > Features::OFF && Features::needsPassword($key), ARRAY_FILTER_USE_BOTH)));
            }
        }

        $raised = array_values(array_unique($raised));

        if ($raised) {
            // Site-wide rights are needed, not only the right to configure this component
            if (!AdminSupport::isSuperUser()) {
                $this->setMessage(Text::_('COM_SITEMANAGER_MSG_SUPER_USER_REQUIRED'), 'error');
                AdminSupport::log('permissions_save', $target . ' ' . implode(',', $raised), 'refused', 'system', 'super_user');

                return false;
            }

            if (AdminSupport::passwordLocked()) {
                $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_PASSWORD_LOCKED', (int) (AdminSupport::PASSWORD_LOCK / 60)), 'error');

                return false;
            }

            if (!AdminSupport::verifyPassword($password)) {
                $this->setMessage(Text::_('COM_SITEMANAGER_MSG_PASSWORD_REQUIRED'), 'error');
                AdminSupport::log('permissions_save', $target . ' ' . implode(',', $raised), 'refused', 'system', 'password');

                return false;
            }
        }

        if (!$diff) {
            $this->setMessage(Text::_('COM_SITEMANAGER_MSG_NO_CHANGES'));

            return true;
        }

        $perms->saveGroup($group, $new);

        if ($ownOnly !== null) {
            $perms->setOwnOnly($group, $ownOnly);
        }

        AdminSupport::log('permissions_save', mb_substr($target . ' ' . implode(', ', $diff), 0, 1000));

        if ($raised) {
            $labels = array_map(static fn ($k) => Text::_('COM_SITEMANAGER_FEATURE_' . strtoupper($k)), $raised);
            $services->alerts()->send('COM_SITEMANAGER_ALERT_CRITICAL_SUBJECT', 'COM_SITEMANAGER_ALERT_CRITICAL_BODY', implode(', ', $labels), $this->app->getIdentity()->username);
        }

        $title = '';

        foreach (UserGroupsHelper::getInstance()->getAll() as $g) {
            if ((int) $g->id === $group) {
                $title = (string) $g->title;
            }
        }

        $this->setMessage(Text::sprintf('COM_SITEMANAGER_MSG_FEATURES_SAVED', htmlspecialchars($title, ENT_QUOTES, 'UTF-8')));

        return true;
    }
}

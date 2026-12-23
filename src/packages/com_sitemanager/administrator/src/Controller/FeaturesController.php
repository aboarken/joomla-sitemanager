<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Admin\AdminSupport;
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

        $posted = (array) $this->input->post->get('permissions', [], 'array');
        $new    = [];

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
        }

        $this->apply($group, $new, (string) $this->input->post->get('password', '', 'raw'));
        $this->setRedirect($back);
    }

    /**
     * @param  array<string, array{mode: int, scope: ?list<string>, approval: string}>  $new
     */
    private function apply(int $group, array $new, string $password): bool
    {
        $services = AdminSupport::services();
        $perms    = $services->permissions();
        $current  = $perms->forGroup($group);
        $raised   = [];
        $diff     = [];

        foreach ($new as $key => $n) {
            $old = $current[$key];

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

            $oldApproval = $old['approval'] ?? Features::APPROVAL_DEFAULT;

            if ($n['mode'] > Features::OFF && $n['approval'] !== $oldApproval) {
                $diff[] = $key . ':approval_' . $n['approval'];
            }

            // Letting changes through without any approval also needs the password
            if ($n['mode'] >= Features::WRITE && $n['approval'] === Features::APPROVAL_NONE
                && ($oldApproval !== Features::APPROVAL_NONE || $old['mode'] < Features::WRITE)) {
                $raised[] = $key;
            }
        }

        $target = 'group=' . $group;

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

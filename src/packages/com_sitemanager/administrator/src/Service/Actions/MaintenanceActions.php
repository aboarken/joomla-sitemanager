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
use Aboarken\Component\Sitemanager\Administrator\Service\Clock;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Aboarken\Component\Sitemanager\Administrator\Service\StateStore;

/**
 * Feature 16 - Maintenance mode (site offline / online).
 *
 * Uses Joomla's own Global Configuration model (the "Site Offline" setting), so administrators can always still sign
 * in. With "minutes", the system plugin brings the site back online by itself at the chosen time.
 */
final class MaintenanceActions extends AbstractActions
{
    /** Longest automatic offline period: 7 days */
    private const MAX_MINUTES = 10080;

    public function actions(): array
    {
        return [
            $this->action(
                'maintenance_status',
                'maintenance',
                false,
                'GET',
                'maintenance',
                'Tell whether the site is offline (maintenance mode), the offline message, and when it goes back online by itself.',
                [],
                [],
                fn (array $p, Context $c) => $this->status()
            ),
            $this->action(
                'maintenance_offline',
                'maintenance',
                true,
                'POST',
                'maintenance/offline',
                'Take the site offline (maintenance mode). Administrators can still sign in. Optional: a message for visitors, and minutes after which the site goes back online by itself.',
                [
                    'message' => S::str('Message shown to visitors (optional; the current message is kept when empty)'),
                    'minutes' => S::int('Bring the site back online by itself after this many minutes (1-10080, optional)', ['minimum' => 1, 'maximum' => self::MAX_MINUTES]),
                ],
                [],
                fn (array $p, Context $c) => $this->offline($p, $c),
                ['target' => 'site']
            ),
            $this->action(
                'maintenance_online',
                'maintenance',
                true,
                'POST',
                'maintenance/online',
                'Bring the site back online (end maintenance mode).',
                [],
                [],
                fn (array $p, Context $c) => $this->online($c),
                ['target' => 'site']
            ),
        ];
    }

    // ------------------------------------------------------------------ actions

    /**
     * @return array<string, mixed>
     */
    private function status(): array
    {
        $data  = ConfigActions::configModel()->getData();
        $state = $this->services->state();
        $until = $state->getInt(StateStore::OFFLINE_UNTIL);
        $bySm  = $state->getInt(StateStore::OFFLINE_BY_SM) === 1;

        return [
            'offline'                 => (bool) ($data['offline'] ?? false),
            'message'                 => (string) ($data['offline_message'] ?? ''),
            'display_offline_message' => (int) ($data['display_offline_message'] ?? 1),
            'set_by_sitemanager'      => $bySm && !empty($data['offline']),
            'back_online_at'          => $until > 0 && !empty($data['offline']) ? gmdate('c', $until) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function offline(array $p, Context $ctx): array
    {
        $before  = $this->status();
        $message = trim((string) ($p['message'] ?? ''), " \f\n\r\t\v\0");
        $minutes = isset($p['minutes']) && $p['minutes'] !== '' ? (int) $p['minutes'] : 0;

        if ($minutes < 0 || $minutes > self::MAX_MINUTES) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_PARAM_RANGE', 'minutes', 1, self::MAX_MINUTES);
        }

        $changes = ['offline' => 1];

        if ($message !== '') {
            $changes['offline_message'] = $message;
            $changes['display_offline_message'] = 1;
        }

        $until = $minutes > 0 ? Clock::now() + $minutes * 60 : 0;
        $plan  = [
            'offline'        => true,
            'message'        => $message !== '' ? $message : $before['message'],
            'back_online_at' => $until ? gmdate('c', $until) : null,
        ];

        if ($ctx->dryRun) {
            return ['before' => $before, 'would_set' => $plan];
        }

        $this->backupState($ctx, $before);

        if (!$before['offline'] || $message !== '') {
            ConfigActions::saveChanges($changes);
        }

        $state = $this->services->state();
        $state->set(StateStore::OFFLINE_BY_SM, 1);
        $state->set(StateStore::OFFLINE_UNTIL, $until);

        return ['before' => $before, 'now' => $plan];
    }

    /**
     * @return array<string, mixed>
     */
    private function online(Context $ctx): array
    {
        $before = $this->status();

        if ($ctx->dryRun) {
            return ['before' => $before, 'would_set' => ['offline' => false]];
        }

        $this->backupState($ctx, $before);

        if ($before['offline']) {
            ConfigActions::saveChanges(['offline' => 0]);
        }

        self::clearState($this->services);

        return ['before' => $before, 'now' => ['offline' => false]];
    }

    /**
     * Undo: put the previous state back with the matching action.
     *
     * @param  array<string, mixed>  $before
     */
    private function backupState(Context $ctx, array $before): void
    {
        if ($before['offline']) {
            $params = ['message' => $before['message']];

            if ($before['back_online_at']) {
                $params['minutes'] = max(1, (int) ceil((strtotime((string) $before['back_online_at']) - Clock::now()) / 60));
            }

            $this->services->backups()->backupAction($ctx, 'site', 'maintenance_offline', $params);
        } else {
            $this->services->backups()->backupAction($ctx, 'site', 'maintenance_online', []);
        }
    }

    // ------------------------------------------------------------------ called by the system plugin

    /**
     * The time chosen with "minutes" has passed: bring the site back online. Called by the system plugin when
     * StateStore::OFFLINE_UNTIL is in the past and the site was taken offline by Site Manager.
     */
    public static function scheduledOnline(Services $services): void
    {
        $state = $services->state();

        try {
            $data = ConfigActions::configModel()->getData();

            if (!empty($data['offline'])) {
                // The stored configuration is saved as it is, with only "offline" changed: no form needed here.
                ConfigActions::saveChanges(['offline' => 0], false);
            }

            self::clearState($services);
            $services->log()->write([
                'feature'   => 'maintenance',
                'action'    => 'maintenance_online_scheduled',
                'target'    => 'site',
                'result'    => 'ok',
                'status'    => 200,
                'transport' => 'system',
            ]);
        } catch (\Throwable $e) {
            // Try again in 5 minutes rather than on every request
            $state->set(StateStore::OFFLINE_UNTIL, Clock::now() + 300);
            $services->log()->write([
                'feature'   => 'maintenance',
                'action'    => 'maintenance_online_scheduled',
                'target'    => 'site',
                'result'    => 'error',
                'status'    => 500,
                'error'     => mb_substr(Lang::t('COM_SITEMANAGER_ERR_MAINTENANCE_SCHEDULED') . ' ' . $e->getMessage(), 0, 500),
                'transport' => 'system',
            ]);
        }
    }

    private static function clearState(Services $services): void
    {
        $state = $services->state();
        $state->set(StateStore::OFFLINE_UNTIL, 0);
        $state->set(StateStore::OFFLINE_BY_SM, 0);
    }
}

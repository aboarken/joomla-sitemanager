<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

/**
 * Least privilege from the activity log: permissions of a user group that were not used, or were only read, for
 * thirty days. Nothing is changed here; the Permissions screen offers each finding with one click.
 */
final class PermissionUsage
{
    public const DAYS = 30;

    /** State key: the time from which use is counted on this site (set the first time this runs) */
    public const STATE_BASELINE = 'usage_baseline';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Catalog $catalog,
        private readonly StateStore $state,
        private readonly int $logDays
    ) {
    }

    /**
     * @param  array<string, array<string, mixed>>  $permissions  The group's permissions (Permissions::forGroup)
     * @param  list<int>                            $groups       The group, and the groups under it that get its permissions
     *
     * @return array<string, array{lower: int, used: ?string}>  permission => the position to lower it to, and its last use
     */
    public function suggestions(array $permissions, array $groups, int $groupSince = 0): array
    {
        $now    = Clock::now();
        $window = self::DAYS * 86400;
        $base   = (int) $this->state->get(self::STATE_BASELINE, '0');

        if ($base < 1) {
            $base = $now;
            $this->state->set(self::STATE_BASELINE, (string) $now);
        }

        // The log does not reach far enough back to say anything
        if ($this->logDays < self::DAYS || !$groups) {
            return [];
        }

        // Counted from the latest of: this update, the permission being turned on or raised, the group being turned on
        $base = max($base, $groupSince);
        $old  = array_filter($permissions, static fn (array $p): bool => $p['mode'] > Features::OFF && $now - max((int) ($p['since'] ?? 0), $base) >= $window);

        if (!$old) {
            return [];
        }

        $db   = $this->db;
        $rows = $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('l.feature'), $db->quoteName('l.action'), 'MAX(' . $db->quoteName('l.created') . ') AS ' . $db->quoteName('last')])
                ->from($db->quoteName('#__sitemanager_log', 'l'))
                ->where($db->quoteName('l.user_id') . ' IN (SELECT ' . $db->quoteName('user_id') . ' FROM ' . $db->quoteName('#__user_usergroup_map')
                    . ' WHERE ' . $db->quoteName('group_id') . ' IN (' . implode(',', array_map('intval', $groups)) . '))')
                // A dry run is use too: the assistant works with the permission
                ->where($db->quoteName('l.result') . ' IN (' . $db->quote('ok') . ', ' . $db->quote('dry_run') . ')')
                ->where($db->quoteName('l.transport') . ' IN (' . $db->quote('rest') . ', ' . $db->quote('mcp') . ')')
                ->where($db->quoteName('l.created') . ' >= ' . $db->quote(gmdate('Y-m-d H:i:s', $now - $window)))
                ->group([$db->quoteName('l.feature'), $db->quoteName('l.action')])
        )->loadAssocList();

        $used = [];

        foreach ($rows as $r) {
            $def     = $this->catalog->get((string) $r['action']);
            $feature = (string) $r['feature'];
            $used[$feature] ??= ['write' => false, 'last' => ''];
            // An action that is gone from the catalogue counts as a change: nothing is lowered on a guess
            $used[$feature]['write'] = $used[$feature]['write'] || $def === null || $def->write;
            $used[$feature]['last']  = max($used[$feature]['last'], (string) $r['last']);
        }

        $out = [];

        foreach ($old as $key => $p) {
            if (!isset($used[$key])) {
                $out[$key] = ['lower' => Features::OFF, 'used' => null];
            } elseif ($p['mode'] > Features::READ && !$used[$key]['write']) {
                $out[$key] = ['lower' => Features::READ, 'used' => $used[$key]['last']];
            }
        }

        return $out;
    }
}

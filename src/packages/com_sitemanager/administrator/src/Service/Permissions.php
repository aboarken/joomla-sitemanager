<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

/**
 * Permissions per Joomla user group.
 *
 * Every user group has its own position (Off / Read / Write / Modify) for every permission. Some permissions can
 * also be limited to chosen items (folders, templates, extensions, database tables): a group then reaches only those.
 * A user who is in several groups gets, for every permission and item, the highest position any of their groups gives.
 *
 * Stored in the state table as {"<group id>": {"<permission>": {"mode": 0|1|2, "scope": null|list<string>}}}.
 * A scope of null means every item. A group or permission that is missing is Off.
 */
class Permissions
{
    public const STATE_KEY = 'permissions';

    /**
     * Before 0.9.0 the highest position (2, "Read and write") also allowed deleting. Since 0.9.0 that is Modify (3)
     * and 2 means Write. The positions stored before are raised once; this key records that it was done.
     */
    public const STATE_LEVELS = 'permission_levels';

    public const LEVELS_VERSION = '0.9.0';

    /**
     * Every permission can be limited to chosen items; this is the kind of item. A permission whose kind is
     * "actions" is limited to chosen tools (checked by the gateway for every request); the others are checked by
     * their actions.
     *
     * @var array<string, string>
     */
    public const SCOPED = [
        'siteinfo'    => 'sections',
        'health'      => 'actions',
        'cache'       => 'caches',
        'files'       => 'folders',
        'templates'   => 'templates',
        'content'     => 'content',
        'menus'       => 'menus',
        'modules'     => 'positions',
        'pages'       => 'builders',
        'extensions'  => 'extensions',
        'overrides'   => 'languages',
        'redirects'   => 'actions',
        'tasks'       => 'tasks',
        'users'       => 'groups',
        'config'      => 'settings',
        'maintenance' => 'actions',
        'updates'     => 'extensions',
        'installer'   => 'actions',
        'coreupdate'  => 'actions',
        'php'         => 'paths',
        'wholesite'   => 'paths',
        'database'    => 'tables',
        'console'     => 'commands',
    ];

    public static function kind(string $permission): string
    {
        return self::SCOPED[$permission] ?? '';
    }

    /** @var array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>|null */
    private ?array $cache = null;

    /**
     * @param  list<int>  $legacyGroups  The "allowed user groups" of versions before 0.2.0, used once to convert
     */
    public function __construct(
        private readonly StateStore $state,
        private readonly array $legacyGroups = Features::DEFAULT_GROUPS,
        private readonly ?\Closure $actionLevels = null
    ) {
    }

    public static function isScoped(string $permission): bool
    {
        return isset(self::SCOPED[$permission]);
    }

    // ------------------------------------------------------------------ reading

    /**
     * Every group's permissions (only groups that have something stored).
     *
     * @return array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $raw     = $this->state->get(self::STATE_KEY);
        $upgrade = $this->state->get(self::STATE_LEVELS) !== self::LEVELS_VERSION;

        if ($raw === null) {
            $out = $upgrade ? self::raiseReadWrite($this->convertLegacy()) : $this->convertLegacy();
            $this->state->set(self::STATE_KEY, (string) json_encode($out));
            $this->state->set(self::STATE_LEVELS, self::LEVELS_VERSION);

            return $this->cache = $out;
        }

        $stored = json_decode($raw, true);
        $out    = self::normalise(\is_array($stored) ? $stored : []);

        if ($upgrade) {
            $out = self::raiseReadWrite($out);
            $this->state->set(self::STATE_KEY, (string) json_encode($out));
            $this->state->set(self::STATE_LEVELS, self::LEVELS_VERSION);
        }

        return $this->cache = $out;
    }

    // ------------------------------------------------------------------ the switch of each user group

    /** State key: user group id => 0 (off), -1 (on), or the time until which it is on */
    public const STATE_SWITCH = 'group_switch';

    /** State key: user group id => the time it was last turned on */
    public const STATE_GROUP_SINCE = 'group_since';

    public function groupSince(int $groupId): int
    {
        $since = json_decode((string) $this->state->get(self::STATE_GROUP_SINCE, ''), true);

        return (int) (\is_array($since) ? ($since[$groupId] ?? 0) : 0);
    }

    /** State key: set once the groups that had permissions before groups were off by default have been kept on */
    public const STATE_SWITCH_DEFAULT = 'group_switch_default';

    /** @var array<int, int>|null */
    private ?array $switches = null;

    private bool $ignoreSwitches = false;

    /**
     * Each user group has a switch of its own, under the master switch: a group that is off gives its members nothing,
     * whatever its permissions say. A group is off until an administrator turns it on. On a site that was set up
     * before that rule (1.8.0 and older), the groups that had a permission stay on, once, so nothing stops working.
     *
     * @return array<int, int>  group id => 0 (off), -1 (on), or the time until which it is on
     */
    public function switches(): array
    {
        if ($this->switches === null) {
            $stored         = json_decode((string) $this->state->get(self::STATE_SWITCH, ''), true);
            $this->switches = [];

            foreach (\is_array($stored) ? $stored : [] as $group => $until) {
                if ((int) $group > 0) {
                    $this->switches[(int) $group] = (int) $until;
                }
            }

            if ($this->state->get(self::STATE_SWITCH_DEFAULT) === null) {
                foreach ($this->all() as $group => $permissions) {
                    if (!isset($this->switches[(int) $group]) && array_filter($permissions, static fn (array $p): bool => $p['mode'] > Features::OFF)) {
                        $this->switches[(int) $group] = -1;
                    }
                }

                ksort($this->switches);
                $this->state->set(self::STATE_SWITCH, (string) json_encode($this->switches));
                $this->state->set(self::STATE_SWITCH_DEFAULT, 'off');
            }
        }

        return $this->switches;
    }

    public function isGroupOn(int $groupId): bool
    {
        $until = $this->switches()[$groupId] ?? 0;

        return $until === -1 || $until > Clock::now();
    }

    /** The time until which a group is on, or 0 when it is off or on without an end */
    public function groupUntil(int $groupId): int
    {
        $until = $this->switches()[$groupId] ?? 0;

        return $until > Clock::now() ? $until : 0;
    }

    /**
     * @param  int  $seconds  How long the group stays on (0: until it is switched off)
     */
    public function switchGroup(int $groupId, bool $on, int $seconds = 0): void
    {
        if ($groupId < 1) {
            return;
        }

        $all = $this->switches();

        // When the group was turned on: use of its permissions is counted from then
        if ($on && !$this->isGroupOn($groupId)) {
            $since           = json_decode((string) $this->state->get(self::STATE_GROUP_SINCE, ''), true);
            $since           = \is_array($since) ? $since : [];
            $since[$groupId] = Clock::now();
            $this->state->set(self::STATE_GROUP_SINCE, (string) json_encode($since));
        }

        $all[$groupId] = !$on ? 0 : ($seconds > 0 ? Clock::now() + $seconds : -1);
        ksort($all);
        $this->state->set(self::STATE_SWITCH, (string) json_encode($all));
        $this->switches = $all;
    }

    /**
     * The permissions that count now: those of the groups that are switched on.
     *
     * @return array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>
     */
    private function active(): array
    {
        $all = $this->all();

        if ($this->ignoreSwitches) {
            return $all;
        }

        $now     = Clock::now();
        $ownOnly = $this->direct === null ? [] : $this->ownOnly();

        foreach ($all as $group => $permissions) {
            // The group is switched off, or it keeps its permissions to its own members and this user is in a group under it
            if (!$this->isGroupOn((int) $group) || (isset($ownOnly[(int) $group]) && !\in_array((int) $group, $this->direct, true))) {
                unset($all[$group]);

                continue;
            }

            foreach ($permissions as $key => $p) {
                $actions = $p['actions'] ?? null;

                // Its time limit is over, or the running action is not among the actions the group allows
                if (
                    (($p['until'] ?? 0) > 0 && $p['until'] <= $now)
                    || ($actions !== null && !$this->wholePermission && ($actions === [] || ($key === $this->feature && !\in_array($this->action, $actions, true))))
                ) {
                    unset($all[$group][$key]);

                    continue;
                }

                // Asked from a tool of another permission (a file tool that writes a PHP file, Undo, a console command):
                // a permission limited to some actions reaches no further than the highest of those actions. Only
                // read actions ticked: it counts as Read.
                if ($actions !== null && $key !== $this->feature && !$this->wholePermission) {
                    $all[$group][$key]['mode'] = min($p['mode'], $this->highestLevel($actions));
                }
            }
        }

        return $all;
    }

    /** Set while a permission is asked about as a whole, whatever its list of actions */
    private bool $wholePermission = false;

    /** @var array<string, int>|null  tool name => the position it needs at least */
    private ?array $levels = null;

    /**
     * The highest position among these actions (Read when the catalogue of actions is not known).
     *
     * @param  list<string>  $actions
     */
    private function highestLevel(array $actions): int
    {
        $this->levels ??= $this->actionLevels !== null ? (array) ($this->actionLevels)() : [];
        $highest        = Features::READ;

        foreach ($actions as $action) {
            $highest = max($highest, (int) ($this->levels[$action] ?? Features::READ));
        }

        return $highest;
    }

    // ------------------------------------------------------------------ the running request

    /** @var list<int>|null  The groups the user is in directly (null: not known, every group counts) */
    private ?array $direct = null;

    /** The permission and the action of the running request ('' outside a request) */
    private string $feature = '';

    private string $action = '';

    /**
     * Answer questions for one request: the user's own groups (for groups that keep their permissions to their own
     * members) and the running action (for permissions limited to chosen actions). Give the result to leave().
     *
     * @param  list<int>|null  $direct
     *
     * @return array{0: ?array, 1: string, 2: string}
     */
    public function enter(?array $direct, string $feature = '', string $action = ''): array
    {
        $before        = [$this->direct, $this->feature, $this->action];
        $this->direct  = $direct === null ? null : array_values(array_map('intval', $direct));
        $this->feature = $feature;
        $this->action  = $action;

        return $before;
    }

    /** @param  array{0: ?array, 1: string, 2: string}  $before */
    public function leave(array $before): void
    {
        [$this->direct, $this->feature, $this->action] = $before;
    }

    /**
     * Ask as a user who is directly in these groups.
     *
     * @param  list<int>|null  $direct
     */
    public function asMemberOf(?array $direct, \Closure $ask): mixed
    {
        $before = $this->enter($direct, $this->feature, $this->action);

        try {
            return $ask();
        } finally {
            $this->leave($before);
        }
    }

    /** Ask about a permission as a whole, whatever action is running */
    public function anyAction(\Closure $ask): mixed
    {
        $before                = $this->enter($this->direct);
        $whole                 = $this->wholePermission;
        $this->wholePermission = true;

        try {
            return $ask();
        } finally {
            $this->leave($before);
            $this->wholePermission = $whole;
        }
    }

    /**
     * Whether these groups allow one action of a permission at this position.
     *
     * @param  list<int>  $groups
     */
    public function allowsAction(array $groups, string $feature, string $action, int $mode): bool
    {
        $before = $this->enter($this->direct, $feature, $action);

        try {
            return $this->mode($groups, $feature) >= $mode;
        } finally {
            $this->leave($before);
        }
    }

    // ------------------------------------------------------------------ groups that keep their permissions to themselves

    /** State key: the ids of the groups whose permissions do not pass to the groups under them */
    public const STATE_OWN_ONLY = 'group_own_only';

    /** @var array<int, true>|null */
    private ?array $ownOnly = null;

    /** @return array<int, true> */
    public function ownOnly(): array
    {
        if ($this->ownOnly === null) {
            $raw           = (string) $this->state->get(self::STATE_OWN_ONLY, '');
            $stored        = json_decode($raw, true);
            $this->ownOnly = [];

            // A value that cannot be read: every group keeps its permissions to its own members, not none
            if ($raw !== '' && !\is_array($stored)) {
                $stored = array_keys($this->all());
            }

            foreach (\is_array($stored) ? $stored : [] as $group) {
                if ((int) $group > 0) {
                    $this->ownOnly[(int) $group] = true;
                }
            }
        }

        return $this->ownOnly;
    }

    public function isOwnOnly(int $groupId): bool
    {
        return isset($this->ownOnly()[$groupId]);
    }

    public function setOwnOnly(int $groupId, bool $ownOnly): void
    {
        if ($groupId < 1) {
            return;
        }

        $all = $this->ownOnly();

        if ($ownOnly) {
            $all[$groupId] = true;
        } else {
            unset($all[$groupId]);
        }

        ksort($all);
        $this->state->set(self::STATE_OWN_ONLY, (string) json_encode(array_keys($all)));
        $this->ownOnly = $all;
    }

    /** Run a question about the permissions as they are set, whether their groups are switched on or not */
    private function stored(\Closure $ask): mixed
    {
        $before               = $this->ignoreSwitches;
        $this->ignoreSwitches = true;

        try {
            return $ask();
        } finally {
            $this->ignoreSwitches = $before;
        }
    }

    /**
     * Whether these groups have a permission set at all, switched on or not (to tell "no permission" from "switched off").
     *
     * @param  list<int>  $groups
     */
    public function hasAnyStored(array $groups): bool
    {
        $all = $this->all();
        $now = Clock::now();

        // Only a group that is switched off counts: a permission whose time is over is not "switched off"
        foreach (array_unique(array_map('intval', $groups)) as $g) {
            if (!$this->isGroupOn($g) && array_filter($all[$g] ?? [], static fn (array $p): bool => ($p['until'] ?? 0) === 0 || $p['until'] > $now)) {
                return true;
            }
        }

        return false;
    }

    /**
     * One group's permissions, with every permission present (Off when not stored).
     *
     * @return array<string, array{mode: int, scope: ?list<string>, approval: string}>
     */
    public function forGroup(int $groupId): array
    {
        $stored = $this->all()[$groupId] ?? [];
        $out    = [];

        foreach (Features::keys() as $key) {
            $out[$key] = ($stored[$key] ?? []) + ['mode' => Features::OFF, 'scope' => null, 'approval' => Features::APPROVAL_DEFAULT, 'actions' => null, 'until' => 0, 'since' => 0];

            // A permission whose time limit is over is off: turning it on again is a new decision
            if ($out[$key]['until'] > 0 && $out[$key]['until'] <= Clock::now()) {
                $out[$key] = ['mode' => Features::OFF, 'until' => 0, 'expired' => $out[$key]['until']] + $out[$key];
            }
        }

        return $out;
    }

    /**
     * Which approval applies to a permission's changes for a user with these groups. Of the groups that give the
     * permission, the strictest choice wins: every change, then the built-in rules, then none.
     *
     * @param  list<int>  $groups
     */
    public function approval(array $groups, string $permission): string
    {
        if (!Features::exists($permission)) {
            return Features::APPROVAL_DEFAULT;
        }

        $all   = $this->active();
        $found = null;

        foreach (array_unique(array_map('intval', $groups)) as $g) {
            $p = $all[$g][$permission] ?? null;

            if ($p === null || $p['mode'] === Features::OFF) {
                continue;
            }

            $a     = Features::clampApproval($permission, (string) ($p['approval'] ?? ''));
            $found = $found === null || Features::approvalRank($a) > Features::approvalRank($found) ? $a : $found;
        }

        return $found ?? Features::APPROVAL_DEFAULT;
    }

    /**
     * The highest position the groups give for a permission, whatever the items.
     *
     * @param  list<int>  $groups
     */
    public function mode(array $groups, string $permission): int
    {
        if (!Features::exists($permission)) {
            return Features::OFF;
        }

        $all  = $this->active();
        $best = Features::OFF;

        foreach (array_unique(array_map('intval', $groups)) as $g) {
            $best = max($best, $all[$g][$permission]['mode'] ?? Features::OFF);
        }

        return $best;
    }

    /**
     * The highest position the groups give for one item of a permission.
     *
     * @param  list<int>  $groups
     */
    public function modeFor(array $groups, string $permission, string $item): int
    {
        if (!self::isScoped($permission)) {
            return $this->mode($groups, $permission);
        }

        $all  = $this->active();
        $best = Features::OFF;
        $item = self::itemKey($permission, $item);

        foreach (array_unique(array_map('intval', $groups)) as $g) {
            $p = $all[$g][$permission] ?? null;

            if ($p === null || $p['mode'] === Features::OFF) {
                continue;
            }

            if ($p['scope'] === null || self::matches($permission, $item, $p['scope'])) {
                $best = max($best, $p['mode']);
            }
        }

        return $best;
    }

    /**
     * The items the groups reach at a position: null means every item.
     *
     * @param  list<int>  $groups
     *
     * @return list<string>|null
     */
    public function items(array $groups, string $permission, int $mode): ?array
    {
        if (!self::isScoped($permission)) {
            return $this->mode($groups, $permission) >= $mode ? null : [];
        }

        $all = $this->active();
        $out = [];

        foreach (array_unique(array_map('intval', $groups)) as $g) {
            $p = $all[$g][$permission] ?? null;

            if ($p === null || $p['mode'] < $mode || $p['mode'] === Features::OFF) {
                continue;
            }

            if ($p['scope'] === null) {
                return null;
            }

            $out = array_merge($out, $p['scope']);
        }

        return array_values(array_unique($out));
    }

    /**
     * The groups have at least one permission on: they may use the API at all.
     *
     * @param  list<int>  $groups
     */
    public function hasAny(array $groups): bool
    {
        return (bool) $this->anyAction(function () use ($groups): bool {
            foreach (Features::keys() as $key) {
                if ($this->mode($groups, $key) > Features::OFF) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Groups that have a permission on (for the Dashboard).
     *
     * @return array<int, int>  group id => position
     */
    public function groupsWith(string $permission): array
    {
        $out = [];

        foreach ($this->active() as $g => $perms) {
            if (($perms[$permission]['mode'] ?? Features::OFF) > Features::OFF) {
                $out[$g] = $perms[$permission]['mode'];
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------ writing

    /**
     * Replace one group's permissions.
     *
     * @param  array<string, array{mode?: int, scope?: ?list<string>}>  $permissions
     */
    public function saveGroup(int $groupId, array $permissions): void
    {
        if ($groupId < 1) {
            return;
        }

        // Which groups are on is settled first: a group never turns on because it was given permissions
        $this->switches();

        $all = $this->all();
        $old = $all[$groupId] ?? [];
        $new = self::normalise([$groupId => $permissions])[$groupId] ?? [];

        // When each permission was turned on or raised: what was never used since then can be found
        foreach ($new as $key => $p) {
            // A permission whose time limit was over was off
            $was                = ($old[$key]['until'] ?? 0) > 0 && $old[$key]['until'] <= Clock::now() ? Features::OFF : ($old[$key]['mode'] ?? Features::OFF);
            $new[$key]['since'] = $p['mode'] > $was || empty($old[$key]['since']) ? Clock::now() : (int) $old[$key]['since'];
        }

        $all[$groupId] = $new;

        if ($all[$groupId] === []) {
            unset($all[$groupId]);
        }

        ksort($all);
        $this->state->set(self::STATE_KEY, (string) json_encode($all));
        $this->cache = null;
    }

    // ------------------------------------------------------------------ helpers

    /**
     * The first permission that gives these groups something the other groups do not have: a higher position, items
     * outside their limit, or fewer changes that need approval. Null when there is none.
     *
     * @param  list<int>  $groups  Parent groups included
     * @param  list<int>  $own     Parent groups included
     */
    public function beyond(array $groups, array $own): ?string
    {
        foreach (Features::keys() as $permission) {
            // The other groups as they are set, switched on or not: a group that is off now can be on tomorrow
            $mode = $this->stored(fn () => $this->mode($groups, $permission));

            if ($mode === Features::OFF) {
                continue;
            }

            if ($mode > $this->mode($own, $permission)) {
                return $permission;
            }

            for ($m = Features::READ; $m <= $mode; $m++) {
                $mine = $this->items($own, $permission, $m);

                if ($mine === null) {
                    continue;
                }

                $theirs = $this->stored(fn () => $this->items($groups, $permission, $m));

                if ($theirs === null || array_filter($theirs, static fn (string $i) => !self::matches($permission, $i, $mine))) {
                    return $permission;
                }
            }

            if ($mode >= Features::WRITE && Features::approvalRank($this->stored(fn () => $this->approval($groups, $permission))) < Features::approvalRank($this->approval($own, $permission))) {
                return $permission;
            }

            // More actions than mine, or a permission that stays on longer than mine
            $mine   = $this->anyAction(fn () => $this->reach($own, $permission));
            $theirs = $this->stored(fn () => $this->reach($groups, $permission));

            if ($mine['actions'] !== null && ($theirs['actions'] === null || array_diff($theirs['actions'], $mine['actions']))) {
                return $permission;
            }

            if ($mine['until'] > 0 && ($theirs['until'] === 0 || $theirs['until'] > $mine['until'])) {
                return $permission;
            }
        }

        return null;
    }

    /**
     * How far a permission of these groups reaches besides its position and items: its actions (null: all) and the
     * time it ends (0: never).
     *
     * @param  list<int>  $groups
     *
     * @return array{actions: ?list<string>, until: int}
     */
    private function reach(array $groups, string $permission): array
    {
        $all     = $this->active();
        $actions = [];
        $until   = [];

        foreach (array_unique(array_map('intval', $groups)) as $g) {
            $p = $all[$g][$permission] ?? null;

            if ($p === null || $p['mode'] === Features::OFF) {
                continue;
            }

            $actions[] = $p['actions'] ?? null;
            $until[]   = (int) ($p['until'] ?? 0);
        }

        return [
            'actions' => !$actions || \in_array(null, $actions, true) ? ($actions ? null : []) : array_values(array_unique(array_merge(...$actions))),
            'until'   => !$until || \in_array(0, $until, true) ? 0 : max($until),
        ];
    }

    /**
     * What a user with these groups can reach: for every permission that is not Off, the highest position, the
     * groups that give it, and the items reached with Read, Write and Modify (null: every item).
     *
     * @param  list<int>  $groups  The user's groups as the API sees them (inherited groups included)
     *
     * @return array<string, array{mode: int, groups: array<int, int>, read: ?list<string>, write: ?list<string>}>
     */
    public function effective(array $groups): array
    {
        $all = $this->active();
        $out = [];

        foreach (Features::keys() as $permission) {
            $mode = $this->mode($groups, $permission);

            if ($mode === Features::OFF) {
                continue;
            }

            $from = [];

            foreach (array_unique(array_map('intval', $groups)) as $g) {
                if (($all[$g][$permission]['mode'] ?? Features::OFF) > Features::OFF) {
                    $from[$g] = $all[$g][$permission]['mode'];
                }
            }

            $out[$permission] = [
                'mode'     => $mode,
                'approval' => $this->approval($groups, $permission),
                'groups'   => $from,
                'read'   => $this->items($groups, $permission, Features::READ),
                'write'  => $mode >= Features::WRITE ? $this->items($groups, $permission, Features::WRITE) : [],
                'modify' => $mode >= Features::MODIFY ? $this->items($groups, $permission, Features::MODIFY) : [],
            ];

            // Only some actions, and a time limit: what every group that gives the permission has in common
            $actions = [];
            $until   = [];

            foreach (array_keys($from) as $g) {
                $actions[] = $all[$g][$permission]['actions'] ?? null;
                $until[]   = (int) ($all[$g][$permission]['until'] ?? 0);
            }

            if ($actions && !\in_array(null, $actions, true)) {
                $out[$permission]['actions'] = array_values(array_unique(array_merge(...$actions)));
            }

            if ($until && min($until) > 0) {
                $out[$permission]['until'] = max($until);
            }
        }

        return $out;
    }

    /**
     * Whether an item is among the chosen ones. A chosen folder ("paths") also covers every folder inside it; "/"
     * covers only the files directly in the main folder.
     *
     * @param  list<string>  $scope
     */
    public static function matches(string $permission, string $item, array $scope): bool
    {
        if (\in_array($item, $scope, true)) {
            return true;
        }

        if (self::kind($permission) !== 'paths' || $item === '/') {
            return false;
        }

        foreach ($scope as $folder) {
            if ($folder !== '/' && str_starts_with($item, $folder . '/')) {
                return true;
            }
        }

        return false;
    }

    public static function itemKey(string $permission, string $item): string
    {
        $item = trim($item, " \f\n\r\t\v\0");

        if (self::kind($permission) === 'paths') {
            $item = trim(str_replace('\\', '/', $item), '/');

            return $item === '' ? '/' : $item;
        }

        return match (self::SCOPED[$permission] ?? '') {
            'tables', 'templates', 'languages', 'commands', 'menus', 'positions' => strtolower($item),
            default               => $item,
        };
    }

    /**
     * @param  array<mixed>  $stored
     *
     * @return array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>
     */
    private static function normalise(array $stored): array
    {
        $out = [];

        foreach ($stored as $g => $perms) {
            $g = (int) $g;

            if ($g < 1 || !\is_array($perms)) {
                continue;
            }

            foreach ($perms as $key => $p) {
                $key = (string) $key;

                if (!Features::exists($key) || !\is_array($p)) {
                    continue;
                }

                $mode = Features::clampMode($key, (int) ($p['mode'] ?? Features::OFF));

                if ($mode === Features::OFF) {
                    continue;
                }

                $scope = null;

                if (self::isScoped($key) && isset($p['scope']) && \is_array($p['scope'])) {
                    $scope = array_values(array_unique(array_filter(
                        array_map(static fn ($i) => self::itemKey($key, (string) $i), $p['scope']),
                        static fn ($i) => $i !== ''
                    )));
                }

                $out[$g][$key] = ['mode' => $mode, 'scope' => $scope, 'approval' => Features::clampApproval($key, (string) ($p['approval'] ?? ''))];

                // Only some of the permission's actions (permissions whose "Limited to" is a list of actions use that list)
                if (self::kind($key) !== 'actions' && isset($p['actions']) && \is_array($p['actions'])) {
                    $out[$g][$key]['actions'] = array_values(array_unique(array_filter(array_map(
                        static fn ($a) => \is_string($a) && preg_match('/^[a-z0-9_]{1,100}$/', $a) === 1 ? $a : '',
                        $p['actions']
                    ), static fn ($a) => $a !== '')));
                }

                // The time at which the permission turns itself off, and when it was last turned on or raised
                foreach (['until', 'since'] as $time) {
                    if ((int) ($p[$time] ?? 0) > 0) {
                        $out[$g][$key][$time] = (int) $p[$time];
                    }
                }
            }
        }

        ksort($out);

        return $out;
    }

    /**
     * "Read and write" as stored before 0.9.0 becomes Modify, so nobody loses a right they had.
     *
     * @param  array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>  $all
     *
     * @return array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>
     */
    private static function raiseReadWrite(array $all): array
    {
        foreach ($all as $g => $perms) {
            foreach ($perms as $key => $p) {
                if ($p['mode'] === Features::WRITE) {
                    $all[$g][$key]['mode'] = Features::clampMode($key, Features::MODIFY);
                }
            }
        }

        return $all;
    }

    /**
     * Versions before 0.2.0 had one position per feature plus the user groups that could use it, and a list of user
     * groups allowed to use the API at all. Each group that was allowed both ways gets the feature's position.
     * A new installation starts with every permission Off, for Super Users too.
     *
     * @return array<int, array<string, array{mode: int, scope: ?list<string>, approval: string}>>
     */
    private function convertLegacy(): array
    {
        $legacy = $this->state->get(StateStore::FEATURES);
        $old    = $legacy === null ? null : json_decode($legacy, true);
        $old    = \is_array($old) ? $old : null;
        $out    = [];

        foreach (Features::defaults() as $key => $def) {
            $mode   = $def['mode'];
            $groups = $def['groups'];

            if ($old !== null && isset($old[$key]) && \is_array($old[$key])) {
                $mode   = (int) ($old[$key]['mode'] ?? $mode);
                $groups = array_map('intval', (array) ($old[$key]['groups'] ?? $groups)) ?: $groups;
            }

            if ($old !== null) {
                // Only groups that the old "allowed user groups" setting let in at all
                $groups = array_intersect($groups, $this->legacyGroups);
            }

            foreach ($groups as $g) {
                $out[(int) $g][$key] = ['mode' => $mode, 'scope' => null];
            }
        }

        return self::normalise($out);
    }
}

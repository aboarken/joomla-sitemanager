<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
/**
 * Who is calling, from where, and how. Created once per request and passed to every action.
 */
final class Context
{
    /** Short description of what the request touches, for the activity log */
    public string $target = '';

    /** @var list<int> Backups made during this request */
    public array $backupIds = [];

    /** The action being run */
    public string $action = '';

    public string $feature = '';

    /** The position the running action needs (Read, Write, or Modify when it deletes); Write checks made while it runs ask for this */
    public int $level = Features::READ;

    /** Set while a restore runs, so nested actions skip confirmation */
    public bool $internal = false;

    /**
     * Whether Joomla's permission "Use the Site Manager API and MCP server" (core.api on the component) allows this
     * user. Joomla 6.2.1 and the last Joomla 5 releases check it themselves; on older versions Site Manager does.
     */
    public bool $apiAllowed = true;

    /** The request carries this user's own API token (Joomla could also have accepted a username and password) */
    public bool $byToken = true;

    /** Site Manager's system plugin is enabled (it carries part of the protection, so the API is closed without it) */
    public bool $pluginOn = true;

    /**
     * @param  list<int>  $groups  The user's authorised groups
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $username,
        public readonly array $groups,
        public readonly string $ip,
        public readonly string $transport,
        public readonly string $tokenHash = '',
        public bool $dryRun = false,
        public ?string $confirm = null,
        public readonly bool $https = true,
        /** True when the address was taken from a proxy header: never treated as "localhost" */
        public readonly bool $forwarded = false
    ) {
    }

    public function isSuperUser(): bool
    {
        return \in_array(8, $this->groups, true);
    }
}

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

    /**
     * Fingerprints of what a request points at but does not contain (a zip on the site, a package on another server),
     * noted when the request is described for the approval.
     *
     * @var array<string, string>
     */
    public array $sources = [];

    /** @var array<string, string>|null  The fingerprints that were approved; null when nothing was approved */
    public ?array $approved = null;

    /** @var list<int>|null  The groups the user is in directly (null: not known); Context::$groups also holds the groups above them */
    public ?array $ownGroups = null;

    /** The log entry of the running request, written before a change starts (0: none yet) */
    public int $logId = 0;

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

    /**
     * Note the fingerprint of a source. When the request runs with an approval, it must be the one that was approved.
     */
    public function bindSource(string $name, string $hash): void
    {
        $this->sources[$name] = $hash;

        if (!$this->dryRun && $this->approved !== null && !hash_equals($this->approved[$name] ?? '', $hash)) {
            throw new ApiException(409, 'source_changed', Lang::t('COM_SITEMANAGER_ERR_SOURCE_CHANGED', $name));
        }
    }

    public function isSuperUser(): bool
    {
        return \in_array(8, $this->groups, true);
    }
}

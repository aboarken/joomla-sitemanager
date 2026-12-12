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
 * One action of the API: it is a REST endpoint and an MCP tool at the same time.
 */
final class ActionDefinition
{
    /**
     * @param  string  $name         Tool name, e.g. files_list
     * @param  string  $feature      Feature key from Features::DEFINITIONS (or "system")
     * @param  bool    $write        Changes something (needs Read and write)
     * @param  string  $method       HTTP method of the REST endpoint
     * @param  string  $path         REST path below v1/sitemanager/, e.g. "page/:builder/:id"
     * @param  string  $description  English description (translatable through COM_SITEMANAGER_TOOL_{NAME})
     * @param  array<string, array<string, mixed>>  $params  JSON schema of each parameter
     * @param  list<string>  $required  Required parameters
     * @param  \Closure(array<string, mixed>, Context): mixed  $handler
     * @param  bool|\Closure(array<string, mixed>, Context): bool  $confirm  Two-step confirmation
     * @param  bool    $destructive  Deletes or overwrites something
     * @param  array<string, string>  $pathVars  Path variable => regular expression
     * @param  string|null  $target  Parameter used as the log target
     * @param  \Closure(array<string, mixed>, Context): string|null  $summary  Text shown for confirmation
     * @param  \Closure(Context): bool|null  $available  Whether the tool exists on this site (e.g. a page builder)
     * @param  string|null  $item  The fixed "Limited to" item of its permission the action belongs to (e.g. "notes")
     */
    public function __construct(
        public readonly string $name,
        public readonly string $feature,
        public readonly bool $write,
        public readonly string $method,
        public readonly string $path,
        public readonly string $description,
        public readonly array $params,
        public readonly array $required,
        public readonly \Closure $handler,
        public readonly bool|\Closure $confirm = false,
        public readonly bool $destructive = false,
        public readonly array $pathVars = [],
        public readonly ?string $target = null,
        public readonly ?\Closure $summary = null,
        public readonly ?\Closure $available = null,
        public readonly bool $idempotent = false,
        public readonly ?string $item = null,
        /** The built-in confirmation guards something Critical (PHP-type files, server files, whole-site paths): "no approval" does not remove it */
        public readonly bool $confirmLocked = false
    ) {
    }

    /**
     * JSON schema of the tool input (MCP inputSchema), including dry_run and confirm for writes.
     *
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        $props = $this->params;

        if ($this->write) {
            $props['dry_run'] = ['type' => 'boolean', 'description' => 'Return exactly what would change, without changing anything.'];
            $props['confirm'] = ['type' => 'string', 'description' => 'Confirmation code returned by the first call, for actions that need two-step confirmation.'];
        }

        $schema = ['type' => 'object', 'properties' => $props ?: new \stdClass()];

        if ($this->required) {
            $schema['required'] = $this->required;
        }

        $schema['additionalProperties'] = false;

        return $schema;
    }

    /**
     * @param  string  $approval  What the user's groups chose for the permission (Features::APPROVAL_*)
     */
    public function needsConfirmation(array $params, Context $ctx, string $approval = Features::APPROVAL_DEFAULT): bool
    {
        if (!$this->write) {
            return false;
        }

        if (Features::exists($this->feature) && Features::isCritical($this->feature)) {
            return true;
        }

        if ($approval === Features::APPROVAL_ALWAYS) {
            return true;
        }

        $builtIn = \is_bool($this->confirm) ? $this->confirm : (bool) ($this->confirm)($params, $ctx);

        if ($approval === Features::APPROVAL_NONE && !$this->confirmLocked && !Features::approvalLocked($this->feature)) {
            return false;
        }

        return $builtIn;
    }
}

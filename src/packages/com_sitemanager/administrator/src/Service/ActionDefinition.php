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
     * @param  bool    $write        Changes something (needs Write; deleting needs Modify)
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
        public readonly bool $confirmLocked = false,
        /** Deletes something, so it needs Modify: true, or a check of the parameters (DELETE requests always do) */
        public readonly bool|\Closure $deletes = false
    ) {
    }

    /**
     * The lowest position an action can need: Read, Write, or Modify for one that always deletes. Used to list it.
     */
    public function baseLevel(): int
    {
        if (!$this->write) {
            return Features::READ;
        }

        return $this->method === 'DELETE' || $this->deletes === true ? Features::MODIFY : Features::WRITE;
    }

    /**
     * The position this call needs. Deleting needs Modify; so does moving something to the trash, whichever tool
     * does it (a state change, or an update that sets the state to trashed).
     *
     * @param  array<string, mixed>  $params
     */
    public function level(array $params): int
    {
        $level = $this->baseLevel();

        if ($level !== Features::WRITE) {
            return $level;
        }

        if ($this->deletes instanceof \Closure && ($this->deletes)($params)) {
            return Features::MODIFY;
        }

        return self::trashes($params) ? Features::MODIFY : $level;
    }

    /**
     * Whether the parameters move something to the trash (state or published -2 or "trashed", also inside "data").
     *
     * @param  array<string, mixed>  $params
     */
    public static function trashes(array $params): bool
    {
        foreach ([$params, \is_array($params['data'] ?? null) ? $params['data'] : []] as $set) {
            foreach (['state', 'published'] as $key) {
                if (isset($set[$key]) && self::isTrashValue($set[$key])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Joomla's forms and models read a state loosely: "-2.0", "-02" and "-2e0" pass as -2, and an integer filter
     * turns -2.5 or "x-2" into -2. So every spelling that can end as -2 counts as the trash, also inside a list.
     */
    private static function isTrashValue(mixed $value): bool
    {
        if (\is_array($value)) {
            foreach ($value as $one) {
                if (self::isTrashValue($one)) {
                    return true;
                }
            }

            return false;
        }

        if (!\is_scalar($value) || \is_bool($value)) {
            return false;
        }

        $text = strtolower(trim((string) $value, " \f\n\r\t\v\0"));

        return \in_array($text, ['trashed', 'trash'], true)
            || (is_numeric($text) && (int) (float) $text === -2)
            || preg_match('/-\s*0*2(?![0-9])/', $text) === 1;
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

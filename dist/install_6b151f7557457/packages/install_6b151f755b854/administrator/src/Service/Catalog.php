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
 * The list of every action (REST endpoint + MCP tool), collected from the action providers.
 */
class Catalog
{
    /** @var array<string, ActionDefinition>|null */
    private ?array $actions = null;

    /**
     * @param  list<ActionProviderInterface>  $providers
     */
    public function __construct(private readonly array $providers)
    {
    }

    /**
     * @return array<string, ActionDefinition>
     */
    public function all(): array
    {
        if ($this->actions !== null) {
            return $this->actions;
        }

        $this->actions = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->actions() as $def) {
                if (isset($this->actions[$def->name])) {
                    throw new \LogicException('Duplicate Site Manager action ' . $def->name);
                }

                $this->actions[$def->name] = $def;
            }
        }

        return $this->actions;
    }

    public function get(string $name): ?ActionDefinition
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * @return array<string, list<ActionDefinition>>
     */
    public function byFeature(): array
    {
        $out = [];

        foreach ($this->all() as $def) {
            $out[$def->feature][] = $def;
        }

        return $out;
    }
}

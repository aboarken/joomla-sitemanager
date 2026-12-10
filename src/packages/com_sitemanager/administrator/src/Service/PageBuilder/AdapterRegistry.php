<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\Adapter\SpPageBuilderAdapter;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\Adapter\YoothemeAdapter;
use Joomla\Database\DatabaseInterface;

/**
 * Finds the page builders installed on this site.
 */
class AdapterRegistry
{
    /** Built-in adapters */
    public const ADAPTERS = [
        SpPageBuilderAdapter::class,
        YoothemeAdapter::class,
    ];

    /** @var list<class-string<PageBuilderAdapterInterface>> */
    private static array $extra = [];

    /** @var array<string, PageBuilderAdapterInterface>|null */
    private ?array $all = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly string $root)
    {
    }

    /**
     * Add an adapter class (for example from a system plugin's onAfterInitialise).
     * The class must implement PageBuilderAdapterInterface and take (DatabaseInterface $db, string $root).
     *
     * @param  class-string<PageBuilderAdapterInterface>  $class
     */
    public static function register(string $class): void
    {
        if (!\in_array($class, self::$extra, true)) {
            self::$extra[] = $class;
        }
    }

    /**
     * @return array<string, PageBuilderAdapterInterface>
     */
    public function all(): array
    {
        if ($this->all !== null) {
            return $this->all;
        }

        $this->all = [];

        foreach (array_merge(self::ADAPTERS, self::$extra) as $class) {
            if (!class_exists($class) || !is_subclass_of($class, PageBuilderAdapterInterface::class)) {
                continue;
            }

            $adapter                    = new $class($this->db, $this->root);
            $this->all[$adapter->id()] = $adapter;
        }

        return $this->all;
    }

    /**
     * Installed builders only.
     *
     * @return array<string, PageBuilderAdapterInterface>
     */
    public function detected(): array
    {
        return array_filter($this->all(), static function (PageBuilderAdapterInterface $a): bool {
            try {
                return $a->detect();
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function get(string $id): ?PageBuilderAdapterInterface
    {
        return $this->detected()[$id] ?? null;
    }
}

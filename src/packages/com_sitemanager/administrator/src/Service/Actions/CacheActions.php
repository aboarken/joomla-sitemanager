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
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;

/**
 * Feature 3 - Cache: list Joomla's cache groups and clear them, plus the caches of every detected page builder.
 */
final class CacheActions extends AbstractActions
{
    public function actions(): array
    {
        return [
            $this->action('cache_list', 'cache', false, 'GET', 'cache', 'List Joomla cache groups (site and administrator) with their number of files and size, and the detected page builders whose cache can be cleared.', [
                'client' => S::enum('site, administrator or both (default).', ['site', 'administrator', 'both']),
            ], [], [$this, 'list']),
            $this->action('cache_clear', 'cache', true, 'POST', 'cache/clear', 'Clear Joomla\'s cache (all groups or one group) and the cache of every detected page builder. Cache files are not backed up: they are rebuilt automatically.', [
                'group'         => S::str('Only this cache group (default: all groups).'),
                'client'        => S::enum('site, administrator or both (default).', ['site', 'administrator', 'both']),
                'page_builders' => S::bool('Also clear page builder caches (default true).'),
                'expired_only'  => S::bool('Only remove expired cache entries (purge) instead of everything.'),
            ], [], [$this, 'clear'], ['idempotent' => true]),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function bases(string $client): array
    {
        $bases = ['site' => JPATH_SITE . '/cache', 'administrator' => JPATH_ADMINISTRATOR . '/cache'];

        return $client === 'both' || $client === '' ? $bases : array_intersect_key($bases, [$client => 1]);
    }

    /**
     * The cache folders of the client(s) the user's "Limited to" choice reaches.
     *
     * @return array<string, string>
     */
    private function reachable(Context $ctx, int $mode, string $client): array
    {
        $gateway = $this->services->gateway();

        return array_filter($this->bases($client), static fn ($base, $c) => $gateway->allowsItem($ctx, 'cache', $mode, $c), ARRAY_FILTER_USE_BOTH);
    }

    private function controller(string $base): object
    {
        $app = Factory::getApplication();

        return Factory::getContainer()->get(CacheControllerFactoryInterface::class)->createCacheController('output', [
            'defaultgroup' => '',
            'caching'      => true,
            'cachebase'    => (string) $app->get('cache_path', '') !== '' && str_starts_with($base, JPATH_SITE . '/cache') ? (string) $app->get('cache_path') : $base,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        $out = [];

        foreach ($this->reachable($ctx, Features::READ, (string) ($p['client'] ?? 'both')) as $client => $base) {
            $groups = [];

            try {
                foreach ((array) $this->controller($base)->cache->getAll() as $item) {
                    $groups[] = ['group' => (string) $item->group, 'files' => (int) $item->count, 'size' => (int) $item->size];
                }
            } catch (\Throwable $e) {
                $groups = ['error' => Lang::t('COM_SITEMANAGER_ERR_CACHE_UNAVAILABLE')];
            }

            if (\is_array($groups) && array_is_list($groups)) {
                usort($groups, static fn ($a, $b) => strcmp($a['group'], $b['group']));
            }

            $out[$client] = $groups;
        }

        $builders = [];

        if ($this->services->gateway()->allowsItem($ctx, 'cache', Features::READ, 'page_builders')) {
            foreach ($this->services->pageBuilders()->detected() as $adapter) {
                $builders[] = ['id' => $adapter->id(), 'name' => $adapter->name()];
            }
        }

        return ['handler' => (string) Factory::getApplication()->get('cache_handler', 'file'), 'caching' => (int) Factory::getApplication()->get('caching'), 'groups' => $out, 'page_builders' => $builders];
    }

    /**
     * @return array<string, mixed>
     */
    public function clear(array $p, Context $ctx): array
    {
        $group    = trim((string) ($p['group'] ?? ''), " \f\n\r\t\v\0");
        $expired  = (bool) ($p['expired_only'] ?? false);
        $builders = (bool) ($p['page_builders'] ?? true);

        if ($group !== '' && (!preg_match('/^[A-Za-z0-9_.\-]+\z/', $group) || str_contains($group, '..') || trim($group, '.') === '')) {
            throw ApiException::badRequest('COM_SITEMANAGER_ERR_PARAM_TYPE', 'group', 'string');
        }

        $result  = ['cleared' => [], 'page_builders' => []];
        $client  = (string) ($p['client'] ?? 'both');
        $gateway = $this->services->gateway();

        // "Limited to": a named client must be chosen; "both" clears the chosen ones
        if ($client === 'site' || $client === 'administrator') {
            $gateway->requireItem($ctx, 'cache', Features::WRITE, $client);
        }

        $bases = $this->reachable($ctx, Features::WRITE, $client);

        if (!$bases && !($builders && $group === '' && $gateway->allowsItem($ctx, 'cache', Features::WRITE, 'page_builders'))) {
            $gateway->requireItem($ctx, 'cache', Features::WRITE, 'site');
        }

        foreach ($bases as $client => $base) {
            if ($ctx->dryRun) {
                $result['cleared'][$client] = $expired ? 'expired entries' : ($group === '' ? 'all groups' : $group);
                continue;
            }

            try {
                $cache = $this->controller($base)->cache;

                if ($expired) {
                    $cache->gc();
                } else {
                    $cache->clean($group === '' ? '' : $group, $group === '' ? 'notgroup' : 'group');

                    if ($group === '') {
                        // "notgroup" with an empty group removes every group
                        foreach ((array) $cache->getAll() as $item) {
                            $cache->clean((string) $item->group);
                        }
                    }
                }

                $result['cleared'][$client] = $expired ? 'expired entries' : ($group === '' ? 'all groups' : $group);
            } catch (\Throwable) {
                $result['cleared'][$client] = Lang::t('COM_SITEMANAGER_ERR_CACHE_UNAVAILABLE');
            }
        }

        if (!$ctx->dryRun && !$expired) {
            try {
                // Joomla 5 and 6 have an event class for this; Joomla 4 passes the group as a plain argument
                $class = '\\Joomla\\CMS\\Event\\Cache\\AfterPurgeEvent';

                if (class_exists($class)) {
                    Factory::getApplication()->getDispatcher()->dispatch('onAfterPurge', new $class('onAfterPurge', ['subject' => $group]));
                } else {
                    Factory::getApplication()->triggerEvent('onAfterPurge', [$group]);
                }
            } catch (\Throwable) {
            }
        }

        if ($builders && $group === '' && $gateway->allowsItem($ctx, 'cache', Features::WRITE, 'page_builders')) {
            foreach ($this->services->pageBuilders()->detected() as $adapter) {
                $result['page_builders'][$adapter->id()] = $ctx->dryRun ? 'would clear' : $adapter->clearCache();
            }
        }

        return $result;
    }
}

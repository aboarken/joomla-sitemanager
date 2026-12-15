<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Plugin\WebServices\Sitemanager\Extension;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Route;

/**
 * Registers the REST routes (one per action of the shared catalog) and the MCP endpoint.
 */
final class Sitemanager extends CMSPlugin implements SubscriberInterface
{
    public const BASE = 'v1/sitemanager';

    public static function getSubscribedEvents(): array
    {
        return ['onBeforeApiRoute' => 'onBeforeApiRoute'];
    }

    /**
     * @param  \Joomla\Event\Event  $event  Joomla 5 and 6: a BeforeApiRouteEvent. Joomla 4: a plain event whose first
     *                                        argument is the router.
     */
    public function onBeforeApiRoute($event): void
    {
        if (!class_exists(Services::class)) {
            return;
        }

        $router = method_exists($event, 'getRouter') ? $event->getRouter() : ($event->getArgument('router') ?? $event->getArgument(0));

        if (!\is_object($router) || !method_exists($router, 'addRoutes')) {
            return;
        }

        $defaults = [
            'component' => 'com_sitemanager',
            'public'    => false,
            'format'    => ['application/json', 'application/vnd.api+json'],
        ];

        // MCP endpoint (Streamable HTTP). GET and DELETE are answered with 405 by the controller.
        $routes = [new Route(['POST', 'GET', 'DELETE'], self::BASE . '/mcp', 'sitemanager.mcp', [], $defaults)];

        try {
            $actions = Services::joomla()->catalog()->all();
        } catch (\Throwable) {
            $actions = [];
        }

        foreach ($actions as $def) {
            $routes[] = new Route(
                [$def->method],
                self::BASE . '/' . $def->path,
                'sitemanager.run',
                // Joomla's router wraps every rule in its own group: an extra group would shift the variables.
                array_map(static fn (string $rule): string => preg_match('/^\((?!\?)(.*)\)$/s', $rule, $m) && !str_contains($m[1], ')(') ? $m[1] : $rule, $def->pathVars),
                $defaults + ['sm_action' => $def->name]
            );
        }

        $router->addRoutes($routes);
    }
}

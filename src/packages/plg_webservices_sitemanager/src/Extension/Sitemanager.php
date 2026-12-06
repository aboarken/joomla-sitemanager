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
use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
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

    public function onBeforeApiRoute(BeforeApiRouteEvent $event): void
    {
        if (!class_exists(Services::class)) {
            return;
        }

        $router   = $event->getRouter();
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
                $def->pathVars,
                $defaults + ['sm_action' => $def->name]
            );
        }

        $router->addRoutes($routes);
    }
}

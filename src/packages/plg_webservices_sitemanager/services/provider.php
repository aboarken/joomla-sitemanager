<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Aboarken\Plugin\WebServices\Sitemanager\Extension\Sitemanager;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container) {
                $config = (array) PluginHelper::getPlugin('webservices', 'sitemanager');

                // Joomla 4 and early Joomla 5: the plugin is given the dispatcher first. Later versions take the
                // settings only (and warn about the old form).
                if ((new \ReflectionMethod(\Joomla\CMS\Plugin\CMSPlugin::class, '__construct'))->getNumberOfParameters() > 1) {
                    $dispatcher = $container->get(\Joomla\Event\DispatcherInterface::class);
                    $plugin     = new Sitemanager($dispatcher, $config);
                } else {
                    $plugin = new Sitemanager($config);
                }

                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};

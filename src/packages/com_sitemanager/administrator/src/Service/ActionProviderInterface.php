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
 * A feature (or group of tools) that provides actions.
 */
interface ActionProviderInterface
{
    /**
     * @return list<ActionDefinition>
     */
    public function actions(): array;
}

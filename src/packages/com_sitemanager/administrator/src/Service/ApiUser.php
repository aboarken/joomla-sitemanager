<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\User\User;

/**
 * The user of a Site Manager request, as Joomla's models see it: Joomla's own rights, plus the rights that
 * Site Manager's permissions give for the request (see JoomlaRights).
 */
class ApiUser extends User
{
    /** @var (\Closure(string, ?string): bool)|null */
    private ?\Closure $extra = null;

    /**
     * @param  \Closure(string, ?string): bool  $extra  Whether Site Manager gives a right on an asset
     */
    public static function from(User $user, \Closure $extra): self
    {
        $self = new self();

        foreach (get_object_vars($user) as $key => $value) {
            $self->{$key} = $value;
        }

        $self->extra = $extra;

        return $self;
    }

    public function authorise($action, $assetname = null)
    {
        if (parent::authorise($action, $assetname)) {
            return true;
        }

        return $this->extra !== null && ($this->extra)((string) $action, $assetname === null ? null : (string) $assetname);
    }
}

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

    /** @var (\Closure(): list<int>)|null */
    private ?\Closure $levels = null;

    /** @var list<int>|null */
    private ?array $allLevels = null;

    /** The user as Joomla loaded it, with only Joomla's own rights */
    private ?User $original = null;

    /**
     * @param  \Closure(string, ?string): bool  $extra   Whether Site Manager gives a right on an asset
     * @param  (\Closure(): list<int>)|null      $levels  The viewing access levels Site Manager adds
     */
    public static function from(User $user, \Closure $extra, ?\Closure $levels = null): self
    {
        $self = new self();

        foreach (get_object_vars($user) as $key => $value) {
            $self->{$key} = $value;
        }

        $self->extra    = $extra;
        $self->levels   = $levels;
        $self->original = $user;

        return $self;
    }

    /**
     * The same user with only Joomla's own rights, for code Site Manager starts but does not control (a scheduled
     * task's routine, for example).
     */
    public function original(): User
    {
        return $this->original ?? $this;
    }

    /**
     * Run code as the user with only Joomla's own rights, then come back.
     *
     * @template T
     * @param  \Closure(): T  $run
     *
     * @return T
     */
    public static function withoutExtraRights(\Closure $run): mixed
    {
        $app  = \Joomla\CMS\Factory::getApplication();
        $user = $app->getIdentity();

        if (!$user instanceof self) {
            return $run();
        }

        $session = $app->getSession();
        $stored  = $session->get('user');
        $app->loadIdentity($user->original());
        $session->set('user', $user->original());

        try {
            return $run();
        } finally {
            $app->loadIdentity($user);
            $session->set('user', $stored);
        }
    }

    public function authorise($action, $assetname = null)
    {
        if (parent::authorise($action, $assetname)) {
            return true;
        }

        return $this->extra !== null && ($this->extra)((string) $action, $assetname === null ? null : (string) $assetname);
    }

    public function getAuthorisedViewLevels()
    {
        if ($this->levels === null) {
            return parent::getAuthorisedViewLevels();
        }

        return $this->allLevels ??= array_values(array_unique(array_map(
            'intval',
            array_merge(parent::getAuthorisedViewLevels(), ($this->levels)())
        )));
    }
}

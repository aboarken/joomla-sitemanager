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
 * Site Manager's permissions stand in for Joomla's own rights, during a request of the AI assistant.
 *
 * Joomla checks create, edit, publish and delete on every change it saves. Without this, a permission set to Read and
 * write in Site Manager would still be refused unless someone also allowed the same thing in Joomla's permission
 * screens. While Site Manager handles a request, a group with Write or Modify (delete: Modify only) on a Site Manager permission is treated
 * as having these Joomla rights on the components of that permission. Nothing is stored in Joomla's permissions:
 * people in the same group get no extra rights on the site, and the assistant gets them only through Site Manager,
 * where the master switch, the "Limited to" lists, confirmations, backups and the log apply.
 *
 * Joomla's other rights are never given this way: Super User (core.admin), the administrator login, Joomla's own API
 * (core.api), component options and access to the admin screens.
 */
final class JoomlaRights
{
    /** The Joomla rights a change needs */
    public const ACTIONS = ['core.create', 'core.edit', 'core.edit.own', 'core.edit.state', 'core.delete', 'core.execute.transition', 'core.testrun'];

    /**
     * Component => the Site Manager permission that covers it. Categories, tags, custom fields and workflows belong to
     * Content (their rights are checked on the component of the articles or contacts they belong to).
     */
    public const COMPONENTS = [
        'com_content'    => 'content',
        'com_categories' => 'content',
        'com_contact'    => 'content',
        'com_tags'       => 'content',
        'com_fields'     => 'content',
        'com_workflow'   => 'content',
        'com_menus'      => 'menus',
        'com_modules'    => 'modules',
        'com_users'      => 'users',
        'com_templates'  => 'templates',
        'com_redirect'   => 'redirects',
        'com_languages'  => 'overrides',
        'com_scheduler'  => 'tasks',
    ];

    /**
     * The Site Manager permission that answers for a Joomla right on an asset ("com_content.article.5"), or null when
     * Joomla's own answer stands.
     */
    public static function permissionFor(string $action, ?string $asset): ?string
    {
        if ($asset === null || $asset === '' || !\in_array($action, self::ACTIONS, true)) {
            return null;
        }

        return self::COMPONENTS[strtolower(explode('.', $asset)[0])] ?? null;
    }

    /**
     * Whether Site Manager's permissions of these groups give a Joomla right on an asset.
     *
     * @param  list<int>  $groups
     */
    public static function allows(Permissions $permissions, array $groups, string $action, ?string $asset): bool
    {
        $permission = self::permissionFor($action, $asset);

        // Joomla's own delete right only with Modify; creating and changing with Write
        $needed = $action === 'core.delete' ? Features::MODIFY : Features::WRITE;

        return $permission !== null && $groups && $permissions->mode($groups, $permission) >= $needed;
    }
}

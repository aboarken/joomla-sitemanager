<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
/**
 * The protected list: extensions that are never disabled or uninstalled, whatever the switches say.
 */
final class ProtectedList
{
    /** This package */
    public const OWN = [
        'package:pkg_sitemanager',
        'component:com_sitemanager',
        'plugin:webservices/sitemanager',
        'plugin:system/sitemanager',
    ];

    /** Login, authentication and API token plugins, and the user components needed to sign in. */
    public const LOGIN = [
        'plugin:authentication/*',
        'plugin:api-authentication/token',
        'plugin:user/token',
        'plugin:user/joomla',
        'plugin:system/remember',
        'component:com_users',
        'component:com_login',
        'component:com_admin',
        'component:com_cpanel',
        'component:com_installer',
        'component:com_plugins',
        'component:com_config',
        'module:mod_login',
    ];

    /** @var callable|null fn(string $type, string $element, int $clientId, string $folder): bool */
    private $isCore;

    /**
     * @param  array{site?: string, administrator?: string}  $defaultTemplates  Template names (element)
     * @param  callable|null  $isCore  Tells whether an extension is a Joomla core extension
     */
    public function __construct(private readonly array $defaultTemplates = [], ?callable $isCore = null)
    {
        $this->isCore = $isCore;
    }

    /**
     * Why this extension is protected, or null when it is not.
     *
     * @param  array{type: string, element: string, folder?: string, client_id?: int}  $ext
     */
    public function reason(array $ext): ?string
    {
        $type     = strtolower((string) $ext['type']);
        $element  = strtolower((string) $ext['element']);
        $folder   = strtolower((string) ($ext['folder'] ?? ''));
        $clientId = (int) ($ext['client_id'] ?? 0);
        $keys     = [$type . ':' . ($type === 'plugin' ? $folder . '/' . $element : $element)];

        if ($type === 'plugin') {
            $keys[] = 'plugin:' . $folder . '/*';
        }

        if (array_intersect($keys, self::OWN)) {
            return 'own';
        }

        if (array_intersect($keys, self::LOGIN)) {
            return 'login';
        }

        if ($type === 'template') {
            $client = $clientId === 1 ? 'administrator' : 'site';

            if (isset($this->defaultTemplates[$client]) && strtolower($this->defaultTemplates[$client]) === $element) {
                return 'default_template';
            }
        }

        if ($this->isCore !== null && ($this->isCore)($type, $element, $clientId, $folder)) {
            return 'core';
        }

        return null;
    }

    /**
     * @param  array{type: string, element: string, folder?: string, client_id?: int}  $ext
     */
    public function isProtected(array $ext): bool
    {
        return $this->reason($ext) !== null;
    }

    /** Folders and files of this package, relative to the Joomla root, lower case */
    private const OWN_PATHS = [
        'administrator/components/com_sitemanager',
        'api/components/com_sitemanager',
        'components/com_sitemanager',
        'plugins/webservices/sitemanager',
        'plugins/system/sitemanager',
        'media/com_sitemanager',
        'administrator/manifests/packages/pkg_sitemanager.xml',
        'administrator/manifests/packages/sitemanager',
    ];

    /**
     * Files of this package itself (relative to the Joomla root) are never written through the API.
     */
    public static function isOwnFile(string $relPath): bool
    {
        $p = strtolower(trim(str_replace('\\', '/', $relPath), '/'));

        foreach (self::OWN_PATHS as $own) {
            if ($p === $own || str_starts_with($p, $own . '/')) {
                return true;
            }
        }

        return (bool) preg_match('#(^|/)(pkg|com|plg_[a-z]+)_sitemanager(\.sys)?\.ini$#', $p);
    }

    /**
     * A folder that holds files of this package (so it cannot be moved, deleted or replaced as a whole).
     */
    public static function containsOwnFiles(string $relFolder): bool
    {
        $p = strtolower(trim(str_replace('\\', '/', $relFolder), '/'));

        if ($p === '' || self::isOwnFile($p)) {
            return true;
        }

        foreach (self::OWN_PATHS as $own) {
            if (str_starts_with($own, $p . '/')) {
                return true;
            }
        }

        // The language files of this package live in the language folders
        return (bool) preg_match('#^((administrator|api)/)?language(/[^/]+)?$#', $p);
    }
}

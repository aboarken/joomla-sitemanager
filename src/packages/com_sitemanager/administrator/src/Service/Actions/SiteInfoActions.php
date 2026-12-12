<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\PathGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\SecretMask;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Version;

/**
 * Feature 1 - Site information (read only).
 */
final class SiteInfoActions extends AbstractActions
{
    public const SECTIONS = ['summary', 'php_settings', 'configuration', 'directories', 'extensions', 'languages', 'disk', 'phpinfo'];

    public function actions(): array
    {
        return [
            $this->action('siteinfo_get', 'siteinfo', false, 'GET', 'siteinfo', 'Joomla, PHP, database and server versions, PHP settings, installed languages, disk space, folder permissions and the System Information data. Secrets are never included.', [
                'section' => S::enum('One section only (default: all except phpinfo).', self::SECTIONS),
            ], [], [$this, 'get']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        $section  = (string) ($p['section'] ?? '');
        $sections = $section !== '' ? [$section] : array_diff(self::SECTIONS, ['phpinfo']);
        $gateway  = $this->services->gateway();

        // "Limited to": only the chosen sections
        if ($section !== '') {
            $gateway->requireItem($ctx, 'siteinfo', Features::READ, $section);
        }

        $sections = array_values(array_filter($sections, static fn ($s) => $gateway->allowsItem($ctx, 'siteinfo', Features::READ, $s)));
        $out      = [];

        /** @var \Joomla\Component\Admin\Administrator\Model\SysinfoModel $model */
        $model = $this->model('com_admin', 'Sysinfo');

        foreach ($sections as $s) {
            $out[$s] = match ($s) {
                'summary'       => $this->summary($model),
                'php_settings'  => $model->getSafeData('phpSettings'),
                'configuration' => self::hideSecrets((array) $model->getSafeData('config')),
                'directories'   => $this->directories($model),
                'extensions'    => $model->getSafeData('extensions'),
                'languages'     => $this->languages(),
                'disk'          => $this->disk(),
                'phpinfo'       => $model->phpinfoEnabled() ? $model->getSafeData('phpInfoArray') : null,
            };
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(object $model): array
    {
        $db   = $this->services->db();
        $info = $model->getSafeData('info');
        $app  = Factory::getApplication();

        return [
            'joomla'          => (new Version())->getLongVersion(),
            'joomla_version'  => JVERSION,
            'php'             => PHP_VERSION,
            'php_sapi'        => PHP_SAPI,
            'os'              => PHP_OS_FAMILY . ' ' . php_uname('r'),
            'server'          => (string) ($_SERVER['SERVER_SOFTWARE'] ?? ''),
            'database_type'   => $db->getServerType(),
            'database_driver' => $db->getName(),
            'database_version' => $db->getVersion(),
            'database_collation' => $db->getCollation(),
            'site_name'       => (string) $app->get('sitename'),
            'offline'         => (bool) $app->get('offline'),
            'debug'           => (bool) $app->get('debug'),
            'caching'         => (int) $app->get('caching'),
            'sef'             => (bool) $app->get('sef'),
            'sef_rewrite'     => (bool) $app->get('sef_rewrite'),
            'force_ssl'       => (int) $app->get('force_ssl'),
            'system_information' => $info,
        ];
    }

    /**
     * Folder permissions, with paths relative to the site root.
     *
     * @return list<array{path: string, writable: bool}>
     */
    private function directories(object $model): array
    {
        $out = [];

        foreach ($model->getDirectory(true) as $path => $d) {
            $out[] = ['path' => PathGuard::maskPaths((string) $path, JPATH_ROOT), 'writable' => (bool) ($d['writable'] ?? false)];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function languages(): array
    {
        $out = [];

        foreach (['site' => JPATH_SITE, 'administrator' => JPATH_ADMINISTRATOR, 'api' => JPATH_API] as $client => $base) {
            $list = LanguageHelper::getKnownLanguages($base);
            $out[$client] = array_values(array_map(static fn ($l) => ['tag' => $l['tag'] ?? '', 'name' => $l['name'] ?? ''], $list));
        }

        $out['content_languages'] = array_map(
            static fn ($l) => ['tag' => $l->lang_code, 'title' => $l->title, 'published' => (int) $l->published],
            array_values(LanguageHelper::getContentLanguages([0, 1]))
        );

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    private function disk(): array
    {
        $free  = @disk_free_space(JPATH_ROOT);
        $total = @disk_total_space(JPATH_ROOT);

        return [
            'free_bytes'  => $free === false ? null : (int) $free,
            'total_bytes' => $total === false ? null : (int) $total,
            'free_human'  => $free === false ? null : round($free / 1073741824, 2) . ' GB',
            'memory_limit' => \ini_get('memory_limit'),
            'upload_max_filesize' => \ini_get('upload_max_filesize'),
            'post_max_size' => \ini_get('post_max_size'),
            'max_execution_time' => \ini_get('max_execution_time'),
        ];
    }

    /**
     * Joomla hides the secrets it knows; settings added by others (a "..._key", a "...password") are hidden too.
     *
     * @param  array<string, mixed>  $config
     *
     * @return array<string, mixed>
     */
    private static function hideSecrets(array $config): array
    {
        foreach ($config as $key => $value) {
            if (SecretMask::isSecretConfigKey((string) $key) && $value !== null && $value !== '' && !\is_bool($value)) {
                $config[$key] = 'xxxxxx';
            }
        }

        return $config;
    }
}

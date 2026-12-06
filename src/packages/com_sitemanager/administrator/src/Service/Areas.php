<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Detects the allowed areas for file access.
 *
 * - images/ (or the folder set in the Media component options)
 * - every ticked site template: templates/{template}/ and media/templates/site/{template}/
 * - extra folders in the site root added in the settings
 * - the whole Joomla folder, only with "Whole-site file access" on
 */
class Areas
{
    /** @var list<array{element: string, name: string, default: bool}>|null */
    private ?array $templates = null;

    public function __construct(private readonly DatabaseInterface $db, private readonly Settings $settings, private readonly string $root)
    {
    }

    /**
     * Installed site templates.
     *
     * @return list<array{element: string, name: string, default: bool}>
     */
    public function siteTemplates(): array
    {
        if ($this->templates !== null) {
            return $this->templates;
        }

        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['e.element', 'e.name']))
            ->from($this->db->quoteName('#__extensions', 'e'))
            ->where($this->db->quoteName('e.type') . ' = ' . $this->db->quote('template'))
            ->where($this->db->quoteName('e.client_id') . ' = 0')
            ->order($this->db->quoteName('e.element'));
        $rows    = $this->db->setQuery($query)->loadAssocList();
        $default = $this->defaultTemplate(0);
        $out     = [];

        foreach ($rows as $r) {
            $out[] = ['element' => (string) $r['element'], 'name' => (string) $r['name'], 'default' => $r['element'] === $default];
        }

        return $this->templates = $out;
    }

    public function defaultTemplate(int $clientId): string
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('template'))
            ->from($this->db->quoteName('#__template_styles'))
            ->where($this->db->quoteName('client_id') . ' = ' . $clientId)
            ->where($this->db->quoteName('home') . ' = ' . $this->db->quote('1'));

        return (string) $this->db->setQuery($query, 0, 1)->loadResult();
    }

    public function mediaFolder(string $key = 'image_path'): string
    {
        $path = 'images';

        try {
            $path = (string) ComponentHelper::getParams('com_media')->get($key, 'images');
        } catch (\Throwable) {
        }

        try {
            $path = Security\PathGuard::normalise($path);
        } catch (\Throwable) {
            $path = 'images';
        }

        return $path === '' ? 'images' : $path;
    }

    /**
     * Ticked templates (default template when the setting was never saved).
     *
     * @return list<string>
     */
    public function tickedTemplates(): array
    {
        $installed = array_column($this->siteTemplates(), 'element');
        $ticked    = $this->settings->templateAreas();

        if ($ticked === null) {
            $ticked = array_column(array_filter($this->siteTemplates(), static fn ($t) => $t['default']), 'element');
        }

        return array_values(array_intersect($ticked, $installed));
    }

    /**
     * All areas. Each has: path (relative), label, kind (media|template|extra|root), features (that grant access).
     *
     * @return array<string, array{path: string, label: string, kind: string, features: list<string>, template?: string}>
     */
    public function all(bool $includeRoot): array
    {
        $areas = [];

        if ($this->settings->mediaAreaEnabled()) {
            $images         = $this->mediaFolder('image_path');
            $areas['media'] = ['path' => $images, 'label' => $images . '/', 'kind' => 'media', 'features' => ['files']];
            $files          = $this->mediaFolder('file_path');

            if ($files !== $images) {
                $areas['media-files'] = ['path' => $files, 'label' => $files . '/', 'kind' => 'media', 'features' => ['files']];
            }
        }

        foreach ($this->tickedTemplates() as $t) {
            $areas['template:' . $t] = ['path' => 'templates/' . $t, 'label' => 'templates/' . $t . '/', 'kind' => 'template', 'features' => ['files', 'templates', 'php'], 'template' => $t];
            $areas['template-media:' . $t] = ['path' => 'media/templates/site/' . $t, 'label' => 'media/templates/site/' . $t . '/', 'kind' => 'template', 'features' => ['files', 'templates'], 'template' => $t];
        }

        foreach ($this->settings->extraAreas() as $extra) {
            try {
                $rel = Security\PathGuard::normalise($extra);
            } catch (\Throwable) {
                continue;
            }

            // Extra areas must be folders in the site, never system folders
            $first = strtolower(explode('/', $rel)[0] ?? '');

            if ($rel === '' || \in_array($first, ['administrator', 'api', 'cli', 'components', 'includes', 'language', 'layouts', 'libraries', 'modules', 'plugins', 'cache', 'tmp', 'installation'], true)) {
                continue;
            }

            $areas['extra:' . $rel] = ['path' => $rel, 'label' => $rel . '/', 'kind' => 'extra', 'features' => ['files']];
        }

        if ($includeRoot) {
            $areas['root'] = ['path' => '', 'label' => '/', 'kind' => 'root', 'features' => ['wholesite']];
        }

        return $areas;
    }
}

<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Actions;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\LanguageHelper;

/**
 * Feature 11 - Language overrides: read, add, change and delete language string overrides (com_languages models).
 * The override file is backed up before every change.
 */
final class OverridesActions extends AbstractActions
{
    public function actions(): array
    {
        $lang = [
            'language' => S::str('Language tag, e.g. en-GB (default: the default language of the client).'),
            'client'   => S::enum('site (default) or administrator.', ['site', 'administrator']),
        ];
        $key = ['pathVars' => ['key' => '([A-Za-z0-9_.\-]+)']];

        return [
            $this->action('overrides_list', 'overrides', false, 'GET', 'overrides', 'List the language overrides of a language and client.', $lang + [
                'search' => S::str('Text in the key or the text.'),
            ] + S::paging(), [], [$this, 'list']),
            $this->action('overrides_strings', 'overrides', false, 'GET', 'overrides/strings', 'Search the original language strings (to find the key to override).', $lang + [
                'text'     => S::str('Text to find.'),
                'in'       => S::enum('Search in the text (default) or in the key.', ['text', 'key']),
            ], ['text'], [$this, 'strings']),
            $this->action('overrides_get', 'overrides', false, 'GET', 'overrides/:key', 'Read one override and the original text it replaces.', $lang + [
                'key' => S::str('Language key, e.g. COM_CONTENT_READ_MORE.'),
            ], [], [$this, 'get'], $key),
            $this->action('overrides_save', 'overrides', true, 'PUT', 'overrides/:key', 'Add or change a language override.', $lang + [
                'key'  => S::str('Language key, e.g. COM_CONTENT_READ_MORE.'),
                'text' => S::str('The new text (double quotes are not allowed).'),
                'both' => S::bool('Also store it for the other client (site and administrator).'),
            ], ['text'], [$this, 'save'], $key),
            $this->action('overrides_delete', 'overrides', true, 'DELETE', 'overrides/:key', 'Delete a language override (the original text is used again).', $lang + [
                'key' => S::str('Language key.'),
            ], [], [$this, 'delete'], $key),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}  client, language, override file (absolute)
     */
    private function target(array $p, ?Context $ctx = null, int $mode = Features::READ): array
    {
        $client = ($p['client'] ?? 'site') === 'administrator' ? 'administrator' : 'site';
        $base   = $client === 'administrator' ? JPATH_ADMINISTRATOR : JPATH_SITE;
        $lang   = (string) ($p['language'] ?? '');

        if ($lang === '') {
            $lang = (string) \Joomla\CMS\Component\ComponentHelper::getParams('com_languages')->get($client, 'en-GB');
        }

        if (!preg_match('/^[a-z]{2,3}-[A-Z]{2,4}$/', $lang) || !is_dir($base . '/language/' . $lang)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_LANGUAGE', $lang);
        }

        // "Limited to": only the chosen languages of the chosen client
        if ($ctx !== null) {
            $this->services->gateway()->requireItem($ctx, 'overrides', $mode, $client . ':' . $lang, $lang . ' (' . $client . ')');
        }

        return [$client, $lang, $base . '/language/overrides/' . $lang . '.override.ini'];
    }

    private function overridesModel(string $client, string $lang): object
    {
        $m = $this->model('com_languages', 'Overrides');
        $m->setState('filter.client', $client);
        $m->setState('filter.language', $lang);

        return $m;
    }

    private static function checkKey(string $key): string
    {
        $key = strtoupper(trim($key, " \f\n\r\t\v\0"));

        if ($key === '' || !preg_match('/^[A-Z0-9_.\-]+$/', $key) || \in_array($key, ['YES', 'NO', 'NULL', 'FALSE', 'ON', 'OFF', 'NONE', 'TRUE'], true)) {
            throw ApiException::invalid('COM_SITEMANAGER_ERR_LANGUAGE_KEY');
        }

        return $key;
    }

    private function rel(string $abs): string
    {
        return ltrim(substr(str_replace('\\', '/', $abs), \strlen(rtrim(str_replace('\\', '/', JPATH_ROOT), '/'))), '/');
    }

    /**
     * Original text of a key in a language (all ini files of the client).
     */
    private function original(string $client, string $lang, string $key): ?string
    {
        foreach ($this->strings(['client' => $client, 'language' => $lang, 'text' => $key, 'in' => 'key', 'exact' => true], null)['matches'] as $m) {
            return $m['text'];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function list(array $p, Context $ctx): array
    {
        [$client, $lang, $file] = $this->target($p, $ctx, Features::READ);
        self::readIni($file);
        $model = $this->overridesModel($client, $lang);
        $all             = $model->getOverrides(true);
        $search          = trim((string) ($p['search'] ?? ''), " \f\n\r\t\v\0");

        if ($search !== '') {
            $all = array_filter($all, static fn ($v, $k) => stripos((string) $k, $search) !== false || stripos((string) $v, $search) !== false, ARRAY_FILTER_USE_BOTH);
        }

        ksort($all);
        $limit  = max(1, min(500, (int) ($p['limit'] ?? 20)));
        $offset = max(0, (int) ($p['offset'] ?? 0));
        $items  = [];

        foreach (\array_slice($all, $offset, $limit, true) as $k => $v) {
            $items[] = ['key' => $k, 'text' => $v];
        }

        return ['client' => $client, 'language' => $lang, 'items' => $items, 'total' => \count($all), 'limit' => $limit, 'offset' => $offset];
    }

    /**
     * @return array<string, mixed>
     */
    public function strings(array $p, ?Context $ctx): array
    {
        [$client, $lang] = $this->target($p, $ctx, Features::READ);
        $base            = ($client === 'administrator' ? JPATH_ADMINISTRATOR : JPATH_SITE) . '/language/' . $lang;
        $text            = (string) $p['text'];
        $inKey           = ($p['in'] ?? 'text') === 'key';
        $exact           = (bool) ($p['exact'] ?? false);
        $matches         = [];

        foreach (glob($base . '/*.ini') ?: [] as $file) {
            foreach (LanguageHelper::parseIniFile($file) as $k => $v) {
                $hay = $inKey ? (string) $k : (string) $v;
                $hit = $exact ? strcasecmp($hay, $text) === 0 : stripos($hay, $text) !== false;

                if ($hit) {
                    $matches[] = ['key' => $k, 'text' => $v, 'file' => basename($file)];

                    if (\count($matches) >= 100) {
                        break 2;
                    }
                }
            }
        }

        return ['client' => $client, 'language' => $lang, 'matches' => $matches, 'truncated' => \count($matches) >= 100];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(array $p, Context $ctx): array
    {
        [$client, $lang, $file] = $this->target($p, $ctx, Features::READ);
        $key                    = self::checkKey((string) $p['key']);
        $strings                = self::readIni($file);

        return [
            'key' => $key, 'client' => $client, 'language' => $lang,
            'override' => $strings[$key] ?? null, 'has_override' => isset($strings[$key]),
            'original' => $this->original($client, $lang, $key),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function save(array $p, Context $ctx): array
    {
        $this->requireAcl('core.edit', 'com_languages');
        [$client, $lang, $file] = $this->target($p, $ctx, Features::WRITE);
        $key                    = self::checkKey((string) $p['key']);
        $text                   = (string) $p['text'];
        $both                   = (bool) ($p['both'] ?? false);
        $strings                = self::readIni($file);

        if ($both) {
            $this->services->gateway()->requireItem($ctx, 'overrides', Features::WRITE, ($client === 'site' ? 'administrator' : 'site') . ':' . strtolower($lang));
        }

        /** @var \Joomla\Component\Languages\Administrator\Model\OverrideModel $model */
        $model = $this->model('com_languages', 'Override');
        $model->setState('filter.client', $client);
        $model->setState('filter.language', $lang);
        Form::addFormPath(JPATH_ADMINISTRATOR . '/components/com_languages/forms');
        $form = $model->getForm([], false);
        $data = ['key' => $key, 'override' => $text, 'both' => $both ? 'true' : ''];
        $valid = $model->validate($form, $data);

        if ($valid === false) {
            throw new ApiException(422, 'validation_failed', $this->modelError($model));
        }

        $result = [
            'key' => $key, 'client' => $client, 'language' => $lang, 'both' => $both,
            'action' => isset($strings[$key]) ? 'update' : 'create',
            'from' => $strings[$key] ?? null, 'to' => $valid['override'] ?? $text,
        ];

        if ($ctx->dryRun) {
            return $result;
        }

        $files = [$file];

        if ($both) {
            $files[] = ($client === 'site' ? JPATH_ADMINISTRATOR : JPATH_SITE) . '/language/overrides/' . $lang . '.override.ini';
        }

        foreach ($files as $f) {
            self::readIni($f);
            $this->services->backups()->backupFile($ctx, $f, $this->rel($f));
        }

        // The model reads the client as 0/1 when running in the API application
        $model->setState('filter.client', $client === 'administrator' ? 1 : 0);
        $saveData = ['key' => $valid['key'] ?? $key, 'override' => $valid['override'] ?? $text, 'both' => $both, 'id' => isset($strings[$key]) ? $key : ''];

        if (!$model->save($saveData)) {
            throw new ApiException(422, 'save_failed', $this->modelError($model));
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(array $p, Context $ctx): array
    {
        $this->requireAcl('core.delete', 'com_languages');
        [$client, $lang, $file] = $this->target($p, $ctx, Features::WRITE);
        $key                    = self::checkKey((string) $p['key']);
        $strings                = self::readIni($file);

        if (!isset($strings[$key])) {
            throw ApiException::notFound('COM_SITEMANAGER_ERR_OVERRIDE_NOT_FOUND');
        }

        $result = ['key' => $key, 'client' => $client, 'language' => $lang, 'deleted' => true, 'text' => $strings[$key]];

        if ($ctx->dryRun) {
            return $result;
        }

        $this->services->backups()->backupFile($ctx, $file, $this->rel($file));
        $model = $this->overridesModel($client, $lang);

        if ($model->delete([$key]) === false) {
            throw new ApiException(422, 'delete_failed', $this->modelError($model));
        }

        return $result;
    }

    /**
     * Read an override file fresh. Joomla caches parsed ini files by modification time (one-second resolution),
     * so two changes within a second would otherwise read stale data: drop that cache first.
     *
     * @return array<string, string>
     */
    private static function readIni(string $file): array
    {
        $name = ltrim(str_replace([JPATH_ROOT, '/'], ['', '-'], $file), '-');

        foreach (array_unique([JPATH_CACHE, JPATH_SITE . '/cache', JPATH_ADMINISTRATOR . '/cache']) as $cache) {
            foreach (glob($cache . '/language/' . $name . '.*.php') ?: [] as $f) {
                @unlink($f);
            }
        }

        clearstatcache(true, $file);

        return LanguageHelper::parseIniFile($file);
    }
}

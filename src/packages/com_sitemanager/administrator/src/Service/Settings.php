<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;

use Joomla\Registry\Registry;

/**
 * Typed access to the component options (Components > Site Manager > Settings).
 */
class Settings
{
    public const DEFAULT_FILE_TYPES = 'css,scss,less,js,json,txt,md,html,svg,jpg,jpeg,png,webp,avif,gif,ico,mp4,webm,mp3,pdf,woff,woff2,ttf,otf,zip';

    public const DEFAULT_CONSOLE = ['cache:clean', 'extension:list', 'core:update:check', 'update:extensions:check', 'site:down', 'site:up', 'scheduler:list', 'scheduler:run'];

    public function __construct(private readonly Registry $params)
    {
    }

    public function registry(): Registry
    {
        return $this->params;
    }

    /**
     * The "Allowed user groups" setting of versions before 0.2.0. Only read once, to convert those settings into
     * permissions per user group.
     *
     * @return list<int>
     */
    public function legacyAllowedGroups(): array
    {
        $groups = array_values(array_filter(array_map('intval', (array) $this->params->get('allowed_groups', [8]))));

        return $groups ?: [8];
    }

    /**
     * @return list<string>
     */
    public function ipAllowlist(): array
    {
        return $this->lines((string) $this->params->get('ip_allowlist', ''));
    }

    public function allowHttpLocalhost(): bool
    {
        return (bool) $this->params->get('allow_http_localhost', 0);
    }

    public function rateLimit(): int
    {
        return max(1, (int) $this->params->get('rate_limit', 120));
    }

    /**
     * The options were saved at least once with this version (the options form carries a hidden marker).
     */
    private function saved(): bool
    {
        return (int) $this->params->get('settings_saved', 0) === 1;
    }

    /**
     * Site templates ticked as allowed areas. null = never saved (use the default template).
     *
     * @return list<string>|null
     */
    public function templateAreas(): ?array
    {
        $value = $this->params->get('area_templates', null);

        if ($value === null || $value === '') {
            // Saved with every box unticked (browsers send nothing then): no template at all
            return $this->saved() ? [] : null;
        }

        return array_values(array_filter(array_map('strval', (array) $value)));
    }

    /**
     * Extra folders in the site root, relative paths.
     *
     * @return list<string>
     */
    public function extraAreas(): array
    {
        return $this->lines((string) $this->params->get('area_extra', ''));
    }

    public function mediaAreaEnabled(): bool
    {
        return (bool) $this->params->get('area_images', 1);
    }

    /**
     * @return list<string>
     */
    public function fileTypes(): array
    {
        $raw   = (string) $this->params->get('file_types', self::DEFAULT_FILE_TYPES);
        $types = preg_split('/[\s,;]+/', strtolower($raw)) ?: [];

        return array_values(array_unique(array_filter(array_map(static fn ($t) => ltrim(trim($t, " \f\n\r\t\v\0"), '.'), $types))));
    }

    public function maxTextBytes(): int
    {
        return (int) round(max(0.1, (float) $this->params->get('max_text_mb', 10)) * 1048576);
    }

    public function maxLargeBytes(): int
    {
        return (int) round(max(0.1, (float) $this->params->get('max_large_mb', 200)) * 1048576);
    }

    public function backupDays(): int
    {
        return max(0, (int) $this->params->get('backup_days', 30));
    }

    public function backupCopies(): int
    {
        return max(0, (int) $this->params->get('backup_copies', 1000));
    }

    /** The largest total size of the backups, in bytes (0: no limit) */
    public function backupMaxBytes(): int
    {
        return max(0, (int) $this->params->get('backup_max_mb', 0)) * 1048576;
    }

    public function logDays(): int
    {
        return max(1, (int) $this->params->get('log_days', 90));
    }

    public function emailAlerts(): bool
    {
        return (bool) $this->params->get('email_alerts', 0);
    }

    /** 'code' (two-step code) or 'approval' (admin approves in the Joomla admin) */
    public function confirmMode(): string
    {
        return $this->params->get('confirm_mode', 'approval') === 'code' ? 'code' : 'approval';
    }

    public function approvalHours(): int
    {
        return max(1, (int) $this->params->get('approval_hours', 24));
    }

    /** 'empty' (only empty folders can be deleted) or 'whole' */
    public function folderDelete(): string
    {
        return $this->params->get('folder_delete', 'empty') === 'whole' ? 'whole' : 'empty';
    }

    /**
     * @return list<string>
     */
    public function consoleCommands(): array
    {
        $value = $this->params->get('console_commands', null);

        if ($value === null) {
            return $this->saved() ? [] : self::DEFAULT_CONSOLE;
        }

        return array_values(array_filter(array_map('strval', (array) $value)));
    }

    public function phpCli(): string
    {
        return trim((string) $this->params->get('php_cli', ''), " \f\n\r\t\v\0");
    }

    public function dbRowLimit(): int
    {
        return max(1, min(100000, (int) $this->params->get('db_row_limit', 1000)));
    }

    public function dbTimeLimit(): int
    {
        return max(1, min(300, (int) $this->params->get('db_time_limit', 10)));
    }

    public function keepBackupsOnUninstall(): bool
    {
        return (bool) $this->params->get('keep_backups_on_uninstall', 1);
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        $parts = preg_split('/[\r\n,]+/', $text) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn ($l) => $l !== ''));
    }
}

<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\Actions;
use Aboarken\Component\Sitemanager\Administrator\Service\Mcp\McpServer;
use Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder\AdapterRegistry;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\LockoutGuard;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\ProtectedList;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * The shared service layer, used by the REST API, the MCP server, the admin screens and the system plugin.
 */
class Services
{
    private array $instances = [];

    private static ?self $default = null;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Registry $params,
        private readonly string $root,
        private readonly string $secret
    ) {
    }

    /**
     * The service layer of the running Joomla site.
     */
    public static function joomla(): self
    {
        if (self::$default === null) {
            $app = Factory::getApplication();
            self::$default = new self(
                Factory::getContainer()->get(DatabaseInterface::class),
                ComponentHelper::getParams('com_sitemanager'),
                rtrim(str_replace('\\', '/', JPATH_ROOT), '/'),
                (string) $app->get('secret')
            );
        }

        return self::$default;
    }

    private function once(string $key, \Closure $make): mixed
    {
        return $this->instances[$key] ??= $make();
    }

    public function db(): DatabaseInterface
    {
        return $this->db;
    }

    public function root(): string
    {
        return $this->root;
    }

    public function settings(): Settings
    {
        return $this->once('settings', fn () => new Settings($this->params));
    }

    public function state(): StateStore
    {
        return $this->once('state', fn () => new StateStore($this->db, $this->root . '/sitemanager.stop'));
    }

    public function permissions(): Permissions
    {
        return $this->once('permissions', fn () => new Permissions($this->state(), $this->settings()->legacyAllowedGroups()));
    }

    public function log(): ActivityLog
    {
        return $this->once('log', fn () => new ActivityLog($this->db));
    }

    public function backups(): BackupManager
    {
        return $this->once('backups', function () {
            $b = new BackupManager($this->db, $this->root, $this->secret);
            $b->setRowGuard(fn (Context $ctx, string $table, array $rows) => (new Security\AccountGuard($this->permissions()))->requireRestorable($ctx, $this->db, $table, $rows));
            $b->setActionRunner(function (string $action, array $params, object $backup, Context $ctx) {
                $inner           = clone $ctx;
                $inner->internal = true;
                $inner->backupIds = [];
                // The gateway takes dry_run from the parameters: carry the restore's own dry run over, so that the
                // summary behind a confirmation (and a dry-run restore) never really runs the undo action.
                unset($params['confirm'], $params['dry_run']);

                if ($ctx->dryRun && ($this->catalog()->get($action)?->write ?? false)) {
                    $params['dry_run'] = true;
                }
                $response        = $this->gateway()->run($action, $params, $inner, true);

                if ($response->isError()) {
                    $body = \is_array($response->body) ? $response->body : [];

                    throw new ApiException($response->status, (string) ($body['error']['code'] ?? 'restore_failed'), (string) ($body['error']['message'] ?? Lang::t('COM_SITEMANAGER_ERR_RESTORE_FAILED')));
                }

                return \is_array($response->body) ? ($response->body['data'] ?? null) : null;
            });

            // Undo follows today's switches: a file comes back only where the caller could write it now.
            // Restores started by an administrator in the Joomla backend are not limited by the API switches.
            $b->setRestoreGuard(function (object $backup, string $rel, bool $isDir, Context $ctx): void {
                $feature = (string) $backup->feature;

                if ($ctx->transport === 'admin' || !\in_array($feature, ['files', 'templates', 'php'], true)) {
                    return;
                }

                $this->files()->resolve($ctx, $rel, $feature, true, $isDir, $isDir);
            });

            return $b;
        });
    }

    public function confirmations(): Confirmations
    {
        return $this->once('confirmations', fn () => new Confirmations($this->db, $this->settings()->confirmMode(), $this->settings()->approvalHours()));
    }

    public function rateLimiter(): RateLimiter
    {
        return $this->once('rate', fn () => new RateLimiter($this->db));
    }

    public function alerts(): Alerts
    {
        return $this->once('alerts', fn () => new Alerts($this->db, $this->settings()->emailAlerts()));
    }

    public function areas(): Areas
    {
        return $this->once('areas', fn () => new Areas($this->db, $this->settings(), $this->root));
    }

    public function files(): FileService
    {
        return $this->once('files', fn () => new FileService($this, $this->root));
    }

    /**
     * The secrets of this site by value, taken out of every response (see SecretValues).
     */
    public function secretValues(): Security\SecretValues
    {
        return $this->once('secretValues', fn () => new Security\SecretValues($this->root, $this->db));
    }

    public function gateway(): Gateway
    {
        return $this->once('gateway', fn () => new Gateway($this));
    }

    public function mcp(): McpServer
    {
        return $this->once('mcp', fn () => new McpServer($this));
    }

    public function pageBuilders(): AdapterRegistry
    {
        return $this->once('builders', fn () => new AdapterRegistry($this->db, $this->root));
    }

    public function protectedList(): ProtectedList
    {
        return $this->once('protected', fn () => new ProtectedList(
            ['site' => $this->areas()->defaultTemplate(0), 'administrator' => $this->areas()->defaultTemplate(1)],
            static function (string $type, string $element, int $clientId, string $folder): bool {
                try {
                    return ExtensionHelper::checkIfCoreExtension($type, $element, $clientId, $folder);
                } catch (\Throwable) {
                    return false;
                }
            }
        ));
    }

    public function lockout(Context $ctx): LockoutGuard
    {
        return new LockoutGuard($ctx->userId);
    }

    public function catalog(): Catalog
    {
        return $this->once('catalog', fn () => new Catalog([
            new Actions\SystemActions($this),
            new Actions\SiteInfoActions($this),
            new Actions\HealthActions($this),
            new Actions\CacheActions($this),
            new Actions\FilesActions($this),
            new Actions\TemplatesActions($this),
            new Actions\ContentActions($this),
            new Actions\MenusActions($this),
            new Actions\ModulesActions($this),
            new Actions\PagesActions($this),
            new Actions\ExtensionsActions($this),
            new Actions\OverridesActions($this),
            new Actions\RedirectsActions($this),
            new Actions\TasksActions($this),
            new Actions\UsersActions($this),
            new Actions\ConfigActions($this),
            new Actions\MaintenanceActions($this),
            new Actions\UpdatesActions($this),
            new Actions\InstallerActions($this),
            new Actions\CoreUpdateActions($this),
            new Actions\PhpActions($this),
            new Actions\DatabaseActions($this),
            new Actions\ConsoleActions($this),
        ]));
    }

    /**
     * Housekeeping: retention of log, backups, confirmations, rate-limit buckets.
     */
    public function housekeeping(): void
    {
        try {
            $this->log()->purge($this->settings()->logDays());
            $this->backups()->cleanup($this->settings()->backupDays(), $this->settings()->backupCopies());
            $this->confirmations()->purge();
            $this->rateLimiter()->purge();
        } catch (\Throwable) {
        }
    }
}

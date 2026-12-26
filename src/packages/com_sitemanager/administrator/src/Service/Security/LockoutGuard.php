<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * Lock-out protection: refuses any change that would lock the administrator out.
 */
final class LockoutGuard
{
    public const SUPER_USER_GROUP_DEFAULT = 8;

    /**
     * Configuration keys that are never changed through the API (they would break the site or the API login).
     */
    public const FORBIDDEN_CONFIG = [
        'secret', 'dbtype', 'host', 'user', 'password', 'db', 'dbprefix', 'dbencryption', 'dbsslverifyservercert',
        'dbsslkey', 'dbsslcert', 'dbsslca', 'dbsslcipher', 'log_path', 'tmp_path', 'live_site',
        // "sendmail" is the path of a program that Joomla starts for every e-mail: a free program path is a shell
        'sendmail',
        // Where files are written, which proxy is trusted for addresses, and where outgoing requests go
        'cache_path', 'session_filesystem_path', 'behind_loadbalancer', 'proxy_enable', 'proxy_host', 'proxy_port', 'proxy_user', 'proxy_pass',
        // Servers that Joomla sends a stored password to, or keeps sessions on: another host would receive the SMTP
        // password with the next e-mail (and every "forgot password" mail), or the administrators' sessions
        // Turning mail off would silence Site Manager's alerts and Joomla's own notices
        'mailonline',
        'mailer', 'smtphost', 'smtpport', 'smtpsecure', 'smtpauth', 'smtpuser',
        // Joomla 6.2 and later: the client secret and the refresh token are sent to the address in here
        'smtp_oauth2_client_id', 'smtp_oauth2_client_secret', 'smtp_oauth2_refresh_token', 'smtp_oauth2_scope', 'smtp_oauth2_authorize_url',
        'smtp_oauth2_token_url', 'smtp_oauth2_token_issued_at',
        'session_handler', 'session_redis_server_host', 'session_redis_server_port', 'session_memcached_server_host', 'session_memcached_server_port',
        'redis_server_host', 'redis_server_port', 'memcached_server_host', 'memcached_server_port',
    ];

    /** Secrets: never returned, only "set" or "not set". */
    public const SECRET_CONFIG = ['password', 'secret', 'smtppass', 'proxy_pass', 'redis_server_auth', 'session_redis_server_auth', 'memcached_server_auth', 'dbsslkey'];

    /**
     * @param  int  $tokenUserId  The user whose API token is in use
     */
    public function __construct(private readonly int $tokenUserId)
    {
    }

    /**
     * A change to a user account.
     *
     * @param  int         $targetId          The user being changed
     * @param  array       $changes           Keys: password, block, groups (list<int>|null), delete (bool), activation
     * @param  bool        $targetIsSuper     The target is (now) a Super User
     * @param  int         $activeSuperUsers  Number of active (not blocked) Super Users, the target included
     * @param  bool        $groupsKeepSuper   The new groups still contain a Super User group
     */
    public function checkUserChange(int $targetId, array $changes, bool $targetIsSuper, int $activeSuperUsers, bool $groupsKeepSuper = true): void
    {
        $isSelf = $targetId === $this->tokenUserId;

        if ($isSelf) {
            if (!empty($changes['delete'])) {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_SELF_DELETE');
            }

            if (!empty($changes['block'])) {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_SELF_BLOCK');
            }

            if (isset($changes['password']) && $changes['password'] !== '') {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_SELF_PASSWORD');
            }

            if (\array_key_exists('groups', $changes) && $changes['groups'] !== null) {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_SELF_GROUPS');
            }

            if (!empty($changes['activation']) || !empty($changes['requireReset'])) {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_SELF_BLOCK');
            }
        }

        if ($targetIsSuper && $activeSuperUsers <= 1) {
            $removesSuper = !empty($changes['delete']) || !empty($changes['block']) || !empty($changes['activation'])
                || (\array_key_exists('groups', $changes) && $changes['groups'] !== null && !$groupsKeepSuper);

            if ($removesSuper) {
                throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_LAST_SUPER');
            }
        }
    }

    /**
     * A change to the global configuration.
     *
     * @param  array<string, mixed>  $changes
     */
    public function checkConfigChange(array $changes): void
    {
        foreach (array_keys($changes) as $key) {
            if (\in_array(strtolower((string) $key), self::FORBIDDEN_CONFIG, true) || str_starts_with(strtolower((string) $key), 'smtp_oauth2_')) {
                throw new ApiException(403, 'config_forbidden', Lang::t('COM_SITEMANAGER_ERR_CONFIG_FORBIDDEN', (string) $key));
            }
        }

        // The mail function may be switched between PHP mail and SMTP, never to a local program
        if (\array_key_exists('mailer', $changes) && !\in_array($changes['mailer'], ['mail', 'smtp'], true)) {
            throw new ApiException(403, 'config_forbidden', Lang::t('COM_SITEMANAGER_ERR_CONFIG_FORBIDDEN', 'mailer=' . mb_substr((string) (\is_scalar($changes['mailer']) ? $changes['mailer'] : '?'), 0, 20)));
        }

        // Turning the API itself or the session off would lock the API client and the admin out
        if (\array_key_exists('session_handler', $changes) && !\in_array($changes['session_handler'], ['database', 'filesystem', 'apcu', 'memcached', 'redis', 'none'], true)) {
            throw new ApiException(422, 'invalid', Lang::t('COM_SITEMANAGER_ERR_CONFIG_VALUE', 'session_handler'));
        }
    }

    /**
     * A user group change: Super User groups (core.admin) cannot be deleted while they hold the last Super User.
     */
    public function checkGroupDelete(bool $groupIsSuper, int $superUsersOutsideGroup): void
    {
        if ($groupIsSuper && $superUsersOutsideGroup < 1) {
            throw $this->refuse('COM_SITEMANAGER_ERR_LOCKOUT_LAST_SUPER');
        }
    }

    private function refuse(string $key): ApiException
    {
        return new ApiException(423, 'lockout', Lang::t($key));
    }
}

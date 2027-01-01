<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Api\Controller;

\defined('_JEXEC') or die;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiUser;
use Aboarken\Component\Sitemanager\Administrator\Service\JoomlaRights;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\BinaryResult;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Mcp\McpServer;
use Aboarken\Component\Sitemanager\Administrator\Service\Response;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\AuthHeader;
use Aboarken\Component\Sitemanager\Administrator\Service\Security\RequestInfo;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;

/**
 * The REST API and the MCP endpoint. Both hand every request to the shared service layer (Gateway).
 */
class SitemanagerController extends BaseController
{
    /**
     * REST: one action per route. The action name comes from the route (see the Web Services plugin).
     */
    public function run(): void
    {
        $services = Services::joomla();
        $action   = (string) $this->routeVar('sm_action', 'cmd');
        $ctx      = $this->context('rest');
        $def      = $services->catalog()->get($action);

        $params = $this->queryParams();
        $body   = $this->rawBody();
        $type   = strtolower((string) $this->input->server->getString('CONTENT_TYPE', ''));

        if ($body !== '') {
            if (str_contains($type, 'json') || $type === '') {
                $json = json_decode($body, true);

                if (!\is_array($json)) {
                    $this->send(new Response(400, ['ok' => false, 'error' => ['status' => 400, 'code' => 'invalid_json', 'message' => Lang::t('COM_SITEMANAGER_ERR_JSON')]]));

                    return;
                }

                $params = array_merge($params, $json);
            } elseif ($def !== null && isset($def->params['content'])) {
                // Raw upload (e.g. PUT file with Content-Type: image/png)
                $params['content']  = base64_encode($body);
                $params['encoding'] = 'base64';
            } else {
                $this->send(new Response(415, ['ok' => false, 'error' => ['status' => 415, 'code' => 'unsupported_media_type', 'message' => Lang::t('COM_SITEMANAGER_ERR_CONTENT_TYPE')]]));

                return;
            }
        }

        if ($def !== null) {
            foreach (array_keys($def->pathVars) as $var) {
                $value = $this->routeVar($var, 'raw');

                if ($value !== null) {
                    $params[$var] = $value;
                }
            }
        }

        $this->send($this->withSiteManagerRights($ctx, fn () => $services->gateway()->run($action, $params, $ctx)));
    }

    /**
     * MCP endpoint (Streamable HTTP transport).
     */
    public function mcp(): void
    {
        $services = Services::joomla();
        $method   = $this->input->getMethod();

        if ($method !== 'POST') {
            // No server-initiated stream and no sessions to end
            $this->app->setHeader('Allow', 'POST', true);
            $this->sendJson(405, McpServer::error(null, -32000, 'Method not allowed: use POST'));

            return;
        }

        // Protect against DNS rebinding: a browser Origin must be this site
        $origin = (string) $this->input->server->getString('HTTP_ORIGIN', '');

        if ($origin !== '' && !$this->originAllowed($origin)) {
            $this->sendJson(403, McpServer::error(null, -32000, 'Origin not allowed'));

            return;
        }

        $version = (string) $this->input->server->getString('HTTP_MCP_PROTOCOL_VERSION', '');

        if ($version !== '' && !\in_array($version, McpServer::PROTOCOL_VERSIONS, true)) {
            $this->sendJson(400, McpServer::error(null, -32600, 'Unsupported MCP-Protocol-Version'));

            return;
        }

        $raw = $this->rawBody();
        $ctx = $this->context('mcp');

        try {
            $services->gateway()->preflight($ctx);
        } catch (\Throwable $e) {
            if (!$e instanceof ApiException) {
                // Never let Joomla's own error page (with details) answer instead of the masked error
                $e = new ApiException(500, 'server_error', \Aboarken\Component\Sitemanager\Administrator\Service\Lang::t('COM_SITEMANAGER_ERR_SERVER'), [], $e);
            }

            $services->gateway()->refuse($e, $ctx, 'mcp');
            $this->sendJson($e->status, McpServer::refusal($raw, $e), $e->status === 429 && isset($e->details['retry_after']) ? ['Retry-After' => (string) $e->details['retry_after']] : []);

            return;
        }

        $result = $this->withSiteManagerRights($ctx, fn () => $services->mcp()->handle($raw, $ctx));

        if ($result['body'] === null) {
            $this->sendJson(202, null);

            return;
        }

        $this->sendJson($result['status'], $result['body']);
    }

    /**
     * Route variables: Joomla puts them in the POST data for POST requests, in the request data otherwise.
     */
    private function routeVar(string $name, string $filter): mixed
    {
        // Joomla puts route variables into the POST data for POST requests and into the GET data otherwise.
        // Read that place first, so "?sm_action=" in the URL cannot replace the action of the route.
        $post  = $this->input->getMethod() === 'POST';
        $value = $post ? $this->input->post->get($name, null, $filter) : null;

        if ($value === null || $value === '') {
            $value = $this->input->get($name, null, $filter);
        }

        return $value;
    }

    private function context(string $transport): Context
    {
        $user   = $this->app->getIdentity();
        $groups = array_values(array_map('intval', $user ? $user->getAuthorisedGroups() : []));
        $client = RequestInfo::clientIp($_SERVER, $this->behindProxy());

        $ctx = new Context(
            userId: (int) ($user->id ?? 0),
            username: (string) ($user->username ?? ''),
            groups: $groups,
            ip: $client['ip'],
            transport: $transport,
            tokenHash: hash('sha256', $this->token()),
            https: RequestInfo::isHttps($_SERVER, $this->behindProxy()),
            forwarded: $client['forwarded']
        );

        $ctx->byToken   = $this->isOwnToken($ctx->userId);
        $ctx->ownGroups = array_values(array_map('intval', $user ? (array) $user->groups : []));

        // Joomla 4 and older Joomla 5 releases do not check "core.api" on a component themselves
        $ctx->apiAllowed = !$user || !$user->id || $user->authorise('core.admin') || $user->authorise('core.api', 'com_sitemanager');

        // The system plugin refuses Joomla's own config route for Site Manager, guards the security options and, on
        // Joomla versions without the "core.api" check, keeps the assistant's token off Joomla's own web services
        $ctx->pluginOn = PluginHelper::isEnabled('system', 'sitemanager');

        return $ctx;
    }

    /**
     * The request was let in by the user's API token, not by a username and password.
     */
    private function isOwnToken(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }

        $db   = Services::joomla()->db();
        $rows = $db->setQuery(
            $db->createQuery()->select($db->quoteName(['profile_key', 'profile_value']))->from($db->quoteName('#__user_profiles'))
                ->where($db->quoteName('user_id') . ' = ' . $userId)
                ->where($db->quoteName('profile_key') . ' IN (' . $db->quote('joomlatoken.token') . ', ' . $db->quote('joomlatoken.enabled') . ')')
        )->loadAssocList('profile_key', 'profile_value');

        return !empty($rows['joomlatoken.enabled'])
            && AuthHeader::belongsTo($this->token(), $userId, (string) ($rows['joomlatoken.token'] ?? ''), (string) $this->app->get('secret'));
    }

    /**
     * Run Site Manager's handling of the request with its permissions standing in for Joomla's rights to create,
     * edit, publish and delete (see JoomlaRights), then put Joomla's own user back: nothing is stored in Joomla's
     * permissions, and code that runs after (other plugins, the response) sees only Joomla's own rights.
     *
     * @template T
     * @param  \Closure(): T  $handle
     *
     * @return T
     */
    private function withSiteManagerRights(Context $ctx, \Closure $handle): mixed
    {
        $user = $this->app->getIdentity();

        if (!$user || !$user->id || !$ctx->groups || $user instanceof ApiUser) {
            return $handle();
        }

        $permissions = Services::joomla()->permissions();
        $groups      = $ctx->groups;
        $api         = ApiUser::from(
            $user,
            static fn (string $action, ?string $asset): bool => JoomlaRights::allows($permissions, $groups, $action, $asset),
            static function () use ($permissions, $groups): array {
                $db     = Services::joomla()->db();
                $tree   = $db->setQuery($db->createQuery()->select($db->quoteName(['id', 'title', 'parent_id']))->from($db->quoteName('#__usergroups')))->loadAssocList('id');
                $levels = $db->setQuery($db->createQuery()->select($db->quoteName(['id', 'rules']))->from($db->quoteName('#__viewlevels')))->loadAssocList('id', 'rules');

                return JoomlaRights::viewLevels(
                    $permissions,
                    $groups,
                    array_map(static fn (array $g): array => ['title' => (string) $g['title'], 'parent_id' => (int) $g['parent_id']], $tree),
                    array_map(static fn (?string $r): array => array_map('intval', (array) json_decode((string) $r, true)), $levels)
                );
            }
        );
        $session     = $this->app->getSession();
        // The deprecated Factory::getUser() reads the user from the session: the same user for both ways in.
        // The API's session lives in memory only (it is never stored), and the user is put back below.
        $stored      = $session->get('user');

        $this->app->loadIdentity($api);
        $session->set('user', $api);

        try {
            return $handle();
        } finally {
            $this->app->loadIdentity($user);
            $session->set('user', $stored);
        }
    }

    private function token(): string
    {
        return AuthHeader::token($this->input->server);
    }

    private function behindProxy(): bool
    {
        // Global Configuration > Server > Behind Load Balancer
        return (int) $this->app->get('behind_loadbalancer', 0) === 1;
    }

    private function originAllowed(string $origin): bool
    {
        $o    = parse_url($origin);
        $site = Uri::getInstance();

        return \is_array($o) && isset($o['host']) && strcasecmp($o['host'], (string) $site->getHost()) === 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function queryParams(): array
    {
        $qs = (string) $this->input->server->getString('QUERY_STRING', '');
        $out = [];
        parse_str($qs, $out);

        return \is_array($out) ? $out : [];
    }

    private function rawBody(): string
    {
        $raw = file_get_contents('php://input');

        return \is_string($raw) ? $raw : '';
    }

    private function send(Response $response): void
    {
        if ($response->body instanceof BinaryResult) {
            $this->sendBinary($response->body, $response->headers);

            return;
        }

        $this->sendJson($response->status, $response->body, $response->headers);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function sendJson(int $status, mixed $body, array $headers = []): void
    {
        $this->app->setHeader('Status', (string) $status, true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);

        foreach ($headers as $k => $v) {
            $this->app->setHeader($k, $v, true);
        }

        if ($body === null) {
            $this->app->setHeader('Content-Length', '0', true);
            $this->app->sendHeaders();
            $this->app->close();
        }

        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo $json;
        $this->app->close();
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function sendBinary(BinaryResult $bin, array $headers): void
    {
        $this->app->setHeader('Status', '200', true);
        $this->app->setHeader('Content-Type', $bin->mime, true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="' . str_replace(['"', "\r", "\n"], '', $bin->filename) . '"', true);
        $this->app->setHeader('Content-Length', (string) $bin->size(), true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);

        foreach ($headers as $k => $v) {
            $this->app->setHeader($k, $v, true);
        }

        $this->app->sendHeaders();

        if ($bin->file !== null) {
            readfile($bin->file);
        } else {
            echo $bin->data;
        }

        $bin->cleanup();
        $this->app->close();
    }
}

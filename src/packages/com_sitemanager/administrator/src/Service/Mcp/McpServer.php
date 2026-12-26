<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Mcp;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\BinaryResult;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;

/**
 * Remote MCP server (Streamable HTTP transport, JSON-RPC 2.0).
 *
 * The server is stateless: every POST carries one JSON-RPC message (or a batch, for older clients) and gets a single
 * JSON answer (Content-Type: application/json). There is no server-to-client stream, so GET answers 405.
 *
 * The list of tools always matches the switchboard: tools of features that are Off are not listed, Read only
 * features list only their read tools.
 */
class McpServer
{
    public const SERVER_NAME = 'joomla-sitemanager';

    public const SERVER_VERSION = '1.4.2';

    /** Newest first */
    public const PROTOCOL_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];

    /** Largest binary answer sent through MCP (base64) */
    public const MAX_BINARY = 20 * 1048576;

    /** Most messages in one JSON-RPC batch */
    public const MAX_BATCH = 20;

    public function __construct(private readonly Services $services)
    {
    }

    /**
     * Handle the body of one HTTP POST.
     *
     * @return array{status: int, body: array<mixed>|null}
     */
    public function handle(string $raw, Context $ctx): array
    {
        $message = json_decode($raw, true);

        if ($raw === '' || json_last_error() !== JSON_ERROR_NONE || !\is_array($message)) {
            return ['status' => 400, 'body' => self::error(null, -32700, 'Parse error')];
        }

        // Batch (JSON-RPC 2.0 / protocol 2025-03-26)
        if (array_is_list($message) && $message !== []) {
            if (\count($message) > self::MAX_BATCH) {
                return ['status' => 400, 'body' => self::error(null, -32600, 'Batch too large: at most ' . self::MAX_BATCH . ' messages')];
            }

            $out = [];

            foreach ($message as $i => $m) {
                if ($i > 0 && \is_array($m) && isset($m['method']) && \array_key_exists('id', $m)) {
                    try {
                        $this->services->gateway()->requireRunning();
                    } catch (ApiException $e) {
                        $out[] = self::error(\is_string($m['id']) || \is_int($m['id']) ? $m['id'] : null, -32000, $e->getMessage(), ['code' => $e->errorCode] + $e->details);
                        continue;
                    }
                }

                // Every message of a batch counts for the rate limit (the first was counted with the request)
                if ($i > 0 && \is_array($m) && isset($m['method']) && \array_key_exists('id', $m)) {
                    try {
                        $this->services->gateway()->countRequest($ctx);
                    } catch (ApiException $e) {
                        $out[] = self::error(\is_string($m['id']) || \is_int($m['id']) ? $m['id'] : null, -32000, $e->getMessage(), ['code' => $e->errorCode] + $e->details);
                        continue;
                    }
                }

                $r = \is_array($m) ? $this->handleOne($m, $ctx) : self::error(null, -32600, 'Invalid Request');

                if ($r !== null) {
                    $out[] = $r;
                }
            }

            return $out ? ['status' => 200, 'body' => $out] : ['status' => 202, 'body' => null];
        }

        $r = $this->handleOne($message, $ctx);

        return $r === null ? ['status' => 202, 'body' => null] : ['status' => 200, 'body' => $r];
    }

    /**
     * @param  array<string, mixed>  $m
     *
     * @return array<string, mixed>|null  null for notifications and responses
     */
    public function handleOne(array $m, Context $ctx): ?array
    {
        if (($m['jsonrpc'] ?? null) !== '2.0') {
            return self::error($m['id'] ?? null, -32600, 'Invalid Request');
        }

        $hasId = \array_key_exists('id', $m);
        $id    = $m['id'] ?? null;

        // Responses from the client (we never send requests) and notifications get no answer
        if (!isset($m['method'])) {
            return null;
        }

        $method = (string) $m['method'];
        $params = \is_array($m['params'] ?? null) ? $m['params'] : [];

        if (!$hasId) {
            return null;
        }

        if ($id !== null && !\is_string($id) && !\is_int($id)) {
            return self::error(null, -32600, 'Invalid Request');
        }

        try {
            $result = match ($method) {
                'initialize'               => $this->initialize($params),
                'ping'                     => new \stdClass(),
                'tools/list'               => $this->toolsList($ctx),
                'tools/call'               => $this->toolsCall($params, $ctx),
                'resources/list'           => ['resources' => []],
                'resources/templates/list' => ['resourceTemplates' => []],
                'prompts/list'             => ['prompts' => []],
                'logging/setLevel'         => new \stdClass(),
                default                    => throw new McpError(-32601, 'Method not found: ' . mb_substr($method, 0, 100)),
            };
        } catch (McpError $e) {
            return self::error($id, $e->getCode(), $e->getMessage(), $e->data);
        } catch (\Throwable $e) {
            return self::error($id, -32603, 'Internal error');
        }

        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    public static function negotiate(?string $requested): string
    {
        return $requested !== null && \in_array($requested, self::PROTOCOL_VERSIONS, true) ? $requested : self::PROTOCOL_VERSIONS[0];
    }

    /**
     * @param  array<string, mixed>  $params
     *
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        return [
            'protocolVersion' => self::negotiate(isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : null),
            'capabilities'    => [
                'tools' => ['listChanged' => false],
            ],
            'serverInfo' => [
                'name'    => self::SERVER_NAME,
                'title'   => 'Site Manager for Joomla',
                'version' => self::SERVER_VERSION,
            ],
            'instructions' => Lang::tr('COM_SITEMANAGER_MCP_INSTRUCTIONS', 'This server manages a Joomla website. Call describe_site first to see which features are on. '
                . 'Every write tool accepts dry_run: true to preview the change without making it. Some actions need two-step confirmation: '
                . 'the first call returns confirmation_required with a confirm_code; show the summary to the user, then call the same tool again '
                . 'with the same arguments plus confirm set to that code. Every change is backed up and can be undone with log_restore.'),
        ];
    }

    /**
     * @return array{tools: list<array<string, mixed>>}
     */
    public function toolsList(Context $ctx): array
    {
        $gateway = $this->services->gateway();
        $tools   = [];

        foreach ($this->services->catalog()->all() as $def) {
            if ($gateway->isListed($def, $ctx)) {
                $tools[] = $this->describeTool($def);
            }
        }

        return ['tools' => $tools];
    }

    /**
     * @return array<string, mixed>
     */
    public function describeTool(ActionDefinition $def): array
    {
        $title = ucfirst(str_replace('_', ' ', $def->name));

        return [
            'name'        => $def->name,
            'title'       => $title,
            'description' => Lang::tr('COM_SITEMANAGER_TOOL_' . strtoupper($def->name), $def->description),
            'inputSchema' => $def->inputSchema(),
            'annotations' => [
                'title'           => $title,
                'readOnlyHint'    => !$def->write,
                'destructiveHint' => $def->write && $def->destructive,
                'idempotentHint'  => !$def->write || $def->idempotent,
                'openWorldHint'   => false,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     *
     * @return array<string, mixed>
     */
    private function toolsCall(array $params, Context $ctx): array
    {
        $name = (string) ($params['name'] ?? '');
        $args = $params['arguments'] ?? [];

        if ($name === '' || !\is_array($args)) {
            throw new McpError(-32602, 'Invalid params');
        }

        if ($this->services->catalog()->get($name) === null) {
            throw new McpError(-32602, 'Unknown tool: ' . mb_substr($name, 0, 100));
        }

        $response = $this->services->gateway()->run($name, $args, $ctx, true);

        if ($response->body instanceof BinaryResult) {
            $bin = $response->body;

            try {
                if ($bin->size() > self::MAX_BINARY) {
                    return self::toolResult(['ok' => false, 'error' => ['status' => 413, 'code' => 'too_large', 'message' => Lang::t('COM_SITEMANAGER_ERR_TOO_LARGE', self::MAX_BINARY / 1048576)]], true);
                }

                return [
                    'content' => [
                        ['type' => 'text', 'text' => json_encode(['ok' => true, 'filename' => $bin->filename, 'mime' => $bin->mime, 'size' => $bin->size(), 'encoding' => 'base64'])],
                        ['type' => 'resource', 'resource' => ['uri' => 'sitemanager://download/' . rawurlencode($bin->filename), 'mimeType' => $bin->mime, 'blob' => base64_encode($bin->bytes())]],
                    ],
                    'isError' => false,
                ];
            } finally {
                $bin->cleanup();
            }
        }

        $body = $response->body;

        // A confirmation request is not an error: the client must ask the user and call again
        $isError = $response->isError() && !\in_array($body['error']['code'] ?? '', ['confirmation_required', 'approval_required'], true);

        return self::toolResult($body, $isError);
    }

    /**
     * @param  array<string, mixed>  $body
     *
     * @return array<string, mixed>
     */
    private static function toolResult(array $body, bool $isError): array
    {
        $text = json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);

        return [
            'content'           => [['type' => 'text', 'text' => (string) $text]],
            'structuredContent' => $body,
            'isError'           => $isError,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function error(int|string|null $id, int $code, string $message, mixed $data = null): array
    {
        $error = ['code' => $code, 'message' => $message];

        if ($data !== null) {
            $error['data'] = $data;
        }

        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => $error];
    }

    /**
     * JSON-RPC answer for a request refused before any tool ran (API off, stop, IP, rate limit...).
     *
     * @return array<string, mixed>
     */
    public static function refusal(string $raw, ApiException $e): array
    {
        $m  = json_decode($raw, true);
        $id = \is_array($m) && isset($m['id']) && (\is_string($m['id']) || \is_int($m['id'])) ? $m['id'] : null;

        return self::error($id, -32001, $e->getMessage(), ['status' => $e->status, 'code' => $e->errorCode]);
    }
}

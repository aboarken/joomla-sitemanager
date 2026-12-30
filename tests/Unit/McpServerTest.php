<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Unit;

use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Features;
use Aboarken\Component\Sitemanager\Administrator\Service\Mcp\McpServer;
use Aboarken\Component\Sitemanager\Tests\Support\FakeActions;
use Aboarken\Component\Sitemanager\Tests\Support\TestServices;
use PHPUnit\Framework\TestCase;

final class McpServerTest extends TestCase
{
    private FakeActions $fake;

    private TestServices $s;

    private McpServer $mcp;

    protected function setUp(): void
    {
        $this->fake = new FakeActions();
        $this->s    = TestServices::make([], [$this->fake]);
        $this->mcp  = new McpServer($this->s);
    }

    private function rpc(array|string $message): array
    {
        $raw = \is_string($message) ? $message : json_encode($message);

        return $this->mcp->handle($raw, TestServices::context());
    }

    private function request(string $method, array $params = [], int|string $id = 1): array
    {
        $r = $this->rpc(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params]);
        self::assertSame(200, $r['status']);
        self::assertSame('2.0', $r['body']['jsonrpc']);
        self::assertSame($id, $r['body']['id']);

        return $r['body'];
    }

    /** @return array<string, array<string, mixed>> */
    private function tools(): array
    {
        $tools = $this->request('tools/list')['result']['tools'];

        return array_column($tools, null, 'name');
    }

    // ------------------------------------------------------------------ JSON-RPC basics

    public function testInitializeNegotiatesVersion(): void
    {
        $r = $this->request('initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => [], 'clientInfo' => ['name' => 't', 'version' => '1']]);
        self::assertSame('2025-06-18', $r['result']['protocolVersion']);
        self::assertSame(McpServer::SERVER_NAME, $r['result']['serverInfo']['name']);
        self::assertArrayHasKey('tools', $r['result']['capabilities']);
        self::assertNotEmpty($r['result']['instructions']);

        $r = $this->request('initialize', ['protocolVersion' => '1999-01-01']);
        self::assertSame('2025-11-25', $r['result']['protocolVersion']);

        $r = $this->request('initialize');
        self::assertSame(McpServer::PROTOCOL_VERSIONS[0], $r['result']['protocolVersion']);
    }

    public function testPing(): void
    {
        $r = $this->request('ping', [], 'abc');
        self::assertEquals(new \stdClass(), $r['result']);
        self::assertSame('{}', json_encode($r['result']));
    }

    public function testNotificationGetsNoBody(): void
    {
        $r = $this->rpc(['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);
        self::assertSame(['status' => 202, 'body' => null], $r);

        // A response from the client is accepted silently too
        $r = $this->rpc(['jsonrpc' => '2.0', 'id' => 5, 'result' => []]);
        self::assertSame(202, $r['status']);
    }

    public function testUnknownMethod(): void
    {
        $r = $this->request('nope/nothing');
        self::assertSame(-32601, $r['error']['code']);
    }

    public function testParseError(): void
    {
        foreach (['{not json', '', '"a string"', '42'] as $raw) {
            $r = $this->rpc($raw);
            self::assertSame(400, $r['status'], $raw);
            self::assertSame(-32700, $r['body']['error']['code']);
            self::assertNull($r['body']['id']);
        }
    }

    public function testInvalidRequest(): void
    {
        $r = $this->rpc(['jsonrpc' => '1.0', 'id' => 3, 'method' => 'ping']);
        self::assertSame(-32600, $r['body']['error']['code']);
        self::assertSame(3, $r['body']['id']);

        $r = $this->rpc(['jsonrpc' => '2.0', 'id' => ['x'], 'method' => 'ping']);
        self::assertSame(-32600, $r['body']['error']['code']);
    }

    public function testBatch(): void
    {
        $this->s->state()->set('master', 1);
        $r = $this->rpc([
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'],
            ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'],
            ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'nope'],
            'garbage',
        ]);
        self::assertSame(200, $r['status']);
        self::assertCount(3, $r['body']);
        self::assertSame(1, $r['body'][0]['id']);
        self::assertSame(-32601, $r['body'][1]['error']['code']);
        self::assertSame(-32600, $r['body'][2]['error']['code']);

        // Only notifications: nothing to answer
        $r = $this->rpc([['jsonrpc' => '2.0', 'method' => 'notifications/initialized']]);
        self::assertSame(202, $r['status']);
    }

    public function testEmptyListsForUnusedCapabilities(): void
    {
        self::assertSame([], $this->request('resources/list')['result']['resources']);
        self::assertSame([], $this->request('prompts/list')['result']['prompts']);
    }

    public function testRefusal(): void
    {
        $e = new ApiException(403, 'api_off', 'off');
        $r = McpServer::refusal('{"jsonrpc":"2.0","id":7,"method":"tools/list"}', $e);
        self::assertSame(7, $r['id']);
        self::assertSame(-32001, $r['error']['code']);
        self::assertSame(['status' => 403, 'code' => 'api_off'], $r['error']['data']);
        self::assertNull(McpServer::refusal('junk', $e)['id']);
    }

    // ------------------------------------------------------------------ tools/list follows the switchboard

    public function testToolsListFollowsTheSwitchboard(): void
    {
        $this->s->enable(['content' => Features::WRITE, 'cache' => Features::READ, 'pages' => Features::WRITE]);
        $tools = $this->tools();

        self::assertArrayHasKey('content_get', $tools);
        self::assertArrayHasKey('content_set', $tools);
        self::assertArrayHasKey('cache_get', $tools);
        self::assertArrayNotHasKey('cache_set', $tools, 'Read only: no write tools');
        self::assertArrayNotHasKey('database_get', $tools, 'Off: no tools');
        self::assertArrayNotHasKey('database_set', $tools);
        self::assertArrayNotHasKey('pages_hidden', $tools, 'Unavailable actions are not listed');
        self::assertArrayHasKey('sys_ping', $tools, 'System tools are always listed');

        // Turning a feature off removes its tools at once
        $this->s->enable(['content' => Features::OFF]);
        $tools = $this->tools();
        self::assertArrayNotHasKey('content_get', $tools);
        self::assertArrayNotHasKey('content_set', $tools);
    }

    public function testToolsListRespectsFeatureGroups(): void
    {
        $this->s->enable(['content' => Features::WRITE], [7]);
        $tools = $this->tools(); // context is group 8
        self::assertArrayNotHasKey('content_get', $tools);
    }

    public function testToolAnnotationsAndSchema(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $tools = $this->tools();

        $read = $tools['content_get'];
        self::assertTrue($read['annotations']['readOnlyHint']);
        self::assertFalse($read['annotations']['destructiveHint']);
        self::assertTrue($read['annotations']['idempotentHint']);
        self::assertFalse($read['annotations']['openWorldHint']);
        self::assertArrayNotHasKey('dry_run', $read['inputSchema']['properties']);
        self::assertSame('object', $read['inputSchema']['type']);
        self::assertFalse($read['inputSchema']['additionalProperties']);

        $write = $tools['content_set'];
        self::assertFalse($write['annotations']['readOnlyHint']);
        self::assertTrue($write['annotations']['destructiveHint']);
        self::assertFalse($write['annotations']['openWorldHint']);
        self::assertSame('boolean', $write['inputSchema']['properties']['dry_run']['type']);
        self::assertSame('string', $write['inputSchema']['properties']['confirm']['type']);
        self::assertSame(['value'], $write['inputSchema']['required']);

        // An empty properties list is a JSON object, not an array
        self::assertStringContainsString('"properties":{}', json_encode($tools['sys_ping']['inputSchema']));
    }

    // ------------------------------------------------------------------ tools/call

    public function testToolsCallSuccess(): void
    {
        $this->s->enable(['content' => Features::WRITE]);
        $r = $this->request('tools/call', ['name' => 'content_get', 'arguments' => ['id' => 4]])['result'];
        self::assertFalse($r['isError']);
        self::assertTrue($r['structuredContent']['ok']);
        self::assertSame(['read' => 'content', 'id' => 4], $r['structuredContent']['data']);
        self::assertSame('text', $r['content'][0]['type']);
        self::assertSame($r['structuredContent'], json_decode($r['content'][0]['text'], true));
    }

    public function testToolsCallRefusedIsAToolError(): void
    {
        $this->s->enable(['content' => Features::READ]);
        $r = $this->request('tools/call', ['name' => 'content_set', 'arguments' => ['value' => 'x']])['result'];
        self::assertTrue($r['isError']);
        self::assertSame('feature_read_only', $r['structuredContent']['error']['code']);

        $r = $this->request('tools/call', ['name' => 'database_get'])['result'];
        self::assertTrue($r['isError']);
        self::assertSame('feature_off', $r['structuredContent']['error']['code']);
        self::assertSame([], $this->fake->calls);
    }

    public function testToolsCallConfirmationIsNotAnError(): void
    {
        $this->s->enable(['database' => Features::WRITE]);
        $r = $this->request('tools/call', ['name' => 'database_set', 'arguments' => ['value' => 'x']])['result'];
        self::assertFalse($r['isError']);
        self::assertTrue($r['structuredContent']['confirmation_required']);
        $code = $r['structuredContent']['confirm_code'];

        $r = $this->request('tools/call', ['name' => 'database_set', 'arguments' => ['value' => 'x', 'confirm' => $code]])['result'];
        self::assertFalse($r['isError']);
        self::assertTrue($r['structuredContent']['ok']);
    }

    public function testToolsCallBadParams(): void
    {
        $this->s->enable();
        $r = $this->request('tools/call', ['name' => 'nope']);
        self::assertSame(-32602, $r['error']['code']);
        $r = $this->request('tools/call', []);
        self::assertSame(-32602, $r['error']['code']);
        $r = $this->request('tools/call', ['name' => 'sys_ping', 'arguments' => 'x']);
        self::assertSame(-32602, $r['error']['code']);
    }
}

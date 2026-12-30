<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Support;

use Aboarken\Component\Sitemanager\Administrator\Service\ActionDefinition;
use Aboarken\Component\Sitemanager\Administrator\Service\ActionProviderInterface;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Schema as S;

/**
 * A fake provider: a read and a write action for each of a few features.
 */
final class FakeActions implements ActionProviderInterface
{
    /** @var list<array{string, array<string, mixed>, bool}> calls: action, params, dryRun */
    /** Called while a write action runs (fn(Context)) */
    public ?\Closure $during = null;

    public array $calls = [];

    public function __construct(private readonly array $features = ['content', 'cache', 'database', 'pages'])
    {
    }

    public function actions(): array
    {
        $out = [];

        foreach ($this->features as $f) {
            $out[] = new ActionDefinition(
                name: $f . '_get',
                feature: $f,
                write: false,
                method: 'GET',
                path: $f,
                description: 'Read ' . $f,
                params: ['id' => S::int('id')],
                required: [],
                handler: function (array $p, Context $ctx) use ($f) {
                    $this->calls[] = [$f . '_get', $p, $ctx->dryRun];

                    return ['read' => $f, 'id' => $p['id'] ?? null];
                }
            );
            $out[] = new ActionDefinition(
                name: $f . '_set',
                feature: $f,
                write: true,
                method: 'PUT',
                path: $f,
                description: 'Write ' . $f,
                params: ['value' => S::str('value')],
                required: ['value'],
                handler: function (array $p, Context $ctx) use ($f) {
                    $this->calls[] = [$f . '_set', $p, $ctx->dryRun];

                    if ($this->during !== null) {
                        ($this->during)($ctx);
                    }

                    // A value to make the action fail, as a real action can after it was confirmed
                    if ($p['value'] === 'fail' && !$ctx->dryRun) {
                        throw new \RuntimeException('The action failed');
                    }

                    return ['written' => $p['value'], 'dry_run' => $ctx->dryRun];
                },
                destructive: true
            );
        }

        // An action that only exists when available() says so
        $out[] = new ActionDefinition(
            name: 'pages_hidden',
            feature: 'pages',
            write: false,
            method: 'GET',
            path: 'hidden',
            description: 'Not available',
            params: [],
            required: [],
            handler: static fn () => [],
            available: static fn () => false
        );

        // Content writes with a built-in confirmation: one that "No approval" removes, one it keeps
        foreach (['content_drop' => false, 'content_guarded' => true] as $name => $locked) {
            $out[] = new ActionDefinition(
                name: $name,
                feature: 'content',
                write: true,
                method: 'POST',
                path: $name,
                description: $name,
                params: [],
                required: [],
                handler: fn (array $p, Context $ctx) => ['done' => $name],
                confirm: true,
                confirmLocked: $locked
            );
        }

        // System action
        $out[] = new ActionDefinition('sys_ping', 'system', false, 'GET', 'ping', 'Ping', [], [], static fn () => ['pong' => true]);

        return $out;
    }
}

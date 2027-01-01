<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Tests\Support;

use Aboarken\Component\Sitemanager\Administrator\Service\ActionProviderInterface;
use Aboarken\Component\Sitemanager\Administrator\Service\Catalog;
use Aboarken\Component\Sitemanager\Administrator\Service\Context;
use Aboarken\Component\Sitemanager\Administrator\Service\Services;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * Services with a test catalog.
 */
class TestServices extends Services
{
    private ?Catalog $testCatalog = null;

    /**
     * @param  list<ActionProviderInterface>  $providers
     */
    public function __construct(DatabaseInterface $db, Registry $params, string $root, private readonly array $providers = [])
    {
        parent::__construct($db, $params, $root, 'test-secret');
    }

    public function catalog(): Catalog
    {
        return $this->testCatalog ??= new Catalog($this->providers);
    }

    public static function make(array $params = [], array $providers = [], ?string $root = null): self
    {
        $params += ['allow_http_localhost' => 0, 'email_alerts' => 0, 'rate_limit' => 1000, 'confirm_mode' => 'code'];

        $s = new self(Db::create(), new Registry($params), $root ?? Fs::tempDir('root'), $providers);
        // A new installation has every permission Off; most tests need Super Users to have some access
        $s->permissions()->saveGroup(8, ['siteinfo' => ['mode' => 1, 'scope' => null], 'health' => ['mode' => 1, 'scope' => null]]);
        $s->permissions()->switchGroup(8, true);

        return $s;
    }

    public static function context(array $groups = [8], int $userId = 42, bool $https = true, string $ip = '203.0.113.5'): Context
    {
        return new Context($userId, 'tester', $groups, $ip, 'rest', 'tokenhash', false, null, $https);
    }

    /**
     * Turn the master switch on and set the permissions of user groups (default: Super Users).
     *
     * @param  array<string, int>                $modes   permission => position
     * @param  array<string, list<string>|null>  $scopes  permission => items it is limited to
     */
    public function enable(array $modes = [], array $groups = [8], array $scopes = []): void
    {
        $this->state()->turnOn(0);

        foreach ($groups as $g) {
            $perms = $this->permissions()->forGroup((int) $g);

            foreach ($modes as $k => $m) {
                $perms[$k] = ['mode' => $m, 'scope' => $scopes[$k] ?? null];
            }

            $this->permissions()->saveGroup((int) $g, $perms);
            $this->permissions()->switchGroup((int) $g, true);
        }
    }
}

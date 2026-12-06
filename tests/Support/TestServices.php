<?php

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

        return new self(Db::create(), new Registry($params), $root ?? Fs::tempDir('root'), $providers);
    }

    public static function context(array $groups = [8], int $userId = 42, bool $https = true, string $ip = '203.0.113.5'): Context
    {
        return new Context($userId, 'tester', $groups, $ip, 'rest', 'tokenhash', false, null, $https);
    }

    /**
     * Turn the master switch on and set the switchboard.
     *
     * @param  array<string, int>  $modes
     */
    public function enable(array $modes = [], array $groups = [8]): void
    {
        $this->state()->turnOn(0);
        $changes = [];

        foreach ($modes as $k => $m) {
            $changes[$k] = ['mode' => $m, 'groups' => $groups];
        }

        $this->state()->saveFeatures($changes);
    }
}

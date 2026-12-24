<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * A `WebTestCase` that opens Cyberpunk games, each in a kernel and a transaction of its own rolled back when the next one
 * opens, on an engine the test counts or replaces — cyberpunk E12/4.1.
 */
trait PlaysCyberpunkSessions
{
    use RequiresTheEngine;

    private ?Connection $open = null;

    protected function tearDown(): void
    {
        $this->rollBack();
        parent::tearDown();
        gc_collect_cycles();
    }

    private function open(
        string $seat0,
        int $seed,
        AskedNativeEngine $engine = new AskedNativeEngine(),
        string $behaviour = 'baseline',
    ): CyberpunkSessionGame {
        $this->rollBack();
        self::ensureKernelShutdown();
        $client = static::createClient();
        $client->disableReboot();
        $container = static::getContainer();
        $container->set('cyberpunk.session.native_engine', $engine);
        $entities = $container->get(EntityManagerInterface::class);
        \assert($entities instanceof EntityManagerInterface);
        $this->open = $entities->getConnection();
        $this->open->beginTransaction();

        return new CyberpunkSessionGame($client, $container, $seat0, $seed, $behaviour);
    }

    private function rollBack(): void
    {
        if (true === $this->open?->isTransactionActive()) {
            $this->open->rollBack();
        }
        $this->open = null;
    }
}

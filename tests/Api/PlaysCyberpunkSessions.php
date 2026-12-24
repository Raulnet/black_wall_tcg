<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionMotor;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * A `WebTestCase` that opens Cyberpunk games under either engine, each in a kernel and a transaction of its own rolled
 * back when the next one opens — cyberpunk E12/4.1.
 */
trait PlaysCyberpunkSessions
{
    private ?Connection $open = null;

    /** @var array{mixed, mixed} */
    private array $settingBefore;

    protected function setUp(): void
    {
        $this->settingBefore = SessionEngineSetting::read();
        SessionEngineSetting::requireTheService();
    }

    protected function tearDown(): void
    {
        $this->rollBack();
        SessionEngineSetting::restore($this->settingBefore);
        parent::tearDown();
    }

    private function open(
        CyberpunkSessionMotor $motor,
        string $seat0,
        int $seed,
        AskedNativeEngine $engine = new AskedNativeEngine(),
        string $behaviour = 'baseline',
    ): CyberpunkSessionGame {
        $this->rollBack();
        self::ensureKernelShutdown();
        SessionEngineSetting::set($motor);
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

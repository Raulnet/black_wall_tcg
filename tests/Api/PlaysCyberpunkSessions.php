<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Native\NativeEngineClient;
use App\Tests\Plugin\CyberpunkTCG\Support\RequiresTheEngine;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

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

    /** `$playouts` : the budget of the board the settings say, whatever the machine's `native_config.json` holds. */
    private function open(
        string $seat0,
        int $seed,
        AskedNativeEngine $engine = new AskedNativeEngine(),
        string $behaviour = 'baseline',
        ?int $playouts = null,
    ): CyberpunkSessionGame {
        $this->rollBack();
        self::ensureKernelShutdown();
        $client = static::createClient();
        $client->disableReboot();
        $container = static::getContainer();
        $container->set('cyberpunk.session.native_engine', $engine);
        $container->set(CyberpunkSearchSettings::class, self::searching($playouts));
        $entities = $container->get(EntityManagerInterface::class);
        \assert($entities instanceof EntityManagerInterface);
        $this->open = $entities->getConnection();
        $this->open->beginTransaction();

        return new CyberpunkSessionGame($client, $container, $seat0, $seed, $behaviour);
    }

    /** The settings of the service as it would say them with this budget. */
    private static function searching(?int $playouts): CyberpunkSearchSettings
    {
        $health = json_encode([
            'contract' => NativeEngineClient::CONTRACT,
            'games' => [NativeEngineClient::GAME => NativeEngineClient::CONTENT],
            'threads' => 1,
            'settings' => [NativeEngineClient::GAME => ['search' => [
                'campaignPlayouts' => null,
                'exploration' => \M_SQRT2,
                'playouts' => $playouts,
            ]]],
        ], JSON_THROW_ON_ERROR);

        return new CyberpunkSearchSettings(new NativeEngineClient(
            new MockHttpClient(static fn (): MockResponse => new MockResponse($health)),
        ));
    }

    private function rollBack(): void
    {
        if (true === $this->open?->isTransactionActive()) {
            $this->open->rollBack();
        }
        $this->open = null;
    }
}

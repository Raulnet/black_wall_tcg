<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\UserRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpClient\MockHttpClient;

/**
 * What the tests of the simulation routes share: a logged-in client, one transaction rolled back after each test, and
 * the engine replaced by a client that fails the test when a route asks it anything it should not.
 */
trait SimulationRoutes
{
    private KernelBrowser $client;

    private Connection $connection;

    private MockHttpClient $engine;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->engine = new MockHttpClient(
            static fn (string $method, string $url) => self::fail("The engine is asked {$method} {$url}."),
        );
        static::getContainer()->set('http_client', $this->engine);
        if (null === $this->manager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG])) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $users = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $player = $users->findOneBy(['username' => 'player']);
        self::assertNotNull($player);
        $this->client->loginUser($player);
        $this->connection = $this->manager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
    }

    private function manager(): EntityManagerInterface
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);

        return $manager;
    }

    /**
     * @param array<string, mixed>|string|null $body
     *
     * @return array<mixed> `data`, or `error`
     */
    private function call(int $status, string $method, string $path, array|string|null $body = null): array
    {
        $content = \is_array($body) ? json_encode($body, \JSON_THROW_ON_ERROR) : $body;
        $this->client->request($method, $path, server: ['CONTENT_TYPE' => 'application/json'], content: $content);
        $answer = (string) $this->client->getResponse()->getContent();
        self::assertResponseStatusCodeSame($status, $answer);
        $decoded = json_decode($answer, true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($status < 400, $decoded['success']);
        self::assertSame($status < 400 ? ['success', 'data'] : ['success', 'error'], array_keys($decoded));

        return $decoded[$status < 400 ? 'data' : 'error'];
    }
}

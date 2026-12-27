<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\GameRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The « Analysis » criterion of `/decks` and the Cyberpunk decks (cyberpunk E5/4.1): `DeckAnalysisFreshness::survey()`
 * starts from every deck and removes the analysed ones, so a deck of a game without an analyser was always « Never
 * analysed ». Cyberpunk has its analyser since E5/3.1 and `make db` analyses its nine lists: an analysed deck is
 * neither missing nor outdated, and one never analysed is still listed — which is true.
 *
 * `make db-test` imports the lists and analyses none (ADR 0162); the analyses stored here live in a transaction rolled
 * back after each test, through the client's own kernel, never rebooted.
 */
final class DeckCyberpunkAnalysisListTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('Corpus Cyberpunk absent — lancer `make db-test`.');
        }
        $this->game = $game;
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_an_analysed_cyberpunk_deck_is_neither_missing_nor_outdated(): void
    {
        $decks = $this->entityManager()->getRepository(Deck::class)->findBy(
            ['game' => $this->game, 'imported' => true],
            ['name' => 'ASC'],
        );
        self::assertCount(10, $decks);
        $ids = array_map(static fn (Deck $deck): int => (int) $deck->getId(), $decks);
        foreach (['missing', 'outdated'] as $criterion) {
            self::assertStringContainsString('gig control GGY', $this->list($criterion), 'never analysed yet');
        }

        $service = static::getContainer()->get(DeckAnalyseService::class);
        \assert($service instanceof DeckAnalyseService);
        // a request resets the entity manager: the decks are read again before they are analysed
        $decks = array_map(fn (int $id): ?Deck => $this->entityManager()->find(Deck::class, $id), $ids);
        $decks = array_values(array_filter($decks));
        foreach ($decks as $deck) {
            self::assertTrue($service->supports($deck), 'Cyberpunk has an analyser since E5/3.1.');
            if ('gig control GGY' !== $deck->getName()) {
                $service->analyse($deck);
            }
        }
        $this->entityManager()->clear();

        foreach (['missing', 'outdated'] as $criterion) {
            $list = $this->list($criterion);
            self::assertStringContainsString('gig control GGY', $list, 'the one deck left unanalysed is still listed');
            foreach ($decks as $deck) {
                if ('gig control GGY' !== $deck->getName()) {
                    self::assertStringNotContainsString((string) $deck->getName(), $list, $criterion);
                }
            }
        }
    }

    /** The deck list of the game under one analysis criterion, as text. */
    private function list(string $criterion): string
    {
        $crawler = $this->client->request(
            'GET',
            sprintf('/decks?game=%d&analysis=%s', $this->game->getId(), $criterion),
        );
        self::assertResponseIsSuccessful();

        return $crawler->filter('main')->text();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

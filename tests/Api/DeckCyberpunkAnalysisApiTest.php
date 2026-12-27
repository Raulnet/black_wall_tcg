<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * The analysis API of the Cyberpunk deck builder (cyberpunk E5/4.3): `GET` reads the stored analysis or `null`,
 * `POST {revision}` re-runs and stores it, `409` on a stale revision, `422` for a deck the population cannot read,
 * `404` for a deck of another game, and each situated value reachable by its keys in its payload.
 *
 * The payloads are carried, never asserted in shape: their tables may be lists of rows or keyed maps.
 * Everything is written inside one transaction on the corpus `make db-test` loads, rolled back after each test —
 * `db-test` stores no analysis (ADR 0162).
 */
final class DeckCyberpunkAnalysisApiTest extends WebTestCase
{
    private const string REFERENCE_DECK = 'gig control GGY';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->player = $this->account();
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

    public function test_a_deck_never_analysed_reads_null_without_an_account(): void
    {
        $deck = $this->copy();

        $body = $this->call('GET', $deck);

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertNull($body['data']);
        self::assertSame(1, $body['meta']['revision']);
        self::assertSame(0, $this->stored($deck));
    }

    public function test_a_run_needs_an_account_then_a_read_answers_exactly_what_the_run_did(): void
    {
        $deck = $this->copy();

        $this->call('POST', $deck, ['revision' => 1]);
        self::assertResponseStatusCodeSame(401);

        $this->client->loginUser($this->player);
        $run = $this->call('POST', $deck, ['revision' => 1]);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->stored($deck));
        self::assertCount(26, $run['data']['kpis']);
        self::assertSame('opening_hand', $run['data']['kpis'][0]['id']);
        self::assertSame(['horizon' => 10, 'seats' => ['first', 'second']], $run['data']['parameters']);
        self::assertFalse($run['data']['analysis']['stale']);
        self::assertSame(1, $run['data']['analysis']['analysedRevision']);
        self::assertSame(
            $run['data']['analysis']['currentAlgorithmVersion'],
            $run['data']['analysis']['algorithmVersion'],
        );

        $runContent = (string) $this->client->getResponse()->getContent();
        $read = $this->call('GET', $deck);
        $readContent = (string) $this->client->getResponse()->getContent();
        self::assertSame($run['data'], $read['data']);
        self::assertSame(
            json_encode(json_decode($runContent, true)['data']),
            json_encode(json_decode($readContent, true)['data']),
        );

        $this->call('POST', $deck, ['revision' => 1]);
        self::assertSame(1, $this->stored($deck), 'a re-run replaces the row, it does not append one');
    }

    public function test_a_moved_deck_makes_the_stored_analysis_stale_and_an_outdated_run_a_409(): void
    {
        $deck = $this->copy();
        $this->client->loginUser($this->player);
        $this->call('POST', $deck, ['revision' => 1]);
        $entity = $this->entityManager()->find(Deck::class, $deck);
        \assert($entity instanceof Deck);
        $entity->touch();
        $this->entityManager()->flush();

        $read = $this->call('GET', $deck);
        self::assertTrue($read['data']['analysis']['stale']);
        self::assertSame(['deck'], $read['data']['analysis']['staleBecause']);

        $body = $this->call('POST', $deck, ['revision' => 1]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('STALE_REVISION', $body['error']['code']);
        self::assertSame(2, $body['error']['revision']);

        $this->call('POST', $deck, []);
        self::assertResponseStatusCodeSame(400);

        $this->call('POST', $deck, ['revision' => 2]);
        self::assertResponseIsSuccessful();
    }

    public function test_an_unreadable_deck_is_a_422_with_the_reason_of_the_population_and_nothing_stored(): void
    {
        $legends = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$legends): bool {
            return CyberpunkDeckSection::Legends->value !== $line->getSection() || ++$legends <= 2;
        });
        $this->client->loginUser($this->player);

        $body = $this->call('POST', $deck, ['revision' => 1]);

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($body['success']);
        self::assertSame('ANALYSIS_REFUSED', $body['error']['code']);
        self::assertSame('legends', $body['error']['reason']);
        self::assertSame(2, $body['error']['count']);
        self::assertSame('7.3', $body['error']['rule']);
        self::assertSame(0, $this->stored($deck));
    }

    public function test_an_illegal_but_readable_deck_is_analysed(): void
    {
        $main = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$main): bool {
            return CyberpunkDeckSection::Main->value !== $line->getSection() || ++$main <= 3;
        });
        $this->client->loginUser($this->player);

        $body = $this->call('POST', $deck, ['revision' => 1]);

        self::assertResponseIsSuccessful();
        self::assertContains('legality', array_column($body['data']['kpis'], 'id'));
        self::assertSame(1, $this->stored($deck));
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('cyberpunk_e5_4_3_other');
        $this->entityManager()->persist($other);
        $foreign = (new Deck())->setName('E5 4.3 other')->setGame($other);
        $this->entityManager()->persist($foreign);
        $this->entityManager()->flush();
        $this->client->loginUser($this->player);

        foreach ([(int) $foreign->getId(), 999999999] as $id) {
            foreach (['GET', 'POST'] as $method) {
                $body = $this->call($method, $id, ['revision' => 1]);
                self::assertResponseStatusCodeSame(404, $method);
                self::assertSame('UNKNOWN_DECK', $body['error']['code']);
            }
        }
    }

    public function test_the_reference_deck_has_its_values_situated_and_each_reachable_by_its_keys(): void
    {
        $deck = $this->reference();
        $this->client->loginUser($this->player);

        $body = $this->call('POST', $deck->getId() ?? 0, ['revision' => $deck->getRevision()]);

        self::assertResponseIsSuccessful();
        $data = $body['data'];
        self::assertNotNull($data['baseline']);
        self::assertSame(10, $data['baseline']['deckCount']);
        $situated = 0;
        foreach ($data['kpis'] as $kpi) {
            foreach ($kpi['positions'] as $position) {
                ++$situated;
                $value = $kpi['payload'];
                foreach ($position['keys'] as $key) {
                    $value = $value[$key];
                }
                $path = $kpi['id'] . '.' . implode('.', $position['keys']);
                self::assertEqualsWithDelta($value, $position['value'], 1e-6, $path);
                self::assertLessThanOrEqual(10, $position['of']);
                self::assertGreaterThanOrEqual(0, $position['atOrBelow']);
                self::assertLessThanOrEqual($position['of'], $position['atOrBelow']);
                self::assertArrayNotHasKey('share', $position);
            }
        }
        self::assertGreaterThan(100, $situated);
    }

    public function test_each_card_the_payloads_cite_is_named_with_the_page_of_its_default_printing(): void
    {
        $deck = $this->reference();
        $this->client->loginUser($this->player);

        $data = $this->call('POST', $deck->getId() ?? 0, ['revision' => $deck->getRevision()])['data'];

        self::assertResponseIsSuccessful();
        $cards = $data['cards'];
        self::assertNotEmpty($cards);
        $cited = [];
        array_walk_recursive($data['kpis'], static function (mixed $value, int|string $key) use (&$cited): void {
            if ('card_id' === $key && \is_string($value)) {
                $cited[$value] = true;
            }
        });
        self::assertNotEmpty($cited);
        foreach (array_keys($cited) as $source) {
            self::assertArrayHasKey($source, $cards, 'every card a payload cites is a card of the deck');
            self::assertMatchesRegularExpression('#^/cards/\d+$#', (string) $cards[$source]['path']);
            self::assertSame($cards[$source]['path'].'/preview', $cards[$source]['preview']);
            self::assertNotSame('', $cards[$source]['name']);
        }
        foreach ($this->reference()->getDeckCards() as $line) {
            $card = $line->getCard();
            self::assertInstanceOf(CardCyberpunk::class, $card);
            self::assertSame($card->getName(), $cards[(string) $card->getSourceCardId()]['name']);
        }
        $stored = $this->entityManager()->getRepository(DeckAnalyse::class)->findOneBy(['deck' => $deck]);
        self::assertInstanceOf(DeckAnalyse::class, $stored);
        self::assertArrayNotHasKey('cards', $stored->getPayloads(), 'the table is served, never stored');
        self::assertSame(
            array_map(static fn (array $kpi): string => $kpi['id'], $data['kpis']),
            array_keys($stored->getPayloads()),
            'no KPI is added',
        );
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function call(string $method, int $deck, ?array $payload = null): array
    {
        $this->client->request(
            $method,
            sprintf('/api/cyberpunk/decks/%d/analysis', $deck),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $payload === null ? '' : (string) json_encode($payload),
        );
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($body);

        return $body;
    }

    private function stored(int $deck): int
    {
        return \count($this->entityManager()->getRepository(DeckAnalyse::class)->findBy(['deck' => $deck]));
    }

    private function reference(): Deck
    {
        $deck = $this->entityManager()->getRepository(Deck::class)->findOneBy(
            ['game' => $this->game, 'name' => self::REFERENCE_DECK, 'imported' => true],
        );
        if (!$deck instanceof Deck) {
            self::markTestSkipped('The reference deck is not in the test database (make db-test).');
        }

        return $deck;
    }

    /**
     * A persisted copy of the reference deck owned by the player, holding the lines `$keep` accepts (all by default).
     *
     * @param (callable(DeckCard): bool)|null $keep
     */
    private function copy(?callable $keep = null): int
    {
        $entityManager = $this->entityManager();
        $copy = (new Deck())->setName('E5 4.3 deck')->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($this->reference()->getDeckCards() as $line) {
            if ($keep !== null && !$keep($line)) {
                continue;
            }
            $card = $line->getCard();
            \assert($card !== null);
            $copy->addDeckCard((new DeckCard())->setCard($card)->setQuantity($line->getQuantity())
                ->setSection((string) $line->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function account(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if ($user === null) {
            self::markTestSkipped('Fixtures absentes — lancer `make db-test`.');
        }

        return $user;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeck;
use App\Plugin\CyberpunkTCG\Game\Deck\GameDeckReader;
use App\Plugin\CyberpunkTCG\Game\Setup\GameOrigin;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Schema\GameStateSchema;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Starting a game of Cyberpunk TCG by `POST /api/sessions` — cyberpunk E8/4.1: two decks open a session, its two
 * seats and its snapshot 0, which is `GameOrigin::of()` (ADR 0669) and holds the 1.0 contract; an illegal deck and an
 * unknown behaviour answer `422`; the same seed gives the same snapshot 0 to the byte. The last test says what the
 * Core's pages serve for a game that has no game screen and no play contract yet.
 *
 * The decks are copies of the lists `make db-test` imports, written inside one transaction rolled back after each test.
 *
 * `GameSessionCyberpunkRustTest` plays every test of this class again on the Rust engine (cyberpunk E12/4.1).
 */
class GameSessionCyberpunkTest extends WebTestCase
{
    use SessionsPlayedByPhp;

    private const string DECKS = __DIR__ . '/../../src/Plugin/CyberpunkTCG/Resources/Decks/';
    private const string CORPUS = __DIR__ . '/../../src/Plugin/CyberpunkTCG/Cards/cards.json';
    private const array LISTS = ['gig control GGY' => 'gig_control_ggy', 'Hanako Control BBG' => 'hanako_control_bbg'];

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
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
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

    public function test_two_decks_open_a_game_whose_snapshot_0_is_the_origin(): void
    {
        $body = $this->post([
            ['deck' => $this->copy('gig control GGY')],
            ['deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu'],
        ], 7);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame(
            [['human', null, $this->player->getId()], ['cpu', 'baseline', null]],
            array_map(
                static fn (array $seat): array => [$seat['controller'], $seat['behaviour'], $seat['user']],
                $body['data']['seats'],
            ),
        );
        self::assertSame(['snapshotSequence' => 0, 'turn' => 0, 'phase' => 'setup', 'setup' => ['next' => '7.5.1']], [
            'snapshotSequence' => $body['meta']['snapshotSequence'],
            'turn' => $body['meta']['turn'],
            'phase' => $body['meta']['phase'],
            'setup' => $body['meta']['setup'],
        ]);

        $state = $body['data']['state'];
        self::assertSame(json_encode($this->origin(7)), json_encode($state));
        $schema = static::getContainer()->get(GameStateSchema::class);
        \assert($schema instanceof GameStateSchema);
        self::assertSame([], $schema->violations($state));
        self::assertSame([], GameStateInvariants::violations(GameStateVersion::read(GameStateVersion::CURRENT, $state)));
        self::assertSame([], $state['seats'][0]['zones']['hand']);
        self::assertNull($state['request']);

        $stored = $this->entityManager()->getRepository(GameSnapshot::class)
            ->findBy(['session' => $body['data']['sessionId']]);
        self::assertCount(1, $stored);
        self::assertSame(GameStateVersion::CURRENT, $stored[0]->getSchemaVersion());
        self::assertSame(0, $stored[0]->getSequence());
    }

    public function test_the_same_seed_gives_the_same_snapshot_0_to_the_byte(): void
    {
        $seats = [['deck' => $this->copy('gig control GGY'), 'controller' => 'cpu'], [
            'deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu',
        ]];

        $one = $this->post($seats, 42);
        $two = $this->post($seats, 42);

        self::assertResponseStatusCodeSame(201);
        self::assertNotSame($one['data']['sessionId'], $two['data']['sessionId']);
        self::assertSame(json_encode($one['data']['state']), json_encode($two['data']['state']));
        self::assertNotSame(json_encode($one['data']['state']), json_encode($this->post($seats, 43)['data']['state']));
    }

    /** 7.3.3 — a fourth `Corpo Security`: the refusal names its rule and the line of the list it was read from. */
    public function test_an_illegal_deck_is_refused_with_its_lines(): void
    {
        $illegal = $this->copy('gig control GGY', static function (DeckCard $row): void {
            if ('Corpo Security' === $row->getCard()?->getName()) {
                $row->setQuantity(4);
            }
        });

        $body = $this->post([['deck' => $illegal], [
            'deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu',
        ]], 7);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('SETUP_REFUSED', $body['error']['code']);
        self::assertSame('7.3.3', $body['meta']['rule']);
        self::assertStringContainsString('rule 7.3.3', $body['error']['message']);
        self::assertStringContainsString('`4 Corpo Security`', $body['error']['message']);
    }

    public function test_a_behaviour_outside_the_list_is_refused(): void
    {
        $body = $this->post([['deck' => $this->copy('gig control GGY')], [
            'deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu', 'behaviour' => 'go_second_always',
        ]], 7);

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('go_second_always', $body['error']['message']);
        self::assertStringContainsString('baseline', $body['error']['message']);
    }

    /**
     * What the Core's pages serve today for a Cyberpunk game: the creation screen answers since its board stays open
     * (ADR 0703, which replaces ADR 0686), `POST /api/sessions` above creates the game, the list answers, the game
     * page answers, and the state route serves the raw snapshot beside the projection of `GameSessionPlayInterface`
     * (4.2), masked for the seat the player holds (4.3).
     */
    public function test_the_core_pages_answer_for_a_cyberpunk_game(): void
    {
        $body = $this->post([['deck' => $this->copy('gig control GGY')], [
            'deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu',
        ]], 7);
        self::assertResponseStatusCodeSame(201);
        $id = $body['data']['sessionId'];

        $this->client->request('GET', sprintf('/games/%d/sessions/new', (int) $this->game->getId()));
        self::assertResponseIsSuccessful();
        $this->client->request('GET', '/sessions?game=' . (int) $this->game->getId());
        self::assertResponseIsSuccessful();
        $list = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString(sprintf('/sessions/%d', $id), $list);
        $this->client->request('GET', sprintf('/sessions/%d', $id));
        self::assertResponseIsSuccessful();
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        self::assertResponseIsSuccessful();
        $state = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(json_encode($body['data']['state']), json_encode($state['data']['state']));
        self::assertTrue($state['data']['projection']['masked']);
        self::assertSame(0, $state['data']['projection']['viewer']);
        self::assertSame(['kind' => 'origin'], $state['data']['projection']['step']);
    }

    /** @return array<string, mixed> the origin the engine builds from the two tracked lists, read without the base */
    private function origin(int $seed): array
    {
        $reader = new GameDeckReader(TrackedPrintedCorpus::fromFile(self::CORPUS));
        $decks = array_map(
            static fn (string $file): GameDeck
                => $reader->read((string) file_get_contents(self::DECKS . $file . '.txt')),
            array_values(self::LISTS),
        );

        return GameOrigin::of($decks[0], $decks[1], $seed)->toArray();
    }

    /**
     * @param list<array<string, mixed>> $seats
     *
     * @return array<string, mixed>
     */
    private function post(array $seats, int $seed): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            '/api/sessions',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seats' => $seats, 'seed' => $seed], JSON_THROW_ON_ERROR),
        );

        $content = (string) $this->client->getResponse()->getContent();

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    /** A copy of an imported list, rows in the same order, each passed to `$edit` before it is written. */
    private function copy(string $name, ?callable $edit = null): int
    {
        $entityManager = $this->entityManager();
        $reference = $entityManager->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $this->game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName('E8 4.1 ' . $name)->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($rows as $row) {
            $line = (new DeckCard())->setCard($row->getCard())->setQuantity($row->getQuantity())
                ->setSection((string) $row->getSection());
            if (null !== $edit) {
                $edit($line);
            }
            $copy->addDeckCard($line);
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

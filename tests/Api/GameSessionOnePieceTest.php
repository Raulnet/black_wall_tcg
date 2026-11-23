<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionService;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.3 — `POST /api/sessions` on two One Piece decks: `OnePieceSessionSetup`, through the generic route.
 *
 * `make db-test` loads no One Piece game: the game, the cards of the two demonstration lists (taken from the tracked
 * corpus) and the decks those lists import into are written inside a transaction rolled back after each test, through
 * the client's own kernel, never rebooted — the technique of `CardListOnePieceFixture`. The CardAst artefacts must be
 * on disk (`make onepiece-ast-generate`), as for every test of the engine.
 */
final class GameSessionOnePieceTest extends WebTestCase
{
    private const string DECKS = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Decks/';
    private const string SCHEMA = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Schema/GameState.schema.json';
    private const array LISTS = ['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'];
    private const string ILLEGAL = "# Illégal\n1xOP16-001 Portgas D. Ace\n4xOP16-002 Izo\n";

    private KernelBrowser $client;

    private Connection $connection;

    /** @var array<string, int> deck id by list name */
    private array $decks = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->decks = $this->importDecks($this->importCards());
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_a_game_starts_on_two_decks_and_its_snapshot_0_is_the_state_before_the_setup(): void
    {
        $body = $this->post([['deck' => $this->decks[self::LISTS[0]]], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('setup', $body['data']['status']);
        self::assertSame(
            [['human', null], ['cpu', 'random_legal:kind']],
            array_map(
                static fn (array $seat): array => [$seat['controller'], $seat['behaviour']],
                $body['data']['seats'],
            ),
        );
        self::assertSame(0, $body['meta']['snapshotSequence']);
        self::assertSame(0, $body['meta']['turn']);
        self::assertSame('setup', $body['meta']['phase']);
        self::assertSame('5.2.1.2', $body['meta']['setup']['next']);

        $state = $body['data']['state'];
        self::assertSame([], JsonSchemaSubset::validate($state, self::schema()));
        $read = GameStateVersion::resume(GameStateVersion::CURRENT, $state);
        self::assertSame($body['meta']['setup']['artefacts'], $read->artefacts);
        foreach ($read->seats as $seat) {
            self::assertSame(1, $seat->zone(ZoneKind::Leader)->count());
            self::assertSame(50, $seat->zone(ZoneKind::Deck)->count());
            self::assertSame(0, $seat->zone(ZoneKind::Hand)->count() + $seat->zone(ZoneKind::Life)->count());
            self::assertCount(10, $seat->dons);
        }
        self::assertNull($read->pending);
        self::assertSame(0, $read->draws);

        [$list0, $list1] = [$this->text(self::LISTS[0]), $this->text(self::LISTS[1])];
        $draft = DraftRules::origin(new TrackedCorpus(), 7, $list0, $list1);
        self::assertSame(json_encode($draft->toArray()), json_encode($state), 'The Draft origin of the same lists.');
    }

    public function test_the_same_seed_gives_the_same_snapshot_0_to_the_byte(): void
    {
        $seats = [
            ['deck' => $this->decks[self::LISTS[0]]],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ];

        $one = $this->post($seats, 42);
        $two = $this->post($seats, 42);

        self::assertNotSame($one['data']['sessionId'], $two['data']['sessionId']);
        self::assertSame(json_encode($one['data']['state']), json_encode($two['data']['state']));
        self::assertNotSame(json_encode($one['data']['state']), json_encode($this->post($seats, 43)['data']['state']));
    }

    public function test_the_state_route_serves_the_snapshot_0_without_a_projection(): void
    {
        $body = $this->post([['deck' => $this->decks[self::LISTS[0]]], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        $this->client->request('GET', sprintf('/api/sessions/%d/state', $body['data']['sessionId']));

        self::assertResponseIsSuccessful();
        $state = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(json_encode($body['data']['state']), json_encode($state['data']['state']));
        self::assertNull($state['data']['projection']);
    }

    public function test_an_illegal_deck_is_refused_with_its_lines(): void
    {
        $body = $this->post([['deck' => $this->decks['Illégal']], [
            'deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu',
        ]], 7);

        self::assertResponseStatusCodeSame(422);
        self::assertSame('SETUP_REFUSED', $body['error']['code']);
        self::assertSame('5.2.1.1', $body['meta']['rule']);
        self::assertStringContainsString('un deck de 4 cartes, 50 exactement (5.1.2)', $body['error']['message']);
    }

    public function test_a_behaviour_off_the_list_and_a_human_at_seat_1_are_refused(): void
    {
        $deck0 = $this->decks[self::LISTS[0]];
        $deck1 = $this->decks[self::LISTS[1]];

        $body = $this->post([['deck' => $deck0], ['deck' => $deck1, 'controller' => 'cpu', 'behaviour' => 'keep']], 7);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('random_legal:kind', $body['error']['message']);

        $body = $this->post([['deck' => $deck0, 'controller' => 'cpu'], ['deck' => $deck1]], 7);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('SETUP_REFUSED', $body['error']['code']);
        self::assertSame('ADR 0365', $body['meta']['rule']);

        $sessions = static::getContainer()->get(GameSessionService::class);
        \assert($sessions instanceof GameSessionService);
        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $game = $decks->find($deck0)?->getGame();
        \assert($game instanceof Game);
        $this->expectException(SessionSetupRefusedException::class);
        $seats = [SeatRequest::human(0, $decks->find($deck0)), SeatRequest::cpu(1, 'keep', $decks->find($deck1))];
        $sessions->start($game, $seats, 7, 'm');
    }

    /**
     * @param list<array<string, mixed>> $seats
     *
     * @return array<string, mixed>
     */
    private function post(array $seats, int $seed): array
    {
        $this->client->loginUser($this->player());
        $this->client->request(
            'POST',
            '/api/sessions',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seats' => $seats, 'seed' => $seed], JSON_THROW_ON_ERROR),
        );

        $content = (string) $this->client->getResponse()->getContent();

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    /** The cards of the two demonstration lists, from the tracked corpus, every Set kept. */
    private function importCards(): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $entityManager->persist($game);
        $entityManager->flush();

        $parser = new OnePieceDeckListParser();
        $numbers = [];
        foreach (self::LISTS as $list) {
            foreach ($parser->parse($this->text($list))->lines as $line) {
                $numbers[$line->cardNumber] = true;
            }
        }
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: JSON_THROW_ON_ERROR);
        \assert(is_array($document) && is_array($document['cards']));
        $document['cards'] = array_values(array_filter(
            $document['cards'],
            static fn (array $card): bool => isset($numbers[$card['number']]),
        ));
        $importer = new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        );
        $importer->import($game, $document, new OnePieceCardImportOptions());

        return $game;
    }

    /** @return array<string, int> */
    private function importDecks(Game $game): array
    {
        $importer = static::getContainer()->get(OnePieceDeckImporter::class);
        \assert($importer instanceof OnePieceDeckImporter);
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        $parser = new OnePieceDeckListParser();
        $decks = [];
        foreach ([...array_map($this->text(...), self::LISTS), self::ILLEGAL] as $text) {
            $parsed = $parser->parse($text);
            $importer->import($parsed, $game);
            $this->entityManager()->flush();
            $deck = $repository->findOneBy(['name' => $parsed->name, 'game' => $game]);
            self::assertNotNull($deck, $parsed->name);
            $decks[$parsed->name] = (int) $deck->getId();
        }
        $decks[self::LISTS[0]] = $decks['Démonstration — Portgas D. Ace, rouge'];
        $decks[self::LISTS[1]] = $decks['Démonstration — Monkey D. Luffy, vert et bleu'];

        return $decks;
    }

    private function text(string $list): string
    {
        return (string) file_get_contents(self::DECKS . $list . '.txt');
    }

    private function player(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);

        return $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
    }

    /** @return array<mixed> */
    private static function schema(): array
    {
        return (array) json_decode((string) file_get_contents(self::SCHEMA), true, flags: JSON_THROW_ON_ERROR);
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

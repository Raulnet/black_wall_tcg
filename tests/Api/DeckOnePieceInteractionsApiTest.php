<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Api\OnePieceDeckInteractionsController;
use App\Api\OnePieceDeckResponses;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceBuildInteractions;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceDescriptionPhrase;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceInteractionsView;
use App\Plugin\OnePieceCardGame\Deck\Build\Interaction\OnePieceKeyLabel;
use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDeckPopulation;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * `GET /api/onepiece/decks/{id}/interactions` — the interaction graph of a One Piece deck (one-piece E8/4.1): read
 * without an account, measured on a reference list, `not_measured` served as such without the compiler's artifacts,
 * `404 UNKNOWN_DECK` for a deck of another game or none, `422 INTERACTIONS_REFUSED` for a deck without a Leader.
 *
 * The game, the cards of the reference list (from the tracked corpus) and its deck are written inside a transaction
 * rolled back after each test, the technique of {@see OnePieceProtocolDecks}. The CardAst artifacts and the effect
 * index must be on disk (`make onepiece-ast-generate`, `make onepiece-index-build`). It asserts structures and stable
 * keys, never the counts the compiler will move.
 */
final class DeckOnePieceInteractionsApiTest extends WebTestCase
{
    private const string LIST = 'koala_hand_cream_11_10_2026';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private Deck $deck;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $project = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($project));
        if (!is_dir($project . OnePieceCompiledKnowledge::ARTIFACTS)
            || !is_file($project . OnePieceCompiledKnowledge::INDEX)) {
            self::markTestSkipped('No CardAst artifacts (make onepiece-ast-generate, make onepiece-index-build).');
        }
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->game = $this->importCards();
        $this->deck = $this->importDeck();
    }

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_a_reference_list_is_measured_and_resolved_by_the_server(): void
    {
        $body = $this->call((int) $this->deck->getId());

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame(['revision' => $this->deck->getRevision()], $body['meta']);
        $data = $body['data'];
        self::assertSame('measured', $data['status']);
        self::assertNull($data['reason']);
        self::assertSame($this->deck->getId(), $data['deck']['id']);
        self::assertSame($this->deck->getRevision(), $data['deck']['revision']);
        $keys = array_column($data['keys'], null, 'key');
        self::assertArrayHasKey('type:card|type:Elbaph', $keys);
        self::assertSame('{Elbaph} type card', $keys['type:card|type:Elbaph']['label']);
        self::assertNotSame([], $data['edges']);
        self::assertNotSame([], $data['families']);
        $card = $data['cards'][0];
        self::assertStringStartsWith('/cards/', (string) $card['path']);
        self::assertSame($card['path'] . '/preview', $card['preview']);
        foreach ($data['rules'] as $rule) {
            self::assertStringEndsWith(sprintf('?game=%d', $this->game->getId()), (string) $rule['path']);
        }
    }

    public function test_two_reads_are_identical_to_the_byte_and_nothing_is_stored(): void
    {
        $before = $this->connection->fetchOne('SELECT COUNT(*) FROM deck_analyse');

        $this->call((int) $this->deck->getId());
        $first = (string) $this->client->getResponse()->getContent();
        $this->call((int) $this->deck->getId());

        self::assertSame($first, (string) $this->client->getResponse()->getContent());
        self::assertSame($before, $this->connection->fetchOne('SELECT COUNT(*) FROM deck_analyse'));
    }

    public function test_without_artifacts_the_graph_is_served_as_not_measured_never_empty(): void
    {
        static::getContainer()->set(OnePieceDeckInteractionsController::class, $this->withoutArtifacts());

        $body = $this->call((int) $this->deck->getId());

        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame('not_measured', $body['data']['status']);
        self::assertStringContainsString('onepiece-ast-generate', (string) $body['data']['reason']);
        self::assertSame([], $body['data']['keys']);
    }

    public function test_a_deck_without_a_leader_is_a_422_with_the_reason_of_the_population(): void
    {
        $copy = (new Deck())->setName('E8 4.1 sans Leader')->setGame($this->deck->getGame());
        foreach ($this->deck->getDeckCards() as $line) {
            if ('leader' !== $line->getSection()) {
                $copy->addDeckCard((new DeckCard())->setCard($line->getCard())->setQuantity($line->getQuantity())
                    ->setSection((string) $line->getSection()));
            }
        }
        $this->entityManager()->persist($copy);
        $this->entityManager()->flush();

        $body = $this->call((int) $copy->getId());

        self::assertResponseStatusCodeSame(422);
        self::assertFalse($body['success']);
        self::assertSame('INTERACTIONS_REFUSED', $body['error']['code']);
        self::assertSame('no_leader', $body['error']['reason']);
        self::assertNotSame('', $body['error']['message']);
        self::assertArrayNotHasKey('data', $body);
    }

    public function test_a_deck_of_another_game_or_no_deck_answers_404(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('onepiece_e8_4_1_other');
        $this->entityManager()->persist($other);
        $foreign = (new Deck())->setName('E8 4.1 other')->setGame($other);
        $this->entityManager()->persist($foreign);
        $this->entityManager()->flush();

        foreach ([(int) $foreign->getId(), 999999999] as $id) {
            $body = $this->call($id);
            self::assertResponseStatusCodeSame(404);
            self::assertSame('UNKNOWN_DECK', $body['error']['code']);
        }
    }

    /** @return array<string, mixed> */
    private function call(int $deck): array
    {
        $this->client->request('GET', sprintf('/api/onepiece/decks/%d/interactions', $deck));
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($body);

        return $body;
    }

    /** The controller with a service whose compiled knowledge points at a directory without artifacts. */
    private function withoutArtifacts(): OnePieceDeckInteractionsController
    {
        $project = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($project));
        $urls = static::getContainer()->get('router');
        \assert($urls instanceof UrlGeneratorInterface);
        $responses = static::getContainer()->get(OnePieceDeckResponses::class);
        \assert($responses instanceof OnePieceDeckResponses);
        $vocabulary = new OnePieceInteractionVocabulary($project);
        $phrase = new OnePieceDescriptionPhrase(new OnePieceKeywordDictionary(
            $project . '/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json',
        ));
        $service = new OnePieceBuildInteractions(
            new OnePieceDeckPopulation(),
            new OnePieceCompiledKnowledge('/nonexistent'),
            new OnePieceInteractionsView($urls, new OnePieceKeyLabel($vocabulary, $phrase), $vocabulary),
            $project,
        );

        $controller = new OnePieceDeckInteractionsController($responses, $service);
        $controller->setContainer(static::getContainer());

        return $controller;
    }

    private function importCards(): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $entityManager->persist($game);
        $entityManager->flush();
        $numbers = [];
        foreach ((new OnePieceDeckListParser())->parse((new DeckLists())->text(self::LIST))->lines as $line) {
            $numbers[$line->cardNumber] = true;
        }
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: \JSON_THROW_ON_ERROR);
        \assert(\is_array($document) && \is_array($document['cards']));
        $document['cards'] = array_values(array_filter(
            $document['cards'],
            static fn (array $card): bool => isset($numbers[$card['number']]),
        ));
        (new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        ))->import($game, $document, new OnePieceCardImportOptions());

        return $game;
    }

    private function importDeck(): Deck
    {
        $importer = static::getContainer()->get(OnePieceDeckImporter::class);
        \assert($importer instanceof OnePieceDeckImporter);
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        $parsed = (new OnePieceDeckListParser())->parse((new DeckLists())->text(self::LIST));
        $importer->import($parsed, $this->game);
        $this->entityManager()->flush();

        return $repository->findOneBy(['name' => $parsed->name, 'game' => $this->game]) ?? self::fail(self::LIST);
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\OnePieceGame;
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

/**
 * What the functional tests of a One Piece game need and `make db-test` does not load (one-piece E5/4.3, E5/4.4): the
 * game, the cards of the two demonstration lists taken from the tracked corpus, and the decks those lists — and an
 * illegal one — import into, written inside a transaction rolled back after each test, through the client's own
 * kernel, never rebooted (the technique of `CardListOnePieceFixture`). The CardAst artefacts must be on disk
 * (`make onepiece-ast-generate`), as for every test of the engine.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait OnePieceSessions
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

    /**
     * @param list<array<string, mixed>> $seats
     *
     * @return array<string, mixed>
     */
    private function post(array $seats, int $seed): array
    {
        return $this->send('/api/sessions', ['seats' => $seats, 'seed' => $seed]);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function send(string $path, array $payload): array
    {
        $this->client->loginUser($this->player());
        $this->client->request(
            'POST',
            $path,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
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

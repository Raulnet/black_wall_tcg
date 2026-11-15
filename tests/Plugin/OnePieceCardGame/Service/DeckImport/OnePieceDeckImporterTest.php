<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckCardResolver;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImportOutcome;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImportResult;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `OnePieceDeckImporter` on the test database (one-piece E2/3.2): a deck created with its sections and the base
 * printing of each card, re-imported without a single write, replaced on a modified list, refused whole on an unknown
 * number, imported as written without a Leader, and never matching a player's deck of the same name.
 *
 * Isolation: `make db-test` loads no One Piece game; each test creates its own `Game` and cards inside a transaction
 * that `tearDown()` rolls back, so nothing outlives it.
 */
final class OnePieceDeckImporterTest extends KernelTestCase
{
    /** printing id => [card number, category]: the base and a parallel of the Leader, a parallel-only card. */
    private const PRINTINGS = [
        'OP16-001' => ['OP16-001', OnePieceCardCategory::Leader],
        'OP16-001_p1' => ['OP16-001', OnePieceCardCategory::Leader],
        'OP16-019' => ['OP16-019', OnePieceCardCategory::Character],
        'OP16-019_p1' => ['OP16-019', OnePieceCardCategory::Character],
        'OP16-021' => ['OP16-021', OnePieceCardCategory::Event],
        'OP16-034' => ['OP16-034', OnePieceCardCategory::Stage],
        'OP16-099_p1' => ['OP16-099', OnePieceCardCategory::Character],
    ];

    private const LIST = "# Rouge Luffy\n1xOP16-001\n4xOP16-019\n4 OP16-021";

    private EntityManagerInterface $entityManager;

    private OnePieceDeckImporter $importer;

    private Game $game;

    /** @var array{insertions: int, updates: int, deletions: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);
        /** @var DeckRepository $decks */
        $decks = $entityManager->getRepository(Deck::class);
        $resolver = new OnePieceDeckCardResolver($entityManager);
        $this->importer = new OnePieceDeckImporter($entityManager, $decks, $resolver);

        $this->game = (new Game())->setName('One Piece Card Game (test)')->setSlug('one_piece_deck_importer_test');
        $set = (new CardSet())->setOriginId('622116')->setName('OP-16 (test)')->setGame($this->game);
        $this->entityManager->persist($this->game);
        $this->entityManager->persist($set);
        foreach (self::PRINTINGS as $printing => [$number, $category]) {
            $card = (new CardOnePiece())->setCardNumber($number)->setCategory($category);
            $card->setName($number)->setOriginId($printing)->setGame($this->game)->setCardSet($set);
            $this->entityManager->persist($card);
        }
        $this->entityManager->flush();
        $this->resetFlushed();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }

        parent::tearDown();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $this->flushed['insertions'] += \count($unitOfWork->getScheduledEntityInsertions());
        $this->flushed['updates'] += \count($unitOfWork->getScheduledEntityUpdates());
        $this->flushed['deletions'] += \count($unitOfWork->getScheduledEntityDeletions());
    }

    public function test_a_list_creates_an_imported_deck_of_base_printings_in_their_sections(): void
    {
        $result = $this->import(self::LIST);

        self::assertSame(OnePieceDeckImportOutcome::Created, $result->outcome);
        self::assertSame('Rouge Luffy', $result->name);
        self::assertSame([], $result->unknown);

        $this->entityManager->clear();
        $deck = $this->deck('Rouge Luffy');
        self::assertTrue($deck->isImported());
        self::assertNull($deck->getOwner(), 'An imported deck belongs to no player.');
        self::assertSame($this->game->getId(), $deck->getGame()?->getId());
        self::assertSame(
            ['OP16-001|leader' => 1, 'OP16-019|main' => 4, 'OP16-021|main' => 4],
            $this->composition($deck),
            'The base printing (originId = card number), never a parallel; Leader by category.',
        );
    }

    public function test_a_second_pass_on_the_same_list_writes_nothing(): void
    {
        $this->import(self::LIST);
        $this->entityManager->clear();
        $this->resetFlushed();

        $result = $this->import(self::LIST);

        self::assertSame(OnePieceDeckImportOutcome::Unchanged, $result->outcome);
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        self::assertSame(1, $this->decks('Rouge Luffy'));
    }

    public function test_a_modified_list_replaces_the_composition(): void
    {
        $this->import(self::LIST);
        $this->entityManager->clear();

        $result = $this->import("# Rouge Luffy\n1xOP16-001\n2xOP16-019\n// OP16-021 retirée\n3 OP16-034");

        self::assertSame(OnePieceDeckImportOutcome::Updated, $result->outcome);
        $this->entityManager->clear();
        self::assertSame(1, $this->decks('Rouge Luffy'), 'Found again by (game, name): updated, not duplicated.');
        self::assertSame(
            ['OP16-001|leader' => 1, 'OP16-019|main' => 2, 'OP16-034|main' => 3],
            $this->composition($this->deck('Rouge Luffy')),
        );
        self::assertSame(OnePieceDeckImportOutcome::Unchanged, $this->import(
            "# Rouge Luffy\n3 OP16-034\n2xOP16-019\n1xOP16-001",
        )->outcome, 'The order of the lines is not the composition.');
    }

    public function test_an_unknown_number_refuses_the_whole_list_and_writes_nothing(): void
    {
        $result = $this->import("# Inconnu\n1xOP16-001\n4xOP99-001\n4xOP16-099");

        self::assertSame(OnePieceDeckImportOutcome::Refused, $result->outcome);
        self::assertNull($result->deck);
        self::assertSame(
            [
                'name' => 'Inconnu',
                'outcome' => 'refused',
                'unknown' => [['line' => 3, 'card_number' => 'OP99-001'], ['line' => 4, 'card_number' => 'OP16-099']],
            ],
            $result->toArray(),
            'A card printed only as a parallel has no base row: unknown too.',
        );
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        self::assertSame(0, $this->decks('Inconnu'));
    }

    public function test_a_refused_update_leaves_the_existing_deck_as_it_was(): void
    {
        $this->import(self::LIST);
        $this->entityManager->clear();
        $this->resetFlushed();

        $result = $this->import("# Rouge Luffy\n1xOP16-001\n4xOP99-001");

        self::assertSame(OnePieceDeckImportOutcome::Refused, $result->outcome);
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        $this->entityManager->clear();
        self::assertSame(
            ['OP16-001|leader' => 1, 'OP16-019|main' => 4, 'OP16-021|main' => 4],
            $this->composition($this->deck('Rouge Luffy')),
        );
    }

    public function test_a_deck_without_a_leader_is_imported_as_written(): void
    {
        $result = $this->import("# Sans Leader\n4xOP16-019\n4 OP16-021");

        self::assertSame(OnePieceDeckImportOutcome::Created, $result->outcome, 'Legality is read, it does not filter.');
        $this->entityManager->clear();
        self::assertSame(
            ['OP16-019|main' => 4, 'OP16-021|main' => 4],
            $this->composition($this->deck('Sans Leader')),
        );
    }

    public function test_a_players_deck_of_the_same_name_is_never_matched(): void
    {
        $personal = (new Deck())->setName('Rouge Luffy')->setGame($this->game);
        $this->entityManager->persist($personal);
        $this->entityManager->flush();

        self::assertSame(OnePieceDeckImportOutcome::Created, $this->import(self::LIST)->outcome);
        $this->entityManager->clear();
        self::assertSame(2, $this->decks('Rouge Luffy'));
        $reloaded = $this->entityManager->find(Deck::class, $personal->getId());
        self::assertNotNull($reloaded);
        self::assertCount(0, $reloaded->getDeckCards());
    }

    private function import(string $list): OnePieceDeckImportResult
    {
        $game = $this->entityManager->find(Game::class, $this->game->getId());
        self::assertNotNull($game);
        $result = $this->importer->import((new OnePieceDeckListParser())->parse($list), $game);
        $this->entityManager->flush();

        return $result;
    }

    private function resetFlushed(): void
    {
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];
    }

    private function deck(string $name): Deck
    {
        $deck = $this->entityManager->getRepository(Deck::class)
            ->findOneBy(['game' => $this->game->getId(), 'name' => $name, 'imported' => true]);
        self::assertInstanceOf(Deck::class, $deck);

        return $deck;
    }

    private function decks(string $name): int
    {
        return $this->entityManager->getRepository(Deck::class)
            ->count(['game' => $this->game->getId(), 'name' => $name]);
    }

    /**
     * @return array<string, int> printing id|section => quantity, sorted
     */
    private function composition(Deck $deck): array
    {
        $composition = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $key = $deckCard->getCard()?->getOriginId() . '|' . $deckCard->getSection();
            $composition[$key] = $deckCard->getQuantity();
        }
        ksort($composition);

        return $composition;
    }
}

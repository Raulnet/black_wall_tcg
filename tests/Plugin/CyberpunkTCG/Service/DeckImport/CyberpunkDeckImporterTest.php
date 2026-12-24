<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\DeckImport;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssue;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssueReason;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportOutcome;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportResult;
use App\Repository\DeckRepository;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckImporter` on the test database (cyberpunk E4/3.2): the reference deck created on the default printing
 * of each card, re-imported without a single write, replaced in place, refused WHOLE on an unknown, ambiguous or
 * misplaced card and on a list the parser could not read, never matching another game's card or a player's deck.
 *
 * `make db-test` loads the Cyberpunk corpus (`cyberpunk:game:create`); every test runs in a transaction that
 * `tearDown()` rolls back, so nothing outlives it. Without the corpus the test is skipped: an empty base is not a
 * defect of the code.
 */
final class CyberpunkDeckImporterTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private CyberpunkDeckImporter $importer;

    private CyberpunkDeckListParser $parser;

    private Game $game;

    /** @var array{insertions: int, updates: int, deletions: int} */
    private array $flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->entityManager->getConnection()->beginTransaction();
        /** @var DeckRepository $decks */
        $decks = $entityManager->getRepository(Deck::class);
        // `make db-test` imports the tracked lists (E4/4.1): they are set aside, inside the transaction.
        foreach ($decks->findBy(['game' => $game, 'imported' => true]) as $deck) {
            $this->entityManager->remove($deck);
        }
        $this->entityManager->flush();
        $this->entityManager->getEventManager()->addEventListener(Events::onFlush, $this);
        $resolver = new CyberpunkDeckCardResolver($entityManager);
        $this->importer = new CyberpunkDeckImporter($entityManager, $decks, $resolver);
        $this->parser = new CyberpunkDeckListParser();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            $this->entityManager->getEventManager()->removeEventListener(Events::onFlush, $this);
            if ($this->entityManager->getConnection()->isTransactionActive()) {
                $this->entityManager->getConnection()->rollBack();
            }
            $this->entityManager->clear();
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

    public function testTheReferenceDeckIsCreatedOnTheDefaultPrintingOfEachCard(): void
    {
        $result = $this->import((new TrackedCorpus())->referenceDeck());

        self::assertSame(CyberpunkDeckImportOutcome::Created, $result->outcome);
        $deck = $result->deck;
        self::assertInstanceOf(Deck::class, $deck);
        self::assertSame('gig control GGY', $deck->getName());
        self::assertTrue($deck->isImported());
        self::assertNull($deck->getOwner());
        self::assertSame($this->game, $deck->getGame());
        // 18 lines, 43 cards: 3 Legends and a main deck of 40 (15 + 12 + 13); the reference deck has no sideboard.
        self::assertCount(18, $deck->getDeckCards());
        self::assertSame(['legends' => 3, 'main' => 40], $this->sizes($deck));
        foreach ($deck->getDeckCards() as $deckCard) {
            $card = $deckCard->getCard();
            self::assertInstanceOf(CardCyberpunk::class, $card);
            self::assertTrue($card->isDefaultPrinting(), (string) $card->getName());
            self::assertSame($this->game, $card->getGame());
            self::assertSame('legends' === $deckCard->getSection(), 'Legend' === $card->getCardType());
        }
        $legends = $this->names($deck, 'legends');
        sort($legends);
        self::assertSame([
            'Hanako Arasaka: Daughter of the Emperor',
            'Kerry Eurodyne: Axe, Attitude, Audience',
            'Padre: Man of the Cross',
        ], $legends);
    }

    public function testReimportingTheSameListWritesNothing(): void
    {
        $text = (new TrackedCorpus())->referenceDeck();
        $first = $this->import($text);
        $this->entityManager->flush();
        $ids = $this->ids($first->deck);
        $this->resetFlushed();

        $second = $this->import($text);
        $this->entityManager->flush();

        self::assertSame(CyberpunkDeckImportOutcome::Unchanged, $second->outcome);
        self::assertSame($first->deck, $second->deck);
        self::assertSame($ids, $this->ids($second->deck));
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
    }

    public function testAModifiedListIsReplacedInPlace(): void
    {
        $text = (new TrackedCorpus())->referenceDeck();
        $first = $this->import($text);
        $this->entityManager->flush();
        $ids = $this->ids($first->deck);

        $modified = str_replace(
            ["3 Corpo Security\n", "2 Memory Relapse\n"],
            ["2 Corpo Security\n", "2 Memory Relapse\n\n// Sideboard (1)\n1 Corpo Security\n"],
            $text,
        );
        $second = $this->import($modified);
        $this->entityManager->flush();

        self::assertSame(CyberpunkDeckImportOutcome::Updated, $second->outcome);
        self::assertSame($first->deck, $second->deck);
        self::assertSame(['legends' => 3, 'main' => 39, 'sideboard' => 1], $this->sizes($second->deck));
        // the 18 existing rows keep their ids, one is added for the sideboard
        self::assertSame($ids, array_intersect_key($this->ids($second->deck), $ids));
        self::assertCount(19, $second->deck?->getDeckCards() ?? []);
    }

    public function testAnUnknownNameRefusesTheWholeListAndKeepsTheExistingDeck(): void
    {
        $text = (new TrackedCorpus())->referenceDeck();
        $first = $this->import($text);
        $this->entityManager->flush();
        $this->resetFlushed();

        $result = $this->import(str_replace('3 Riot Shield', '3 Riot Shield: Mark II', $text));
        $this->entityManager->flush();

        self::assertSame(CyberpunkDeckImportOutcome::Refused, $result->outcome);
        self::assertNull($result->deck);
        self::assertSame('gig control GGY', $result->name);
        self::assertSame([[
            'line' => 18,
            'text' => 'Riot Shield: Mark II',
            'reason' => 'unknown_card',
            'detail' => '',
        ]], $result->toArray()['issues']);
        self::assertSame(['insertions' => 0, 'updates' => 0, 'deletions' => 0], $this->flushed);
        self::assertSame(['legends' => 3, 'main' => 40], $this->sizes($first->deck));
    }

    public function testANameIsComparedWithoutCase(): void
    {
        $result = $this->import("# casse\n// Legends (1)\n1 PADRE: man of the cross\n// Units (3)\n3 corpo security\n");

        self::assertSame(CyberpunkDeckImportOutcome::Created, $result->outcome);
        self::assertSame(['Padre: Man of the Cross'], $this->names($result->deck, 'legends'));
        self::assertSame(['Corpo Security'], $this->names($result->deck, 'main'));
    }

    public function testTheSameCardOnTwoLinesOfASectionAddsUp(): void
    {
        $result = $this->import("# twice\n// Units (3)\n1 Corpo Security\n// Gears (2)\n2 Corpo Security\n");

        self::assertSame(CyberpunkDeckImportOutcome::Created, $result->outcome);
        self::assertCount(1, $result->deck?->getDeckCards() ?? []);
        self::assertSame(['main' => 3], $this->sizes($result->deck));
    }

    public function testALegendUnderAMainDeckHeadingIsRefused(): void
    {
        $result = $this->import("# misplaced\n// Units (1)\n1 Padre: Man of the Cross\n");

        self::assertSame(
            [[3, 'Padre: Man of the Cross', CyberpunkDeckImportIssueReason::LegendInMainDeck]],
            $this->issues($result),
        );
    }

    public function testACardThatIsNotALegendUnderLegendsIsRefused(): void
    {
        $result = $this->import("# misplaced\n// Legends (1)\n1 Corpo Security\n");

        self::assertSame(
            [[3, 'Corpo Security', CyberpunkDeckImportIssueReason::NotALegend]],
            $this->issues($result),
        );
    }

    public function testTheSideboardTakesAnyCardButALegend(): void
    {
        $result = $this->import("# side\n// Sideboard (2)\n1 Riot Shield\n1 Corpo Security\n");

        self::assertSame(CyberpunkDeckImportOutcome::Created, $result->outcome);
        self::assertSame(['sideboard' => 2], $this->sizes($result->deck));
    }

    public function testALegendUnderSideboardIsRefused(): void
    {
        $result = $this->import("# side legend\n// Sideboard (2)\n1 Padre: Man of the Cross\n1 Corpo Security\n");

        self::assertSame(CyberpunkDeckImportOutcome::Refused, $result->outcome);
        self::assertSame(
            [[3, 'Padre: Man of the Cross', CyberpunkDeckImportIssueReason::LegendInSideboard]],
            $this->issues($result),
        );
    }

    public function testAListTheParserCouldNotReadWholeIsRefused(): void
    {
        $result = $this->import("// Units (3)\n3 Corpo Security\n// Eddies (1)\n1 Riot Shield\n");

        self::assertSame(CyberpunkDeckImportOutcome::Refused, $result->outcome);
        self::assertNull($result->name);
        self::assertSame([
            [0, '', CyberpunkDeckImportIssueReason::Untitled],
            [3, '// Eddies (1)', CyberpunkDeckImportIssueReason::UnreadableLine],
            [4, '1 Riot Shield', CyberpunkDeckImportIssueReason::UnreadableLine],
        ], $this->issues($result));
    }

    public function testTwoDefaultPrintingsOfOneNameAreAmbiguous(): void
    {
        $this->card($this->game, 'Corpo Security');

        $result = $this->import("# ambiguous\n// Units (3)\n3 Corpo Security\n");

        self::assertSame(
            [[3, 'Corpo Security', CyberpunkDeckImportIssueReason::AmbiguousCard]],
            $this->issues($result),
        );
    }

    public function testAnotherGamesCardIsNeverMatched(): void
    {
        $other = (new Game())->setName('Cyberpunk TCG (other)')->setSlug('cyberpunk_deck_importer_other');
        $this->entityManager->persist($other);
        $this->card($other, 'Corpo Security');
        $this->card($other, 'Only Elsewhere');

        $result = $this->import("# games\n// Units (4)\n3 Corpo Security\n1 Only Elsewhere\n");

        self::assertSame(
            [[4, 'Only Elsewhere', CyberpunkDeckImportIssueReason::UnknownCard]],
            $this->issues($result),
        );
    }

    public function testAPlayersDeckOfTheSameNameIsNeverMatched(): void
    {
        $players = (new Deck())->setName('gig control GGY')->setGame($this->game);
        $this->entityManager->persist($players);
        $this->entityManager->flush();

        $result = $this->import((new TrackedCorpus())->referenceDeck());

        self::assertSame(CyberpunkDeckImportOutcome::Created, $result->outcome);
        self::assertNotSame($players, $result->deck);
        self::assertCount(0, $players->getDeckCards());
    }

    private function import(string $text): CyberpunkDeckImportResult
    {
        return $this->importer->import($this->parser->parse($text), $this->game);
    }

    /**
     * Each issue as [line, text, reason].
     *
     * @return list<array{int, string, CyberpunkDeckImportIssueReason}>
     */
    private function issues(CyberpunkDeckImportResult $result): array
    {
        self::assertSame(CyberpunkDeckImportOutcome::Refused, $result->outcome);
        self::assertNull($result->deck);

        return array_map(
            static fn (CyberpunkDeckImportIssue $issue): array => [$issue->lineNumber, $issue->text, $issue->reason],
            $result->issues,
        );
    }

    /** @return array<string, int> section => cards */
    private function sizes(?Deck $deck): array
    {
        $sizes = [];
        foreach ($deck?->getDeckCards() ?? [] as $deckCard) {
            $section = (string) $deckCard->getSection();
            $sizes[$section] = ($sizes[$section] ?? 0) + $deckCard->getQuantity();
        }
        ksort($sizes);

        return $sizes;
    }

    /** @return list<string> */
    private function names(?Deck $deck, string $section): array
    {
        $names = [];
        foreach ($deck?->getDeckCards() ?? [] as $deckCard) {
            if ($deckCard->getSection() === $section) {
                $names[] = (string) $deckCard->getCard()?->getName();
            }
        }

        return $names;
    }

    /** @return array<string, int> card|section => DeckCard id */
    private function ids(?Deck $deck): array
    {
        $ids = [];
        foreach ($deck?->getDeckCards() ?? [] as $deckCard) {
            $ids[$deckCard->getCard()?->getId().'|'.$deckCard->getSection()] = (int) $deckCard->getId();
        }
        ksort($ids);

        return $ids;
    }

    private function card(Game $game, string $name): void
    {
        $set = (new CardSet())->setOriginId('importer-test-'.bin2hex(random_bytes(3)))->setName('test')->setGame($game);
        $this->entityManager->persist($set);
        $id = bin2hex(random_bytes(8));
        $card = (new CardCyberpunk())->setCharacteristics([
            'printingId' => $id,
            'defaultPrinting' => true,
            'sourceCardId' => $id,
            'externalId' => 'cb-test-'.$id,
            'collectorNumber' => '999',
            'language' => 'en',
            'color' => 'Red',
            'cardType' => 'Unit',
            'rarity' => 'Common',
        ]);
        $card->setName($name)->setOriginId('test-'.$id)->setGame($game)->setCardSet($set);
        $this->entityManager->persist($card);
        $this->entityManager->flush();
    }

    private function resetFlushed(): void
    {
        $this->flushed = ['insertions' => 0, 'updates' => 0, 'deletions' => 0];
    }
}

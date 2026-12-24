<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefusal;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutator;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkImportMode;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkImportReview;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckCardResolver;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssueReason;
use App\Repository\DeckRepository;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkImportReview` on the test database (cyberpunk E4/3.6): the reference list reviewed then applied gives the
 * reference deck; a list with a refused line writes nothing; merging adds. Every test runs on a deck of no owner
 * created in a transaction that `tearDown()` rolls back.
 */
final class CyberpunkImportReviewTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private CyberpunkImportReview $review;

    private Game $game;

    private Deck $deck;

    private User $user;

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
        $entityManager->getConnection()->beginTransaction();
        $this->deck = (new Deck())->setName('pasted')->setGame($game);
        $entityManager->persist($this->deck);
        $entityManager->flush();
        /** @var DeckRepository $decks */
        $decks = $entityManager->getRepository(Deck::class);
        $mutator = new CyberpunkDeckMutator($entityManager);
        $importer = new CyberpunkDeckImporter($entityManager, $decks, new CyberpunkDeckCardResolver($entityManager));
        $this->review = new CyberpunkImportReview($importer, $mutator);
        $this->user = new User();
    }

    protected function tearDown(): void
    {
        if (isset($this->entityManager)) {
            if ($this->entityManager->getConnection()->isTransactionActive()) {
                $this->entityManager->getConnection()->rollBack();
            }
            $this->entityManager->clear();
        }
        parent::tearDown();
    }

    public function testTheReferenceListIsReviewedWithoutWritingAnything(): void
    {
        $decks = $this->decks();
        $revision = $this->deck->getRevision();

        $review = $this->review->review($this->game, (new TrackedCorpus())->referenceDeck())->toArray();

        self::assertTrue($review['ok']);
        self::assertSame('gig control GGY', $review['name']);
        self::assertSame([], $review['issues']);
        self::assertSame([], $review['refusals']);
        self::assertSame([], $review['gaps']);
        self::assertSame(
            ['legends' => 3, 'main' => 40, 'sideboard' => 0],
            array_map(static fn (array $section): int => $section['count'], $review['preview']),
        );
        self::assertCount(0, $this->deck->getDeckCards());
        self::assertSame($revision, $this->deck->getRevision());
        self::assertSame($decks, $this->decks());
    }

    public function testTheReferenceListAppliedGivesTheReferenceDeck(): void
    {
        $this->review->apply(
            $this->deck,
            $this->user,
            (new TrackedCorpus())->referenceDeck(),
            CyberpunkImportMode::Replace,
        );

        $this->entityManager->flush();

        $reference = $this->entityManager->getRepository(Deck::class)->findOneBy([
            'game' => $this->game,
            'name' => 'gig control GGY',
            'imported' => true,
        ]);
        self::assertInstanceOf(Deck::class, $reference);
        self::assertSame($this->composition($reference), $this->composition($this->deck));
        self::assertSame('pasted', $this->deck->getName());
    }

    public function testAListWithARefusedLineWritesNothing(): void
    {
        $this->review->apply(
            $this->deck,
            $this->user,
            "# mine\n// Units (3)\n3 Corpo Security\n",
            CyberpunkImportMode::Replace,
        );

        $before = $this->composition($this->deck);
        $revision = $this->deck->getRevision();

        $unknown = "# mine\n// Units (4)\n3 Corpo Security\n1 No Such Card\n";
        $review = $this->review->apply($this->deck, $this->user, $unknown, CyberpunkImportMode::Replace);

        self::assertFalse($review->isApplicable());
        self::assertSame([['line' => 4, 'reason' => 'unknown_card']], array_map(
            static fn (array $issue): array => ['line' => $issue['line'], 'reason' => $issue['reason']],
            $review->toArray()['issues'],
        ));
        self::assertSame($before, $this->composition($this->deck));
        self::assertSame($revision, $this->deck->getRevision());

        $unreadable = "# mine\n// Units\nthree Corpo Security\n";
        self::assertFalse($this->review->apply($this->deck, $this->user, $unreadable, CyberpunkImportMode::Merge)
            ->isApplicable());
        self::assertSame($before, $this->composition($this->deck));
    }

    public function testMergingAddsAndReplacingRemoves(): void
    {
        $this->review->apply(
            $this->deck,
            $this->user,
            "// Units\n1 Corpo Security\n1 MaxTac AV\n",
            CyberpunkImportMode::Replace,
        );

        $this->review->apply($this->deck, $this->user, "// Units\n2 Corpo Security\n", CyberpunkImportMode::Merge);

        self::assertSame(['main|Corpo Security' => 3, 'main|MaxTac AV' => 1], $this->composition($this->deck));

        $this->review->apply($this->deck, $this->user, "// Units\n2 Corpo Security\n", CyberpunkImportMode::Replace);

        self::assertSame(['main|Corpo Security' => 2], $this->composition($this->deck));
    }

    public function testAListWithoutTitleIsApplicable(): void
    {
        $review = $this->review->review($this->game, "// Legends (1)\n1 Padre: Man of the Cross\n");

        self::assertTrue($review->isApplicable());
        self::assertNull($review->name);
    }

    public function testALegendUnderSideboardIsRefusedAtItsLine(): void
    {
        $review = $this->review->review($this->game, "# side\n// Sideboard (1)\n1 Padre: Man of the Cross\n");

        // ADR 0566: the importer refuses it as the builder does — one issue at its line, no second refusal.
        self::assertFalse($review->isApplicable());
        $issues = $review->toArray()['issues'];
        self::assertCount(1, $issues);
        self::assertSame(3, $issues[0]['line']);
        self::assertSame(CyberpunkDeckImportIssueReason::LegendInSideboard->value, $issues[0]['reason']);
        self::assertSame([], $review->toArray()['refusals']);
    }

    public function testACountGapIsReportedAndDoesNotBlock(): void
    {
        $review = $this->review->review($this->game, "# gap\n// Units (5)\n3 Corpo Security\n")->toArray();

        self::assertTrue($review['ok']);
        self::assertSame([['line' => 2, 'heading' => 'Units', 'announced' => 5, 'read' => 3]], $review['gaps']);
    }

    public function testAnImportedDeckIsRefusedBeforeAnything(): void
    {
        $this->deck->setImported(true);

        try {
            $this->review->apply(
                $this->deck,
                $this->user,
                (new TrackedCorpus())->referenceDeck(),
                CyberpunkImportMode::Merge,
            );

            self::fail('An imported deck was written.');
        } catch (CyberpunkDeckMutationRefused $refused) {
            self::assertSame(CyberpunkDeckMutationRefusal::ImportedDeck, $refused->reason);
        }
        self::assertCount(0, $this->deck->getDeckCards());
    }

    /** @return array<string, int> `section|name` => quantity, sorted */
    private function composition(Deck $deck): array
    {
        $composition = [];
        foreach ($deck->getDeckCards() as $row) {
            $composition[$row->getSection().'|'.$row->getCard()?->getName()] = $row->getQuantity();
        }
        ksort($composition);

        return $composition;
    }

    private function decks(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM deck_card');
    }
}

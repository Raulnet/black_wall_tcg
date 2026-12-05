<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefusal;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutationRefused;
use App\Plugin\CyberpunkTCG\Deck\Build\CyberpunkDeckMutator;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckMutator` on the test database (cyberpunk E4/3.4): one test per gesture and per refusal, on a deck of no
 * owner created in a transaction that `tearDown()` rolls back. The cards are the default printings of the corpus
 * `make db-test` loads.
 */
final class CyberpunkDeckMutatorTest extends KernelTestCase
{
    private const string UNIT = 'Corpo Security';

    private const string LEGEND = 'Padre: Man of the Cross';

    private EntityManagerInterface $entityManager;

    private CyberpunkDeckMutator $mutator;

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
        $this->deck = (new Deck())->setName('under construction')->setGame($game);
        $entityManager->persist($this->deck);
        $entityManager->flush();
        $this->mutator = new CyberpunkDeckMutator($entityManager);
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

    public function testAddingACopyWritesTheDefaultPrintingAndMovesTheRevision(): void
    {
        $revision = $this->deck->getRevision();
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main);
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 2);
        $this->entityManager->flush();

        self::assertSame(['main' => [self::UNIT => 3]], $this->composition());
        self::assertSame($revision + 2, $this->deck->getRevision());
        $row = $this->deck->getDeckCards()->first();
        self::assertNotFalse($row);
        self::assertNotNull($row->getId());
    }

    public function testAVariantIdResolvesToTheDefaultPrintingOfItsCard(): void
    {
        $variant = $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy([
            'game' => $this->game,
            'defaultPrinting' => false,
        ]);
        self::assertInstanceOf(CardCyberpunk::class, $variant);

        $this->mutator->add($this->deck, $this->user, (int) $variant->getId(), CyberpunkDeckSection::Sideboard);

        $card = $this->deck->getDeckCards()->first();
        self::assertNotFalse($card);
        $default = $card->getCard();
        self::assertInstanceOf(CardCyberpunk::class, $default);
        self::assertTrue($default->isDefaultPrinting());
        self::assertSame($variant->getSourceCardId(), $default->getSourceCardId());
    }

    public function testAFourthCopyIsWrittenAndTheChecklistSaysItFails(): void
    {
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 4);

        self::assertSame(['main' => [self::UNIT => 4]], $this->composition());
        self::assertSame(LegalityCheck::FAIL, $this->check('copies')->status);
    }

    public function testAFourthLegendIsWrittenAndTheChecklistSaysItFails(): void
    {
        foreach (['Padre: Man of the Cross', 'Hanako Arasaka: Daughter of the Emperor',
            'Kerry Eurodyne: Axe, Attitude, Audience', 'Dum Dum: Maelstrom Triggerman'] as $legend) {
            $this->mutator->add($this->deck, $this->user, $this->id($legend), CyberpunkDeckSection::Legends);
        }

        self::assertCount(4, $this->composition()['legends']);
        self::assertSame(LegalityCheck::FAIL, $this->check('legends')->status);
    }

    public function testRemovingDecrementsThenRemovesTheRowAndAnAbsentCardChangesNothing(): void
    {
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 3);
        $this->mutator->remove($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main);
        self::assertSame(['main' => [self::UNIT => 2]], $this->composition());

        $this->mutator->remove($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 5);
        self::assertSame([], $this->composition());

        $revision = $this->deck->getRevision();
        $this->mutator->remove($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main);
        self::assertSame($revision, $this->deck->getRevision());
    }

    public function testSettingAQuantityWritesItAndZeroRemovesTheCard(): void
    {
        $this->mutator->setQuantity($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 2);
        self::assertSame(['main' => [self::UNIT => 2]], $this->composition());
        $revision = $this->deck->getRevision();

        $this->mutator->setQuantity($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 2);
        self::assertSame($revision, $this->deck->getRevision());

        $this->mutator->setQuantity($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 0);
        self::assertSame([], $this->composition());
    }

    public function testTheSameCardInTwoSectionsIsTwoRows(): void
    {
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 3);
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Sideboard);

        self::assertSame(['main' => [self::UNIT => 3], 'sideboard' => [self::UNIT => 1]], $this->composition());
    }

    public function testClearingASectionThenTheDeck(): void
    {
        $this->mutator->add($this->deck, $this->user, $this->id(self::LEGEND), CyberpunkDeckSection::Legends);
        $this->mutator->add($this->deck, $this->user, $this->id(self::UNIT), CyberpunkDeckSection::Main, 3);

        $this->mutator->clear($this->deck, $this->user, CyberpunkDeckSection::Main);
        self::assertSame(['legends' => [self::LEGEND => 1]], $this->composition());

        $this->mutator->clear($this->deck, $this->user);
        self::assertSame([], $this->composition());
        $revision = $this->deck->getRevision();
        $this->mutator->clear($this->deck, $this->user);
        self::assertSame($revision, $this->deck->getRevision());
    }

    public function testRenamingTrimsAndTheSameNameChangesNothing(): void
    {
        $this->mutator->rename($this->deck, $this->user, '  gig aggro  ');
        self::assertSame('gig aggro', $this->deck->getName());
        $revision = $this->deck->getRevision();

        $this->mutator->rename($this->deck, $this->user, 'gig aggro');
        self::assertSame($revision, $this->deck->getRevision());
    }

    public function testAnEmptyNameIsRefused(): void
    {
        $this->assertRefused(CyberpunkDeckMutationRefusal::InvalidName, fn () => $this->mutator->rename(
            $this->deck,
            $this->user,
            '   ',
        ));
    }

    public function testALegendInTheMainDeckIsRefusedWithItsRule(): void
    {
        $refusal = $this->refusal(fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            $this->id(self::LEGEND),
            CyberpunkDeckSection::Main,
        ));

        self::assertSame(CyberpunkDeckMutationRefusal::LegendOutsideLegends, $refusal->reason);
        self::assertSame('7.3', $refusal->rule());
        self::assertSame(422, $refusal->reason->httpStatus());
        self::assertSame([], $this->composition());
    }

    public function testALegendInTheSideboardIsRefused(): void
    {
        $this->assertRefused(CyberpunkDeckMutationRefusal::LegendOutsideLegends, fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            $this->id(self::LEGEND),
            CyberpunkDeckSection::Sideboard,
        ));
    }

    public function testAnotherCardUnderLegendsIsRefused(): void
    {
        $refusal = $this->refusal(fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            $this->id(self::UNIT),
            CyberpunkDeckSection::Legends,
        ));

        self::assertSame(CyberpunkDeckMutationRefusal::NotALegend, $refusal->reason);
        self::assertSame('7.3', $refusal->rule());
    }

    public function testAnUnknownIdIsRefused(): void
    {
        $this->assertRefused(CyberpunkDeckMutationRefusal::UnknownCard, fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            2147483647,
            CyberpunkDeckSection::Main,
        ));
    }

    public function testACardOfAnotherGameIsRefused(): void
    {
        $other = $this->entityManager->createQueryBuilder()
            ->select('c')->from(Card::class, 'c')
            ->where('c.game != :game')->setParameter('game', $this->game)
            ->setMaxResults(1)->getQuery()->getOneOrNullResult();
        if (!$other instanceof Card) {
            self::markTestSkipped('No card of another game in the test database.');
        }

        $this->assertRefused(CyberpunkDeckMutationRefusal::UnknownCard, fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            (int) $other->getId(),
            CyberpunkDeckSection::Main,
        ));
    }

    public function testACountBelowOneIsRefused(): void
    {
        $this->assertRefused(CyberpunkDeckMutationRefusal::InvalidQuantity, fn () => $this->mutator->add(
            $this->deck,
            $this->user,
            $this->id(self::UNIT),
            CyberpunkDeckSection::Main,
            0,
        ));
    }

    public function testANegativeQuantityIsRefused(): void
    {
        $this->assertRefused(CyberpunkDeckMutationRefusal::InvalidQuantity, fn () => $this->mutator->setQuantity(
            $this->deck,
            $this->user,
            $this->id(self::UNIT),
            CyberpunkDeckSection::Main,
            -1,
        ));
    }

    public function testAnImportedDeckIsRefused(): void
    {
        $this->deck->setImported(true);

        $refusal = $this->refusal(fn () => $this->mutator->rename($this->deck, $this->user, 'mine now'));

        self::assertSame(CyberpunkDeckMutationRefusal::ImportedDeck, $refusal->reason);
        self::assertSame(403, $refusal->reason->httpStatus());
    }

    public function testAnotherPlayersDeckIsRefused(): void
    {
        $this->deck->setOwner(new User());

        $refusal = $this->refusal(fn () => $this->mutator->clear($this->deck, $this->user));

        self::assertSame(CyberpunkDeckMutationRefusal::NotYours, $refusal->reason);
        self::assertSame(403, $refusal->reason->httpStatus());
    }

    private function id(string $name): int
    {
        $card = $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy([
            'game' => $this->game,
            'name' => $name,
            'defaultPrinting' => true,
        ]);
        self::assertInstanceOf(CardCyberpunk::class, $card, $name);

        return (int) $card->getId();
    }

    /** @return array<string, array<string, int>> section => card name => quantity */
    private function composition(): array
    {
        $composition = [];
        foreach ($this->deck->getDeckCards() as $row) {
            $composition[(string) $row->getSection()][(string) $row->getCard()?->getName()] = $row->getQuantity();
        }
        ksort($composition);

        return $composition;
    }

    private function check(string $subject): LegalityCheck
    {
        $legality = static::getContainer()->get(CyberpunkDeckLegality::class);
        \assert($legality instanceof CyberpunkDeckLegality);
        $sections = [];
        foreach ($this->deck->getDeckCards() as $row) {
            $sections[(string) $row->getSection()][] = $row;
        }
        foreach ($legality->checks($this->deck, $sections) as $check) {
            if ($check->subject === $subject) {
                return $check;
            }
        }
        self::fail(sprintf('No %s line.', $subject));
    }

    private function refusal(callable $gesture): CyberpunkDeckMutationRefused
    {
        try {
            $gesture();
        } catch (CyberpunkDeckMutationRefused $refused) {
            return $refused;
        }
        self::fail('The gesture was not refused.');
    }

    private function assertRefused(CyberpunkDeckMutationRefusal $reason, callable $gesture): void
    {
        self::assertSame($reason, $this->refusal($gesture)->reason);
    }
}

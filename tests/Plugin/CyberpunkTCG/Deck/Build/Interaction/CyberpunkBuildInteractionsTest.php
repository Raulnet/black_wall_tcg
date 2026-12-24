<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Build\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeckReason;
use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`CyberpunkBuildInteractions`** (cyberpunk E5/3.2) on the test database: the reference deck's graph with each card
 * shown by its default printing, its image and its page; an unreadable deck refused with the population's reason;
 * the sideboard outside. Decks are built in memory, nothing is written.
 */
final class CyberpunkBuildInteractionsTest extends KernelTestCase
{
    private const string REFERENCE_DECK = 'gig control GGY';

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
    }

    public function testTheReferenceDeckIsServedWithTheDefaultPrintingOfEachCard(): void
    {
        $deck = $this->reference();

        $view = $this->service()->of($deck);

        self::assertSame(
            ['id' => $deck->getId(), 'name' => self::REFERENCE_DECK, 'revision' => $deck->getRevision()],
            $view['deck'],
        );
        self::assertSame(
            ['deck', 'counts', 'keys', 'cards', 'rules', 'edges', 'self_contained', 'unread'],
            array_keys($view),
        );
        self::assertNotSame([], $view['cards']);
        $cards = $this->entityManager()->getRepository(CardCyberpunk::class);
        foreach ($view['cards'] as $node) {
            $printing = $cards->find($node['printing_id']);
            self::assertInstanceOf(CardCyberpunk::class, $printing);
            self::assertTrue($printing->isDefaultPrinting(), $node['name']);
            self::assertSame($node['card_id'], $printing->getSourceCardId());
            self::assertSame($printing->getImgUrl(), $node['image']);
            self::assertSame('/cards/'.$printing->getId(), $node['path']);
            self::assertSame('/cards/'.$printing->getId().'/preview', $node['preview']);
        }
        foreach ($view['rules'] as $rule) {
            self::assertSame(sprintf('/rules/%s?game=%d', $rule['rule'], $this->game->getId()), $rule['path']);
        }
        self::assertSame(json_encode($view), json_encode($this->service()->of($deck)));
    }

    public function testADeckWithoutItsThreeLegendsIsRefusedWithThePopulationsReason(): void
    {
        $legends = 0;
        $deck = $this->copy(static function (DeckCard $line) use (&$legends): bool {
            return CyberpunkDeckSection::Legends->value !== $line->getSection() || ++$legends <= 2;
        });

        try {
            $this->service()->of($deck);
            self::fail('A deck of 2 Legends has no population.');
        } catch (CyberpunkUnreadableDeck $refusal) {
            self::assertSame(CyberpunkUnreadableDeckReason::Legends, $refusal->reason);
            self::assertSame(2, $refusal->count);
        }
    }

    /** The sideboard enters no node (ADR 0592): moving the whole main deck there leaves no main deck to read. */
    public function testTheSideboardIsOutsideTheGraph(): void
    {
        $deck = $this->copy(static fn (): bool => true, CyberpunkDeckSection::Sideboard->value);

        $this->expectException(CyberpunkUnreadableDeck::class);
        $this->service()->of($deck);
    }

    private function service(): CyberpunkBuildInteractions
    {
        $service = static::getContainer()->get(CyberpunkBuildInteractions::class);
        \assert($service instanceof CyberpunkBuildInteractions);

        return $service;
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
     * An unpersisted copy of the reference deck holding the lines `$keep` accepts, its main deck moved to `$main`.
     *
     * @param callable(DeckCard): bool $keep
     */
    private function copy(callable $keep, string $main = 'main'): Deck
    {
        $copy = (new Deck())->setName('E5 3.2 deck')->setGame($this->game);
        foreach ($this->reference()->getDeckCards() as $line) {
            if (!$keep($line)) {
                continue;
            }
            $section = (string) $line->getSection();
            $copy->addDeckCard((new DeckCard())->setCard($line->getCard())->setQuantity($line->getQuantity())
                ->setSection(CyberpunkDeckSection::Main->value === $section ? $main : $section));
        }

        return $copy;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}

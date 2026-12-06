<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeckReason;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckPopulationBuilder` on the test database (cyberpunk E5/2.1): the eight imported lists of
 * `Resources/Decks/` read back as `/decks` reads them, and decks built in memory from them — `DeckCard` rows never
 * persisted — for the refusals, the sideboard and the printings of one card.
 */
final class CyberpunkDeckPopulationBuilderTest extends KernelTestCase
{
    private const string REFERENCE_DECK = 'gig control';

    private EntityManagerInterface $entityManager;

    private CyberpunkDeckPopulationBuilder $builder;

    private Game $game;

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
        // no consumer injects it yet (3.1 will): the container removes an unused service, so it is built here
        $this->builder = new CyberpunkDeckPopulationBuilder(new CyberpunkPopulationAsts(\dirname(__DIR__, 5)));
    }

    public function testTheEightListsEachHaveThreeLegendsApartAndTheirWholeMainDeck(): void
    {
        $decks = $this->entityManager->getRepository(Deck::class)->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(8, $decks);
        $sizes = [];
        foreach ($decks as $deck) {
            $sections = $this->sections($deck);
            $population = $this->builder->of($sections);

            self::assertSame(3, self::copies($population->legends), (string) $deck->getName());
            self::assertSame(self::lineCount($sections[CyberpunkDeckSection::Main->value]), $population->mainSize());
            foreach ($population->legends as $legend) {
                self::assertSame(CyberpunkDeckSection::LEGEND_TYPE, $legend->type);
            }
            $sizes[] = $population->mainSize();
        }
        sort($sizes);

        self::assertSame([40, 40, 40, 40, 40, 40, 42, 44], $sizes);
    }

    public function testEachCardCarriesItsCharacteristicsAndItsCardAstAsTheImportCompiledIt(): void
    {
        $population = $this->builder->of($this->sections($this->reference()));
        foreach ([...$population->legends, ...$population->main] as $card) {
            $printing = $this->defaultPrinting($card->cardId);
            $characteristics = $printing->characteristics();

            self::assertSame($printing->getCost(), $card->cost, $card->name);
            self::assertSame($printing->getPower(), $card->power, $card->name);
            self::assertSame($printing->getRam(), $card->ram, $card->name);
            self::assertSame($printing->isEddiable(), $card->sellTag, $card->name);
            self::assertSame($printing->getColor(), $card->color?->value, $card->name);
            self::assertContains($card->astStatus(), ['complete', 'partial', 'unparsed', 'empty'], $card->name);
            self::assertSame(
                [
                    CyberpunkAstFacets::KEYWORDS => $characteristics['astKeywords'],
                    CyberpunkAstFacets::GENRES => $characteristics['astGenres'],
                    CyberpunkAstFacets::VERBS => $characteristics['astVerbs'],
                ],
                CyberpunkAstFacets::of($card->ast),
                $card->name.' : the facets the import wrote are those of the CardAst compiled here',
            );
        }
        self::assertSame(15, \count($population->main), 'the fifteen lines of gig_control.txt, one card each');
        self::assertSame(40, $population->mainSize());
    }

    public function testADeckWithTwoLegendsIsRefusedWithItsReason(): void
    {
        $sections = $this->sections($this->reference());
        array_pop($sections[CyberpunkDeckSection::Legends->value]);

        $refusal = $this->refusal($sections);

        self::assertSame(CyberpunkUnreadableDeckReason::Legends, $refusal->reason);
        self::assertSame(2, $refusal->count);
        self::assertStringContainsString('2 Legend', $refusal->getMessage());
    }

    public function testADeckWithoutMainDeckIsRefusedWithItsReason(): void
    {
        $sections = $this->sections($this->reference());
        unset($sections[CyberpunkDeckSection::Main->value]);

        $refusal = $this->refusal($sections);

        self::assertSame(CyberpunkUnreadableDeckReason::NoMainDeck, $refusal->reason);
        self::assertSame(0, $refusal->count);
    }

    public function testAnIllegalButReadableDeckHasItsPopulation(): void
    {
        $sections = $this->sections($this->reference());
        $sections[CyberpunkDeckSection::Main->value] = \array_slice($sections[CyberpunkDeckSection::Main->value], 0, 4);
        $legend = $sections[CyberpunkDeckSection::Legends->value][0]->getCard();
        \assert($legend instanceof CardCyberpunk);
        $sections[CyberpunkDeckSection::Main->value][] = self::line($legend, 1, CyberpunkDeckSection::Main);

        $population = $this->builder->of($sections);

        self::assertSame(13, $population->mainSize(), 'four lines of three, and a Legend in the main deck');
        self::assertSame(CyberpunkDeckSection::LEGEND_TYPE, $population->main[4]->type);
    }

    public function testTheSideboardEntersNoPopulation(): void
    {
        $sections = $this->sections($this->reference());
        $without = $this->builder->of($sections);
        $outsider = $this->outsider($without);
        $sections[CyberpunkDeckSection::Sideboard->value] = [self::line($outsider, 2, CyberpunkDeckSection::Sideboard)];

        $with = $this->builder->of($sections);

        self::assertEquals($without, $with);
        self::assertNull($with->card((string) $outsider->getSourceCardId()));
    }

    public function testTwoPrintingsOfOneCardAreOneCardWithTheirCopiesSummed(): void
    {
        $sections = $this->sections($this->reference());
        $main = $sections[CyberpunkDeckSection::Main->value];
        $variant = null;
        foreach ($main as $line) {
            $card = $line->getCard();
            \assert($card instanceof CardCyberpunk);
            $variant = $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy(
                ['sourceCardId' => $card->getSourceCardId(), 'defaultPrinting' => false],
            );
            if ($variant instanceof CardCyberpunk) {
                break;
            }
        }
        if (!$variant instanceof CardCyberpunk) {
            self::markTestSkipped('No card of the reference deck has a second printing.');
        }
        $before = $this->builder->of($sections)->card((string) $variant->getSourceCardId());
        \assert($before instanceof CyberpunkPopulationCard);
        $sections[CyberpunkDeckSection::Main->value][] = self::line($variant, 1, CyberpunkDeckSection::Main);

        $population = $this->builder->of($sections);

        self::assertSame(15, \count($population->main));
        self::assertSame($before->copies + 1, $population->card($before->cardId)?->copies);
    }

    private function reference(): Deck
    {
        $deck = $this->entityManager->getRepository(Deck::class)->findOneBy(
            ['game' => $this->game, 'name' => self::REFERENCE_DECK, 'imported' => true],
        );
        if (!$deck instanceof Deck) {
            self::markTestSkipped('The reference deck is not in the test database (make db-test).');
        }

        return $deck;
    }

    /** @return array<string, list<DeckCard>> */
    private function sections(Deck $deck): array
    {
        $repository = static::getContainer()->get(DeckCardRepository::class);
        \assert($repository instanceof DeckCardRepository);

        return $repository->findByDeckGroupedBySection($deck);
    }

    private function defaultPrinting(string $cardId): CardCyberpunk
    {
        $card = $this->entityManager->getRepository(CardCyberpunk::class)->findOneBy(
            ['sourceCardId' => $cardId, 'defaultPrinting' => true],
        );
        \assert($card instanceof CardCyberpunk);

        return $card;
    }

    /** A default printing of a non-Legend card that the population does not hold. */
    private function outsider(CyberpunkDeckPopulation $population): CardCyberpunk
    {
        $cards = $this->entityManager->getRepository(CardCyberpunk::class)->findBy(
            ['game' => $this->game, 'defaultPrinting' => true, 'cardType' => 'Unit'],
        );
        foreach ($cards as $card) {
            if (null === $population->card((string) $card->getSourceCardId())) {
                return $card;
            }
        }
        self::fail('Every Unit of the corpus is in the reference deck.');
    }

    /** @param array<string, list<DeckCard>> $sections */
    private function refusal(array $sections): CyberpunkUnreadableDeck
    {
        try {
            $this->builder->of($sections);
        } catch (CyberpunkUnreadableDeck $refusal) {
            return $refusal;
        }
        self::fail('The deck was read.');
    }

    private static function line(CardCyberpunk $card, int $quantity, CyberpunkDeckSection $section): DeckCard
    {
        return (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section->value);
    }

    /** @param list<CyberpunkPopulationCard> $cards */
    private static function copies(array $cards): int
    {
        return array_sum(array_map(static fn (CyberpunkPopulationCard $card): int => $card->copies, $cards));
    }

    /** @param list<DeckCard> $lines */
    private static function lineCount(array $lines): int
    {
        return array_sum(array_map(static fn (DeckCard $line): int => $line->getQuantity(), $lines));
    }
}

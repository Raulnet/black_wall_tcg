<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyse;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckAnalyseRefused;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkUnreadableDeckReason;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `CyberpunkDeckAnalyse` on the test database (cyberpunk E5/3.1): the nine imported lists analysed through the
 * container, the identifiers every analysis publishes, the byte-identical replay, an illegal but readable deck and
 * the refusals. The decks built in memory are never persisted.
 */
final class CyberpunkDeckAnalyseTest extends KernelTestCase
{
    /** Every KPI identifier an analysis publishes, in the order of the families (fiches 2.3 to 2.8). */
    private const array IDENTIFIERS = [
        'opening_hand', 'mulligan_gain', 'seen_by_turn', 'redundancy', 'deck_exhaustion',
        'sell_supply', 'eddies_on_curve',
        'budget_by_turn', 'cost_curve', 'playability',
        'legend_profile',
        'ram_profile', 'composition', 'legality',
        'effect_groups', 'verbs', 'keywords',
        'ast_status', 'cost_changes',
        'attackers', 'steal_power', 'reactions',
        'street_cred_by_turn', 'street_cred_conditions', 'gig_changes', 'gig_conditions',
    ];

    private const string REFERENCE_DECK = 'gig control GGY';

    private EntityManagerInterface $entityManager;

    private CyberpunkDeckAnalyse $analyse;

    private Game $game;

    protected function setUp(): void
    {
        self::bootKernel();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $analyse = static::getContainer()->get(CyberpunkDeckAnalyse::class);
        \assert($analyse instanceof CyberpunkDeckAnalyse);
        $this->analyse = $analyse;
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
    }

    public function testItAnswersForCyberpunkOnlyAndItsVersionCarriesTheCardAstSchema(): void
    {
        self::assertTrue($this->analyse->supports($this->game));
        self::assertFalse($this->analyse->supports((new Game())->setSlug('one_piece')));
        self::assertSame(
            CyberpunkDeckAnalyse::ALGORITHM_VERSION.'+cardast-'.CyberpunkCardAstCompiler::SCHEMA_VERSION,
            $this->analyse->algorithmVersion(),
        );
    }

    public function testTheEightListsAreAnalysedWithEveryIdentifierInTheOrderOfTheFamilies(): void
    {
        $decks = $this->entityManager->getRepository(Deck::class)->findBy(['game' => $this->game, 'imported' => true]);
        self::assertCount(9, $decks);
        $service = static::getContainer()->get(DeckAnalyseService::class);
        \assert($service instanceof DeckAnalyseService);
        foreach ($decks as $deck) {
            $result = $service->compute($deck);

            self::assertSame(self::IDENTIFIERS, array_keys($result->payloads), (string) $deck->getName());
            self::assertSame([], $result->openingHandProbabilities, 'the named fields are Riftbound\'s');
            self::assertSame(CyberpunkDeckAnalyse::PARAMETERS, $result->parameters);
            self::assertSame(['legends', 'main'], array_keys($result->cards));
            self::assertSame(3, array_sum($result->cards['legends']));
            self::assertSame(0, $result->payloads['legality']['statuses']['fail'], (string) $deck->getName());
        }
    }

    public function testTwoAnalysesOfOneDeckAreIdenticalToTheByte(): void
    {
        $deck = $this->reference();

        $first = $this->analyse->analyse($deck);
        $this->entityManager->clear();
        $second = $this->analyse->analyse($this->reference());

        self::assertSame(
            json_encode($first, \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION),
            json_encode($second, \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION),
        );
    }

    public function testTheLinesAreReadInOneOrderWhateverOrderTheDeckHoldsThem(): void
    {
        $deck = $this->reference();
        $reversed = $this->copy($deck, static fn (array $lines): array => array_reverse($lines));

        self::assertSame(
            json_encode($this->analyse->analyse($deck), \JSON_THROW_ON_ERROR),
            json_encode($this->analyse->analyse($reversed), \JSON_THROW_ON_ERROR),
        );
    }

    public function testAnIllegalButReadableDeckIsAnalysedWithItsLegalityRed(): void
    {
        // the three Legends and a single line of the main deck: far below 40 cards (7.3.2), still readable
        $kept = false;
        $illegal = $this->copy($this->reference(), static function (array $lines) use (&$kept): array {
            return array_values(array_filter($lines, static function (DeckCard $line) use (&$kept): bool {
                if (CyberpunkDeckSection::Main->value !== $line->getSection()) {
                    return CyberpunkDeckSection::Legends->value === $line->getSection();
                }
                if ($kept) {
                    return false;
                }

                return $kept = true;
            }));
        });
        $main = array_values(array_filter(
            $illegal->getDeckCards()->toArray(),
            static fn (DeckCard $line): bool => CyberpunkDeckSection::Main->value === $line->getSection(),
        ));
        self::assertCount(1, $main);

        $result = $this->analyse->analyse($illegal);

        self::assertSame(self::IDENTIFIERS, array_keys($result->payloads));
        self::assertGreaterThan(0, $result->payloads['legality']['statuses']['fail']);
        self::assertSame($main[0]->getQuantity(), $result->payloads['composition']['main_size']);
    }

    public function testADeckWithoutItsThreeLegendsIsRefusedWithTheReasonOfThePopulation(): void
    {
        $legends = 0;
        $twoLegends = $this->copy($this->reference(), static function (array $lines) use (&$legends): array {
            return array_values(array_filter($lines, static function (DeckCard $line) use (&$legends): bool {
                if (CyberpunkDeckSection::Legends->value !== $line->getSection()) {
                    return true;
                }

                return ++$legends < 3;
            }));
        });

        try {
            $this->analyse->analyse($twoLegends);
            self::fail('The deck was analysed.');
        } catch (CyberpunkDeckAnalyseRefused $refusal) {
            $unreadable = $refusal->unreadableDeck();
            self::assertNotNull($unreadable);
            self::assertSame(CyberpunkUnreadableDeckReason::Legends, $unreadable->reason);
            self::assertSame(2, $unreadable->count);
        }
    }

    public function testAParameterIsRefusedNeverEchoed(): void
    {
        $this->expectException(CyberpunkDeckAnalyseRefused::class);
        $this->expectExceptionMessage('onThePlay');

        $this->analyse->analyse($this->reference(), ['onThePlay' => false]);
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

    /**
     * A deck in memory, never persisted, holding copies of the lines `$keep` returns.
     *
     * @param callable(list<DeckCard>): list<DeckCard> $keep
     */
    private function copy(Deck $deck, callable $keep): Deck
    {
        $copy = (new Deck())->setName('copy of '.$deck->getName())->setGame($this->game);
        foreach ($keep(array_values($deck->getDeckCards()->toArray())) as $line) {
            $copy->addDeckCard(self::line($line));
        }

        return $copy;
    }

    private static function line(DeckCard $line): DeckCard
    {
        $card = $line->getCard();
        \assert(null !== $card);

        return (new DeckCard())->setCard($card)->setQuantity($line->getQuantity())
            ->setSection((string) $line->getSection());
    }
}

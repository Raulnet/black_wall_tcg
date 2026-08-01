<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\RiftboundRecursionProfiler;
use PHPUnit\Framework\TestCase;

/**
 * One test per KPI, so any of them can be reworked without the others silently drifting.
 *
 * Every expected number below is computed by hand from the fixture deck and written as a
 * fraction of binomial coefficients in the comment above it — asserting against a value
 * produced by the code under test would only prove it is self-consistent.
 *
 * The fixture is a legal-sized Riftbound deck (40 main deck cards, 12 runes split 6/6),
 * except that its filler line holds 28 copies of one name: the copy limit of rule
 * 103.2.b is a deck-construction rule the analyser does not enforce, and padding with one
 * line keeps the expected values readable.
 */
final class RiftboundDeckAnalyseTest extends TestCase
{
    private const FIRESTORM = 'ogn-001-298';
    private const SAI_SCOUT = 'ogn-002-298';
    private const ANNIE = 'ogn-003-298';
    private const TIBBERS = 'ogn-004-298';
    private const BLADE = 'ogn-005-298';
    private const FILLER = 'ogn-006-298';

    private RiftboundDeckAnalyse $analyser;
    private Deck $deck;

    protected function setUp(): void
    {
        // Fixture ASTs rather than the real corpus: the usage bound must be asserted on
        // card behaviour we control, not on whatever the generated artifacts hold today.
        $this->analyser = new RiftboundDeckAnalyse(
            new Hypergeometric(),
            new RiftboundDeckCompositionBuilder(),
            new RiftboundRecursionProfiler(
                new RiftboundCardAstReader(\dirname(__DIR__) . '/Fixtures/CardAst'),
            ),
        );
        $this->deck = $this->buildDeck();
    }

    public function test_it_only_supports_the_riftbound_game(): void
    {
        self::assertTrue($this->analyser->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($this->analyser->supports((new Game())->setSlug('magic')));
    }

    public function test_it_resolves_the_deck_sizes_from_the_deck_itself(): void
    {
        $parameters = $this->analyser->analyse($this->deck)->parameters;

        self::assertSame(40, $parameters['mainDeckSize']);
        self::assertSame(12, $parameters['runeDeckSize']);
        self::assertSame(['chaos' => 6, 'fury' => 6], $parameters['runeSplit']);
        // The rules defaults of `document/RiftboundCoreRules_en_EN.md`.
        self::assertSame(4, $parameters['openingHandSize']);
        self::assertSame(2, $parameters['mulliganSize']);
    }

    /** KPI 1 — 3 copies in 40 cards, 4-card opening hand: 1 − C(37,4)/C(40,4). */
    public function test_it_calculates_the_opening_hand_probabilities(): void
    {
        $result = $this->analyser->analyse($this->deck)->openingHandProbabilities;

        self::assertCount(6, $result);
        self::assertSame('Firestorm', $result[self::FIRESTORM]['name']);
        self::assertSame(3, $result[self::FIRESTORM]['copies']);
        self::assertEqualsWithDelta(1 - 66045 / 91390, $result[self::FIRESTORM]['probability'], 1e-6);
    }

    /** KPI 2 — turn 1 sees 5 cards (4 + 1 draw): 1 − C(37,5)/C(40,5). */
    public function test_it_calculates_the_cumulative_draw_probability_by_turn(): void
    {
        $result = $this->analyser->analyse($this->deck)->cumulativeDrawProbabilityByTurn;

        $byTurn = $result[self::FIRESTORM]['byTurn'];
        self::assertSame([1, 2, 3, 4, 5, 6], array_keys($byTurn));
        self::assertEqualsWithDelta(1 - 435897 / 658008, $byTurn[1], 1e-6);
        self::assertGreaterThan($byTurn[1], $byTurn[6]);
    }

    /**
     * KPI 3 — swapping nothing gains nothing; swapping two cards digs two deeper into the
     * 36 cards left, and the gain is the delta in probability points.
     */
    public function test_it_calculates_the_mulligan_gain(): void
    {
        $result = $this->analyser->analyse($this->deck)->mulliganGain;

        $entry = $result[self::FIRESTORM];
        $base = 1 - 66045 / 91390;
        self::assertEqualsWithDelta($base, $entry['probability'], 1e-6);
        self::assertSame(0.0, $entry['gain'][0]);
        self::assertEqualsWithDelta($base, $entry['after'][0], 1e-6);

        // After two swaps: base + (1 − base) × (1 − C(33,2)/C(36,2)).
        $dug = 1 - (33 * 32) / (36 * 35);
        self::assertEqualsWithDelta($base + (1 - $base) * $dug, $entry['after'][2], 1e-6);
        self::assertEqualsWithDelta($entry['after'][2] - $base, $entry['gain'][2], 1e-6);
    }

    /**
     * KPI 4 — 6 fury runes in a 12-card rune pile, 2 channelled on turn 1:
     * 1 − C(6,2)/C(12,2) = 1 − 15/66. The demand is the highest power a fury card of the
     * deck prints, here Tibbers' 2.
     */
    public function test_it_calculates_the_rune_consistency_by_turn(): void
    {
        $result = $this->analyser->analyse($this->deck)->runeConsistencyByTurn;

        self::assertSame(['chaos', 'fury'], array_keys($result));
        self::assertSame(6, $result['fury']['runes']);
        self::assertSame(2, $result['fury']['maxDemand']);
        self::assertSame(2, $result['fury']['byTurn'][1]['channelled']);
        self::assertEqualsWithDelta(1 - 15 / 66, $result['fury']['byTurn'][1]['atLeast'][1], 1e-6);
        // The rune deck runs out: 6 turns × 2 runes is capped at its 12 cards.
        self::assertSame(12, $result['fury']['byTurn'][6]['channelled']);
        self::assertSame(1.0, $result['fury']['byTurn'][6]['atLeast'][2]);
    }

    /**
     * KPI 5 — with a 30 % threshold, turn 1 needs 3 copies: 2 copies reach
     * 1 − C(38,5)/C(40,5) ≈ 23.7 %, 3 copies reach 1 − C(37,5)/C(40,5) ≈ 33.8 %.
     */
    public function test_it_calculates_the_redundancy_thresholds(): void
    {
        $result = $this->analyser->analyse($this->deck, ['consistencyThreshold' => 0.3])
            ->redundancyThresholds;

        self::assertSame(0.3, $result['threshold']);
        self::assertSame(5, $result['byTurn'][1]['cardsSeen']);
        self::assertSame(3, $result['byTurn'][1]['requiredCopies']);
        self::assertEqualsWithDelta(1 - 435897 / 658008, $result['byTurn'][1]['probability'], 1e-6);
        // Tibbers is a single copy, so it is two short of the 3 the threshold asks for.
        self::assertSame(2, $result['byCard'][self::TIBBERS]['missingCopies'][1]);
        self::assertSame(0, $result['byCard'][self::FIRESTORM]['missingCopies'][1]);
    }

    /**
     * KPI 5 — the deck's own draw is what makes a high threshold reachable at all: in a
     * 40-card deck, 3 copies need 19 cards seen to cross 85 %, i.e. 9 more than the 10
     * turn 6 hands out on its own.
     */
    public function test_extra_draws_move_every_turn_based_kpi(): void
    {
        $result = $this->analyser->analyse($this->deck, ['extraDrawsByTurn' => [6 => 9]]);

        self::assertSame(19, $result->redundancyThresholds['byTurn'][6]['cardsSeen']);
        self::assertSame(3, $result->redundancyThresholds['byTurn'][6]['requiredCopies']);
        // Turn 5 is untouched: the parameter is cumulative per turn, not a rate.
        self::assertSame(9, $result->redundancyThresholds['byTurn'][5]['cardsSeen']);

        // 1 − C(37,19)/C(40,19), the same 19 cards seen by the draw probability KPI.
        $expected = 1 - (21 * 20 * 19) / (40 * 39 * 38);
        self::assertEqualsWithDelta(
            $expected,
            $result->cumulativeDrawProbabilityByTurn[self::FIRESTORM]['byTurn'][6],
            1e-6,
        );
    }

    /** KPI 1 — nothing can be drawn before the game starts, so extra draws never apply. */
    public function test_extra_draws_leave_the_opening_hand_untouched(): void
    {
        $result = $this->analyser->analyse($this->deck, ['extraDrawsByTurn' => [1 => 5]])
            ->openingHandProbabilities;

        self::assertEqualsWithDelta(1 - 66045 / 91390, $result[self::FIRESTORM]['probability'], 1e-6);
    }

    /** KPI 5 — the 3-copy limit of rule 103.2.b cannot reach an 85 % threshold on turn 1. */
    public function test_it_reports_an_unreachable_redundancy_threshold_as_null(): void
    {
        $result = $this->analyser->analyse($this->deck)->redundancyThresholds;

        self::assertNull($result['byTurn'][1]['requiredCopies']);
        self::assertNull($result['byCard'][self::FIRESTORM]['missingCopies'][1]);
    }

    /**
     * KPI 6 — the champion group holds the Chosen Champion, which sits in the Champion
     * Zone and is playable from there (rules 108.3.d, 419.1.a). It is never drawn for, so
     * the pair collapses to the probability of drawing the gear: 1 − C(37,5)/C(40,5).
     */
    public function test_it_calculates_the_combo_probabilities(): void
    {
        $result = $this->analyser->analyse($this->deck)->comboProbabilities;

        self::assertCount(1, $result);
        self::assertSame('champion_gear', $result[0]['name']);
        self::assertSame([self::ANNIE], $result[0]['groupA']['cards']);
        self::assertSame(2, $result[0]['groupA']['copies']);
        self::assertTrue($result[0]['groupA']['guaranteed']);
        self::assertSame(3, $result[0]['groupB']['copies']);
        self::assertFalse($result[0]['groupB']['guaranteed']);

        self::assertEqualsWithDelta(1 - 435897 / 658008, $result[0]['byTurn'][1], 1e-6);
    }

    /**
     * KPI 6 — with no card of the pair sitting in the Champion Zone, the two groups are
     * both drawn for: (C(40,5) − C(38,5) − C(37,5) + C(35,5)) / C(40,5).
     */
    public function test_a_pair_of_drawn_groups_uses_inclusion_exclusion(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'combos' => [[
                'name' => 'scout_blade',
                'groupA' => [self::SAI_SCOUT],
                'groupB' => [self::BLADE],
            ]],
        ])->comboProbabilities;

        self::assertFalse($result[0]['groupA']['guaranteed']);
        self::assertFalse($result[0]['groupB']['guaranteed']);

        // Sai Scout has 3 copies and the blade 3, so C(37,5) appears twice and C(34,5)
        // covers holding neither.
        $expected = (658008 - 435897 - 435897 + 278256) / 658008;
        self::assertEqualsWithDelta($expected, $result[0]['byTurn'][1], 1e-6);
    }

    /**
     * KPI 7 — holding more than 2 copies of a 3-copy card among 5 cards seen means
     * holding all three: C(3,3) × C(37,2) / C(40,5) = 666 / 658008.
     */
    public function test_it_calculates_the_flood_risk(): void
    {
        $result = $this->analyser->analyse($this->deck)->floodRisk;

        self::assertSame(2, $result[self::FIRESTORM]['threshold']);
        self::assertEqualsWithDelta(666 / 658008, $result[self::FIRESTORM]['byTurn'][1], 1e-6);
        // A single copy can never exceed a threshold of 2.
        self::assertSame(0.0, $result[self::TIBBERS]['byTurn'][1]);
    }

    /**
     * KPI 8 — turn 1 channels 2 runes, which pays for the 34 copies costing 2 or less
     * (Sai Scout, the blade, the filler). Holding none of them among 5 cards seen is
     * C(6,5)/C(40,5) = 6/658008.
     */
    public function test_it_calculates_the_screw_risk(): void
    {
        $result = $this->analyser->analyse($this->deck)->screwRisk;

        self::assertSame(2, $result[1]['resources']);
        self::assertSame(5, $result[1]['cardsSeen']);
        self::assertSame(34, $result[1]['playableCopies']);
        self::assertEqualsWithDelta(6 / 658008, $result[1]['probability'], 1e-6);
    }

    /**
     * KPI 8 — the Chosen Champion is a play the hand does not have to provide (rules
     * 108.3.d, 419.1.a). Annie costs 3 energy + 1 power, so she is out of reach on turn 1
     * (2 runes) and affordable from turn 2 (4 runes).
     */
    public function test_the_chosen_champion_is_out_of_reach_until_its_cost_is_covered(): void
    {
        $result = $this->analyser->analyse($this->deck)->screwRisk;

        self::assertFalse($result[1]['championPlayable']);
        self::assertSame($result[1]['probability'], $result[1]['probabilityWithChampion']);

        self::assertSame(4, $result[2]['resources']);
        self::assertTrue($result[2]['championPlayable']);
    }

    /**
     * KPI 8 — a deck whose main deck is entirely out of reach on turn 2 is stuck for
     * certain if only the hand counts, and never stuck once the Champion Zone play is
     * counted. The two numbers are reported side by side precisely for this gap.
     */
    public function test_the_champion_zone_play_rescues_a_turn_the_hand_cannot(): void
    {
        $deck = (new Deck())->setName('Top heavy')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        // Every main deck card costs 7, well past the 4 runes of turn 2.
        $this->addCard($deck, 'main', 40, 'ogn-900-298', 'Colossus', 5, 2, [$fury], ['unit']);
        $this->addCard($deck, 'main', 0, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion']);
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion']);
        $this->addCard($deck, 'rune', 12, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);

        $result = $this->analyser->analyse($deck)->screwRisk;

        self::assertSame(4, $result[2]['resources']);
        self::assertSame(0, $result[2]['playableCopies']);
        self::assertTrue($result[2]['championPlayable']);
        self::assertSame(1.0, $result[2]['probability']);
        self::assertSame(0.0, $result[2]['probabilityWithChampion']);
    }

    /** KPI 8 — the player on the draw channels one extra rune on turn 1 (rule 485.7). */
    public function test_the_player_on_the_draw_channels_an_extra_rune_on_turn_one(): void
    {
        $result = $this->analyser->analyse($this->deck, ['onThePlay' => false])->screwRisk;

        self::assertSame(3, $result[1]['resources']);
        // Firestorm (2 energy + 1 power) becomes payable, adding its 3 copies.
        self::assertSame(37, $result[1]['playableCopies']);
    }

    /**
     * KPI 9 — roles come from the printed classifications: 34 units, 3 spells, 3 gear,
     * 2 champions, 1 signature. Holding at least one unit on turn 1 is
     * 1 − C(6,5)/C(40,5).
     */
    public function test_it_calculates_the_role_density(): void
    {
        $result = $this->analyser->analyse($this->deck)->roleDensity;

        self::assertSame(['champion', 'gear', 'signature', 'spell', 'unit'], array_keys($result));
        self::assertSame(34, $result['unit']['copies']);
        self::assertSame(3, $result['gear']['copies']);
        self::assertEqualsWithDelta(1 - 6 / 658008, $result['unit']['byTurn'][1], 1e-6);
    }

    /** KPI 9 — an explicit role map replaces the classification-derived one wholesale. */
    public function test_an_explicit_role_map_overrides_the_printed_classifications(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'roles' => ['finisher' => [self::TIBBERS, self::ANNIE]],
        ])->roleDensity;

        self::assertSame(['finisher'], array_keys($result));
        self::assertSame(3, $result['finisher']['copies']);
    }

    /**
     * Usage bound — Annie returns a **spell** from the trash, so only the spell of the
     * deck benefits: 3 copies drawn, plus 2 Annie copies in the main deck and the one in
     * the Champion Zone, each bringing it back once.
     */
    public function test_it_bounds_the_uses_of_a_card_a_recursion_effect_can_bring_back(): void
    {
        $result = $this->analyser->analyse($this->deck)->maxUses;

        $firestorm = $result[self::FIRESTORM];
        self::assertSame(3, $firestorm['copies']);
        self::assertSame(3, $firestorm['recursionUses']);
        self::assertSame(6, $firestorm['maxUses']);
        self::assertFalse($firestorm['selfReplayable']);

        // Explainability: which cards grant the extra uses, and which one is the free one.
        self::assertSame(
            [
                ['card' => self::ANNIE, 'name' => 'Annie, Fiery', 'copies' => 2, 'returns' => 1, 'guaranteed' => false],
                ['card' => self::ANNIE, 'name' => 'Annie, Fiery', 'copies' => 1, 'returns' => 1, 'guaranteed' => true],
            ],
            $firestorm['enablers'],
        );
    }

    /** Usage bound — the recursion is typed: a unit gains nothing from a spell-only return. */
    public function test_a_recursion_effect_does_not_reach_a_card_of_another_type(): void
    {
        $result = $this->analyser->analyse($this->deck)->maxUses;

        self::assertSame([], $result[self::SAI_SCOUT]['enablers']);
        self::assertSame(0, $result[self::SAI_SCOUT]['recursionUses']);
        self::assertSame(3, $result[self::SAI_SCOUT]['maxUses']);
    }

    /**
     * Usage bound — a card that returns *itself* (AST determiner `self`, the
     * `Super Mega Death Rocket!` shape) is its own enabler, and reaches nothing else.
     */
    public function test_a_card_that_returns_itself_is_its_own_enabler(): void
    {
        $result = $this->analyser->analyse($this->deck)->maxUses;

        self::assertSame(1, $result[self::TIBBERS]['copies']);
        self::assertSame(1, $result[self::TIBBERS]['recursionUses']);
        self::assertSame(2, $result[self::TIBBERS]['maxUses']);
        self::assertSame(self::TIBBERS, $result[self::TIBBERS]['enablers'][0]['card']);

        // It brings back itself, so no other card lists it as an enabler.
        foreach ($result as $originId => $entry) {
            if ($originId !== self::TIBBERS) {
                self::assertNotContains(self::TIBBERS, array_column($entry['enablers'], 'card'));
            }
        }
    }

    /**
     * Usage bound — Flow adds one terminal play from the trash per copy (rule 829.1.b),
     * on top of whatever recursion offers. The fixture AST is deliberate even though the
     * Vendetta set now prints Flow on 15 real cards (`docs/DECK_ANALYSE.md` §9.5): the
     * expected numbers here must not move when the corpus is regenerated. It carries the
     * real `alternate_play_cost` shape, so it stays a controlled copy of production data
     * rather than an invented one.
     */
    public function test_flow_adds_one_terminal_use_per_copy(): void
    {
        $blade = $this->analyser->analyse($this->deck)->maxUses[self::BLADE];

        self::assertTrue($blade['selfReplayable']);
        self::assertSame(3, $blade['copies']);
        self::assertSame(0, $blade['recursionUses']);
        self::assertSame(6, $blade['maxUses']);
    }

    /** Usage bound — a card with no generated AST is flagged, not silently treated as inert. */
    public function test_a_card_without_a_generated_ast_is_flagged(): void
    {
        $filler = $this->analyser->analyse($this->deck)->maxUses[self::FILLER];

        self::assertFalse($filler['astAvailable']);
        self::assertSame(28, $filler['maxUses']);
        self::assertTrue($this->analyser->analyse($this->deck)->maxUses[self::FIRESTORM]['astAvailable']);
    }

    public function test_it_restricts_the_analysed_cards_to_the_requested_ones(): void
    {
        $result = $this->analyser->analyse($this->deck, ['targetCards' => [self::TIBBERS]])
            ->openingHandProbabilities;

        self::assertSame([self::TIBBERS], array_keys($result));
    }

    /**
     * 40 main deck cards, 12 runes split 6 fury / 6 chaos, plus the legend and the chosen
     * champion which are never drawn.
     */
    private function buildDeck(): Deck
    {
        $deck = (new Deck())->setName('Test deck')->setGame((new Game())->setSlug('riftbound'));

        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');
        $body = $this->domain('body');

        $this->addCard($deck, 'main', 3, self::FIRESTORM, 'Firestorm', 2, 1, [$fury], ['spell']);
        $this->addCard($deck, 'main', 3, self::SAI_SCOUT, 'Sai Scout', 1, null, [$body], ['unit']);
        $this->addCard($deck, 'main', 2, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion']);
        $this->addCard($deck, 'main', 1, self::TIBBERS, 'Tibbers', 5, 2, [$fury], ['unit', 'signature']);
        $this->addCard($deck, 'main', 3, self::BLADE, 'Ionian Blade', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 28, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit']);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $this->addCard($deck, 'legend', 1, 'ogn-200-298', 'Dark Child', null, null, [$fury], ['legend']);
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion']);

        return $deck;
    }

    /**
     * @param list<Domain> $domains
     * @param list<string> $classifications card type first, then the super types
     */
    private function addCard(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        string $name,
        ?int $energy,
        ?int $power,
        array $domains,
        array $classifications,
    ): void {
        $card = (new CardRiftbound())
            ->setEnergy($energy)
            ->setPower($power)
        ;
        $card->setName($name)->setOriginId($originId);

        foreach ($domains as $domain) {
            $card->addDomain($domain);
        }

        foreach ($classifications as $index => $originIdOfClassification) {
            $card->addClassification($this->classification(
                $originIdOfClassification,
                $index === 0 ? Classification::CATEGORY_CARD_TYPE : Classification::CATEGORY_SUPER_TYPE,
            ));
        }

        $deckCard = (new DeckCard())
            ->setCard($card)
            ->setQuantity($quantity)
            ->setSection($section)
        ;

        $deck->addDeckCard($deckCard);
    }

    private function domain(string $originId): Domain
    {
        return (new Domain())->setOriginId($originId)->setName(ucfirst($originId));
    }

    private function classification(string $originId, string $category): Classification
    {
        return (new Classification())
            ->setOriginId($originId)
            ->setName(ucfirst($originId))
            ->setCategory($category)
        ;
    }
}

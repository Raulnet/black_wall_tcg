<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Kpi\RiftboundDrawKpi;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Kpi\RiftboundUsageBound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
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
    /** Plays a gear from the trash — the `a` determiner of the play-from-trash shape. */
    private const PHOENIX = 'ogn-011-298';
    /** "You may play cards from your trash" — the `each` determiner, unfiltered. */
    private const RICHES = 'ogn-012-298';
    /** Draw 4 on resolution, no condition — the derivable shape. */
    private const PROGRESS = 'ogn-013-298';
    /** Draw 3 behind a combat trigger — deliberately not counted. */
    private const TRIGGERED_DRAW = 'ogn-014-298';

    private RiftboundDeckAnalyse $analyser;
    private Deck $deck;

    protected function setUp(): void
    {
        // Fixture ASTs rather than the real corpus: the usage bound must be asserted on
        // card behaviour we control, not on whatever the generated artifacts hold today.
        $hypergeometric = new Hypergeometric();
        $profiler = new RiftboundRecursionProfiler(
            new RiftboundCardAstReader(\dirname(__DIR__, 2) . '/Fixtures/CardAst'),
        );

        // Wired by hand rather than through the container: these tests assert numbers, and a
        // number that depends on the DI configuration is a number that can change without
        // any of the maths changing.
        $this->analyser = new RiftboundDeckAnalyse(
            new RiftboundDeckCompositionBuilder(),
            new RiftboundDrawKpi($hypergeometric),
            new RiftboundResourceKpi($hypergeometric, $profiler),
            new RiftboundComboKpi($hypergeometric),
            new RiftboundUsageBound($profiler),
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
     * KPI 2 — the deeper tail. Firestorm runs 3 copies, so `≥2` and `≥3` are both askable
     * and both invisible to the `≥1` reading a combo needing two of the same name depends
     * on. Turn 1 sees 5 cards of 40:
     *   P(≥3) = C(3,3)·C(37,2)/C(40,5) = 666/658008
     *   P(≥2) = P(exactly 2) + P(≥3) = C(3,2)·C(37,3)/C(40,5) + 666/658008
     */
    public function test_it_reports_the_probability_of_holding_several_copies(): void
    {
        $result = $this->analyser->analyse($this->deck)->cumulativeDrawProbabilityByTurn;

        $atLeast = $result[self::FIRESTORM]['atLeastByTurn'];
        self::assertSame([2, 3], array_keys($atLeast[1]), 'A 3-of is asked about ≥2 and ≥3, no further.');

        $three = 666 / 658008;
        $two = (3 * 7770) / 658008 + $three;
        self::assertEqualsWithDelta($two, $atLeast[1][2], 1e-6);
        self::assertEqualsWithDelta($three, $atLeast[1][3], 1e-6);

        // The tail must stay under the ≥1 reading it refines, on every turn.
        foreach ([1, 2, 3, 4, 5, 6] as $turn) {
            self::assertLessThan($result[self::FIRESTORM]['byTurn'][$turn], $atLeast[$turn][2]);
        }
    }

    /**
     * KPI 2 — asking a singleton for a second copy is not a small probability, it is a
     * meaningless one: the deck holds a single Tibbers. An empty map says so; a map of
     * zeroes would suggest the question had been asked and answered.
     */
    public function test_a_singleton_has_no_deeper_tail_to_report(): void
    {
        $result = $this->analyser->analyse($this->deck)->cumulativeDrawProbabilityByTurn;

        self::assertSame(1, $result[self::TIBBERS]['copies']);
        self::assertSame([], $result[self::TIBBERS]['atLeastByTurn']);
    }

    /**
     * KPI 2 — the curve read in turns rather than in probabilities. Firestorm's 3 copies in
     * 40 cards cross the even odds between turn 4 and turn 5:
     *   turn 4, 8 cards seen: 1 − C(37,8)/C(40,8) = 1 − 38608020/76904685 = 0.497976
     *   turn 5, 9 cards seen: 1 − C(37,9)/C(40,9) = 1 − 124403620/273438880 = 0.545040
     * so the median turn is 5 — and it took a hand computation to see that turn 4 misses it
     * by two thousandths, which is exactly the kind of edge a "roughly half way" reading
     * gets wrong.
     *
     * A singleton never gets there: Tibbers is one card of 40, so turn 6 sees it with
     * probability 10/40 = 0.25 and its median turn is `null`.
     */
    public function test_it_reports_the_turn_a_card_becomes_more_likely_than_not(): void
    {
        $result = $this->analyser->analyse($this->deck)->cumulativeDrawProbabilityByTurn;

        self::assertSame(5, $result[self::FIRESTORM]['medianTurn']);
        self::assertLessThan(0.5, $result[self::FIRESTORM]['byTurn'][4]);
        self::assertGreaterThanOrEqual(0.5, $result[self::FIRESTORM]['byTurn'][5]);

        self::assertNull($result[self::TIBBERS]['medianTurn']);
        self::assertSame(0.25, $result[self::TIBBERS]['byTurn'][6]);
    }

    /**
     * KPI 2 — `thresholdTurn` reuses `consistencyThreshold` rather than inventing a second
     * knob, so moving the threshold moves the answer instead of unlocking it.
     *
     * The default sits at 0.5, which makes it coincide with `medianTurn` — and asserting
     * that equality pins the two readings to the same walk: a median *is* a threshold turn,
     * and the day they disagree one of them is lying. The old 0.85 default is kept as the
     * out-of-reach case, because a threshold no legal deck can meet must still answer `null`
     * rather than the last turn analysed.
     */
    public function test_the_threshold_turn_follows_the_consistency_threshold(): void
    {
        $default = $this->analyser->analyse($this->deck)->cumulativeDrawProbabilityByTurn;
        self::assertSame(
            $default[self::FIRESTORM]['medianTurn'],
            $default[self::FIRESTORM]['thresholdTurn'],
            'The 0.5 default is the median by definition.',
        );

        // Turn 1 already sees 5 cards: 1 − C(37,5)/C(40,5) = 0.337551 ≥ 0.3.
        $loose = $this->analyser->analyse($this->deck, ['consistencyThreshold' => 0.3])
            ->cumulativeDrawProbabilityByTurn;
        self::assertSame(1, $loose[self::FIRESTORM]['thresholdTurn']);

        // 3 copies in 40 reach 0.589069 by turn 6 — 0.85 stays out of reach all window.
        $strict = $this->analyser->analyse($this->deck, ['consistencyThreshold' => 0.85])
            ->cumulativeDrawProbabilityByTurn;
        self::assertNull($strict[self::FIRESTORM]['thresholdTurn']);

        $median = $this->analyser->analyse($this->deck, ['consistencyThreshold' => 0.5])
            ->cumulativeDrawProbabilityByTurn;
        self::assertSame(
            $median[self::FIRESTORM]['medianTurn'],
            $median[self::FIRESTORM]['thresholdTurn'],
        );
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
     * KPI 5 — the deck's own draw is what moves every turn-based answer. With 9 extra cards
     * seen by turn 6, a 40-card deck reaches the 0.5 default with **2** copies instead of 3:
     *   2 copies, 19 cards seen: 1 − C(38,19)/C(40,19) = 0.730769
     *   1 copy,   19 cards seen: 19/40                 = 0.475000
     * so the answer lands between them. Without the extra draws, turn 6 sees 10 cards and
     * 2 copies only reach 0.442308 — the same deck, the same threshold, one copy more.
     */
    public function test_extra_draws_move_every_turn_based_kpi(): void
    {
        $result = $this->analyser->analyse($this->deck, ['extraDrawsByTurn' => [6 => 9]]);

        self::assertSame(19, $result->redundancyThresholds['byTurn'][6]['cardsSeen']);
        self::assertSame(2, $result->redundancyThresholds['byTurn'][6]['requiredCopies']);
        self::assertSame(
            3,
            $this->analyser->analyse($this->deck)->redundancyThresholds['byTurn'][6]['requiredCopies'],
            'Without the extra draws the same threshold costs one more copy.',
        );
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
     *
     * None of those three prints a Power cost, so no rune split can take them away and the
     * expectation collapses back to a plain count — the turn where the colour-aware
     * computation must give exactly the colour-blind answer.
     */
    public function test_it_calculates_the_screw_risk(): void
    {
        $result = $this->analyser->analyse($this->deck)->screwRisk;

        self::assertSame(2, $result[1]['resources']);
        self::assertSame(5, $result[1]['cardsSeen']);
        self::assertSame(34.0, $result[1]['playableCopies']);
        self::assertEqualsWithDelta(6 / 658008, $result[1]['probability'], 1e-6);
    }

    /**
     * KPI 8 — the Chosen Champion is a play the hand does not have to provide (rules
     * 108.3.d, 419.1.a). Annie costs 3 energy + 1 fury power, so she is out of reach on
     * turn 1 (2 runes) and affordable from turn 2 (4 runes) — but only when at least one
     * of those 4 runes is a Fury one: 1 − C(6,4)/C(12,4) = 1 − 15/495 = 32/33.
     *
     * That gap is the whole point of the KPI 4 × KPI 2 join: before it, "affordable" and
     * "payable" were the same word.
     */
    public function test_the_chosen_champion_is_out_of_reach_until_its_cost_is_covered(): void
    {
        $result = $this->analyser->analyse($this->deck)->screwRisk;

        self::assertSame(0.0, $result[1]['championProbability']);
        self::assertSame($result[1]['probability'], $result[1]['probabilityWithChampion']);

        self::assertSame(4, $result[2]['resources']);
        self::assertEqualsWithDelta(32 / 33, $result[2]['championProbability'], 1e-6);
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
        self::assertSame(0.0, $result[2]['playableCopies']);
        // A mono-fury rune deck makes her Power cost certain, so the rescue is total.
        self::assertSame(1.0, $result[2]['championProbability']);
        self::assertSame(1.0, $result[2]['probability']);
        self::assertSame(0.0, $result[2]['probabilityWithChampion']);
    }

    /**
     * KPI 8 — the player on the draw channels one extra rune on turn 1 (rule 485.7), and
     * the third rune brings Firestorm's total cost of 3 within reach. Its 3 copies are not
     * added outright though: Firestorm also asks for 1 Fury Power, which the 3 channelled
     * runes miss with probability C(6,3)/C(12,3) = 20/220 = 1/11.
     *
     * Expected playable copies = 34 + 3 × 10/11 = 36.727273. The old colour-blind model
     * said a flat 37 — the difference *is* the defect this KPI was added to close.
     */
    public function test_the_player_on_the_draw_channels_an_extra_rune_on_turn_one(): void
    {
        $result = $this->analyser->analyse($this->deck, ['onThePlay' => false])->screwRisk;

        self::assertSame(3, $result[1]['resources']);
        self::assertEqualsWithDelta(34 + 3 * (10 / 11), $result[1]['playableCopies'], 1e-6);
    }

    /**
     * KPI 10 — the join. Firestorm costs 2 Energy + 1 Fury Power, so it needs 3 runes in
     * total (rule 164.2: one rune pays one Energy *or* one Power) of which at least 1 Fury.
     *
     * Turn 1 channels 2 runes: below the total cost, so a flat 0 — affordability is not a
     * probability, the rules fix how many runes are on the board.
     *
     * Turn 2 channels 4 runes and sees 6 cards:
     *   inHand = 1 − C(37,6)/C(40,6) = 1 − 2324784/3838380
     *   colour = 1 − C(6,4)/C(12,4) = 1 − 15/495 = 32/33
     * and the two multiply because the main deck and the rune deck are separate piles.
     */
    public function test_it_calculates_the_playability(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        $firestorm = $result[self::FIRESTORM];
        self::assertSame(2, $firestorm['energy']);
        self::assertSame(1, $firestorm['power']);
        self::assertSame(['fury'], $firestorm['domains']);
        self::assertSame(6, $firestorm['runesInDomain']);

        self::assertFalse($firestorm['byTurn'][1]['affordable']);
        self::assertSame(0.0, $firestorm['byTurn'][1]['probability']);

        $inHand = 1 - 2324784 / 3838380;
        self::assertTrue($firestorm['byTurn'][2]['affordable']);
        self::assertEqualsWithDelta($inHand, $firestorm['byTurn'][2]['inHand'], 1e-6);
        self::assertEqualsWithDelta(32 / 33, $firestorm['byTurn'][2]['colour'], 1e-6);
        self::assertEqualsWithDelta($inHand * (32 / 33), $firestorm['byTurn'][2]['probability'], 1e-6);
    }

    /**
     * KPI 10 — a card with no Power cost has no colour to miss, whatever Domain is printed
     * on it. Sai Scout is a Body card in a deck running no Body rune at all: reading its
     * Domain as a requirement would report it unplayable for the whole game, when rule
     * 164.2.a pays its single Energy with any rune on the board.
     */
    public function test_a_card_without_a_power_cost_never_depends_on_the_rune_split(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        $scout = $result[self::SAI_SCOUT];
        self::assertSame(0, $scout['power']);
        self::assertSame(0, $scout['runesInDomain'], 'The deck runs no Body rune.');

        foreach ([1, 2, 3, 4, 5, 6] as $turn) {
            self::assertSame(1.0, $scout['byTurn'][$turn]['colour']);
            self::assertSame(
                $scout['byTurn'][$turn]['inHand'],
                $scout['byTurn'][$turn]['probability'],
                "Turn {$turn} must reduce to the draw probability alone.",
            );
        }
    }

    /**
     * KPI 10 — a card asking for more of a Domain than the deck can channel that turn is
     * unplayable however good the draw is. Tibbers needs 2 Fury Power on top of 5 Energy:
     * 7 runes in total, i.e. turn 4 at the earliest, and 2 of the 8 channelled must be
     * Fury — 1 − [C(6,8−0)·0 … ] which the tail of the law gives as 1 − P(0 fury) − P(1 fury).
     */
    public function test_a_card_can_be_affordable_and_still_miss_its_colour(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        $tibbers = $result[self::TIBBERS];
        self::assertSame(2, $tibbers['power']);
        self::assertFalse($tibbers['byTurn'][3]['affordable'], '6 runes on turn 3, cost is 7.');
        self::assertTrue($tibbers['byTurn'][4]['affordable']);

        // 8 runes of 12 drawn, 6 fury: missing both would need 7+ of the 6 chaos runes,
        // so the colour is certain from that turn on — the honest answer, not a rounding.
        self::assertSame(1.0, $tibbers['byTurn'][4]['colour']);
        self::assertSame(
            $tibbers['byTurn'][4]['inHand'],
            $tibbers['byTurn'][4]['probability'],
        );
    }

    /**
     * KPI 10 — Burn (rule 440) puts cards in the trash without showing them, and for a Flow
     * card the trash is a *second door out of the deck*, not a graveyard: rule 829.1 lets it
     * be played from there. So a burned copy is as reachable as a drawn one, and
     * `accessible` counts both.
     *
     * The blade prints Flow. On turn 1 it sees 5 cards of 40; burning 6 more brings the
     * reachable population to 11:
     *   inHand     = 1 − C(37,5)/C(40,5)  = 0.337551
     *   accessible = 1 − C(37,11)/C(40,11) = 1 − 854992152/2311801440 = 0.630162
     *
     * Burning changes nothing for a card the trash does buy: Sai Scout has no Flow, so its
     * `accessible` stays equal to `inHand` however much the deck mills itself.
     */
    public function test_burning_opens_a_second_door_for_a_flow_card_only(): void
    {
        $result = $this->analyser->analyse($this->deck, ['burnByTurn' => [1 => 6]])->playability;

        $blade = $result[self::BLADE];
        self::assertTrue($blade['flow']);
        self::assertSame(6, $blade['byTurn'][1]['burned']);
        self::assertEqualsWithDelta(1 - 435897 / 658008, $blade['byTurn'][1]['inHand'], 1e-6);
        self::assertEqualsWithDelta(0.630162, $blade["byTurn"][1]["accessible"], 1e-6);

        $scout = $result[self::SAI_SCOUT];
        self::assertFalse($scout['flow']);
        self::assertSame(6, $scout['byTurn'][1]['burned']);
        self::assertSame($scout['byTurn'][1]['inHand'], $scout['byTurn'][1]['accessible']);
    }

    /**
     * KPI 10 — with no burn declared, `accessible` must collapse onto `inHand` for every
     * card including the Flow ones: the parameter is a caller hypothesis, and its absence
     * has to mean "no burn", never "some default amount of burn".
     */
    public function test_without_a_declared_burn_nothing_moves(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        foreach ($result as $originId => $entry) {
            foreach ($entry['byTurn'] as $turn => $cell) {
                self::assertSame(0, $cell['burned'], "{$originId} T{$turn}");
                self::assertSame($cell['inHand'], $cell['accessible'], "{$originId} T{$turn}");
            }
        }
    }

    /**
     * KPI 10 — the join must be visible in the payload, not folded away. A card whose
     * Domain the deck does not run is the sharpest case: it can sit in the deck, be drawn,
     * be affordable, and still never be payable.
     */
    public function test_a_card_whose_domain_the_deck_does_not_run_is_never_playable(): void
    {
        $deck = (new Deck())->setName('Off colour')->setGame((new Game())->setSlug('riftbound'));
        $mind = $this->domain('mind');
        $fury = $this->domain('fury');
        $this->addCard($deck, 'main', 40, 'ogn-901-298', 'Mind Splinter', 1, 1, [$mind], ['spell']);
        $this->addCard($deck, 'rune', 12, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);

        $entry = $this->analyser->analyse($deck)->playability['ogn-901-298'];

        self::assertSame(0, $entry['runesInDomain']);
        foreach ([1, 2, 3, 4, 5, 6] as $turn) {
            self::assertTrue($entry['byTurn'][$turn]['affordable']);
            self::assertGreaterThan(0.0, $entry['byTurn'][$turn]['inHand']);
            self::assertSame(0.0, $entry['byTurn'][$turn]['colour']);
            self::assertSame(0.0, $entry['byTurn'][$turn]['probability']);
        }
    }

    /**
     * KPI 11 — the mulligan decision, on the four cards of rule 116 and not on the five
     * `cardsSeen(1)` the screw risk counts: the keep is decided before the first draw.
     *
     * At 2 runes only the 34 copies costing 2 or less are payable (Sai Scout, the blade, the
     * filler), and none of them prints a Power cost, so no rune split can take them away:
     *   keepable = 1 − C(6,4)/C(40,4) = 1 − 15/91390 = 0.999836
     *
     * The mulligan buys almost nothing here, and that is the point of reporting the gain: a
     * curve this low is a deck you essentially never mulligan, which is a fact about the deck
     * rather than about the mulligan rule.
     */
    public function test_it_measures_whether_the_opening_hand_is_keepable(): void
    {
        $result = $this->analyser->analyse($this->deck)->openingHandKeep;

        self::assertSame('at_least_one_playable_card', $result['criterion']);
        self::assertSame(4, $result['openingHandSize']);
        self::assertSame(2, $result['resources']);
        self::assertEqualsWithDelta(1 - 15 / 91390, $result['keepable'], 1e-6);
        self::assertSame(0.0, $result['gain'][0], 'Swapping nothing buys nothing.');
        self::assertLessThan(0.001, $result['gain'][2]);
    }

    /**
     * KPI 11 — the criterion is a **joint** one, not a card count: whether a hand is keepable
     * depends on the Domains channelled, and both are drawn from their own pile.
     *
     * Every card of this deck costs 1 Energy + 1 Fury Power, so a hand is keepable exactly
     * when at least one of the 2 runes channelled is a Fury one:
     *   1 − C(6,2)/C(12,2) = 1 − 15/66 = 0.772727
     *
     * A colour-blind count would answer 1.0 — the hand always holds a card of the right cost.
     * That gap is the whole reason this KPI runs inside the rune enumeration.
     */
    public function test_a_hand_is_only_keepable_when_the_colour_follows(): void
    {
        $deck = (new Deck())->setName('Mono demand')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');
        $this->addCard($deck, 'main', 40, 'ogn-902-298', 'Fury Adept', 1, 1, [$fury], ['unit']);
        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $result = $this->analyser->analyse($deck)->openingHandKeep;

        self::assertEqualsWithDelta(1 - 15 / 66, $result['keepable'], 1e-6);
    }

    /**
     * KPI 11 — the Champion Zone play is reported beside the hand, never folded into it
     * (rules 108.3.d, 419.1.a). A deck whose whole main deck is out of reach on turn 1 has an
     * unkeepable hand by the criterion, and yet a guaranteed play — two different facts, and
     * flattening them would hide the one a player acts on.
     */
    public function test_the_champion_zone_play_is_reported_beside_the_hand(): void
    {
        $deck = (new Deck())->setName('Top heavy')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        $this->addCard($deck, 'main', 40, 'ogn-903-298', 'Colossus', 5, 2, [$fury], ['unit']);
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 1, 1, [$fury], ['unit', 'champion']);
        $this->addCard($deck, 'rune', 12, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);

        $result = $this->analyser->analyse($deck)->openingHandKeep;

        self::assertSame(0.0, $result['keepable'], 'Nothing in the main deck is payable at 2 runes.');
        self::assertSame(0.0, $result['playableCopies']);
        self::assertSame(1.0, $result['championProbability'], 'A mono-fury rune deck makes it certain.');
        self::assertSame(1.0, $result['keepableWithChampion']);
        // A mulligan cannot find what the deck does not hold.
        self::assertSame([0.0, 0.0, 0.0], array_values($result['afterMulligan']));
    }

    /**
     * KPI 12 — on the default parameters the pile is never in danger: turn 6 sees 10 cards of
     * 40, so 30 remain and the whole window is valid. `exhaustionTurn` is `null`, which is the
     * ordinary answer and must not be confused with turn 0.
     */
    public function test_the_drawable_pile_survives_the_default_window(): void
    {
        $result = $this->analyser->analyse($this->deck)->deckExhaustion;

        self::assertSame(40, $result['mainDeckSize']);
        self::assertNull($result['exhaustionTurn']);
        self::assertSame(6, $result['validThroughTurn']);
        self::assertSame(10, $result['byTurn'][6]['cardsSeen']);
        self::assertSame(30, $result['byTurn'][6]['remaining']);
        self::assertFalse($result['byTurn'][6]['exhausted']);
    }

    /**
     * KPI 12 — a deck that digs its whole pile out. Turn 4 sees 4 + 4 + 32 = 40 cards of 40,
     * so the pile is gone from there: `exhaustionTurn` is 4 and the analysis is only valid
     * **through turn 3**.
     *
     * The second half of the test is the reason this KPI exists. Nothing breaks at turn 4 —
     * `Hypergeometric::clampDrawn()` caps the draw at the population, so Firestorm's draw
     * probability reads a perfect 1.0 and the row looks like an extraordinarily consistent
     * deck. It is not: rule 431.2 has recycled the trash into the Main Deck by then and the
     * population being described no longer exists.
     */
    public function test_it_reports_the_turn_past_which_the_analysis_stops_holding(): void
    {
        $parameters = ['extraDrawsByTurn' => [4 => 32, 5 => 32, 6 => 32]];

        $result = $this->analyser->analyse($this->deck, $parameters);
        $exhaustion = $result->deckExhaustion;

        self::assertSame(4, $exhaustion['exhaustionTurn']);
        self::assertSame(3, $exhaustion['validThroughTurn']);
        self::assertSame(40, $exhaustion['byTurn'][4]['cardsSeen']);
        self::assertSame(0, $exhaustion['byTurn'][4]['remaining']);
        self::assertTrue($exhaustion['byTurn'][4]['exhausted']);
        self::assertFalse($exhaustion['byTurn'][3]['exhausted']);

        // Silently certain, and silently wrong — hence `validThroughTurn`.
        self::assertSame(
            1.0,
            $result->cumulativeDrawProbabilityByTurn[self::FIRESTORM]['byTurn'][4],
        );
    }

    /**
     * KPI 13 — the deck's own draw, **derived** and not assumed. A `spell_effect` with no
     * condition resolves its draw as soon as the card is played, so 3 copies of a "Draw 4"
     * spell are a fact about the deck: a ceiling of 12.
     *
     * `affordableFromTurn` is deterministic — the runes channelled per turn are fixed by rule
     * 315.3.b — so a 2-cost spell is payable from turn 1 with its two runes.
     */
    public function test_it_derives_the_draw_the_deck_supplies_on_its_own(): void
    {
        $deck = $this->deckWithDrawSpells();

        $result = $this->analyser->analyse($deck)->drawPotential;

        self::assertSame(12, $result['ceiling'], '3 copies × Draw 4.');
        self::assertSame('unconditional_spell_effects', $result['derivedFrom']);

        $entry = $result['byCard'][self::PROGRESS];
        self::assertSame(4, $entry['drawPerCopy']);
        self::assertSame(3, $entry['copies']);
        self::assertSame(12, $entry['total']);
        self::assertSame(1, $entry['affordableFromTurn'], '2 runes channelled on turn 1.');
    }

    /**
     * KPI 13 — and the half it refuses to count. A draw behind a trigger ("when I win a
     * combat, draw 3") only resolves if something happens, so it is **not** in the ceiling —
     * it is a strategic assumption, and inventing one is what `PROJECT_GUIDELINES.md` forbids.
     *
     * `conditionalCards` exists so that refusal is visible in the payload rather than silent:
     * a reader sees the ceiling *and* that one card's draw was left out of it.
     */
    public function test_a_conditional_draw_is_counted_nowhere_but_reported(): void
    {
        $deck = $this->deckWithDrawSpells();

        $result = $this->analyser->analyse($deck)->drawPotential;

        self::assertSame(1, $result['conditionalCards'], 'The triggered drawer is flagged…');
        self::assertArrayNotHasKey(self::TRIGGERED_DRAW, $result['byCard'], '…and not counted.');
        self::assertSame(12, $result['ceiling'], 'Its Draw 3 × 2 copies stays out of the ceiling.');
    }

    /**
     * KPI 13 — a deck with no unconditional draw answers zero, not `null` or an empty payload:
     * "this deck draws nothing on its own" is an answer, and it is the corpus's common case.
     */
    public function test_a_deck_without_its_own_draw_reports_a_zero_ceiling(): void
    {
        $result = $this->analyser->analyse($this->deck)->drawPotential;

        self::assertSame(0, $result['ceiling']);
        self::assertSame([], $result['byCard']);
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

        // Explainability: which cards grant the extra uses, how, and which one is free.
        self::assertSame(
            [
                [
                    'card' => self::ANNIE, 'name' => 'Annie, Fiery', 'copies' => 2,
                    'returns' => 1, 'kind' => 'return', 'guaranteed' => false,
                ],
                [
                    'card' => self::ANNIE, 'name' => 'Annie, Fiery', 'copies' => 1,
                    'returns' => 1, 'kind' => 'return', 'guaranteed' => true,
                ],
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
     * Usage bound — a card that brings *itself* back from the trash (AST determiner `self`,
     * the `Super Mega Death Rocket!` shape) has **no bound at all**, and `maxUses` is
     * `null` to say so.
     *
     * Nothing banishes it: the copy goes trash → hand → played → trash and the trigger can
     * fire again. What stops the loop is the cost paid each time and how often the trigger
     * fires — resources and play decisions, neither of which a card-availability count can
     * measure. Reporting `copies + 1` here, as an earlier version did, was the same error
     * as the "virtual copies" §9.2 warns against: a made-up constant standing in for a
     * quantity the model cannot see.
     *
     * The contrast with Flow is the point, and it is written in the rules: 829.1.b banishes
     * the copy played for its Flow cost, so Flow *does* have a terminator and stays finite.
     */
    public function test_a_card_that_brings_itself_back_has_no_bound(): void
    {
        $result = $this->analyser->analyse($this->deck)->maxUses;

        self::assertTrue($result[self::TIBBERS]['selfLooping']);
        self::assertNull($result[self::TIBBERS]['maxUses']);

        // It brings back only itself, so it is nobody else's enabler.
        foreach ($result as $originId => $entry) {
            if ($originId !== self::TIBBERS) {
                self::assertNotContains(self::TIBBERS, array_column($entry['enablers'], 'card'));
            }
        }
    }

    /**
     * Usage bound — "play a card from your trash" is the same extra execution as a
     * trash-to-hand return, reached without passing through the hand, and the AST
     * determiner is what says who gains it: a targeted effect feeds its targets.
     *
     * The fixture enabler plays a **gear** from the trash, so the blade gains its 2 enabler
     * copies × 1 play, and the unit line gains nothing from it.
     *
     * The blade also carries Flow, which makes this the one case where all three
     * contributions stack and must stay separable:
     *   3 copies drawn + 0 returns + 2 trash plays + 3 terminal Flow plays = 8.
     */
    public function test_a_play_from_trash_effect_grants_uses_to_its_targets(): void
    {
        $deck = $this->deckWithTrashPlayEnabler();

        $result = $this->analyser->analyse($deck)->maxUses;

        $blade = $result[self::BLADE];
        self::assertSame(3, $blade['copies']);
        self::assertSame(0, $blade['recursionUses']);
        self::assertSame(2, $blade['trashPlayUses'], '2 enabler copies, one play each.');
        self::assertTrue($blade['selfReplayable'], 'The blade fixture prints Flow.');
        self::assertFalse($blade['selfLooping'], 'Flow banishes (829.1.b) — it is not a loop.');
        self::assertSame(8, $blade['maxUses']);
        self::assertSame('play', $blade['enablers'][0]['kind']);
        self::assertSame(self::PHOENIX, $blade['enablers'][0]['card']);

        self::assertSame(0, $result[self::SAI_SCOUT]['trashPlayUses'], 'A unit is not a gear.');
    }

    /**
     * Usage bound — a standing "you may play cards from your trash" permission
     * (`Endless Riches`, AST determiner `each`) has no filter and no count, so it lifts the
     * ceiling off **every** card of the deck at once, not just off itself.
     */
    public function test_a_blanket_trash_permission_unbounds_the_whole_deck(): void
    {
        $deck = $this->deckWithBlanketTrashAccess();

        foreach ($this->analyser->analyse($deck)->maxUses as $originId => $entry) {
            self::assertNull($entry['maxUses'], "{$originId} must be unbounded.");
        }
    }

    /**
     * Usage bound — Flow adds one terminal play from the trash per copy (rule 829.1.b),
     * on top of whatever recursion offers. The fixture AST is deliberate even though the
     * Vendetta set now prints Flow on 15 real cards (`src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#flow`): the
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
    /**
     * The base deck with the spell-return enabler swapped for a play-from-trash one, so the
     * two shapes are measured on the same composition and only the effect differs.
     */
    private function deckWithTrashPlayEnabler(): Deck
    {
        $deck = (new Deck())->setName('Trash play')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 2, self::PHOENIX, 'Phoenix', 2, 1, [$fury], ['unit']);
        $this->addCard($deck, 'main', 3, self::BLADE, 'Ionian Blade', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 3, self::SAI_SCOUT, 'Sai Scout', 1, null, [$chaos], ['unit']);
        $this->addCard($deck, 'main', 32, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit']);
        $this->addCard($deck, 'rune', 12, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);

        return $deck;
    }

    /**
     * Un deck qui pioche : 3 copies d'un « Draw 4 » inconditionnel, et 2 copies d'un
     * « Draw 3 » derrière un déclencheur de combat — seules les premières comptent.
     */
    private function deckWithDrawSpells(): Deck
    {
        $deck = (new Deck())->setName('Draw engine')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');
        $fury = $this->domain('fury');

        $this->addCard($deck, 'main', 3, self::PROGRESS, 'Progress Day', 2, null, [$chaos], ['spell']);
        $this->addCard($deck, 'main', 2, self::TRIGGERED_DRAW, 'Battle Scholar', 2, null, [$chaos], ['unit']);
        $this->addCard($deck, 'main', 35, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit']);
        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        return $deck;
    }

    private function deckWithBlanketTrashAccess(): Deck
    {
        $deck = (new Deck())->setName('Endless')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 1, self::RICHES, 'Endless Riches', 3, null, [$chaos], ['spell']);
        $this->addCard($deck, 'main', 39, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit']);
        $this->addCard($deck, 'rune', 12, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        return $deck;
    }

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

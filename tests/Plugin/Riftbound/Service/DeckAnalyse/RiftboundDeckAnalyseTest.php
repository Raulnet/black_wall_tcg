<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Card\Legality\CardLegalityResolver;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InvalidSideboardSubstitutionException;
use App\Plugin\Riftbound\Kpi\RiftboundBoardKpi;
use App\Plugin\Riftbound\Kpi\RiftboundComboKpi;
use App\Plugin\Riftbound\Kpi\RiftboundDrawKpi;
use App\Plugin\Riftbound\Kpi\RiftboundPermissionKpi;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Kpi\RiftboundSupplyKpi;
use App\Plugin\Riftbound\Kpi\RiftboundUsageBound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundSideboardSubstitution;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;
use App\Plugin\Riftbound\Service\RiftboundDeckLegality;
use App\Repository\CardLegalityRepository;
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
 * 103.3.b is a deck-construction rule the analyser does not enforce, and padding with one
 * line keeps the expected values readable.
 */
final class RiftboundDeckAnalyseTest extends TestCase
{
    private const FIRESTORM = 'ogn-001-298';
    private const SAI_SCOUT = 'ogn-002-298';
    private const ANNIE = 'ogn-003-298';
    private const TIBBERS = 'ogn-004-298';
    private const BLADE = 'ogn-005-298';

    /** Fixture tribale : le payoff qui trouve sa tribu, et celui qui ne la trouve pas. */
    private const PORO_WARDEN = 'ogn-400-298';
    private const SHADOW_RECRUITER = 'ogn-401-298';
    private const FILLER = 'ogn-006-298';
    /** Plays a gear from the trash — the `a` determiner of the play-from-trash shape. */
    private const PHOENIX = 'ogn-011-298';
    /** "You may play cards from your trash" — the `each` determiner, unfiltered. */
    private const RICHES = 'ogn-012-298';
    /** Draw 4 on resolution, no condition — the derivable shape. */
    private const PROGRESS = 'ogn-013-298';
    /** Draw 3 behind a combat trigger — deliberately not counted. */
    private const TRIGGERED_DRAW = 'ogn-014-298';
    /** Sideboard only: never in a population until a substitution brings it in. */
    private const TURN_TO_DUST = 'ogn-015-298';
    /** Battlefields: never drawn, but one of the three is selected at setup (487.5). */
    private const CLIMB = 'ogn-300-298';
    private const PAPERTREE = 'ogn-301-298';
    /** The Champion Legend: never drawn, never played, and it dictates the Domain Identity. */
    private const LEGEND = 'ogn-200-298';
    /** KPI 27 — the Seal shape: a gear exhausting for one Calm rune, every turn. */
    private const CALM_SEAL = 'ogn-023-298';
    /** KPI 27 — the same, rainbow: keyed `any` rather than spread over six domains. */
    private const RIFT_SPRING = 'ogn-024-298';
    /** KPI 27 — guaranteed **and** earmarked: a Legend whose rune only pays for gear. */
    private const FORGE_LEGEND = 'ogn-025-298';
    /** KPI 27 — behind a trigger: the board has to cooperate first. */
    private const HOLD_FOUNTAIN = 'ogn-026-298';
    /** KPI 27 — a spell: adds once, so a total and never a rate. */
    private const SUDDEN_WEALTH = 'ogn-027-298';
    /** KPI 19 — the Baron Nashor shape: a **Battlefield** token added to the board. */
    private const PIT_WARDEN = 'ogn-021-298';
    /** KPI 19 — the Green Father shape: the scored Battlefield swapped for a token one. */
    private const GROVE_KEEPER = 'ogn-022-298';
    /** KPI 26 — an activated cost buys the point, so no Battlefield has to be contested. */
    private const MASTERMIND = 'ogn-016-298';
    /** KPI 26 — the point is real but it still needs the Battlefield taken. */
    private const CONQUEROR = 'ogn-017-298';
    /** KPI 26 — a Chosen Champion that scores: never drawn, so the point is guaranteed. */
    private const SCORING_CHAMPION = 'ogn-018-298';
    /** KPI 26 — a **chosen opponent** scores. Counting it would be a sign error. */
    private const PARTING_GIFT = 'ogn-019-298';
    /** KPI 26 — every player scores: it moves the clock without moving the race. */
    private const SHARED_GLORY = 'ogn-020-298';
    /** KPI 26 — a Battlefield scoring for whoever holds it, one in three reaching the table. */
    private const POWER_WELL = 'ogn-302-298';
    /** KPI 26 — a Battlefield ending the game outright, which is not a point. */
    private const GRAND_HALL = 'ogn-303-298';
    /** KPI 21 — grants `Assault 2` to a chosen unit: a granter, printing nothing itself. */
    private const WAR_DRUMMER = 'ogn-028-298';
    /** KPI 21 — grants Tank to **itself**, and without an amount. The other half of the split. */
    private const DUG_IN_SENTRY = 'ogn-029-298';
    /** KPI 22 — a Legend whose activated ability hands out `Assault 2`, drawn by nobody. */
    private const TEMPEST_LEGEND = 'ogn-201-298';
    /** KPI 21 — auto-échelle : se grandit soi-même, durablement, d'un montant non constant. */
    private const BROOD_SPIDER = 'ogn-030-298';
    /** KPI 21 — anthem : tout le plateau, durablement. La forme `Trifarian War Camp`. */
    private const WAR_CAMP = 'ogn-031-298';
    /** KPI 21 — l'autre sens : retire du Might à une cible ennemie, le temps d'un tour. */
    private const WITHER = 'ogn-032-298';
    /** KPI 22 — un Legend qui modifie le Might depuis une zone dont on ne pioche jamais. */
    private const DRUM_LEGEND = 'ogn-202-298';

    private RiftboundDeckAnalyse $analyser;
    private Deck $deck;

    /**
     * Les feuilles qui sont **fonction du nombre de runes disponibles**, donc constantes une fois
     * le Rune Deck vidé. Déclarée et non devinée : `affordableCopies`, `bestRatio` ou
     * `playableCopies` ne portent pas le mot « rune » et répondent pourtant tous à « ce que je
     * peux payer », tandis que `expectedMightInHand` — qui dépend des cartes vues — continue de
     * bouger bien au-delà.
     *
     * @var list<string>
     */
    private const RUNE_BOUND_LEAVES = [
        'affordableCopies',
        'bestRatio',
        'channelled',
        'playableCopies',
        'reachableAttackMight',
        'reachableCost',
        'reachableMight',
        'resources',
        'runesChannelled',
        'runesInPlay',
        'uplift',
    ];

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
            new RiftboundComboKpi($hypergeometric, $profiler),
            new RiftboundUsageBound($profiler),
            new RiftboundBoardKpi($hypergeometric, $profiler),
            new RiftboundPermissionKpi(
                $hypergeometric,
                $profiler,
                new RiftboundCardAstReader(\dirname(__DIR__, 2) . '/Fixtures/CardAst'),
                new RiftboundDomainIdentity(),
            ),
            new RiftboundSupplyKpi($profiler),
            new RiftboundSideboardSubstitution(),
            // Le deck de fixture n'a pas de `Game`, donc aucun format n'est atteignable :
            // la légalité retombe sur `Card::$banned`, et le dépôt n'est jamais interrogé.
            new RiftboundDeckLegality(
                new RiftboundDomainIdentity(),
                new CardLegalityResolver($this->createStub(CardLegalityRepository::class)),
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

    /** KPI 5 — the 3-copy limit of rule 103.3.b cannot reach an 85 % threshold on turn 1. */
    public function test_it_reports_an_unreachable_redundancy_threshold_as_null(): void
    {
        $result = $this->analyser->analyse($this->deck)->redundancyThresholds;

        self::assertNull($result['byTurn'][1]['requiredCopies']);
        self::assertNull($result['byCard'][self::FIRESTORM]['missingCopies'][1]);
    }

    /**
     * KPI 6 — the champion group holds the Chosen Champion, which sits in the Champion
     * Zone and is playable from there (rules 108.3.d, 420.1.a). It is never drawn for, so
     * the pair collapses to the probability of drawing the gear: 1 − C(37,5)/C(40,5).
     */
    /**
     * Les combos d'une seule origine.
     *
     * Le KPI 6 répond maintenant sur trois axes — les groupes déclarés, la paire par défaut
     * de 103.3.a, et le croisement avec la borne d'usage — et un test qui compare la liste
     * entière mesurerait les trois à la fois. Filtrer sur `source` est ce qui garde chaque
     * cas sur la question qu'il pose.
     *
     * @return list<array<string, mixed>>
     */
    private function combosFrom(DeckAnalyseResult $result, string $source): array
    {
        return array_values(array_filter(
            $result->comboProbabilities,
            static fn (array $combo): bool => $combo['source'] === $source,
        ));
    }

    public function test_it_calculates_the_combo_probabilities(): void
    {
        // Filtré sur la source : le KPI répond désormais sur trois axes, et celui-ci
        // n'interroge que la paire de 103.3.a. Les combos de récursion ont leur propre test.
        $result = $this->combosFrom($this->analyser->analyse($this->deck), RiftboundComboKpi::SOURCE_DEFAULT);

        self::assertCount(1, $result);
        self::assertSame('champion_gear', $result[0]['name']);
        self::assertCount(2, $result[0]['groups']);
        self::assertSame([self::ANNIE], $result[0]['groups'][0]['cards']);
        self::assertSame(2, $result[0]['groups'][0]['copies']);
        self::assertTrue($result[0]['groups'][0]['guaranteed']);
        self::assertSame(3, $result[0]['groups'][1]['copies']);
        self::assertFalse($result[0]['groups'][1]['guaranteed']);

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
                'groups' => [[self::SAI_SCOUT], [self::BLADE]],
            ]],
        ])->comboProbabilities;

        self::assertFalse($result[0]['groups'][0]['guaranteed']);
        self::assertFalse($result[0]['groups'][1]['guaranteed']);

        // Sai Scout has 3 copies and the blade 3, so C(37,5) appears twice and C(34,5)
        // covers holding neither.
        $expected = (658008 - 435897 - 435897 + 278256) / 658008;
        self::assertEqualsWithDelta($expected, $result[0]['byTurn'][1], 1e-6);
    }

    /**
     * KPI 6 — three groups, the chain length `docs/PROJECT_GUIDELINES.md` §5.5 asks for and
     * the pair form could not express. The 2^3 subsets of the general formula, all three
     * groups holding 3 copies:
     * (C(40,5) − 3·C(37,5) + 3·C(34,5) − C(31,5)) / C(40,5) = 15174 / 658008.
     *
     * Barely 2 % on turn 1 against 17 % for the pair — assembling a third piece is not a
     * correction to a two-card combo, it is a different deck.
     */
    public function test_a_combo_of_three_groups_uses_the_general_inclusion_exclusion(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'combos' => [[
                'name' => 'firestorm_scout_blade',
                'groups' => [[self::FIRESTORM], [self::SAI_SCOUT], [self::BLADE]],
            ]],
        ])->comboProbabilities;

        self::assertCount(3, $result[0]['groups']);
        self::assertEqualsWithDelta(15174 / 658008, $result[0]['byTurn'][1], 1e-6);
    }

    /**
     * KPI 6 — a card named in two groups is kept by the first one only. Without that, the
     * subset sums of the inclusion-exclusion would count its copies twice and the result
     * would be wrong silently, the number staying inside `[0, 1]`.
     *
     * Here the second group keeps the blade alone, so the pair is 6 copies against 3:
     * (C(40,5) − C(34,5) − C(37,5) + C(31,5)) / C(40,5) = 113766 / 658008.
     */
    public function test_overlapping_groups_are_made_disjoint_by_declaration_order(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'combos' => [[
                'name' => 'overlapping',
                'groups' => [
                    [self::FIRESTORM, self::SAI_SCOUT],
                    [self::SAI_SCOUT, self::BLADE],
                ],
            ]],
        ])->comboProbabilities;

        self::assertSame([self::FIRESTORM, self::SAI_SCOUT], $result[0]['groups'][0]['cards']);
        self::assertSame(6, $result[0]['groups'][0]['copies']);
        self::assertSame([self::BLADE], $result[0]['groups'][1]['cards']);
        self::assertSame(3, $result[0]['groups'][1]['copies']);

        self::assertEqualsWithDelta(113766 / 658008, $result[0]['byTurn'][1], 1e-6);
    }

    /**
     * KPI 6 — a group left with nothing after deduplication drops the whole combo rather
     * than reporting on the groups that survived: that number would answer a question
     * nobody asked.
     */
    public function test_a_combo_whose_group_is_fully_claimed_is_dropped(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'combos' => [[
                'name' => 'swallowed',
                'groups' => [[self::FIRESTORM, self::BLADE], [self::BLADE]],
            ]],
        ]);

        self::assertSame([], $this->combosFrom($result, RiftboundComboKpi::SOURCE_DECLARED));
    }

    /**
     * KPI 16 — the fixture curve is `1 => 31, 2 => 6, 3 => 2, 5 => 1` in runes needed
     * (`max(energy, power)`). Turn 1 offers 2 runes, so the 3 copies costing 3 or more are
     * stranded: `3 × 5 / 40 = 0,375` card of the 5 seen. Turn 2 offers 4 and only the single
     * 5-cost Tibbers stays out of reach.
     */
    public function test_it_calculates_the_stranded_hand(): void
    {
        $result = $this->analyser->analyse($this->deck)->runeEconomy;

        self::assertSame(5, $result['maxCost']);
        self::assertSame(0, $result['beyondRuneDeck'], 'Nothing costs more than the 12-rune deck.');

        self::assertSame(2, $result['byTurn'][1]['runesInPlay']);
        self::assertSame(2, $result['byTurn'][1]['reachableCost']);
        self::assertEqualsWithDelta(3 * 5 / 40, $result['byTurn'][1]['strandedCopies'], 1e-6);
        self::assertEqualsWithDelta(3 / 40, $result['byTurn'][1]['strandedShare'], 1e-6);

        self::assertSame(3, $result['byTurn'][2]['reachableCost']);
        self::assertEqualsWithDelta(1 * 6 / 40, $result['byTurn'][2]['strandedCopies'], 1e-6);
    }

    /**
     * KPI 16 — the curve is cleared when the runes in play cover the **most expensive** card,
     * not the average one: 6 runes on turn 3 against the 5-rune Tibbers. Nothing is stranded
     * from there on.
     */
    public function test_the_curve_is_cleared_by_the_most_expensive_card(): void
    {
        $result = $this->analyser->analyse($this->deck)->runeEconomy;

        self::assertSame(3, $result['curveClearedTurn']);
        self::assertSame(5, $result['byTurn'][3]['reachableCost']);
        self::assertSame(0.0, $result['byTurn'][3]['strandedCopies']);
        self::assertSame(0.0, $result['byTurn'][6]['strandedShare']);
    }

    /**
     * KPI 16 — a window ending before the curve is cleared answers `null` rather than the
     * last turn it looked at. For a top-heavy deck that is the honest answer.
     */
    public function test_a_curve_never_cleared_inside_the_window_is_null(): void
    {
        $result = $this->analyser->analyse($this->deck, ['turns' => [1, 2]])->runeEconomy;

        self::assertNull($result['curveClearedTurn']);
    }

    /**
     * KPI 16 — the extra rune of the player on the draw (487.7) buys a whole turn here: 5
     * runes on turn 2 instead of 4 covers the 5-rune Tibbers, so the curve clears at turn 2
     * rather than 3. One rune moving the answer is the point — the reading is a threshold on
     * the tail, not an average that would absorb it.
     */
    public function test_the_extra_rune_on_the_draw_can_clear_the_curve_a_turn_earlier(): void
    {
        $result = $this->analyser->analyse($this->deck, ['onThePlay' => false])->runeEconomy;

        self::assertSame(3, $result['byTurn'][1]['runesInPlay']);
        self::assertSame(2, $result['curveClearedTurn']);
    }

    /**
     * KPI 17 — the fixture prints 54 Energy and 7 Power over its 40 copies (3 Firestorm and
     * 2 Annie at 1 Power, 1 Tibbers at 2). Power is a ninth of the printed cost, and 34 of
     * the 40 copies never recycle a rune at all.
     *
     * The histogram is on printed Power for the same reason the cost curve is on printed
     * cost: banding it would be a judgement the rules do not carry.
     */
    public function test_it_balances_energy_against_power(): void
    {
        $result = $this->analyser->analyse($this->deck)->powerBalance;

        self::assertSame(54, $result['energyDemanded']);
        self::assertSame(7, $result['powerDemanded']);
        self::assertEqualsWithDelta(7 / 61, $result['powerShare'], 1e-6);
        self::assertSame([0 => 34, 1 => 5, 2 => 1], $result['byPower']);
        self::assertSame(34, $result['zeroPowerCopies']);
        self::assertEqualsWithDelta(7 / 12, $result['runeDeckTurnover'], 1e-6);
    }

    /**
     * KPI 17 — the pressure compares two rates the rules fix and nothing else: the card drawn
     * each turn (414.2.a) asks on average for `7 / 40` runes to be recycled, and 2 runes are
     * channelled back each turn (315.3.b). At 0,0875 this deck reclaims its board more than
     * ten times faster than it spends it — the idle end of the axis, not the stalling one.
     */
    public function test_the_attrition_pressure_compares_two_rates_the_rules_fix(): void
    {
        $result = $this->analyser->analyse($this->deck)->powerBalance;

        self::assertSame(2, $result['sustainablePerTurn']);
        self::assertEqualsWithDelta((7 / 40) / 2, $result['attritionPressure'], 1e-6);
    }

    /**
     * KPI 17 — `recoveryTurns` reads the **tail**, not the rate: it is the single heaviest
     * Power cost of the deck divided by the channelling rate, i.e. how long the board stays
     * short after paying it. Halving the rate doubles it, while the pressure only doubles —
     * the two answer different questions on the same rune flow.
     */
    public function test_recovery_turns_reads_the_heaviest_cost_not_the_average(): void
    {
        $result = $this->analyser->analyse($this->deck)->powerBalance;

        self::assertSame(2, $result['heaviestRecycle'], 'Tibbers asks for 2 Fury Power.');
        self::assertSame(1, $result['recoveryTurns']);

        $slower = $this->analyser->analyse($this->deck, ['runesPerTurn' => 1])->powerBalance;

        self::assertSame(2, $slower['recoveryTurns']);
        self::assertEqualsWithDelta(7 / 40, $slower['attritionPressure'], 1e-6);
    }

    /**
     * KPI 18 — the fixture fields 34 unit copies for 46 Might over 42 runes: 3 Sai Scout at
     * 2 Might for 1 rune, 2 Annie at 3 for 3, 1 Tibbers at 6 for 5, 28 filler at 1 for 1.
     *
     * A unit is identified by **printing a Might**, not by a classification: the blade and
     * Firestorm carry none and are absent from every number here, though the deck holds 40
     * copies in all.
     */
    public function test_it_measures_the_might_the_deck_can_field(): void
    {
        $result = $this->analyser->analyse($this->deck)->boardPressure;

        self::assertSame(34, $result['unitCopies'], 'The 6 spell and gear copies are not bodies.');
        self::assertSame(46, $result['totalMight']);
        self::assertEqualsWithDelta(46 / 34, $result['meanMight'], 1e-6);
        self::assertEqualsWithDelta(46 / 42, $result['mightPerRune'], 1e-6);
        self::assertSame([1 => 28, 2 => 3, 3 => 2, 6 => 1], $result['byMight']);
    }

    /**
     * KPI 18 — size and efficiency are two different readings, and this fixture separates
     * them cleanly. The reachable Might climbs 2 → 3 → 6 as the runes cover Annie then
     * Tibbers, while the best ratio never moves off the Sai Scout: 2 Might for 1 rune beats
     * everything the deck can play later, Tibbers included at 6 for 5.
     *
     * A deck can therefore raise its ceiling without ever improving its rate, which is what
     * a single "board" number would hide.
     */
    public function test_the_reachable_might_and_the_best_ratio_are_different_readings(): void
    {
        $result = $this->analyser->analyse($this->deck)->boardPressure;

        self::assertSame([2, 3, 6], [
            $result['byTurn'][1]['reachableMight'],
            $result['byTurn'][2]['reachableMight'],
            $result['byTurn'][3]['reachableMight'],
        ]);

        foreach ([1, 2, 3] as $turn) {
            self::assertEqualsWithDelta(2.0, $result['byTurn'][$turn]['bestRatio'], 1e-6);
        }

        self::assertEqualsWithDelta(46 * 5 / 40, $result['byTurn'][1]['expectedMightInHand'], 1e-6);
    }

    /**
     * KPI 18 — the Chosen Champion is a body the hand never has to supply (108.3.d, 420.1.a),
     * so its Might is reported apart from the drawn distribution rather than folded into it.
     * Annie costs 3 runes, which turn 2 covers.
     */
    public function test_the_chosen_champion_might_is_reported_apart(): void
    {
        $result = $this->analyser->analyse($this->deck)->boardPressure;

        self::assertSame(3, $result['guaranteedMight']);
        self::assertSame(2, $result['guaranteedFromTurn']);
    }

    /**
     * KPI 19 — rule 487.5: three Battlefields are provided and **one is selected at random**
     * at setup, the other two removed. The fixture provides 2 copies of one name and 1 of
     * another, so the weights are 2/3 and 1/3 — the selection is uniform over the three
     * physical cards, not over the distinct names.
     *
     * The Duel puts 2 Battlefields on the table (487.4), one from each player: `inPlay` is
     * the mode's count, `selected` is the single one this deck contributes.
     */
    public function test_it_weights_the_battlefield_selection(): void
    {
        $result = $this->analyser->analyse($this->deck)->battlefieldSelection;

        self::assertSame(3, $result['provided']);
        self::assertSame(1, $result['selected']);
        self::assertSame(2, $result['inPlay']);
        self::assertFalse($result['certain']);

        self::assertEqualsWithDelta(2 / 3, $result['byCard'][self::CLIMB]['probability'], 1e-6);
        self::assertEqualsWithDelta(1 / 3, $result['byCard'][self::PAPERTREE]['probability'], 1e-6);
        self::assertSame('The Papertree', $result['byCard'][self::PAPERTREE]['name']);
    }

    /**
     * KPI 19 — a deck running three copies of one Battlefield has removed the variance
     * itself: the selection is still random, but its outcome is known. `certain` is what
     * lets a caller reason on that ability as a given instead of weighting it by a third.
     */
    public function test_a_single_battlefield_name_makes_the_selection_certain(): void
    {
        $deck = $this->buildDeck();
        foreach ($deck->getDeckCards() as $deckCard) {
            if ($deckCard->getSection() === 'battlefield'
                && $deckCard->getCard()->getOriginId() === self::PAPERTREE) {
                $deck->removeDeckCard($deckCard);
            }
        }

        $result = $this->analyser->analyse($deck)->battlefieldSelection;

        self::assertTrue($result['certain']);
        self::assertSame(2, $result['provided'], 'The remaining line still holds its 2 copies.');
        self::assertSame(1.0, $result['byCard'][self::CLIMB]['probability']);
    }

    /**
     * KPI 19 — the main deck can put a **third** Battlefield on a table rule 487.4 sets up
     * with two.
     *
     * `Baron Nashor` adds the Baron Pit token to the board as it is played. Points are scored
     * one per Battlefield held per turn (471.2), so that is a scoring surface the setup never
     * dealt, and `inPlay` alone — a parameter — cannot show it. Copies are redundancy rather
     * than more Battlefields: the token is added "if it's not there already".
     */
    public function test_a_main_deck_card_can_add_a_battlefield_to_the_board(): void
    {
        $result = $this->analyser->analyse($this->deckWithBattlefieldMakers())->battlefieldSelection;

        self::assertSame(2, $result['inPlay'], 'What rule 485.4 sets up.');
        self::assertSame(3, $result['maxInPlay'], 'Plus the Baron Pit, however many copies add it.');
        self::assertSame(2, $result['tokenBattlefields'], 'Both copies can add it.');
    }

    /**
     * KPI 19 — replacing a Battlefield moves no count, and that is exactly why it needs its
     * own field: `Green Father` swaps the Battlefield just scored for a Brush token, so a deck
     * whose Battlefield section holds a single name is no longer playing a *known* ability.
     * `certain` has to answer for that, or it promises something the deck can undo.
     */
    public function test_replacing_a_battlefield_is_not_adding_one(): void
    {
        $result = $this->analyser->analyse($this->deckWithBattlefieldMakers())->battlefieldSelection;

        self::assertSame(3, $result['replacementBattlefields']);
        self::assertFalse(
            $result['certain'],
            'One Battlefield name, but the deck can swap it for a token one.',
        );
        self::assertSame(1.0, $result['byCard'][self::CLIMB]['probability'], 'The section is a single name.');
    }

    /**
     * KPI 19 — the maker is looked for in **every** section, not in the drawn pile.
     *
     * `Green Father` is a Champion Legend: it never leaves its zone (174.2), is never drawn,
     * and can swap the Battlefield it just scored every single game. A scan of the main deck
     * alone answered `0` on a deck built around it — the wrong-population mistake this class
     * had already made once with the Baron Pit. `guaranteedMaker` is what separates "one copy
     * in forty" from "always on the table".
     */
    public function test_a_legend_that_swaps_a_battlefield_is_not_invisible(): void
    {
        $result = $this->analyser->analyse($this->deckWithLegendBattlefieldMaker())->battlefieldSelection;

        self::assertSame(1, $result['replacementBattlefields'], 'The Legend, which no draw reaches.');
        self::assertTrue($result['guaranteedMaker']);
        self::assertSame(2, $result['maxInPlay'], 'Replacing is not adding: the table keeps two.');
    }

    /**
     * KPI 24 — a Battlefield token is a **place to stand**, not something standing.
     *
     * The token walk used to count every `create_token` node, so `Baron Nashor` — whose only
     * token is the Baron Pit — read as a card putting a body on the board it puts none on.
     * The fixture card creates both, and only the unit may be counted.
     */
    public function test_a_battlefield_token_is_not_a_body(): void
    {
        $result = $this->analyser->analyse($this->deckWithBattlefieldMakers())->tokenPressure;

        self::assertSame(1, $result['tokenCards'], 'Only the card making a unit token.');
        self::assertSame(2, $result['tokenCopies'], 'Its 2 copies, and not the Baron Pit.');
        self::assertSame(4, $result['tokenMight'], '2 copies × a 2-Might unit token.');
    }

    /**
     * KPI 21 — the printed Might is not the Might that fights.
     *
     * The fixture prints 46 Might over 34 unit copies, which is all KPI 18 reports. Two
     * keywords move it: Assault 2 on 3 Sai Scout and on 2 Annie is `3×2 + 2×2 = 10` extra
     * Might while attacking (807.1.c), Shield with X omitted on the single Tibbers is 1 while
     * defending (814.1.c, and 814.1.b.3 makes an omitted X equal 1). So the same deck fields
     * 56 attacking, 47 defending, 46 at rest — and only the last of the three had a KPI.
     *
     * The uplifts are those deltas over the printed total: `10/46` and `1/46`.
     */
    public function test_it_corrects_the_printed_might_with_the_combat_keywords(): void
    {
        $result = $this->analyser->analyse($this->deck)->combatModifiers;

        self::assertSame(34, $result['unitCopies']);
        self::assertSame(46, $result['printedMight']);

        self::assertSame(5, $result['assaultCopies'], '3 Sai Scout + 2 Annie.');
        self::assertSame(56, $result['attackMight'], '46 + (3 × 2) + (2 × 2).');
        self::assertEqualsWithDelta(10 / 46, $result['attackUplift'], 1e-6);

        self::assertSame(1, $result['shieldCopies']);
        self::assertSame(47, $result['defenceMight'], 'Tibbers prints Shield without an X.');
        self::assertEqualsWithDelta(1 / 46, $result['defenceUplift'], 1e-6);
    }

    /**
     * KPI 21 — rule 708 makes a unit Mighty at 5+ Might and 709 makes it *become* Mighty on
     * the crossing, which corpus cards trigger on. Only Tibbers is printed above the line;
     * Annie sits at 3 and her Assault 2 takes her to exactly 5, so 2 copies of the deck are
     * Mighty on the turns they attack and no printed value says so.
     *
     * Sai Scout is the negative case that matters: 2 + 2 = 4 never reaches the threshold, so
     * carrying Assault is not what counts — crossing is.
     */
    public function test_it_counts_the_units_that_become_mighty_in_combat(): void
    {
        $result = $this->analyser->analyse($this->deck)->combatModifiers;

        self::assertSame(1, $result['mightyCopies'], 'Tibbers, printed at 6.');
        self::assertSame(2, $result['becomesMightyAttacking'], 'Annie: 3 + 2 = 5.');
        self::assertSame(
            0,
            $result['becomesMightyDefending'],
            'Tibbers is the only Shield unit and it is already Mighty — 709 excludes it.',
        );
    }

    /**
     * KPI 21 — the keywords that do not touch Might are counted, never summed into it. Tank
     * (815.1.b) reorders damage assignment and would be meaningless as a Might figure.
     *
     * `astCoverage` is the honest gap marker: the 28 filler copies have no generated AST, so
     * they read as carrying no keyword. That under-counts and never over-counts.
     */
    public function test_it_counts_the_non_might_combat_keywords_apart(): void
    {
        $result = $this->analyser->analyse($this->deck)->combatModifiers;

        self::assertSame(['assault', 'shield', 'tank'], array_keys($result['byKeyword']));
        self::assertSame(['copies' => 3, 'cards' => 1, 'value' => 3], $result['byKeyword']['tank']);
        self::assertSame(10, $result['byKeyword']['assault']['value'], '3 × 2 + 2 × 2.');
        self::assertSame(1, $result['byKeyword']['shield']['value'], 'An omitted X is 1.');

        self::assertSame(['cards' => 4, 'withAst' => 3], $result['astCoverage']);
    }

    /**
     * KPI 21 — le deck dont le plan de combat est **octroyé**, et que le KPI chiffrait à zéro.
     *
     * Les trois assertions de tête sont l'aveu : aucune unité n'imprime Assault, donc
     * `assaultCopies` vaut 0 et `attackMight` égale le Might imprimé. C'est vrai des
     * caractéristiques imprimées et faux du deck, et c'est exactement ce qui rendait un deck
     * réel illisible (`limits.md#mots-cles-octroyes`).
     *
     * `grantingCopies` répond à côté, jamais dedans : 3 War Drummer accordent Assault à une
     * autre unité, 2 Dug-In Sentry se donnent Tank à elles-mêmes. 5 copies au total, dont 3
     * seulement rendent service au reste du deck.
     */
    public function test_it_counts_the_copies_that_grant_a_combat_keyword(): void
    {
        $result = $this->analyser->analyse($this->deckWithGrantedKeywords())->combatModifiers;

        self::assertSame(0, $result['assaultCopies'], 'Not one unit prints it.');
        self::assertSame($result['printedMight'], $result['attackMight'], 'Nothing granted is summed in.');
        self::assertSame([], $result['byKeyword'], 'byKeyword is printed keywords only.');

        $granting = $result['grantingCopies'];
        self::assertSame(5, $granting['copies'], '3 War Drummer + 2 Dug-In Sentry.');
        self::assertSame(3, $granting['toOthers'], 'The Sentry only ever buffs itself.');
        self::assertSame(['assault', 'tank'], array_keys($granting['byKeyword']));
        self::assertSame(
            ['copies' => 3, 'cards' => 1, 'toOthers' => 3],
            $granting['byKeyword']['assault'],
        );
        self::assertSame(
            ['copies' => 2, 'cards' => 1, 'toOthers' => 0],
            $granting['byKeyword']['tank'],
            'A grant to self is counted, and counted apart.',
        );
    }

    /**
     * KPI 21 — `grantingCopies` lit le main deck entier, pas les seules unités : un octroyeur
     * est aussi souvent un sort, et le Tank du corpus n'est accordé par aucune carte à
     * elle-même. Il porte donc son propre `astCoverage` plutôt que d'emprunter celui des
     * unités, qui compte 3 lignes là où celui-ci en compte 4.
     *
     * Et il ne compte que les cinq mots-clés de combat : les 3 Ionian Blade accordent Flow,
     * qui est une permission de jeu et n'a rien à faire dans une lecture du combat.
     *
     * Les deux `astCoverage` divergent sur les deux nombres, et c'est la démonstration : le
     * gear entre dans la population des octrois et pas dans celle des unités, et Poro Snack —
     * qui n'a aucun artefact — est compté comme lisible par ni l'un ni l'autre. Une carte sans
     * AST lit comme n'octroyant rien, ce qui sous-compte et ne sur-compte jamais.
     */
    public function test_the_granting_population_is_the_main_deck_and_the_combat_keywords(): void
    {
        $result = $this->analyser->analyse($this->deckWithGrantedKeywords())->combatModifiers;

        self::assertSame(['cards' => 4, 'withAst' => 3], $result['grantingCopies']['astCoverage']);
        self::assertSame(['cards' => 3, 'withAst' => 2], $result['astCoverage'], 'Units only.');
        self::assertArrayNotHasKey('flow', $result['grantingCopies']['byKeyword']);
    }

    /**
     * KPI 21, étape 8 — le Might qu'aucune carte n'imprime.
     *
     * Les deux assertions de tête sont l'aveu que le champ existe pour corriger : le deck ne
     * porte aucun mot-clé de combat, donc `printedMight` égale `attackMight` et le KPI 18
     * décrit un plateau de 38 corps à 1 de Might. C'est exact de ses valeurs imprimées et faux
     * du deck — la lecture qui donnait `Vex Spiderlings` à `meanMight` 1,0.
     *
     * Les portées sont comptées à part parce qu'elles ne se lisent pas pareil : 3 Brood Spider
     * se grandissent elles-mêmes, 2 Wither retirent du Might à un ennemi.
     */
    public function test_it_counts_the_copies_that_modify_might_without_printing_it(): void
    {
        $result = $this->analyser->analyse($this->deckWithMightModifiers())->combatModifiers;

        self::assertSame($result['printedMight'], $result['attackMight'], 'Rien de modifié n\'est sommé.');
        self::assertSame([], $result['byKeyword'], 'Aucun mot-clé imprimé dans ce deck.');

        $mod = $result['modifierCopies'];
        self::assertSame(5, $mod['copies'], '3 Brood Spider + 2 Wither.');
        self::assertSame(3, $mod['increaseCopies']);
        self::assertSame(2, $mod['decreaseCopies'], 'Retirer du Might va dans l\'autre sens.');
        self::assertSame(['self' => 3, 'board' => 0, 'target' => 2], $mod['byScope']);
        self::assertSame(3, $mod['permanentCopies'], 'Seule l\'auto-échelle dure.');
    }

    /**
     * KPI 21, étape 8 — un montant qui n'est pas une constante n'a pas de valeur lisible.
     *
     * `Brood Spider` multiplie 1 par le nombre de ses semblables, la forme que `Spiderling`
     * porte réellement dans le corpus. Le compter est possible, l'évaluer ne l'est pas : même
     * aveu que `scaledTokens` et `scaledCards` ailleurs — compté, jamais estimé.
     */
    public function test_a_scaled_amount_is_counted_and_never_valued(): void
    {
        $mod = $this->analyser->analyse($this->deckWithMightModifiers())->combatModifiers['modifierCopies'];

        self::assertSame(1, $mod['scaledCards'], 'Brood Spider, et elle seule.');
        self::assertArrayNotHasKey('might', $mod, 'Aucun montant nulle part dans ce champ.');
        self::assertArrayNotHasKey('modifiedMight', $mod);
    }

    /**
     * KPI 21, étape 8 — les deux piles qu'on ne pioche pas sont lues, et gardées **à part**.
     *
     * C'est l'interdit de l'étape 7 appliqué : le Chosen Champion n'est pas tiré au sort et un
     * Battlefield est un sur trois choisi au setup (487.5), donc les sommer avec des copies
     * piochées décrirait un deck que personne ne joue. Les exclure aurait été l'autre erreur —
     * 9 decks du corpus mettent un modificateur sur leur Champion, 6 sur un Battlefield, et
     * `Vex Spiderlings` y garde son anthem.
     */
    public function test_the_never_drawn_piles_are_read_and_kept_apart(): void
    {
        $mod = $this->analyser->analyse($this->deckWithMightModifiers())->combatModifiers['modifierCopies'];

        self::assertSame(1, $mod['championCards'], 'Le Chosen Champion en porte un.');
        self::assertSame(1, $mod['battlefieldCards'], 'Un des trois battlefields est un anthem.');
        self::assertSame(5, $mod['copies'], 'Et ni l\'un ni l\'autre n\'entre dans les copies.');
    }

    /**
     * KPI 22, étape 8 — un Legend modifie le Might depuis une zone dont rien n'est pioché
     * (174.2.b), donc `modifierCopies` ne peut par construction pas le voir. 12 Legends du
     * corpus sont dans ce cas.
     *
     * Un drapeau et non un compte : un Legend est une carte, « combien de copies » n'a qu'une
     * réponse. Un drapeau et non un montant pour la raison qui fonde l'étape 9.
     */
    public function test_it_flags_a_legend_that_modifies_might(): void
    {
        $abilities = $this->analyser->analyse($this->deckWithMightModifiers())->legendProfile['abilities'];

        self::assertTrue($abilities[0]['modifiesMight']);
        self::assertSame([], $abilities[0]['grantedKeywordIds'], 'Modifier n\'est pas octroyer.');

        $other = $this->analyser->analyse($this->deckWithGrantedKeywords())->legendProfile['abilities'];
        self::assertFalse($other[0]['modifiesMight'], 'Celui-là octroie un mot-clé, il ne modifie rien.');
    }

    /** KPI 21 — un deck sans un seul octroyeur rend des compteurs à zéro, pas une absence. */
    public function test_a_deck_granting_nothing_reports_zero_rather_than_nothing(): void
    {
        $granting = $this->analyser->analyse($this->deck)->combatModifiers['grantingCopies'];

        self::assertSame(0, $granting['copies']);
        self::assertSame(0, $granting['toOthers']);
        self::assertSame([], $granting['byKeyword']);
    }

    /**
     * KPI 21 — the same threshold KPI 18 reports, read once neutrally and once as an
     * attacker. At 2 runes only the two 1-cost units are payable, so the reach is Sai Scout's
     * 2 Might — or 4 once its Assault applies. Annie arrives at 4 runes and takes the
     * attacking reach to 5; Tibbers arrives at 6 runes with 6 printed Might and no Assault,
     * which is where the two readings converge again.
     */
    public function test_it_reads_the_reachable_might_as_an_attacker(): void
    {
        $byTurn = $this->analyser->analyse($this->deck)->combatModifiers['byTurn'];

        self::assertSame(2, $byTurn[1]['reachableMight']);
        self::assertSame(4, $byTurn[1]['reachableAttackMight']);
        self::assertSame(2, $byTurn[1]['uplift']);

        self::assertSame(3, $byTurn[2]['reachableMight']);
        self::assertSame(5, $byTurn[2]['reachableAttackMight']);

        self::assertSame(6, $byTurn[3]['reachableMight'], 'Tibbers becomes payable at 6 runes.');
        self::assertSame(0, $byTurn[3]['uplift'], 'The biggest body carries no Assault.');
    }

    /**
     * KPI 20 — the deck's answers on the opponent's turn.
     *
     * Firestorm prints `[Reaction]` (3 copies) and so does Tibbers (1 copy): 4 open copies
     * out of 40. Ionian Blade carries `[Action]` on an *ability* rather than on the card
     * (806.1.a), which needs the gear on the board first — so its 3 copies are reported
     * apart and never added to `openCopies`.
     *
     * Rule 813.1.b makes Reaction a superset of Action, so a card is counted once, under the
     * widest permission it holds — `actionCopies` stays at 0 here rather than double-counting.
     */
    public function test_it_measures_what_the_deck_can_play_on_the_opponent_turn(): void
    {
        $result = $this->analyser->analyse($this->deck)->interactionSpeed;

        self::assertSame(4, $result['openCopies'], '3 Firestorm + 1 Tibbers.');
        self::assertEqualsWithDelta(4 / 40, $result['openShare'], 1e-6);
        self::assertSame(4, $result['reactionCopies']);
        self::assertSame(0, $result['actionCopies']);
        self::assertSame(3, $result['abilityOpenCopies'], 'Ionian Blade needs to be on the board.');

        self::assertSame(2, $result['cheapestCost']);
        self::assertEqualsWithDelta(11 / 4, $result['meanCost'], 1e-6, '(2 × 3 + 5 × 1) / 4.');
        self::assertSame('card', $result['byCard'][self::FIRESTORM]['scope']);
        self::assertSame('ability', $result['byCard'][self::BLADE]['scope']);
    }

    /**
     * KPI 20 — holding an answer and being able to pay for it are two questions, and this is
     * the only payload that separates them.
     *
     * At turn 1 the deck has seen 5 cards and channelled 2 runes: any of the 4 open copies
     * may be in hand — `1 − C(36,5)/C(40,5)` — but Tibbers costs 5, so only the 3 Firestorm
     * are payable, `1 − C(37,5)/C(40,5)`. By turn 3 the 6 runes cover both and the two
     * readings collapse into one.
     */
    public function test_it_separates_holding_an_answer_from_paying_for_it(): void
    {
        $byTurn = $this->analyser->analyse($this->deck)->interactionSpeed['byTurn'];

        self::assertSame(3, $byTurn[1]['affordableCopies'], 'Tibbers costs 5 for 2 runes.');
        self::assertEqualsWithDelta(1 - 376992 / 658008, $byTurn[1]['inHand'], 1e-6);
        self::assertEqualsWithDelta(1 - 435897 / 658008, $byTurn[1]['payable'], 1e-6);
        self::assertLessThan($byTurn[1]['inHand'], $byTurn[1]['payable']);

        self::assertSame(4, $byTurn[3]['affordableCopies']);
        self::assertEqualsWithDelta(1 - 8347680 / 18643560, $byTurn[3]['inHand'], 1e-6);
        self::assertSame($byTurn[3]['inHand'], $byTurn[3]['payable']);
    }

    /**
     * KPI 22 — the Champion Legend dictates the deck's Domain Identity (103.2.b.2), the
     * closed set of Domains every other card must abide by (103.2.b.1) and the rune deck is
     * drawn from (103.4.a.1). Every colour payload works inside that ceiling without naming
     * it; this is where it is named.
     *
     * The fixture Legend is `fury`/`chaos` and the rune deck is 6/6, so the whole rune deck
     * is in identity. Sai Scout is `body` — 3 copies outside it, which is reported and not
     * enforced: this layer applies no deck-construction rule.
     */
    public function test_it_reads_the_domain_identity_from_the_legend(): void
    {
        $result = $this->analyser->analyse($this->deck)->legendProfile;

        self::assertSame(self::LEGEND, $result['originId']);
        self::assertSame(['fury', 'chaos'], $result['identityDomains']);
        self::assertSame(12, $result['identity']['runesInIdentity']);
        self::assertSame([], $result['identity']['unusedDomains']);

        self::assertSame(40, $result['identity']['mainCopies']);
        self::assertSame(3, $result['identity']['offIdentityCopies'], 'Sai Scout is a body card.');
        self::assertSame([self::SAI_SCOUT => 'Sai Scout'], $result['identity']['offIdentityCards']);
    }

    /**
     * KPI 22 — an identity Domain the rune deck stocks **no** rune of is the reading with
     * teeth: every card demanding Power of it is uncastable for the whole game, not merely
     * unlikely. No per-card probability attributes that to a single cause — KPI 10 would
     * report a colour term of 0 on each of them separately.
     *
     * Overriding `runeSplit` rather than rebuilding a deck is the point: the split is a
     * parameter precisely so a hypothetical build can be asked about.
     */
    public function test_it_flags_an_identity_domain_the_rune_deck_never_stocks(): void
    {
        $result = $this->analyser
            ->analyse($this->deck, ['runeSplit' => ['fury' => 12]])
            ->legendProfile
        ;

        self::assertSame(['chaos'], $result['identity']['unusedDomains']);
        self::assertSame(12, $result['identity']['runesInIdentity'], 'All 12 are fury, still in identity.');
    }

    /**
     * KPI 22 — the Legend is never drawn (174.2) and never leaves its zone (174.2.b), so an
     * activated ability of its own is a repeatable play available from the first turn its
     * cost is covered. The fixture asks 1 Energy, which 2 runes cover at turn 1.
     *
     * Its triggered ability has no cost the player chooses to pay, so "from which turn" is
     * not a question about it and the field stays `null` rather than guessing turn 1.
     *
     * Rule 806.1.a puts permissive keywords on Legend Abilities explicitly, and this one
     * carries `[Action]`: interaction the deck holds without drawing a card.
     */
    public function test_it_reads_the_legend_engine_and_its_earliest_turn(): void
    {
        $result = $this->analyser->analyse($this->deck)->legendProfile;

        self::assertTrue($result['astAvailable']);
        self::assertCount(2, $result['abilities']);

        $activated = $result['abilities'][0];
        self::assertSame('activated', $activated['kind']);
        self::assertSame(1, $activated['cost']);
        self::assertTrue($activated['exhausts']);
        self::assertSame(['action'], $activated['permissiveKeywordIds']);
        self::assertSame(1, $activated['availableFromTurn']);

        self::assertNull($result['abilities'][1]['availableFromTurn'], 'A trigger is not paid for.');
        self::assertSame(1, $result['engineFromTurn']);
        self::assertSame(1, $result['openAbilities']);

        self::assertSame([], $activated['grantedKeywordIds'], 'This one makes a token.');
    }

    /**
     * KPI 22 — quel mot-clé une ability de Legend accorde.
     *
     * C'est la seule instance de la mécanique **sans aucune variance de pioche** : le Legend
     * est en jeu dès le tour 1 de chaque partie (174.2.b), donc son octroi est acquis là où
     * celui d'une carte dépend d'un tirage. `grantingCopies` lit le main deck et ne peut par
     * construction pas le voir — un Legend n'est pas une carte du deck qu'il contraint.
     *
     * La frontière que le KPI 22 se donne tient : dire *quel* mot-clé est accordé se lit dans
     * l'artefact, au même titre que le coût et le moment. Dire si l'activer vaut un tour
     * resterait une décision, et n'est toujours pas ici.
     */
    public function test_it_reads_the_keyword_a_legend_ability_grants(): void
    {
        $result = $this->analyser->analyse($this->deckWithGrantedKeywords())->legendProfile;

        self::assertCount(1, $result['abilities']);
        self::assertSame(['assault'], $result['abilities'][0]['grantedKeywordIds']);
        self::assertSame(1, $result['abilities'][0]['availableFromTurn'], 'Exhaust only, so turn 1.');
        self::assertSame(['action'], $result['abilities'][0]['permissiveKeywordIds']);
    }

    /**
     * KPI 22 — rule 103.3.a.2: the Chosen Champion must carry a champion tag matching one on
     * the Legend. Both sides of the fixture carry `Annie`.
     *
     * Removing the Legend answers `null` rather than `false` everywhere it cannot be known —
     * a deck list missing its Legend is incomplete, not a deck that fails the check.
     */
    public function test_it_matches_the_chosen_champion_tag_against_the_legend(): void
    {
        self::assertTrue($this->analyser->analyse($this->deck)->legendProfile['championTagMatch']);

        $deck = $this->buildDeck();
        foreach ($deck->getDeckCards() as $deckCard) {
            if ($deckCard->getSection() === 'legend') {
                $deck->removeDeckCard($deckCard);
            }
        }

        $result = $this->analyser->analyse($deck)->legendProfile;

        self::assertNull($result['originId']);
        self::assertNull($result['championTagMatch']);
        self::assertSame([], $result['abilities']);
        self::assertNull($result['engineFromTurn']);
    }

    /**
     * KPI 23 — the deck's answers, and the two effects that look like answers and are not.
     *
     * Three cards of the fixture remove something: Firestorm deals 2 to a unit, Sai Scout
     * stuns an enemy when it conquers, Tibbers kills one. Two do not, and both exclusions are
     * the point of the KPI:
     *
     * - Annie kills a **friendly** unit — paying a cost is not answering an opponent, and the
     *   corpus card that shape comes from (`Bottled Constellation`) kills three of its own to
     *   score a point;
     * - Ionian Blade banishes and counters. `banish` was measured out of the set entirely —
     *   twelve of the thirteen corpus cards carrying it banish themselves or dig their own
     *   deck — and `counter` answers a spell rather than a body, so it is reported as
     *   `counterCopies` pointing at KPI 20 instead of being counted here.
     */
    public function test_it_counts_the_answers_and_excludes_what_only_looks_like_one(): void
    {
        $result = $this->analyser->analyse($this->deck)->removalDensity;

        self::assertSame(7, $result['removalCopies'], '3 Firestorm + 3 Sai Scout + 1 Tibbers.');
        self::assertEqualsWithDelta(7 / 40, $result['removalShare'], 1e-6);
        self::assertSame(['deal_damage', 'kill', 'stun'], array_keys($result['byEffect']));
        self::assertSame(['copies' => 3, 'cards' => 1], $result['byEffect']['deal_damage']);

        self::assertSame(3, $result['counterCopies'], 'Ionian Blade, reported not counted.');
        self::assertSame(['cards' => 6, 'withAst' => 5], $result['astCoverage']);
    }

    /**
     * KPI 23 — an answer behind a trigger is an answer that may never fire, so it is reported
     * apart rather than added in. Same discriminator as `drawPotential()`: a `spell_effect`
     * with no condition resolves on playing the card, anything else is a strategic assumption
     * this layer does not make.
     *
     * Sai Scout only stuns *when it conquers*; Firestorm and Tibbers remove on resolution.
     */
    public function test_it_separates_the_removal_that_always_resolves(): void
    {
        $result = $this->analyser->analyse($this->deck)->removalDensity;

        self::assertSame(4, $result['unconditionalCopies'], '3 Firestorm + 1 Tibbers.');
        self::assertSame(3, $result['conditionalCopies'], 'Sai Scout stuns only when it conquers.');
        self::assertSame(
            $result['removalCopies'],
            $result['unconditionalCopies'] + $result['conditionalCopies'],
        );
    }

    /**
     * KPI 23 — holding an answer and being able to cast it are two questions, as in KPI 20.
     *
     * At turn 1 the deck has seen 5 cards and channelled 2 runes: any of the 7 removal copies
     * may be in hand — `1 − C(33,5)/C(40,5)` — but Tibbers costs 5, so only 6 are payable,
     * `1 − C(34,5)/C(40,5)`. By turn 3 the 6 runes cover everything and the two readings
     * collapse.
     */
    public function test_it_separates_holding_an_answer_from_casting_it(): void
    {
        $byTurn = $this->analyser->analyse($this->deck)->removalDensity['byTurn'];

        self::assertSame(6, $byTurn[1]['affordableCopies'], 'Tibbers costs 5 for 2 runes.');
        self::assertEqualsWithDelta(1 - 237336 / 658008, $byTurn[1]['inHand'], 1e-6);
        self::assertEqualsWithDelta(1 - 278256 / 658008, $byTurn[1]['payable'], 1e-6);
        self::assertLessThan($byTurn[1]['inHand'], $byTurn[1]['payable']);

        self::assertSame(7, $byTurn[3]['affordableCopies']);
        self::assertSame($byTurn[3]['inHand'], $byTurn[3]['payable']);
    }

    /**
     * KPI 24 — the bodies `boardPressure()` cannot see.
     *
     * A token is in no pile, so no hypergeometric law reaches it: the fixture's 46 printed
     * Might ignores the 2-Might token Firestorm makes on resolution and the 3-Might one Sai
     * Scout makes when it conquers. `mightUplift` is what KPI 18 leaves out — here a third of
     * the deck's printed Might again.
     *
     * The gear token of Ionian Blade prints no body: it counts as a token and stays out of
     * `tokenMight`, because defaulting it to 0 would drag down an average it does not belong
     * in.
     */
    public function test_it_counts_the_tokens_the_board_pressure_cannot_see(): void
    {
        $result = $this->analyser->analyse($this->deck)->tokenPressure;

        // Le Champion Legend fabrique lui aussi un jeton, et il était ignoré : ce KPI ne
        // balayait que le main deck. Un Legend est en zone Legend dès la mise en place
        // (174.2) — son moteur tourne sans qu'aucune main ait à le trouver.
        self::assertSame(5, $result['tokenCards'], 'Les 4 du main deck, plus le Legend.');
        self::assertSame(1, $result['alwaysAvailableTokenCards'], 'Le Legend, qu’on ne pioche jamais.');
        self::assertSame(
            12,
            $result['tokenCopies'],
            '3 copies each of Firestorm, Sai Scout and Blade, plus Tibbers making 2 at once, plus the Legend.',
        );

        self::assertSame(24, $result['tokenMight'], '(3 × 2) + (3 × 3) + (1 × 2 × 4) + le 1 du Legend.');
        self::assertSame(9, $result['bodiedTokens'], 'The gear token is not one.');
        self::assertSame([1 => 1, 2 => 3, 3 => 3, 4 => 2], $result['byMight']);

        self::assertSame(46, $result['printedMight']);
        self::assertEqualsWithDelta(24 / 46, $result['mightUplift'], 1e-6);
    }

    /**
     * KPI 24 — "Play **two** 1 Might tokens" is one `create_token` node wrapped in a
     * `repeat`, so a plain node scan counts one body where the card makes two. 16 corpus
     * cards are shaped that way and every one of them was under-counted.
     *
     * Tibbers carries `repeat × 2` around a 4-Might token: its single copy must contribute
     * two bodies and 8 Might, not one and 4.
     */
    public function test_a_repeated_token_counts_once_per_repetition(): void
    {
        $result = $this->analyser->analyse($this->deck)->tokenPressure;

        // Everything else in the fixture makes exactly one token per copy, so the surplus
        // over `tokenCards`-worth of copies is the repetition and nothing else.
        self::assertSame(2, $result['byMight'][4], 'One Tibbers, two 4-Might tokens.');
        self::assertSame(8, $result['tokenMight'] - 16, 'The repeated token adds 2 × 4.');
    }

    /**
     * KPI 24 — a token behind a trigger may never exist, so it is reported beside the
     * guaranteed ones rather than added in. `entersReady` is kept apart too: a token that
     * enters ready can hold a battlefield the turn it appears, which no Might figure shows.
     */
    public function test_it_separates_the_tokens_that_playing_the_card_guarantees(): void
    {
        $result = $this->analyser->analyse($this->deck)->tokenPressure;

        self::assertSame(
            8,
            $result['guaranteedTokens'],
            '3 Firestorm + 3 Ionian Blade + Tibbers’ 2 repeated ones.',
        );
        // Le jeton du Legend est derrière une capacité activée à exhaust, donc conditionnel :
        // il est **toujours disponible** (le Legend ne se pioche pas) sans être **garanti**.
        // Les deux axes sont orthogonaux, et `alwaysAvailableTokenCards` porte le premier.
        self::assertSame(4, $result['conditionalTokens'], 'Sai Scout, plus la capacité activée du Legend.');
        self::assertSame(3, $result['entersReadyTokens'], 'Sai Scout’s token enters ready.');
    }

    /**
     * KPI 13 — a draw whose **size** is board state is not one card.
     *
     * "Draw 1 for each battlefield you control" is unconditional and still uncountable: in a
     * Duel the deck may control none, so its floor is zero. This used to be handled by
     * accident — the grammar dropped the qualifying clause and the profiler skipped anything
     * half-parsed — and the day the corpus reached zero unparsed context that guard went
     * inert and the scaled draw started counting as a flat 1, doubling `Right of Conquest`.
     *
     * The fixture mirrors the shape the grammar produces today: a plain "Draw 4" and a second
     * draw whose amount is a `count` over the battlefields. Only the 4 may be counted, and
     * `scaledCards` says the rest was left out rather than absent.
     */
    public function test_a_draw_scaled_on_the_board_is_reported_rather_than_counted(): void
    {
        $result = $this->analyser->analyse($this->deckWithDrawSpells())->drawPotential;

        self::assertSame(4, $result['byCard'][self::PROGRESS]['drawPerCopy']);
        self::assertSame(12, $result['ceiling'], '3 copies × 4, the scaled draw excluded.');
        self::assertSame(1, $result['scaledCards'], 'The card is named as holding a draw not counted.');
    }

    /**
     * KPI 26 — a point scored off a Battlefield is not the same thing as a point scored on
     * one, and the whole KPI is that distinction.
     *
     * The fixture deck holds both: `Mastermind` buys its point with an activated cost, so it
     * scores on an empty board, while `Conquering Hero` needs the Battlefield taken first —
     * which is the route KPI 18 and 19 already measure. Only the first counts as an
     * alternative.
     */
    public function test_it_separates_the_points_that_need_no_battlefield(): void
    {
        $result = $this->analyser->analyse($this->deckWithPointSources())->pointScoring;

        self::assertSame(8, $result['victoryScore'], 'Rule 194.3, and a caller may override it.');
        self::assertSame(5, $result['scoringCopies'], '2 Mastermind + 3 Conquering Hero.');
        self::assertSame(2, $result['offBattlefieldCopies'], 'Only the activated one.');
        self::assertEqualsWithDelta(5 / 40, $result['scoringShare'], 1e-6);

        self::assertSame(['activated' => 2, 'triggered' => 6, 'win_condition' => 1], $result['byKind']);
        self::assertTrue($result['byCard'][self::CONQUEROR]['battlefieldBound']);
        self::assertFalse($result['byCard'][self::MASTERMIND]['battlefieldBound']);
    }

    /**
     * KPI 26 — three populations, three kinds of certainty, and summing them would be the
     * mistake this payload exists to avoid.
     *
     * The Chosen Champion is never drawn (103.3.a.1) and is playable straight from its zone,
     * so its point is a fact about the deck — the same free access `boardPressure()` reports
     * as `guaranteedMight`. A Battlefield is a one-in-three draw at setup (487.5), so its
     * point is an expectation: two copies of `Power Well` among three provided is 2/3 of a
     * point, not one.
     */
    public function test_it_weighs_a_guaranteed_point_apart_from_a_battlefield_one(): void
    {
        $result = $this->analyser->analyse($this->deckWithPointSources())->pointScoring;

        self::assertSame(1, $result['guaranteedPoints'], 'The Chosen Champion scores on a hold.');
        self::assertEqualsWithDelta(2 / 3, $result['battlefieldPoints'], 1e-6);
        self::assertEqualsWithDelta(2 / 3, $result['byCard'][self::POWER_WELL]['probability'], 1e-6);
        self::assertNull(
            $result['byCard'][self::SCORING_CHAMPION]['probability'],
            'A certainty is null, never a probability of 1.',
        );

        self::assertSame(['battlefield' => 3, 'champion' => 1, 'main' => 7], $result['bySection']);
    }

    /**
     * KPI 26 — the two false friends, both of which would have been counted by a reading that
     * only looked for `gain_point`.
     *
     * `Parting Gift` lets a **chosen opponent** score when it dies: counting that as scoring
     * would be a straight sign error, the same trap `banish` was for the removal count. And
     * `Shared Glory` scores for *every* player, which is neither an advantage nor nothing — it
     * stays out of every total and is reported on its own.
     */
    public function test_a_point_scored_by_somebody_else_is_not_the_decks_point(): void
    {
        $result = $this->analyser->analyse($this->deckWithPointSources())->pointScoring;

        self::assertArrayNotHasKey(self::PARTING_GIFT, $result['byCard'], 'The opponent scores it.');

        self::assertSame(1, $result['symmetricCards']);
        self::assertSame('symmetric', $result['byCard'][self::SHARED_GLORY]['scope']);
        self::assertSame(0, $result['byCard'][self::SHARED_GLORY]['points'], 'Everyone scoring is not scoring.');

        // Winning outright ends the game on a board condition rather than on Victory Score,
        // so it is counted apart and never added into a point total.
        self::assertSame(1, $result['winConditionCards']);
        self::assertSame(0, $result['byCard'][self::GRAND_HALL]['points']);
    }

    /**
     * KPI 26 — `byTurn` is about the **drawn** population only, and asks the same pair as
     * KPI 23: is one of these copies in hand, and can this turn pay for it.
     *
     * Turn 1 sees 5 cards of 40 and channels 2 runes. The 5 scoring copies may be in hand —
     * `1 − C(35,5)/C(40,5)` — but `Mastermind` costs 4, so only the 3 `Conquering Hero`
     * copies are payable: `1 − C(37,5)/C(40,5)`. Turn 2 channels 4 and the two readings meet.
     */
    public function test_it_separates_holding_a_scoring_card_from_paying_for_it(): void
    {
        $byTurn = $this->analyser->analyse($this->deckWithPointSources())->pointScoring['byTurn'];

        self::assertSame(3, $byTurn[1]['affordableCopies'], 'Mastermind costs 4 for 2 runes.');
        self::assertEqualsWithDelta(1 - 324632 / 658008, $byTurn[1]['inHand'], 1e-6);
        self::assertEqualsWithDelta(1 - 435897 / 658008, $byTurn[1]['payable'], 1e-6);

        self::assertSame(5, $byTurn[2]['affordableCopies']);
        self::assertSame($byTurn[2]['inHand'], $byTurn[2]['payable']);
    }

    /**
     * KPI 27 — a repeatable source is a **rate** and a spell is a **total**, and the two are
     * never summed.
     *
     * `Seal of Focus` exhausts for a rune every turn it stands — a permanent readies at every
     * Awaken Phase — while a spell adds once and is gone. One number for both would name a
     * quantity the game does not have, so the payload carries two.
     */
    public function test_it_separates_a_repeatable_resource_from_a_one_shot_one(): void
    {
        $result = $this->analyser->analyse($this->deckWithResourceSources())->runePotential;

        self::assertSame(5, $result['perTurnCeiling'], '3 Calm Seals + 2 rainbow springs.');
        self::assertSame(4, $result['oneShotTotal'], '2 spells adding 2 each, counted apart.');
        self::assertSame(['any' => 2, 'calm' => 3], $result['byDomain'], 'A rainbow is `any`, not six.');
    }

    /**
     * KPI 27 — the two sources that must stay out of the ceiling, for opposite reasons.
     *
     * The Legend's rune is **earmarked**: `useRestriction` limits it to paying for gear, so
     * counting it as free resource would overstate every curve it touches — the `banish`
     * lesson of KPI 23 on the resource axis. `Hold Fountain` is **conditional**: the board has
     * to cooperate before it adds anything.
     */
    public function test_a_restricted_or_conditional_resource_is_not_in_the_ceiling(): void
    {
        $result = $this->analyser->analyse($this->deckWithResourceSources())->runePotential;

        self::assertSame(1, $result['restrictedPerTurn'], 'The Legend pays for gear only.');
        self::assertSame(1, $result['conditionalCards'], 'Hold Fountain waits for a hold.');
        self::assertSame(
            0,
            $result['guaranteedPerTurn'],
            'The only guaranteed source is restricted, so it is in neither the ceiling nor here.',
        );

        // It is still *reported*, with what makes it unusable as a free rune.
        self::assertSame('legend', $result['byCard'][self::FORGE_LEGEND]['section']);
        self::assertTrue($result['byCard'][self::FORGE_LEGEND]['restricted']);
    }

    /**
     * `extraRunesByTurn` is a **rate**, not a running total, and that is where it differs from
     * `extraDrawsByTurn`. Rule 167 empties the Rune Pool at the start of each Main Phase and
     * 167.1 loses whatever was unspent, so "2 on turn 3" says nothing about turn 4.
     *
     * It is also **not capped by the rune deck**: 315.3.b.1 caps *channelling* at what the
     * Rune Deck still holds, while an added resource never passes through it (166.1). Turn 6
     * channels the last of the 12 runes and can still spend more.
     */
    public function test_added_resources_are_a_per_turn_rate_on_top_of_the_channel_cap(): void
    {
        $result = $this->analyser
            ->analyse($this->deck, ['extraRunesByTurn' => [3 => 2, 6 => 3]])
            ->runeEconomy;

        self::assertSame(4, $result['byTurn'][2]['runesInPlay'], 'Untouched: nothing declared for turn 2.');
        self::assertSame(8, $result['byTurn'][3]['runesInPlay'], '6 channelled + 2 added.');
        self::assertSame(8, $result['byTurn'][4]['runesInPlay'], 'The pool emptied: no carry over.');
        self::assertSame(15, $result['byTurn'][6]['runesInPlay'], '12 is the channel cap, not the ceiling.');
    }

    /**
     * KPI 25 — the fixture holds no banned card, and that is the reading the corpus gives
     * too. A legality check that flagged something everywhere would only be measuring itself.
     *
     * The six sections are always keyed, so "no banned card in the sideboard" is a stated
     * zero rather than an absent key.
     */
    public function test_a_deck_without_a_banned_card_is_reported_legal(): void
    {
        $result = $this->analyser->analyse($this->deck)->legality;

        self::assertTrue($result['legal']);
        self::assertSame(0, $result['bannedCopies']);
        self::assertSame([], $result['bannedCards']);
        self::assertNull($result['format'], 'A boolean cannot name the format it bans in.');
        self::assertSame(
            ['legend', 'champion', 'main', 'rune', 'battlefield', 'sideboard'],
            array_keys($result['bySection']),
        );
    }

    /**
     * KPI 25 — every section is checked, the sideboard included: a banned card in reserve is
     * just as illegal in a sanctioned game, and the substitution machinery would happily move
     * it into the main deck.
     *
     * It is **reported, never enforced** — the analysis runs and answers normally, exactly
     * like `offIdentityCopies` in KPI 22. Refusing to analyse would answer a different
     * question from the one asked.
     */
    public function test_it_reports_banned_copies_per_section_without_refusing_the_deck(): void
    {
        $deck = $this->buildDeck();
        foreach ($deck->getDeckCards() as $deckCard) {
            $originId = $deckCard->getCard()?->getOriginId();
            if (in_array($originId, [self::FIRESTORM, self::TURN_TO_DUST], true)) {
                $deckCard->getCard()->setBanned(true);
            }
        }

        $analyse = $this->analyser->analyse($deck);
        $result = $analyse->legality;

        self::assertFalse($result['legal']);
        // Firestorm sits in the main deck (3) and in the sideboard (2); Turn to Dust is 3
        // sideboard copies.
        self::assertSame(8, $result['bannedCopies']);
        self::assertSame(3, $result['bySection']['main']);
        self::assertSame(5, $result['bySection']['sideboard']);
        self::assertSame(0, $result['bySection']['rune']);

        self::assertSame(
            ['main', 'sideboard'],
            $result['bannedCards'][self::FIRESTORM]['sections'],
            'The same card is reported under every section holding it.',
        );

        // The rest of the analysis is unaffected — nothing is refused, nothing is dropped.
        self::assertSame(3, $analyse->openingHandProbabilities[self::FIRESTORM]['copies']);
    }

    /**
     * The composition snapshot names every card of every section, including the two the KPI
     * never sample as a pile — the sideboard and the battlefields — and the two that are a
     * single card, the Legend and the Chosen Champion.
     *
     * The six sections are always present, empty ones included: a reader comparing two
     * versions has to be able to tell "no battlefield in this deck" from "this version
     * predates the battlefield section".
     */
    public function test_it_snapshots_the_composition_it_computed_on(): void
    {
        $cards = $this->analyser->analyse($this->deck)->cards;

        self::assertSame(
            ['legend', 'champion', 'main', 'rune', 'battlefield', 'sideboard'],
            array_keys($cards),
        );

        self::assertSame([self::LEGEND => 1], $cards['legend']);
        self::assertSame([self::ANNIE => 1], $cards['champion'], 'One copy, whatever the main deck holds.');
        self::assertSame(3, $cards['main'][self::FIRESTORM]);
        self::assertSame(28, $cards['main'][self::FILLER]);
        self::assertSame(40, array_sum($cards['main']));

        // The rune deck is 6/6 by colour; the snapshot has to name the cards, which
        // `runeSplit` alone cannot do.
        self::assertSame(['ogn-100-298' => 6, 'ogn-101-298' => 6], $cards['rune']);
        self::assertSame([self::CLIMB => 2, self::PAPERTREE => 1], $cards['battlefield']);

        // Sorted by origin id, not by deck-list order: the snapshot is compared between
        // versions, and two runs of the same deck must produce byte-identical JSON.
        self::assertSame([self::FIRESTORM => 2, self::TURN_TO_DUST => 3], $cards['sideboard']);
    }

    /**
     * The snapshot is the **post-substitution** deck, and it is the only place that deck is
     * ever written down: `Deck`/`DeckCard` hold the game 1 list, and a stored analysis of a
     * game 2 configuration would otherwise be a set of numbers with no way to tell which deck
     * they described.
     */
    public function test_the_snapshot_reflects_the_substitution_rather_than_the_stored_deck(): void
    {
        $cards = $this->analyser->analyse($this->deck, [
            'sideboard' => ['out' => [self::FILLER => 3], 'in' => [self::TURN_TO_DUST => 3]],
        ])->cards;

        self::assertSame(25, $cards['main'][self::FILLER], '28 − 3.');
        self::assertSame(3, $cards['main'][self::TURN_TO_DUST], 'Came in from the sideboard.');
        self::assertSame(40, array_sum($cards['main']), 'The deck size is unchanged.');

        self::assertArrayNotHasKey(self::TURN_TO_DUST, $cards['sideboard'], 'All 3 copies left.');
        self::assertSame(3, $cards['sideboard'][self::FILLER], 'The copies taken out went back.');
    }

    /**
     * The algorithm version is a property of the analyser, not of one run: it is what tells a
     * reader whether two stored analyses are comparable, so it must not move with the
     * parameters.
     */
    public function test_it_reports_a_stable_algorithm_version(): void
    {
        self::assertSame(RiftboundDeckAnalyse::ALGORITHM_VERSION, $this->analyser->algorithmVersion());
        self::assertMatchesRegularExpression('/^\d+\.\d+$/', $this->analyser->algorithmVersion());
    }

    /**
     * The sideboard is a reserve, not a pile: with no substitution declared, the analysis
     * is the game 1 configuration it has always been, and the 5 sideboard copies of the
     * fixture are invisible to every KPI.
     */
    public function test_the_sideboard_is_invisible_without_a_substitution(): void
    {
        $result = $this->analyser->analyse($this->deck);

        self::assertSame(40, $result->parameters['mainDeckSize']);
        self::assertArrayNotHasKey(self::TURN_TO_DUST, $result->openingHandProbabilities);
        self::assertSame(3, $result->openingHandProbabilities[self::FIRESTORM]['copies']);
    }

    /**
     * A substitution is applied to the composition, before any KPI reads it — so the swap
     * shows up in every payload at once, not in one of them. Three fillers out, three
     * copies of a sideboard-only card in: the deck stays at 40 and the newcomer answers
     * the same 1 − C(37,4)/C(40,4) any 3-copy card does.
     */
    public function test_a_substitution_swaps_the_main_deck_before_any_kpi_runs(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'sideboard' => [
                'out' => [self::FILLER => 3],
                'in' => [self::TURN_TO_DUST => 3],
            ],
        ]);

        self::assertSame(40, $result->parameters['mainDeckSize']);
        self::assertSame(3, $result->openingHandProbabilities[self::TURN_TO_DUST]['copies']);
        self::assertSame(25, $result->openingHandProbabilities[self::FILLER]['copies']);
        self::assertEqualsWithDelta(
            1 - 66045 / 91390,
            $result->openingHandProbabilities[self::TURN_TO_DUST]['probability'],
            1e-6,
        );
    }

    /**
     * Nothing forces a swap to be even: rule 103.3 only asks for at least 40 cards, and no
     * rule of this document names the sideboard at all. An uneven substitution is therefore
     * applied as declared, and the deck size that follows is the one every KPI uses.
     */
    public function test_an_uneven_substitution_changes_the_deck_size(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'sideboard' => [
                'out' => [self::FILLER => 3],
                'in' => [self::TURN_TO_DUST => 1],
            ],
        ]);

        self::assertSame(38, $result->parameters['mainDeckSize']);
    }

    /**
     * Cards leave before cards enter, so the same card can be swapped against itself
     * without the two counts interfering: 3 copies out (main deck emptied of it, the
     * sideboard now holding 5), then 2 back in.
     */
    public function test_copies_leave_before_copies_enter(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'sideboard' => [
                'out' => [self::FIRESTORM => 3],
                'in' => [self::FIRESTORM => 2],
            ],
        ]);

        self::assertSame(39, $result->parameters['mainDeckSize']);
        self::assertSame(2, $result->openingHandProbabilities[self::FIRESTORM]['copies']);
    }

    /**
     * A card swapped out entirely disappears from the deck rather than lingering at 0
     * copies — and the consequence reaches the KPI that reason on sets: cutting the only
     * gear leaves the default champion × gear combo with nothing to pair.
     */
    public function test_a_card_swapped_out_entirely_leaves_every_payload(): void
    {
        $result = $this->analyser->analyse($this->deck, [
            'sideboard' => ['out' => [self::BLADE => 3], 'in' => [self::TURN_TO_DUST => 3]],
        ]);

        self::assertArrayNotHasKey(self::BLADE, $result->openingHandProbabilities);
        self::assertSame([], $this->combosFrom($result, RiftboundComboKpi::SOURCE_DEFAULT));
    }

    /** More copies than the sideboard holds describes a deck the player could not build. */
    public function test_a_substitution_the_sideboard_cannot_supply_is_rejected(): void
    {
        $this->expectException(InvalidSideboardSubstitutionException::class);

        $this->analyser->analyse($this->deck, [
            'sideboard' => ['out' => [self::FILLER => 4], 'in' => [self::TURN_TO_DUST => 4]],
        ]);
    }

    /** Same on the other side: the main deck holds a single Tibbers, so 2 cannot leave. */
    public function test_a_substitution_the_main_deck_cannot_supply_is_rejected(): void
    {
        $this->expectException(InvalidSideboardSubstitutionException::class);

        $this->analyser->analyse($this->deck, ['sideboard' => ['out' => [self::TIBBERS => 2]]]);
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
     * KPI 8 — turn 1 channels 2 runes, which pays for every card needing 2 runes or fewer.
     * A card needs `max(energy, power)` runes, not their sum (`getConvertedCost()`), so that
     * covers 37 copies: 34 colourless ones (Sai Scout, the blade, the filler) plus the
     * 3 Firestorm, which ask for 2 Energy **and** 1 Fury Power — both paid by the same two
     * runes, one of which is recycled.
     *
     * Firestorm is the one that depends on the split, so the expectation is
     * `34 + 3 × P(≥1 Fury among 2 runes) = 34 + 3 × (1 − C(6,2)/C(12,2)) = 34 + 3 × 51/66`.
     *
     * The hand is only stuck under the splits that leave Firestorm unpayable: with no Fury
     * rune, 6 copies are out of reach and holding none of the other 34 among 5 cards seen is
     * `C(6,5)/C(40,5)`. With a Fury rune only Annie and Tibbers are out, and 5 cards cannot
     * all come from 3 copies.
     */
    public function test_it_calculates_the_screw_risk(): void
    {
        $result = $this->analyser->analyse($this->deck)->screwRisk;

        self::assertSame(2, $result[1]['resources']);
        self::assertSame(5, $result[1]['cardsSeen']);
        self::assertEqualsWithDelta(34 + 3 * (51 / 66), $result[1]['playableCopies'], 1e-6);
        // 2.07e-6 before the payload's 6-decimal rounding, so the delta cannot be tighter
        // than that rounding — the formula is the assertion, the stored number is its echo.
        self::assertEqualsWithDelta((15 / 66) * 6 / 658008, $result[1]['probability'], 1e-6);
    }

    /**
     * KPI 8 — the Chosen Champion is a play the hand does not have to provide (rules
     * 108.3.d, 420.1.a). Annie costs 3 Energy and 1 Fury Power, so she needs
     * `max(3, 1) = 3` runes: out of reach on turn 1 (2 runes), affordable from turn 2
     * (4 runes) — but only when at least one of those 4 is a Fury one, since that is the
     * rune recycled for her Power: 1 − C(6,4)/C(12,4) = 1 − 15/495 = 32/33.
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
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion'], 3, ['Annie']);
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
     * KPI 8 — the player on the draw channels one extra rune on turn 1 (rule 487.7), and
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
        // The third rune also brings Annie (3 runes) into reach, so 5 copies now hang on
        // holding a Fury rune rather than 3.
        self::assertEqualsWithDelta(34 + 5 * (10 / 11), $result[1]['playableCopies'], 1e-6);
    }

    /**
     * KPI 10 — the join. Firestorm costs 2 Energy + 1 Fury Power, so it needs 3 runes in
     * total (rule 164.2: one rune pays one Energy *or* one Power) of which at least 1 Fury.
     *
     * Turn 1 channels 2 runes: below the total cost, so a flat 0 — affordability is not a
     * probability, the rules fix how many runes are on the board.
     *
     * Firestorm costs 2 Energy and 1 Fury Power, i.e. `max(2, 1) = 2` runes: the very two
     * runes of turn 1 pay it, one of them recycled for the Power. Turn 1 sees 5 cards:
     *   inHand = 1 − C(37,5)/C(40,5)
     *   colour = 1 − C(6,2)/C(12,2) = 51/66
     * and the two multiply because the main deck and the rune deck are separate piles.
     *
     * Turn 2 keeps the same card affordable with 4 runes, where the colour becomes
     * 1 − C(6,4)/C(12,4) = 32/33 — affordability stops moving, the colour keeps improving.
     */
    public function test_it_calculates_the_playability(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        $firestorm = $result[self::FIRESTORM];
        self::assertSame(2, $firestorm['energy']);
        self::assertSame(1, $firestorm['power']);
        self::assertSame(['fury'], $firestorm['domains']);
        self::assertSame(6, $firestorm['runesInDomain']);

        $inHand = 1 - 435897 / 658008;
        self::assertTrue($firestorm['byTurn'][1]['affordable']);
        self::assertEqualsWithDelta($inHand, $firestorm['byTurn'][1]['inHand'], 1e-6);
        self::assertEqualsWithDelta(51 / 66, $firestorm['byTurn'][1]['colour'], 1e-6);
        self::assertEqualsWithDelta($inHand * (51 / 66), $firestorm['byTurn'][1]['probability'], 1e-6);

        self::assertTrue($firestorm['byTurn'][2]['affordable']);
        self::assertEqualsWithDelta(32 / 33, $firestorm['byTurn'][2]['colour'], 1e-6);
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
     * KPI 10 — affordability and colour are two different walls, and a card can clear the
     * first while still leaning on the second. Tibbers costs 5 Energy and 2 Fury Power, so it
     * needs `max(5, 2) = 5` runes — turn 3, not turn 4: the two runes recycled for its Power
     * are among the five exhausted for its Energy.
     *
     * At turn 3 the colour still bites: 2 of the 6 runes channelled must be Fury, which the
     * tail of the law gives as 1 − P(0 Fury) − P(1 Fury) = 1 − 1/924 − 36/924 = 887/924. By
     * turn 4, 8 runes of 12 cannot avoid holding 2 Fury among only 6 chaos, so it is certain.
     */
    public function test_a_card_can_be_affordable_and_still_miss_its_colour(): void
    {
        $result = $this->analyser->analyse($this->deck)->playability;

        $tibbers = $result[self::TIBBERS];
        self::assertSame(2, $tibbers['power']);
        self::assertFalse($tibbers['byTurn'][2]['affordable'], '4 runes on turn 2, it needs 5.');
        self::assertTrue($tibbers['byTurn'][3]['affordable']);
        self::assertEqualsWithDelta(887 / 924, $tibbers['byTurn'][3]['colour'], 1e-6);

        // 8 runes of 12 drawn, 6 fury: missing both would need 7+ of the 6 chaos runes,
        // so the colour is certain from that turn on — the honest answer, not a rounding.
        self::assertSame(1.0, $tibbers['byTurn'][4]['colour']);
        self::assertSame(
            $tibbers['byTurn'][4]['inHand'],
            $tibbers['byTurn'][4]['probability'],
        );
    }

    /**
     * KPI 10 — Burn (rule 441) puts cards in the trash without showing them, and for a Flow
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
     * At 2 runes, 37 of the 40 copies are payable — 34 colourless ones plus the 3 Firestorm,
     * whose 2 Energy and 1 Fury Power are both covered by two runes. Only a split with no
     * Fury rune at all (probability C(6,2)/C(12,2) = 15/66) drops Firestorm and leaves a hand
     * of 4 able to whiff:
     *   keepable = 1 − (15/66) × C(6,4)/C(40,4) = 1 − (15/66) × 15/91390 = 0.999963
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
        self::assertEqualsWithDelta(1 - (15 / 66) * (15 / 91390), $result['keepable'], 1e-6);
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
     * (rules 108.3.d, 420.1.a). A deck whose whole main deck is out of reach on turn 1 has an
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
     * **Le garde de l'étape 5 : rien ne gèle au-delà de l'horizon sans être déclaré.**
     *
     * Au-delà de `deckExhaustion.validThroughTurn`, une partie de l'analyse cesse de bouger — le
     * Rune Deck est vidé, donc tout ce qui répond « ce que je peux payer » reste constant. Ce
     * n'est pas faux, c'est **muet**, et un lecteur d'une fenêtre élargie lirait volontiers une
     * suite de nombres stables comme « ce deck est très consistant en fin de partie ».
     *
     * Le garde balaie donc **tout champ indexé par tour** et exige, pour chacun qui gèle entre
     * l'horizon et le dernier tour analysé, l'une des deux raisons :
     *
     *  - **il est fonction du nombre de runes** — et la liste est déclarée ci-dessous plutôt que
     *    devinée sur le nom : `affordableCopies` ou `bestRatio` ne disent pas « rune » et le sont
     *    pourtant, alors que `expectedMightInHand`, qui dépend des cartes vues, continue de bouger ;
     *  - **il est saturé** à 0 ou 1 — une probabilité qui a atteint sa borne ne peut plus bouger,
     *    et ça n'a rien à voir avec la fenêtre.
     *
     * Tout le reste est un champ qui gèle sans raison connue : le test échoue avec son chemin.
     */
    public function test_nothing_freezes_past_the_horizon_without_a_declared_reason(): void
    {
        $result = $this->analyser->analyse($this->deck, ['turns' => range(1, 12)]);
        $horizon = $result->deckExhaustion['validThroughTurn'];
        $wide = $this->flattenNumbers($this->publicArrays($result));

        self::assertSame(6, $horizon, 'la fenêtre élargie ne repousse pas l\'horizon');

        $undeclared = [];
        $frozen = 0;
        foreach ($wide as $path => $value) {
            $atHorizon = $wide[str_replace('.12.', '.' . $horizon . '.', $path)] ?? null;
            if (!str_contains($path, '.12.') || $atHorizon === null || abs($atHorizon - $value) > 1e-9) {
                continue;
            }

            ++$frozen;
            $leaf = (string) array_slice(explode('.', $path), -1)[0];
            $saturated = abs($value) < 1e-9 || abs($value - 1.0) < 1e-9;
            if (!\in_array($leaf, self::RUNE_BOUND_LEAVES, true) && !$saturated) {
                $undeclared[str_replace('.12.', '.{T}.', $path)] = $value;
            }
        }

        self::assertGreaterThan(0, $frozen, 'aucun champ gelé : le balayage ne prouverait rien');
        self::assertSame([], $undeclared, 'un champ gèle au-delà de l\'horizon sans raison déclarée');
    }

    /**
     * **Et la liste déclarée n'est pas trop large** : chaque feuille qu'elle nomme doit
     * réellement geler. Une entrée qui ne gèle plus est une exemption qui protège quelque chose
     * qui n'a plus besoin d'elle — et qui masquerait le jour où un vrai gel apparaît au même nom.
     */
    public function test_every_declared_rune_bound_leaf_actually_freezes(): void
    {
        $result = $this->analyser->analyse($this->deck, ['turns' => range(1, 12)]);
        $horizon = $result->deckExhaustion['validThroughTurn'];
        $wide = $this->flattenNumbers($this->publicArrays($result));

        $frozenLeaves = [];
        foreach ($wide as $path => $value) {
            $atHorizon = $wide[str_replace('.12.', '.' . $horizon . '.', $path)] ?? null;
            if (str_contains($path, '.12.') && $atHorizon !== null && abs($atHorizon - $value) <= 1e-9) {
                $frozenLeaves[(string) array_slice(explode('.', $path), -1)[0]] = true;
            }
        }

        self::assertSame([], array_diff(self::RUNE_BOUND_LEAVES, array_keys($frozenLeaves)));
    }

    /**
     * @param object $result
     *
     * @return array<string, array<mixed>>
     */
    private function publicArrays(object $result): array
    {
        $payload = [];
        foreach ((new \ReflectionObject($result))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($result);
            if (\is_array($value)) {
                $payload[$property->getName()] = $value;
            }
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, float>
     */
    private function flattenNumbers(array $payload, string $prefix = ''): array
    {
        $out = [];
        foreach ($payload as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (\is_array($value)) {
                $out += $this->flattenNumbers($value, $path);
            } elseif (\is_int($value) || \is_float($value)) {
                $out[$path] = (float) $value;
            }
        }

        return $out;
    }

    /**
     * **KPI 12 — le second horizon : le Rune Deck, et il tombe bien avant le main deck.**
     *
     * 12 runes, 2 channelées par tour : la pile est vidée au tour **6**, quand le main deck de 40
     * cartes en demanderait 36. Les deux horizons ne sont pas de même nature — passé celui du main
     * deck les réponses sont **fausses** (432.2 : la pile n'existe plus), passé celui des runes
     * elles sont **vraies mais figées**, `runesChannelled` ne bougeant plus. `validThroughTurn`
     * prend le minimum des deux : il répond à la question la plus prudente, *jusqu'où l'analyse
     * dit-elle encore quelque chose*.
     *
     * **L'horizon borne au tour même, pas au tour d'avant** : au tour 6 le channelling finit, et
     * les réponses de ressources y sont encore exactes. C'est à partir du tour 7 qu'elles gèlent.
     */
    public function test_the_rune_deck_horizon_bounds_the_analysis_before_the_main_deck_does(): void
    {
        $result = $this->analyser->analyse($this->deck, ['turns' => range(1, 12)])->deckExhaustion;

        self::assertSame(6, $result['runeHorizonTurn'], 'douze runes, deux par tour');
        self::assertNull($result['exhaustionTurn'], 'le main deck, lui, tient bien au-delà');
        self::assertSame(6, $result['validThroughTurn'], 'le minimum des deux horizons');
    }

    /**
     * **Élargir la fenêtre ne repousse plus l'horizon en silence**, et c'est tout l'objet de
     * l'étape 5. Avant, `validThroughTurn` valait le dernier tour analysé dès que le main deck
     * tenait — donc 12 sur une fenêtre de 12, alors que les réponses de ressources gèlent au 7.
     */
    public function test_widening_the_window_does_not_widen_what_the_analysis_answers_for(): void
    {
        $six = $this->analyser->analyse($this->deck)->deckExhaustion;
        $twelve = $this->analyser->analyse($this->deck, ['turns' => range(1, 12)])->deckExhaustion;

        self::assertSame($six['validThroughTurn'], $twelve['validThroughTurn']);
        self::assertArrayHasKey(12, $twelve['byTurn'], 'la fenêtre est bien élargie');
        self::assertArrayNotHasKey(12, $six['byTurn']);
    }

    /**
     * **Une ressource ajoutée ne repousse pas l'horizon des runes.** Une carte qui dit « [Add] a
     * Power » ne touche pas au Rune Deck (166.1, 168) : elle met une ressource dans le Rune Pool.
     * Lire l'horizon sur `runesChannelled()` — qui additionne les deux — le repousserait à tort,
     * d'où `channelledFromDeck()`.
     */
    public function test_added_resources_do_not_push_the_rune_horizon_back(): void
    {
        // Au tour 4 le channelling seul a sorti 8 runes des 12 ; avec les 5 ajoutées, le Rune
        // Pool en compte 13. Lire l'horizon sur le total le placerait donc au tour **4**, alors
        // que la pile de 12 n'est vidée qu'au tour 6.
        $result = $this->analyser->analyse($this->deck, [
            'turns' => range(1, 12),
            'extraRunesByTurn' => [4 => 5],
        ])->deckExhaustion;

        self::assertSame(6, $result['runeHorizonTurn']);
        self::assertSame(6, $result['validThroughTurn']);
    }

    /**
     * KPI 12 — a deck that digs its whole pile out. Turn 4 sees 4 + 4 + 32 = 40 cards of 40,
     * so the pile is gone from there: `exhaustionTurn` is 4 and the analysis is only valid
     * **through turn 3**.
     *
     * The second half of the test is the reason this KPI exists. Nothing breaks at turn 4 —
     * `Hypergeometric::clampDrawn()` caps the draw at the population, so Firestorm's draw
     * probability reads a perfect 1.0 and the row looks like an extraordinarily consistent
     * deck. It is not: rule 432.2 has recycled the trash into the Main Deck by then and the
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
     * KPI 14 — la courbe promise depuis le début par `.agent/ai.md`.
     *
     * Le coût converti est le nombre de runes exigées, `max(énergie, power)` — pas leur
     * somme : recycler pour le power n'est pas épuiser, les mêmes runes paient les deux
     * (164.2, détaillé sur `getConvertedCost()`). Le deck fixture se range donc ainsi :
     *
     *   coût 1 : 3 Sai Scout + 28 filler        = 31
     *   coût 2 : 3 lames + 3 Firestorm (E2 P1)  =  6
     *   coût 3 : 2 Annie (E3 P1)                =  2
     *   coût 5 : 1 Tibbers (E5 P2)              =  1
     *
     * moyenne = (31×1 + 6×2 + 2×3 + 1×5) / 40 = 54/40 = 1.35
     */
    public function test_it_draws_the_cost_curve(): void
    {
        $result = $this->analyser->analyse($this->deck)->costCurve;

        self::assertSame([1 => 31, 2 => 6, 3 => 2, 5 => 1], $result['byCost']);
        self::assertSame(54 / 40, $result['mean']);
        self::assertSame(40, array_sum($result['byCost']), 'La courbe couvre tout le main deck.');
    }

    /**
     * KPI 14 — la lecture hypergéométrique, celle qu'aucune autre charge utile ne porte. Le
     * KPI 8 dit *si* la main est bloquée ; celui-ci dit **quelle main** on tient.
     *
     * Espérance pour un seuil de `k` copies dans `N` cartes avec `d` vues : `k × d / N`.
     * Au T1, 5 cartes vues sur 40 : les 31 cartes à coût 1 donnent 31 × 5/40 = 3.875.
     *
     * L'invariant qui compte est la somme : les espérances par coût doivent totaliser
     * exactement les cartes vues, sur chaque tour. Si elles dérivent, c'est que la
     * distribution ne décrit plus la même main.
     */
    public function test_the_expected_hand_composition_sums_to_the_cards_seen(): void
    {
        $result = $this->analyser->analyse($this->deck)->costCurve;

        self::assertEqualsWithDelta(31 * 5 / 40, $result['expectedInHandByTurn'][1][1], 1e-6);

        foreach ([1 => 5, 2 => 6, 3 => 7, 4 => 8, 5 => 9, 6 => 10] as $turn => $seen) {
            self::assertEqualsWithDelta(
                $seen,
                array_sum($result['expectedInHandByTurn'][$turn]),
                1e-6,
                "Tour {$turn} : la somme des espérances doit valoir les cartes vues.",
            );
        }
    }

    /**
     * KPI 14 — les seuils sont les coûts imprimés, jamais un regroupement
     * pas-cher/moyen/cher : `getConvertedCost()` est un entier, et le bander serait un
     * jugement que les règles ne portent pas. Un coût absent du deck est absent de la courbe,
     * pas présent à zéro.
     */
    public function test_the_curve_holds_printed_costs_and_no_invented_banding(): void
    {
        $result = $this->analyser->analyse($this->deck)->costCurve;

        self::assertArrayNotHasKey(0, $result['byCost'], 'Aucune carte à coût 0 dans ce deck.');
        self::assertArrayNotHasKey(4, $result['byCost']);
        self::assertArrayNotHasKey(6, $result['byCost']);
        self::assertSame([1, 2, 3, 5], array_keys($result['byCost']), 'Trié, et creux là où le deck est creux.');
    }

    /**
     * KPI 15 — demande contre offre. Le deck fixture :
     *
     *   fury  : Firestorm 3×1 + Annie 2×1 + Tibbers 1×2 = 7 de power exigé
     *   chaos : la lame et le filler n'ont aucun power    = 0
     *   body  : Sai Scout n'a aucun power                 = 0
     *
     * `fury` prend donc 100 % de la demande alors que le rune deck est à 6/6, soit 50 %
     * d'offre : un écart de −0,5. Et `chaos` fournit 50 % pour une demande nulle : +0,5.
     */
    public function test_it_balances_the_colour_demand_against_the_rune_supply(): void
    {
        $result = $this->analyser->analyse($this->deck)->domainBalance;

        $fury = $result['byDomain']['fury'];
        self::assertSame(7, $fury['powerDemanded'], '3×1 + 2×1 + 1×2.');
        self::assertSame(1.0, $fury['demandShare'], 'Seul domaine à exiger du power.');
        self::assertSame(0.5, $fury['supplyShare'], '6 runes fury sur 12.');
        self::assertSame(-0.5, $fury['gap'], 'Sous-servi : la demande dépasse l\'offre.');

        self::assertSame(0.5, $result['byDomain']['chaos']['gap'], 'Sur-servi symétriquement.');
    }

    /**
     * KPI 15 — **la raison d'être des deux lectures** : elles ne classent pas pareil.
     *
     * `Sai Scout` imprime `body` mais n'exige aucun power : le rune deck n'a jamais à le
     * soutenir. Il compte donc dans `printedCopies` — c'est bien une couleur du deck pour un
     * joueur — et pour rien dans `powerDemanded`. Ne garder qu'une des deux lectures
     * répondrait faux à l'autre question.
     */
    public function test_a_card_without_power_prints_a_colour_but_demands_none(): void
    {
        $result = $this->analyser->analyse($this->deck)->domainBalance;

        $body = $result['byDomain']['body'];
        self::assertSame(3, $body['printedCopies'], 'Les 3 Sai Scout impriment bien body…');
        self::assertSame(0, $body['powerDemanded'], '…sans rien exiger.');
        self::assertSame(0, $body['runes'], 'Et le deck ne joue aucune rune body.');
    }

    /**
     * KPI 15 — **ne pas exiger de Power n'est pas être incolore**, et confondre les deux
     * rendait ce compteur faux sur tout le corpus : 33 des 39 cartes du deck Lee Sin
     * sortaient « colorless » parce qu'elles ne coûtent que de l'Energy, `Honeyfruit` (calm)
     * et `World Atlas` (mind) parmi elles — et la barre de couleurs de la vue le montrait.
     *
     * Le fixture le fige : 34 de ses 40 copies sont à Power 0 et **toutes** portent un
     * domaine, donc `colourlessCopies` vaut 0. La lecture « ne demande aucun Power » existe
     * déjà, correctement nommée, dans `zeroPowerCopies` du KPI 17.
     */
    public function test_demanding_no_power_is_not_being_colourless(): void
    {
        $analyse = $this->analyser->analyse($this->deck);

        self::assertSame(0, $analyse->domainBalance['colourlessCopies'], 'Tout le fixture a un domaine.');
        self::assertSame(34, $analyse->powerBalance['zeroPowerCopies'], 'Sai Scout 3 + lame 3 + filler 28.');

        // Et ces cartes-là impriment bien leur couleur, sans rien exiger du rune deck.
        self::assertSame(3, $analyse->domainBalance['byDomain']['body']['printedCopies']);
        self::assertSame(0, $analyse->domainBalance['byDomain']['body']['powerDemanded']);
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

    /**
     * Le croisement de l'étape 3 : la borne dit **combien de fois**, le KPI 6 dit **quand les
     * pièces sont réunies**, et les deux ne se rencontrent jamais dans un même nombre.
     *
     * `usage-bound.md#ce-qui-reste` nomme le piège : replier la probabilité dans la borne
     * rendrait celle-ci probabiliste par accident. Ce test est ce qui garde les deux axes
     * séparés — il vérifie que `maxUses` reste un compte entier et que la probabilité vit
     * dans l'autre payload, en nommant sa cible.
     *
     * Ici l'enabler est Annie, qui est le Chosen Champion : son groupe est `guaranteed`, donc
     * l'assemblage se réduit à « tenir un Firestorm », soit `1 − C(37,5)/C(40,5)`. C'est la
     * lecture juste — la copie de Champion Zone n'est jamais tirée (108.3.d, 420.1.a).
     */
    public function test_the_usage_bound_and_its_assembly_probability_stay_two_numbers(): void
    {
        $result = $this->analyser->analyse($this->deck);

        $recursion = $this->combosFrom($result, RiftboundComboKpi::SOURCE_RECURSION);
        $firestorm = array_values(array_filter(
            $recursion,
            static fn (array $combo): bool => $combo['target'] === self::FIRESTORM,
        ));

        self::assertCount(1, $firestorm, 'Une combo par carte que la borne fait monter.');
        self::assertSame('recursion:' . self::FIRESTORM, $firestorm[0]['name']);

        // Groupe 0 = la cible, et elle vient en premier pour que `disjointGroups()` la lui
        // laisse si jamais elle enclenchait aussi son propre retour.
        self::assertSame([self::FIRESTORM], $firestorm[0]['groups'][0]['cards']);
        self::assertSame(3, $firestorm[0]['groups'][0]['copies']);
        self::assertFalse($firestorm[0]['groups'][0]['guaranteed']);

        self::assertSame([self::ANNIE], $firestorm[0]['groups'][1]['cards']);
        self::assertTrue($firestorm[0]['groups'][1]['guaranteed'], 'Annie est en Champion Zone.');

        self::assertEqualsWithDelta(1 - 435897 / 658008, $firestorm[0]['byTurn'][1], 1e-6);

        // Les deux natures, côte à côte et jamais fondues : la borne reste un entier.
        self::assertSame(6, $result->maxUses[self::FIRESTORM]['maxUses']);
        self::assertIsInt($result->maxUses[self::FIRESTORM]['maxUses']);
        self::assertArrayNotHasKey('probability', $result->maxUses[self::FIRESTORM]);
        self::assertArrayNotHasKey('byTurn', $result->maxUses[self::FIRESTORM]);
    }

    /**
     * Une carte dont la borne monte **sans carte tierce** — Flow, un retour `self`, ou une
     * permission générale — n'a pas de combo : il n'y a pas de seconde pièce à réunir.
     * Sur le corpus, 14 cartes sont dans ce cas.
     */
    public function test_a_bound_lifted_without_an_enabler_produces_no_combo(): void
    {
        $result = $this->analyser->analyse($this->deck);

        $targets = array_column($this->combosFrom($result, RiftboundComboKpi::SOURCE_RECURSION), 'target');

        self::assertSame([], $result->maxUses[self::TIBBERS]['enablers']);
        self::assertNotContains(self::TIBBERS, $targets);
    }

    /**
     * KPI 6 — les groupes cessent d'être déclarés : le payoff réclame un tag, le deck fournit
     * les porteurs, et l'appariement est celui qui type déjà la récursion dans `maxUses`.
     *
     * `Poro Warden` (2 copies) contre les 28 `Poro Snack`. Au T1, 5 cartes vues sur 40 :
     * `P(les deux) = (C(40,5) − C(38,5) − C(12,5) + C(10,5)) / C(40,5)`.
     */
    public function test_it_derives_a_combo_from_a_payoff_and_the_tag_it_demands(): void
    {
        $result = $this->analyser->analyse($this->deckWithTribalPayoff());
        $tribal = $this->combosFrom($result, RiftboundComboKpi::SOURCE_TRIBAL);

        $found = array_values(array_filter(
            $tribal,
            static fn (array $combo): bool => $combo['target'] === self::PORO_WARDEN,
        ));

        self::assertCount(1, $found);
        self::assertFalse($found[0]['orphan']);
        self::assertSame([self::PORO_WARDEN], $found[0]['groups'][0]['cards']);
        self::assertSame(2, $found[0]['groups'][0]['copies']);
        self::assertSame([self::FILLER], $found[0]['groups'][1]['cards']);
        self::assertSame(28, $found[0]['groups'][1]['copies']);

        $expected = (658008 - 501942 - 792 + 252) / 658008;
        self::assertEqualsWithDelta($expected, $found[0]['byTurn'][1], 1e-6);
    }

    /**
     * Le cas que l'étape 3 réclame explicitement : un payoff **sans bénéficiaire** est un fait
     * sur le deck, et le taire serait le contraire de le rapporter.
     *
     * Il sort avec `orphan: true`, la demande qu'il exprime, et **aucun** `byTurn` — il n'y a
     * pas de probabilité à publier quand il n'y a rien à réunir. C'est la forme que
     * `Zed Champion Deck` porte dans le corpus avec son payoff `Shadow Clone`.
     */
    public function test_a_payoff_without_a_single_beneficiary_is_reported_as_orphan(): void
    {
        $result = $this->analyser->analyse($this->deckWithTribalPayoff());
        $tribal = $this->combosFrom($result, RiftboundComboKpi::SOURCE_TRIBAL);

        $orphans = array_values(array_filter($tribal, static fn (array $c): bool => $c['orphan']));

        self::assertCount(1, $orphans);
        self::assertSame(self::SHADOW_RECRUITER, $orphans[0]['target']);
        self::assertSame(['shadow_clone'], $orphans[0]['demands']['tags']);
        self::assertSame([], $orphans[0]['groups']);
        self::assertSame([], $orphans[0]['byTurn'], 'Rien à réunir, donc rien à publier.');
        self::assertFalse($orphans[0]['selfSupplied'], 'Ce payoff-ci ne fabrique aucun jeton.');
    }

    /**
     * Un payoff qui porte lui-même le tag qu'il réclame reste dans **son** groupe : sans cette
     * exclusion, la combo répondrait « probabilité de tenir cette carte » sous un nom qui
     * promet une synergie.
     */
    public function test_a_payoff_is_never_its_own_beneficiary(): void
    {
        $result = $this->analyser->analyse($this->deckWithTribalPayoff());
        $tribal = $this->combosFrom($result, RiftboundComboKpi::SOURCE_TRIBAL);

        foreach ($tribal as $combo) {
            foreach ($combo['groups'][1]['cards'] ?? [] as $beneficiary) {
                self::assertNotSame($combo['target'], $beneficiary);
            }
        }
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
        $this->addCard($deck, 'main', 3, self::SAI_SCOUT, 'Sai Scout', 1, null, [$body], ['unit'], 2);
        $this->addCard($deck, 'main', 2, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion'], 3, ['Annie']);
        $this->addCard($deck, 'main', 1, self::TIBBERS, 'Tibbers', 5, 2, [$fury], ['unit', 'signature'], 6);
        $this->addCard($deck, 'main', 3, self::BLADE, 'Ionian Blade', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 28, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        // A reserve no KPI reads until a substitution is declared: 3 copies of a card the
        // main deck does not hold, and 2 more of one it does.
        $this->addCard($deck, 'sideboard', 3, self::TURN_TO_DUST, 'Turn to Dust', 2, null, [$chaos], ['spell']);
        $this->addCard($deck, 'sideboard', 2, self::FIRESTORM, 'Firestorm', 2, 1, [$fury], ['spell']);

        // Rule 487.5: three provided, one selected at random. Two distinct names and a
        // doubled one, so the weights are not all equal.
        $this->addCard($deck, 'battlefield', 2, self::CLIMB, "Aspirant's Climb", null, null, [$fury], ['battlefield']);
        $this->addCard($deck, 'battlefield', 1, self::PAPERTREE, 'The Papertree', null, null, [$chaos], ['battlefield']);

        $this->addCard($deck, 'legend', 1, self::LEGEND, 'Dark Child', null, null, [$fury, $chaos], ['legend'], null, ['Annie']);
        $this->addCard($deck, 'champion', 1, self::ANNIE, 'Annie, Fiery', 3, 1, [$fury], ['unit', 'champion'], 3, ['Annie']);

        return $deck;
    }

    /**
     * @param list<Domain> $domains
     * @param list<string> $classifications card type first, then the super types
     */
    /**
     * Un deck dont le plan de combat est **octroyé** et non imprimé — la forme que le KPI 21
     * chiffrait à zéro avant que `grantingCopies` existe.
     *
     * Aucune de ses unités ne porte Assault : 3 War Drummer l'accordent à une autre unité,
     * 2 Dug-In Sentry se l'accordent à elles-mêmes en Tank, et 3 Ionian Blade accordent Flow,
     * qui n'est pas un mot-clé de combat et ne doit donc rien compter. Le Legend, lui, en
     * accorde aussi — et n'appartient à aucune des populations de ce KPI.
     */
    private function deckWithGrantedKeywords(): Deck
    {
        $deck = (new Deck())->setName('Granted')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 3, self::WAR_DRUMMER, 'War Drummer', 2, null, [$chaos], ['unit'], 2);
        $this->addCard($deck, 'main', 2, self::DUG_IN_SENTRY, 'Dug-In Sentry', 2, null, [$chaos], ['unit'], 3);
        $this->addCard($deck, 'main', 3, self::BLADE, 'Ionian Blade', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 32, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $this->addCard($deck, 'legend', 1, self::TEMPEST_LEGEND, 'Tempest', null, null, [$fury, $chaos], ['legend']);

        return $deck;
    }

    /**
     * Un deck dont le Might se joue **ailleurs que sur les valeurs imprimées** — la forme que
     * le KPI 21 chiffrait à zéro avant l'[étape 8](roadmap.md#etape-8).
     *
     * Les trois portées y sont, plus les deux piles qu'on ne pioche pas : 3 Brood Spider se
     * grandissent elles-mêmes d'un montant non constant, 2 Wither retirent du Might à
     * l'ennemi, le Chosen Champion en donne et le Battlefield est un anthem. Aucune de ces
     * cartes n'imprime le moindre mot-clé de combat.
     */
    private function deckWithMightModifiers(): Deck
    {
        $deck = (new Deck())->setName('Modifiers')->setGame((new Game())->setSlug('riftbound'));
        $fury = $this->domain('fury');
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 3, self::BROOD_SPIDER, 'Brood Spider', 1, null, [$chaos], ['unit'], 1);
        $this->addCard($deck, 'main', 2, self::WITHER, 'Wither', 2, null, [$chaos], ['spell']);
        $this->addCard($deck, 'main', 35, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        // Jamais piochés : un de trois battlefields est choisi au setup (487.5), et le
        // Chosen Champion démarre en Champion Zone.
        $this->addCard($deck, 'battlefield', 1, self::WAR_CAMP, 'War Camp', null, null, [$chaos], ['battlefield']);
        $this->addCard($deck, 'battlefield', 2, self::CLIMB, "Aspirant's Climb", null, null, [$fury], ['battlefield']);
        $this->addCard($deck, 'champion', 1, self::DRUM_LEGEND, 'Drummer', 3, null, [$chaos], ['unit', 'champion'], 3);
        $this->addCard($deck, 'legend', 1, self::DRUM_LEGEND, 'Drummer Legend', null, null, [$fury, $chaos], ['legend']);

        return $deck;
    }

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

    /**
     * A deck holding one of every scoring shape KPI 26 has to tell apart: a point bought with
     * an activated cost, a point behind a conquer, a point scored by a **chosen opponent**, a
     * point scored by everyone, a scoring Chosen Champion, a scoring Battlefield and a
     * Battlefield that wins outright.
     */
    private function deckWithPointSources(): Deck
    {
        $deck = (new Deck())->setName('Score engine')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');
        $fury = $this->domain('fury');

        $this->addCard($deck, 'main', 2, self::MASTERMIND, 'Mastermind', 4, null, [$chaos], ['unit'], 2);
        $this->addCard($deck, 'main', 3, self::CONQUEROR, 'Conquering Hero', 2, null, [$fury], ['unit'], 3);
        $this->addCard($deck, 'main', 2, self::PARTING_GIFT, 'Parting Gift', 2, null, [$chaos], ['unit'], 2);
        $this->addCard($deck, 'main', 2, self::SHARED_GLORY, 'Shared Glory', 2, null, [$chaos], ['spell']);
        $this->addCard($deck, 'main', 31, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        // Three provided, one selected (487.5): the doubled name is two thirds of the weight.
        $this->addCard($deck, 'battlefield', 2, self::POWER_WELL, 'Power Well', null, null, [$fury], ['battlefield']);
        $this->addCard($deck, 'battlefield', 1, self::GRAND_HALL, 'Grand Hall', null, null, [$chaos], ['battlefield']);

        $this->addCard(
            $deck,
            'champion',
            1,
            self::SCORING_CHAMPION,
            'Kinkou Sentinel',
            3,
            null,
            [$fury],
            ['unit', 'champion'],
            3,
            ['Shen'],
        );

        return $deck;
    }

    /**
     * A deck holding the two Battlefield shapes of the corpus: one card that **adds** a
     * Battlefield token to the board (`Baron Nashor`) and one that **replaces** the scored
     * Battlefield with a token one (`Green Father`). Its Battlefield section runs a single
     * name, so `certain` has something to be wrong about.
     */
    private function deckWithBattlefieldMakers(): Deck
    {
        $deck = (new Deck())->setName('Baron pit')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');
        $fury = $this->domain('fury');

        $this->addCard($deck, 'main', 2, self::PIT_WARDEN, 'Pit Warden', 5, null, [$fury], ['unit'], 5);
        $this->addCard($deck, 'main', 3, self::GROVE_KEEPER, 'Grove Keeper', 3, null, [$fury], ['unit'], 2);
        $this->addCard($deck, 'main', 35, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-100-298', 'Fury Rune', null, null, [$fury], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $this->addCard($deck, 'battlefield', 3, self::CLIMB, "Aspirant's Climb", null, null, [$fury], ['battlefield']);

        return $deck;
    }

    /**
     * The same maker, moved to the Legend Zone: the deck a main-deck-only scan could not see.
     */
    private function deckWithLegendBattlefieldMaker(): Deck
    {
        $deck = (new Deck())->setName('Green father')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');
        $fury = $this->domain('fury');

        $this->addCard($deck, 'main', 40, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);
        $this->addCard($deck, 'rune', 12, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);
        $this->addCard($deck, 'battlefield', 3, self::CLIMB, "Aspirant's Climb", null, null, [$fury], ['battlefield']);
        $this->addCard($deck, 'legend', 1, self::GROVE_KEEPER, 'Grove Keeper', null, null, [$fury], ['legend']);

        return $deck;
    }

    /**
     * One deck holding every resource shape KPI 27 has to tell apart: a repeatable coloured
     * source, a repeatable rainbow one, a one-shot spell, a conditional trigger, and a Legend
     * whose rune is earmarked.
     */
    private function deckWithResourceSources(): Deck
    {
        $deck = (new Deck())->setName('Seals')->setGame((new Game())->setSlug('riftbound'));
        $calm = $this->domain('calm');
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 3, self::CALM_SEAL, 'Calm Seal', 0, 1, [$calm], ['gear']);
        $this->addCard($deck, 'main', 2, self::RIFT_SPRING, 'Rift Spring', 2, null, [$chaos], ['gear']);
        $this->addCard($deck, 'main', 2, self::SUDDEN_WEALTH, 'Sudden Wealth', 1, null, [$chaos], ['spell']);
        $this->addCard($deck, 'main', 1, self::HOLD_FOUNTAIN, 'Hold Fountain', 3, null, [$calm], ['gear']);
        $this->addCard($deck, 'main', 32, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1);

        $this->addCard($deck, 'rune', 6, 'ogn-102-298', 'Calm Rune', null, null, [$calm], ['rune']);
        $this->addCard($deck, 'rune', 6, 'ogn-101-298', 'Chaos Rune', null, null, [$chaos], ['rune']);

        $this->addCard($deck, 'legend', 1, self::FORGE_LEGEND, 'Forge Legend', null, null, [$calm], ['legend']);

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

    /**
     * Le deck tribal de l'étape 3, et la seule fixture du projet construite pour un chemin de
     * code plutôt que copiée d'une vraie liste.
     *
     * **Elle est ici et non dans `Resources/Decks/`, délibérément.** La ligne de base du corpus
     * publie dans sa charge utile que ses 22 listes sont un échantillon de *construction* fait
     * de listes importées ; un deck assemblé pour exercer un appariement n'en est pas une, et
     * l'y verser ferait décrire par les quantiles 21 vraies listes plus une invention. Le
     * corpus reste ce qu'il dit être ; le chemin de code est couvert ici.
     *
     * Elle porte les deux cas, et le second est celui qui compte :
     *
     * - **`Poro Warden`** réclame les `Poro` et le deck en tient 28 exemplaires — un payoff qui
     *   trouve sa tribu ;
     * - **`Shadow Recruiter`** réclame les `Shadow Clone` et le deck n'en tient **aucun** —
     *   la synergie orpheline, la forme exacte que `Zed Champion Deck` porte dans le corpus.
     *   Sans elle, ce défaut de construction sortirait en silence.
     */
    private function deckWithTribalPayoff(): Deck
    {
        $deck = (new Deck())->setName('Tribal')->setGame((new Game())->setSlug('riftbound'));
        $chaos = $this->domain('chaos');

        $this->addCard($deck, 'main', 2, self::PORO_WARDEN, 'Poro Warden', 3, 1, [$chaos], ['unit'], 2);
        $this->addCard($deck, 'main', 1, self::SHADOW_RECRUITER, 'Shadow Recruiter', 3, 1, [$chaos], ['unit'], 2);
        $this->addCard($deck, 'main', 28, self::FILLER, 'Poro Snack', 1, null, [$chaos], ['unit'], 1, ['Poro']);
        $this->addCard($deck, 'main', 9, self::SAI_SCOUT, 'Sai Scout', 1, null, [$chaos], ['unit'], 2);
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
        ?int $might = null,
        array $tags = [],
    ): void {
        $card = (new CardRiftbound())
            ->setMight($might)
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

        // Champion tags are their own category: rule 103.3.a.2 matches the Chosen Champion to
        // the Legend on a tag, never on a card type.
        foreach ($tags as $tag) {
            $card->addClassification($this->classification($tag, Classification::CATEGORY_TAG));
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

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonStage;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonTrace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionDraw;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionVersions;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\LineComparator;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Chain\StageStatus;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Tiebreak;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use PHPUnit\Framework\TestCase;

/**
 * E3/2.16 — `LineComparator.php#etages` : un cas par étage qui tranche, le recours, l'aveu partout (les 34 decks
 * réels), la porte qui a tranché et la trace complète, chaque étage muet dit.
 */
final class LineComparatorTest extends TestCase
{
    private const PURE = 'pure_dominance:importance_classes_not_derived';

    public function testDominanceDecides(): void
    {
        $trace = self::compare([self::candidate('a', 3), self::candidate('b', 2)]);

        self::assertSame(ComparisonStage::Dominance, $trace->decidedBy());
        self::assertSame(self::id('a'), $trace->chosen);
        self::assertSame(
            ['decided', 'silent', 'silent', 'silent', 'silent', 'silent'],
            self::statuses($trace),
        );
        self::assertSame(self::PURE, $trace->stages[0]->reason);
    }

    /** ⚖️ E3-5 — l'option dont la clef `play_step` nomme un Play servi l'emporte. */
    public function testAlignmentDecides(): void
    {
        $trace = self::compare([self::candidate('a', 2), self::candidate('b', 2)], servedPlays: ['play_b']);

        self::assertSame(ComparisonStage::Alignment, $trace->decidedBy());
        self::assertSame(self::id('b'), $trace->chosen);
        self::assertSame(StageStatus::Narrowed, $trace->stages[0]->status);
        self::assertSame(StageStatus::Silent, $trace->stages[2]->status);
    }

    /** Un Play servi que l'aucune option ne sert : l'étage a lu, il garde tout et le dit. */
    public function testAlignmentWithoutAnAlignedOptionKeepsAll(): void
    {
        $trace = self::compare(
            [self::candidate('a', 2, features: [ActionFeature::Might->value => 2.0]), self::candidate('b', 2)],
            servedPlays: ['play_z'],
        );

        self::assertSame(StageStatus::Narrowed, $trace->stages[1]->status);
        self::assertSame('no_option_aligned', $trace->stages[1]->reason);
        self::assertSame([self::id('a'), self::id('b')], $trace->stages[1]->remaining);
        self::assertSame(ComparisonStage::Profile, $trace->decidedBy());
    }

    /** Une option d'un autre niveau que `play_step` ne sert aucun Play ; celle qui en sert un est gardée seule. */
    public function testOnlyAPlayStepOptionServesAPlay(): void
    {
        $pass = new OptionCandidate(new Option(OptionGroup::pass(), ['pass']), self::arrival(2), self::cost([]), []);
        $trace = self::compare([$pass, self::candidate('a', 2)], servedPlays: ['play_a']);

        self::assertSame(ComparisonStage::Alignment, $trace->decidedBy());
        self::assertSame(self::id('a'), $trace->chosen);
    }

    /** Ni l'une ni l'autre ne domine (cartes contre runes) ; la priorité du deck tranche, dans les deux sens. */
    public function testCostPriorityDecides(): void
    {
        $candidates = [
            self::candidate('a', 2, [LineCostDimension::Cards->value => 1, LineCostDimension::Runes->value => 2]),
            self::candidate('b', 2, [LineCostDimension::Cards->value => 2, LineCostDimension::Runes->value => 1]),
        ];

        $cards = self::compare($candidates, deck: self::deckWithPriority(['cards', 'runes']));
        self::assertSame(ComparisonStage::CostPriority, $cards->decidedBy());
        self::assertSame(self::id('a'), $cards->chosen);
        self::assertSame('no_play_served', $cards->stages[1]->reason);

        $runes = self::compare($candidates, deck: self::deckWithPriority(['runes']));
        self::assertSame(self::id('b'), $runes->chosen);
    }

    /** Égalité sur la première dimension : la suivante départage les restantes. */
    public function testTheNextDimensionBreaksATie(): void
    {
        $trace = self::compare([
            self::candidate('a', 3, [LineCostDimension::Cards->value => 1, LineCostDimension::Runes->value => 2]),
            self::candidate('b', 2, [LineCostDimension::Cards->value => 1, LineCostDimension::Runes->value => 1]),
            self::candidate('c', 4, [LineCostDimension::Cards->value => 2, LineCostDimension::Runes->value => 0]),
        ], deck: self::deckWithPriority(['cards', 'runes']));

        self::assertSame([self::id('a'), self::id('b'), self::id('c')], $trace->stages[0]->remaining);
        self::assertSame(ComparisonStage::CostPriority, $trace->decidedBy());
        self::assertSame(self::id('b'), $trace->chosen);
    }

    /** `LineCostVector.php#non-lue` — une dimension `null` sur une option en lice n'est pas lue : la suivante l'est. */
    public function testAnUnreadDimensionIsSkipped(): void
    {
        $trace = self::compare([
            self::candidate('a', 3, [LineCostDimension::Tempo->value => null, LineCostDimension::Cards->value => 2]),
            self::candidate('b', 2, [LineCostDimension::Tempo->value => 0, LineCostDimension::Cards->value => 1]),
        ], deck: self::deckWithPriority(['tempo', 'cards']));

        self::assertSame(ComparisonStage::CostPriority, $trace->decidedBy());
        self::assertSame(self::id('b'), $trace->chosen);
    }

    public function testNoDimensionSeparatingTheOptionsIsSaid(): void
    {
        $trace = self::compare(
            [self::candidate('a', 2), self::candidate('b', 2)],
            deck: self::deckWithPriority(['cards']),
        );

        self::assertSame(StageStatus::Narrowed, $trace->stages[2]->status);
        self::assertSame('no_dimension_separates', $trace->stages[2]->reason);
    }

    /** `CostPriorityStage.php#forme` — une priorité mesurée hors forme se refuse, jamais ne s'ignore. */
    public function testAMalformedCostPriorityIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('names each line cost dimension once');

        self::compare([self::candidate('a', 2), self::candidate('b', 2)], deck: self::deckWithPriority(['energy']));
    }

    /**
     * Les 34 decks réels : tout en aveu. Dominance pure, alignement et priorité muets et dits, le profil tranche, et
     * toutes les options sont non notées (`θ` en aveu) sans que rien ne les écarte pour cela.
     */
    public function testEverythingAvowedTheProfileDecides(): void
    {
        $view = self::view([
            self::candidate('a', 2, features: [ActionFeature::Might->value => 2.0]),
            self::candidate('b', 2, features: [ActionFeature::Might->value => 1.0]),
        ]);
        $trace = (new LineComparator())->compare($view, self::firstKey());

        self::assertCount(2, $view->space->unrated());
        self::assertSame(ComparisonStage::Profile, $trace->decidedBy());
        self::assertSame(self::id('a'), $trace->chosen);
        self::assertSame(
            ['narrowed', 'mute_by_default', 'mute_by_default', 'decided', 'silent', 'silent'],
            self::statuses($trace),
        );
        self::assertSame(
            [self::PURE, 'no_play_served', 'cost_priority_not_derived', null, null, null],
            array_map(static fn ($verdict): ?string => $verdict->reason, $trace->stages),
        );
        self::assertNull($trace->drawOperation);
    }

    /**
     * E3/3.6.1 — `ChainArrivals#features` : une option sans Might d'action (la passe) ne prend plus la Might du plateau
     * sous la clef `might`. Les deux options laissent le plateau égal (`state:might` 6) ; seule la seconde (un Move)
     * porte la Might de son unité (2). Sous `uniform`, `might` à 1 pondère les deux familles
     * (`SeatWeights.php#deux-familles`) : 6 contre 8, le Move — sous le vecteur mêlé de la 3.6, la passe valait 6 et
     * le Move 2.
     */
    public function testTheBoardMightNeverStandsForTheMightOfAnAction(): void
    {
        $board = [StateReading::Might->arrivalKey() => 6.0];
        $trace = self::compare([
            self::candidate('a', 2, features: $board),
            self::candidate('b', 2, features: [ActionFeature::Might->value => 2.0] + $board),
        ]);

        self::assertSame(ComparisonStage::Profile, $trace->decidedBy());
        self::assertSame(self::id('b'), $trace->chosen);
    }

    /** Tout en aveu et les scores égaux : dominance pure, profil, puis le recours — la chaîne tranche encore. */
    public function testEverythingAvowedAndTiedTheDrawDecides(): void
    {
        $tiebreak = new class () implements Tiebreak {
            /** @var list<array{list<string>, int}> */
            public array $calls = [];

            public function mode(int $decisionNumber): ?string
            {
                return null;
            }

            public function pick(array $remainingKeys, int $decisionNumber): string
            {
                $this->calls[] = [$remainingKeys, $decisionNumber];

                return (string) end($remainingKeys);
            }
        };
        $trace = (new LineComparator())->compare(
            self::view([self::candidate('a', 2), self::candidate('b', 2)]),
            $tiebreak,
        );

        self::assertSame([[[self::id('a'), self::id('b')], 3]], $tiebreak->calls);
        self::assertSame(ComparisonStage::Draw, $trace->decidedBy());
        self::assertSame(self::id('b'), $trace->chosen);
        self::assertSame(
            ['narrowed', 'mute_by_default', 'mute_by_default', 'narrowed', 'mute_by_default', 'decided'],
            self::statuses($trace),
        );
        self::assertSame('profile_tie', $trace->stages[3]->reason);
        self::assertSame('deck_memory_empty_v1', $trace->stages[4]->reason);
        self::assertSame('decision_tiebreak:3', $trace->drawOperation);
    }

    /** ⚖️ E3-7 — sans graine, le recours ne consigne aucune opération aléatoire. */
    public function testWithoutSeedTheDrawHasNoOperation(): void
    {
        $trace = (new LineComparator())->compare(
            self::view([self::candidate('a', 2), self::candidate('b', 2)], seed: null),
            self::firstKey(),
        );

        self::assertSame(self::id('a'), $trace->chosen);
        self::assertNull($trace->drawOperation);
    }

    /** E3/2.17 — le mode du recours devient la raison de son verdict : la première option sans graine se dit. */
    public function testTheModeOfTheTiebreakIsTheReasonOfTheDraw(): void
    {
        $trace = (new LineComparator())->compare(
            self::view([self::candidate('a', 2), self::candidate('b', 2)], seed: null),
            new DecisionDraw(new DeclaredRandomOperations([], [], [])),
        );

        self::assertSame(self::id('a'), $trace->chosen);
        self::assertSame(StageStatus::Decided, $trace->stages[5]->status);
        self::assertSame(DecisionDraw::FIRST_WITHOUT_SEED, $trace->stages[5]->reason);
        self::assertNull($trace->drawOperation);
    }

    public function testATiebreakOutsideTheOptionsIsRefused(): void
    {
        $foreign = new class () implements Tiebreak {
            public function mode(int $decisionNumber): ?string
            {
                return null;
            }

            public function pick(array $remainingKeys, int $decisionNumber): string
            {
                return 'elsewhere';
            }
        };
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The tiebreak picks one of the options in play');

        (new LineComparator())->compare(self::view([self::candidate('a', 2), self::candidate('b', 2)]), $foreign);
    }

    /** Une porte a tranché : les six étages se taisent, le choix est le premier pas de la séquence. */
    public function testAGateDecidedEveryStageIsSilent(): void
    {
        $gates = new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:a', 'pass'])),
            GateResult::silent(Gate::LossToPrevent),
            GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
            GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::None, [])),
        ]);
        $trace = (new LineComparator())->compare(
            self::view([self::candidate('a', 3), self::candidate('b', 2)], gates: $gates),
            self::firstKey(),
        );

        self::assertSame(Gate::ForcedWin, $trace->decidedBy());
        self::assertSame('move:a', $trace->chosen);
        self::assertSame(array_fill(0, 6, 'silent'), self::statuses($trace));
    }

    /** Un `D(S)` vide sans porte : une situation critique, que le repli prend (3.7). */
    public function testAnEmptySpaceWithoutGateIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('D(S) is empty and no gate decided');

        (new LineComparator())->compare(self::view([]), self::firstKey());
    }

    /** La trace complète : six étages, dans l'ordre, chacun avec son statut et sa raison. */
    public function testTheTraceIsComplete(): void
    {
        $trace = self::compare([self::candidate('a', 2), self::candidate('b', 2)])->toArray();

        self::assertSame(
            array_map(static fn (ComparisonStage $stage): string => $stage->value, ComparisonStage::cases()),
            array_column($trace['stages'], 'stage'),
        );
        self::assertSame('draw', $trace['decided_by']);
        self::assertSame(self::id('a'), $trace['chosen']);
    }

    /**
     * @param list<OptionCandidate> $candidates
     * @param list<string>          $servedPlays
     */
    private static function compare(
        array $candidates,
        array $servedPlays = [],
        ?DeckValues $deck = null,
    ): ComparisonTrace {
        return (new LineComparator())->compare(
            self::view($candidates, servedPlays: $servedPlays, deck: $deck),
            self::firstKey(),
        );
    }

    /**
     * @param list<OptionCandidate> $candidates
     * @param list<string>          $servedPlays
     */
    private static function view(
        array $candidates,
        array $servedPlays = [],
        ?DeckValues $deck = null,
        ?int $seed = 7,
        ?GateResults $gates = null,
    ): ChainView {
        $options = array_map(static fn (OptionCandidate $candidate): Option => $candidate->option, $candidates);
        $pertinence = [];
        foreach ($options as $option) {
            $pertinence[$option->group->id()] = Term::unavailable('pertinence', 'importance_classes_not_derived');
        }

        return new ChainView(
            new MainPhaseView(0, []),
            $candidates,
            self::arrival(2),
            new DecisionSpace($options, $options, Theta::unavailable(DeckValues::NOT_DERIVED), $pertinence),
            $gates ?? self::gates(),
            $deck ?? DeckValues::notDerived(),
            SeatWeights::uniform(),
            $seed,
            3,
            new DecisionVersions('1', '1', null, [], null, null, $seed, []),
            [] === $servedPlays ? null : $servedPlays[0],
            $servedPlays,
        );
    }

    private static function gates(): GateResults
    {
        return new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE)),
            GateResult::spoke(
                Gate::LossToPrevent,
                SweepResult::notFound(SweepGoal::OpponentPoint, SweepResult::REASON_NO_GOAL_ACTION),
            ),
            GateResult::silent(Gate::LegalityAndArithmetic),
            GateResult::silent(Gate::ResponseAudit),
        ]);
    }

    /**
     * Une priorité déclarée — la seule forme des fixtures (⚖️ E3-2, `CostPriorityStage.php#forme`).
     *
     * @param list<string> $dimensions
     */
    private static function deckWithPriority(array $dimensions): DeckValues
    {
        $terms = [];
        foreach (DeckValues::KEYS as $key) {
            $terms[] = 'costPriority' === $key
                ? Term::measured($key, json_encode($dimensions, \JSON_THROW_ON_ERROR), 'cost_priority')
                : Term::unavailable($key, DeckValues::NOT_DERIVED);
        }

        return new DeckValues(...$terms);
    }

    private static function firstKey(): Tiebreak
    {
        return new class () implements Tiebreak {
            public function mode(int $decisionNumber): ?string
            {
                return null;
            }

            public function pick(array $remainingKeys, int $decisionNumber): string
            {
                return (string) reset($remainingKeys);
            }
        };
    }

    /**
     * @param array<string, int|null> $cost
     * @param array<string, float>    $features
     */
    private static function candidate(
        string $letter,
        int $points,
        array $cost = [],
        array $features = [],
    ): OptionCandidate {
        return new OptionCandidate(
            new Option(OptionGroup::playStep('play_' . $letter, 'step_' . $letter), ['play:' . $letter]),
            self::arrival($points),
            self::cost($cost),
            $features,
        );
    }

    private static function id(string $letter): string
    {
        return OptionGroup::playStep('play_' . $letter, 'step_' . $letter)->id();
    }

    /** @return array<string, Term> */
    private static function arrival(int $points): array
    {
        return ['points' => Term::measured('points', $points, 'difference')];
    }

    /** @param array<string, int|null> $overrides */
    private static function cost(array $overrides): LineCostVector
    {
        $data = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $data[$dimension->value] = \array_key_exists($dimension->value, $overrides)
                ? $overrides[$dimension->value]
                : 0;
        }

        return LineCostVector::fromArray($data);
    }

    /** @return list<string> */
    private static function statuses(ComparisonTrace $trace): array
    {
        return array_map(static fn ($verdict): string => $verdict->status->value, $trace->stages);
    }
}

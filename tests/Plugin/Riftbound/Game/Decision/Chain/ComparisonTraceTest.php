<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonStage;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonTrace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Chain\StageStatus;
use App\Plugin\Riftbound\Game\Decision\Chain\StageVerdict;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.15 — `ComparisonStage`, `StageStatus`, `StageVerdict` et `ComparisonTrace` (guideline §7.3, ⚖️ E3-2,
 * ⚖️ E3-7). Aucun service : l'ordre des six étages, la frontière deck / profil, « chacun muet avant le précédent »
 * tenu par construction, et qui a tranché. La frontière du dossier et l'absence de littéral numérique sont dans
 * {@see OptionTest}, qui couvre les quatre fichiers neufs.
 */
final class ComparisonTraceTest extends TestCase
{
    private const MUTE = 'cost_priority_not_derived';

    public function testTheStagesAreOrdered(): void
    {
        self::assertSame(
            ['dominance', 'alignment', 'cost_priority', 'profile', 'deck_memory', 'draw'],
            self::backingValues(ComparisonStage::class),
        );
        self::assertSame(ComparisonStage::Alignment, ComparisonStage::Dominance->next());
        self::assertSame(ComparisonStage::CostPriority, ComparisonStage::Alignment->next());
        self::assertSame(ComparisonStage::Profile, ComparisonStage::CostPriority->next());
        self::assertSame(ComparisonStage::DeckMemory, ComparisonStage::Profile->next());
        self::assertSame(ComparisonStage::Draw, ComparisonStage::DeckMemory->next());
        self::assertNull(ComparisonStage::Draw->next());
        self::assertSame(
            ['decided', 'narrowed', 'silent', 'mute_by_default'],
            self::backingValues(StageStatus::class),
        );
    }

    /** §7.3 la colonne « Source », et RFT-IA-005 : le deck filtre (1-3), le profil départage (4), le reste aucun. */
    public function testSourcesAndTheDeckProfileBoundary(): void
    {
        $expected = [
            'dominance' => ['deck_objective', true, false],
            'alignment' => ['portfolio', true, false],
            'cost_priority' => ['playbook', true, false],
            'profile' => ['profile', false, true],
            'deck_memory' => ['simulations', false, false],
            'draw' => ['seed', false, false],
        ];
        foreach (ComparisonStage::cases() as $stage) {
            self::assertSame(
                $expected[$stage->value],
                [$stage->source(), $stage->isDeckSide(), $stage->isProfileSide()],
                $stage->value,
            );
        }
    }

    public function testAStageDecides(): void
    {
        $trace = self::trace();

        self::assertSame(ComparisonStage::Profile, $trace->decidedBy());
        self::assertSame(self::id('a'), $trace->chosen);
        self::assertNull($trace->drawOperation);
        self::assertSame(self::MUTE, $trace->stages[2]->reason);
    }

    public function testTheDrawDecides(): void
    {
        $trace = new ComparisonTrace(self::noGate(), self::space(), [
            self::verdict(ComparisonStage::Dominance, StageStatus::Narrowed, ['a', 'b', 'c']),
            self::verdict(ComparisonStage::Alignment, StageStatus::Narrowed, ['a', 'b']),
            self::verdict(ComparisonStage::CostPriority, StageStatus::MuteByDefault, ['a', 'b'], self::MUTE),
            self::verdict(ComparisonStage::Profile, StageStatus::Narrowed, ['a', 'b']),
            self::verdict(ComparisonStage::DeckMemory, StageStatus::MuteByDefault, ['a', 'b'], 'empty_in_v1'),
            self::verdict(ComparisonStage::Draw, StageStatus::Decided, ['b']),
        ], self::id('b'), 'decision_tiebreak:7');

        self::assertSame(ComparisonStage::Draw, $trace->decidedBy());
        self::assertSame('decision_tiebreak:7', $trace->drawOperation);

        $unseeded = new ComparisonTrace(self::noGate(), self::space(), [
            self::verdict(ComparisonStage::Dominance, StageStatus::Narrowed, ['a', 'b', 'c']),
            self::verdict(ComparisonStage::Alignment, StageStatus::MuteByDefault, ['a', 'b', 'c'], 'no_active_play'),
            self::verdict(ComparisonStage::CostPriority, StageStatus::MuteByDefault, ['a', 'b', 'c'], self::MUTE),
            self::verdict(ComparisonStage::Profile, StageStatus::Narrowed, ['a', 'b', 'c']),
            self::verdict(ComparisonStage::DeckMemory, StageStatus::MuteByDefault, ['a', 'b', 'c'], 'empty_in_v1'),
            self::verdict(ComparisonStage::Draw, StageStatus::Decided, ['a']),
        ], self::id('a'), null);
        self::assertSame(ComparisonStage::Draw, $unseeded->decidedBy());
    }

    /** `#chosen` — une porte a tranché : tous les étages se taisent, `chosen` est le premier pas de la séquence. */
    public function testAGateDecides(): void
    {
        $trace = new ComparisonTrace(self::forcedWin(), self::space(), self::allSilent(), 'move:a', null);

        self::assertSame(Gate::ForcedWin, $trace->decidedBy());
        self::assertSame('forced_win', $trace->toArray()['decided_by']);
    }

    /** Les noms des portes et des étages sont disjoints : `decided_by` se lit sans dire de quel genre il est. */
    public function testGateAndStageNamesAreDisjoint(): void
    {
        $gates = array_map(static fn (Gate $gate): string => $gate->value, Gate::cases());
        $stages = array_map(static fn (ComparisonStage $stage): string => $stage->value, ComparisonStage::cases());

        self::assertSame([], array_intersect($gates, $stages));
    }

    /** @return iterable<string, array{\Closure(): mixed, string}> */
    public static function refusals(): iterable
    {
        yield 'decided twice' => [
            static fn (): ComparisonTrace => self::traceOf(self::stagesWith([
                3 => [StageStatus::Decided, ['a']],
                4 => [StageStatus::Decided, ['a']],
            ])),
            'must be silent',
        ];
        yield 'silent before anything decided' => [
            static fn (): ComparisonTrace => self::traceOf(
                self::stagesWith([1 => [StageStatus::Silent, ['a', 'b', 'c']]]),
            ),
            'nothing decided before it',
        ];
        yield 'speaks after a gate decided' => [
            static fn (): ComparisonTrace => new ComparisonTrace(self::forcedWin(), self::space(), self::stagesWith([
                0 => [StageStatus::Narrowed, ['a', 'b', 'c']],
            ], self::allSilent()), 'move:a', null),
            'must be silent',
        ];
        yield 'mute by default without a reason' => [
            static fn (): StageVerdict => new StageVerdict(
                ComparisonStage::CostPriority,
                StageStatus::MuteByDefault,
                null,
                [],
            ),
            'a reason is required',
        ];
        yield 'mute by default with a blank reason' => [
            static fn (): StageVerdict => new StageVerdict(
                ComparisonStage::DeckMemory,
                StageStatus::MuteByDefault,
                ' ',
                [],
            ),
            'a reason is required',
        ];
        yield 'remaining grows' => [
            static fn (): ComparisonTrace => self::traceOf(
                self::stagesWith([2 => [StageStatus::Narrowed, ['a', 'c']]]),
            ),
            'never grow',
        ];
        yield 'a mute stage drops an option' => [
            static fn (): ComparisonTrace => self::traceOf(self::stagesWith([
                2 => [StageStatus::MuteByDefault, ['a'], self::MUTE],
            ])),
            'drops nothing',
        ];
        yield 'decided with two' => [
            static fn (): StageVerdict => self::verdict(ComparisonStage::Profile, StageStatus::Decided, ['a', 'b']),
            'exactly one option',
        ];
        yield 'narrowed to one' => [
            static fn (): StageVerdict => self::verdict(ComparisonStage::Profile, StageStatus::Narrowed, ['a']),
            'at least two',
        ];
        yield 'an option kept twice' => [
            static fn (): StageVerdict => self::verdict(ComparisonStage::Profile, StageStatus::Narrowed, ['a', 'a']),
            'keeps an option once',
        ];
        yield 'out of order' => [
            static fn (): ComparisonTrace => self::traceOf(array_reverse(self::trace()->stages)),
            'in order',
        ];
        yield 'a stage missing' => [
            static fn (): ComparisonTrace => self::traceOf(\array_slice(self::trace()->stages, 0, 5)),
            'in order',
        ];
        yield 'nothing decided' => [
            static fn (): ComparisonTrace => self::traceOf(self::stagesWith([
                3 => [StageStatus::Narrowed, ['a', 'b']],
                4 => [StageStatus::MuteByDefault, ['a', 'b'], 'empty_in_v1'],
                5 => [StageStatus::MuteByDefault, ['a', 'b'], 'no_draw'],
            ])),
            'the draw always does',
        ];
        yield 'a draw operation without a draw' => [
            static fn (): ComparisonTrace => self::traceOf(self::trace()->stages, 'decision_tiebreak:3'),
            'only when the draw decided',
        ];
        yield 'a malformed draw operation' => [
            static fn (): ComparisonTrace => self::traceOf(self::stagesWith([
                3 => [StageStatus::Narrowed, ['a', 'b']],
                4 => [StageStatus::MuteByDefault, ['a', 'b'], 'empty_in_v1'],
                5 => [StageStatus::Decided, ['a']],
            ]), 'tiebreak:x'),
            'decision_tiebreak:{n}',
        ];
        yield 'chosen outside what decided' => [
            static fn (): ComparisonTrace => self::traceOf(self::trace()->stages, null, self::id('b')),
            'is not what profile decided',
        ];
        yield 'chosen is not the first step of the gate' => [
            static fn (): ComparisonTrace => new ComparisonTrace(
                self::forcedWin(),
                self::space(),
                self::allSilent(),
                'pass',
                null,
            ),
            'is not what forced_win decided',
        ];
    }

    /** @param \Closure(): mixed $build */
    #[DataProvider('refusals')]
    public function testRefusals(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        $build();
    }

    /** Clefs triées, `remaining` trié, étages dans leur ordre : deux traces égales donnent le même tableau. */
    public function testToArrayIsStable(): void
    {
        $array = self::trace()->toArray();

        $keys = array_keys($array);
        $sorted = $keys;
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $keys);
        self::assertSame(self::space()->toArray(), $array['space']);
        self::assertSame(self::noGate()->toArray(), $array['gates']);
        foreach ($array['stages'] as $stage) {
            $stageKeys = array_keys($stage);
            $sortedStageKeys = $stageKeys;
            sort($sortedStageKeys, \SORT_STRING);
            self::assertSame($sortedStageKeys, $stageKeys);
            $remaining = $stage['remaining'];
            sort($remaining, \SORT_STRING);
            self::assertSame($remaining, $stage['remaining']);
        }
        self::assertSame(
            array_map(static fn (ComparisonStage $stage): string => $stage->value, ComparisonStage::cases()),
            array_column($array['stages'], 'stage'),
        );
        self::assertSame(
            json_encode($array, \JSON_THROW_ON_ERROR),
            json_encode(self::trace()->toArray(), \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * `StageVerdict.php#aucun-nombre` — RFT-IA-005 : aucune propriété numérique, aucun nom de score ; et aucune valeur
     * numérique dans le tableau d'un étage, quel qu'il soit.
     */
    public function testAStageVerdictCarriesNoNumber(): void
    {
        $properties = (new \ReflectionClass(StageVerdict::class))->getProperties();
        self::assertNotSame([], $properties);
        foreach ($properties as $property) {
            $type = (string) $property->getType();
            self::assertDoesNotMatchRegularExpression('/int|float|mixed/', $type, $property->getName());
            self::assertDoesNotMatchRegularExpression('/score|weight|rank|value/i', $property->getName());
        }
        foreach (self::trace()->toArray()['stages'] as $stage) {
            array_walk_recursive($stage, static function (mixed $leaf): void {
                self::assertFalse(\is_int($leaf) || \is_float($leaf));
            });
        }
    }

    private static function trace(): ComparisonTrace
    {
        return self::traceOf(self::stagesWith([]));
    }

    /** @param list<StageVerdict> $stages */
    private static function traceOf(array $stages, ?string $draw = null, ?string $chosen = null): ComparisonTrace
    {
        return new ComparisonTrace(self::noGate(), self::space(), $stages, $chosen ?? self::id('a'), $draw);
    }

    /**
     * La trace par défaut (le profil tranche), avec des étages remplacés par rang.
     *
     * @param array<int, array{0: StageStatus, 1: list<string>, 2?: string}> $changes
     * @param list<StageVerdict>|null                                        $base
     *
     * @return list<StageVerdict>
     */
    private static function stagesWith(array $changes, ?array $base = null): array
    {
        $stages = $base ?? [
            self::verdict(ComparisonStage::Dominance, StageStatus::Narrowed, ['a', 'b', 'c']),
            self::verdict(ComparisonStage::Alignment, StageStatus::Narrowed, ['a', 'b']),
            self::verdict(ComparisonStage::CostPriority, StageStatus::MuteByDefault, ['a', 'b'], self::MUTE),
            self::verdict(ComparisonStage::Profile, StageStatus::Decided, ['a']),
            self::verdict(ComparisonStage::DeckMemory, StageStatus::Silent, ['a']),
            self::verdict(ComparisonStage::Draw, StageStatus::Silent, ['a']),
        ];
        foreach ($changes as $rank => $change) {
            $stages[$rank] = self::verdict($stages[$rank]->stage, $change[0], $change[1], $change[2] ?? null);
        }

        return array_values($stages);
    }

    /**
     * @param class-string<\BackedEnum> $enum
     *
     * @return list<int|string>
     */
    private static function backingValues(string $enum): array
    {
        $values = [];
        foreach ((new \ReflectionEnum($enum))->getCases() as $case) {
            $values[] = $case->getBackingValue();
        }

        return $values;
    }

    /** @return list<StageVerdict> */
    private static function allSilent(): array
    {
        return array_map(
            static fn (ComparisonStage $stage): StageVerdict => self::verdict(
                $stage,
                StageStatus::Silent,
                ['a', 'b', 'c'],
            ),
            ComparisonStage::cases(),
        );
    }

    /** @param list<string> $remaining des lettres, traduites en `id()` d'option */
    private static function verdict(
        ComparisonStage $stage,
        StageStatus $status,
        array $remaining,
        ?string $reason = null,
    ): StageVerdict {
        return new StageVerdict($stage, $status, $reason, array_map(self::id(...), $remaining));
    }

    private static function id(string $letter): string
    {
        return self::option($letter)->group->id();
    }

    private static function option(string $letter): Option
    {
        return 'c' === $letter
            ? new Option(OptionGroup::pass(), ['pass'])
            : new Option(OptionGroup::playStep('play_' . $letter, 'step_' . $letter), ['play:' . $letter]);
    }

    private static function space(): DecisionSpace
    {
        $all = [self::option('a'), self::option('b'), self::option('c')];
        $pertinence = [];
        foreach ($all as $option) {
            $pertinence[$option->group->id()] = Term::unavailable('pertinence', 'importance_classes_not_derived');
        }

        return new DecisionSpace($all, $all, Theta::unavailable('not_derived'), $pertinence);
    }

    private static function noGate(): GateResults
    {
        return new GateResults([
            GateResult::spoke(
                Gate::ForcedWin,
                SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE),
            ),
            GateResult::spoke(
                Gate::LossToPrevent,
                SweepResult::notFound(SweepGoal::OpponentPoint, SweepResult::REASON_NOT_ACTIVE),
            ),
            GateResult::silent(Gate::LegalityAndArithmetic),
            GateResult::silent(Gate::ResponseAudit),
        ]);
    }

    private static function forcedWin(): GateResults
    {
        return new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:a', 'pass'])),
            GateResult::silent(Gate::LossToPrevent),
            GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
            GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::None, [])),
        ]);
    }
}

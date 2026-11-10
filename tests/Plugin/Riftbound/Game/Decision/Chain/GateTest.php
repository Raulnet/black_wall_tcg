<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepOutcome;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\RefusalCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.12 — `Gate` et `GateResult`, les quatre portes et leurs réponses (guideline §7.1, `12-9-17` §8). Aucun
 * service : l'ordre des portes, les deux réponses d'un balayage, l'audit qui ne bloque pas, et « chacune muette avant
 * la précédente » tenu par construction. La frontière et l'absence de littéral numérique du dossier sont dans
 * {@see OptionTest}.
 */
final class GateTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Chain';
    private const RULEBOOK = __DIR__ . '/../../../../../../src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md';

    public function testTheGatesAreOrdered(): void
    {
        self::assertSame(
            ['forced_win', 'loss_to_prevent', 'legality_and_arithmetic', 'response_audit'],
            self::backingValues(Gate::class),
        );
        self::assertSame(Gate::LossToPrevent, Gate::ForcedWin->next());
        self::assertSame(Gate::LegalityAndArithmetic, Gate::LossToPrevent->next());
        self::assertSame(Gate::ResponseAudit, Gate::LegalityAndArithmetic->next());
        self::assertNull(Gate::ResponseAudit->next());
        self::assertSame(SweepGoal::OwnPoint, Gate::ForcedWin->sweepGoal());
        self::assertSame(SweepGoal::OpponentPoint, Gate::LossToPrevent->sweepGoal());
        self::assertNull(Gate::ResponseAudit->sweepGoal());
    }

    /** La troisième porte cite la règle du dernier point, et ce numéro existe au règlement. */
    public function testTheLegalityGateCitesTheFinalPointRule(): void
    {
        self::assertSame('473.1.b', Gate::LegalityAndArithmetic->rule());
        self::assertNull(Gate::ForcedWin->rule());
        self::assertNull(Gate::ResponseAudit->rule());
        $rulebook = (string) file_get_contents(self::RULEBOOK);
        self::assertMatchesRegularExpression('/^473\.1\.b\. .*Final Point|^473\.1\.b\. .*Victory Score/m', $rulebook);
    }

    /** RFT-IA-007 : trouvé ou non trouvé, jamais interrompu. */
    public function testASweepHasTwoOutcomesOnly(): void
    {
        self::assertSame(['found', 'not_found'], self::backingValues(SweepOutcome::class));
    }

    /** Aucun compteur de positions ni de profondeur dans la réponse d'un balayage : la source le dit. */
    public function testASweepResultCarriesNoSearchCounter(): void
    {
        $source = (string) file_get_contents(self::SOURCES . '/SweepResult.php');

        self::assertDoesNotMatchRegularExpression('/node|depth|max/i', $source);
        $literals = [];
        foreach (token_get_all(str_replace('declare(strict_types=1);', '', $source)) as $token) {
            if (is_array($token) && in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame([], $literals);
    }

    public function testASweepResult(): void
    {
        $found = SweepResult::found(SweepGoal::OwnPoint, ['move:a', 'pass'], 'runes');
        self::assertTrue($found->isFound());
        self::assertSame(
            [
                'outcome' => 'found',
                'goal' => 'own_point',
                'sequence' => ['move:a', 'pass'],
                'budget_spent' => 'runes',
                'reason' => null,
                'uncertain' => false,
            ],
            $found->toArray(),
        );

        $uncertain = SweepResult::notFound(SweepGoal::OpponentPoint, SweepResult::REASON_NO_GOAL_ACTION, null, true);
        self::assertFalse($uncertain->isFound());
        self::assertTrue($uncertain->uncertain);
        self::assertSame([], $uncertain->sequence);
    }

    /** @return iterable<string, array{\Closure(): mixed, string}> */
    public static function sweepRefusals(): iterable
    {
        yield 'found without sequence' => [
            static fn (): SweepResult => SweepResult::found(SweepGoal::OwnPoint, []),
            'carries the sequence',
        ];
        yield 'not found with sequence' => [
            static fn (): SweepResult => new SweepResult(
                SweepOutcome::NotFound,
                SweepGoal::OwnPoint,
                ['move:a'],
                null,
                SweepResult::REASON_NO_GOAL_ACTION,
                false,
            ),
            'carries no sequence',
        ];
        yield 'found with reason' => [
            static fn (): SweepResult => new SweepResult(
                SweepOutcome::Found,
                SweepGoal::OwnPoint,
                ['move:a'],
                null,
                SweepResult::REASON_NO_GOAL_ACTION,
                false,
            ),
            'carries no reason',
        ];
        yield 'unknown reason' => [
            static fn (): SweepResult => SweepResult::notFound(SweepGoal::OwnPoint, 'interrupted'),
            'Unknown reason',
        ];
        yield 'exhausted budget unnamed' => [
            static fn (): SweepResult => SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_BUDGET_EXHAUSTED),
            'names the dimension',
        ];
        yield 'inactive with budget' => [
            static fn (): SweepResult => SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE, 'runes'),
            'spent no budget',
        ];
        yield 'empty action id' => [
            static fn (): SweepResult => SweepResult::found(SweepGoal::OwnPoint, ['move:a', ' ']),
            'empty action id',
        ];
        yield 'uncertain and found' => [
            static fn (): SweepResult => new SweepResult(
                SweepOutcome::Found,
                SweepGoal::OpponentPoint,
                ['move:a'],
                null,
                null,
                true,
            ),
            'never found',
        ];
        yield 'uncertain own point' => [
            static fn (): SweepResult => SweepResult::notFound(
                SweepGoal::OwnPoint,
                SweepResult::REASON_NO_GOAL_ACTION,
                null,
                true,
            ),
            'Only the opponent point',
        ];
        yield 'uncertain and inactive' => [
            static fn (): SweepResult => SweepResult::notFound(
                SweepGoal::OpponentPoint,
                SweepResult::REASON_NOT_ACTIVE,
                null,
                true,
            ),
            'not active cannot be uncertain',
        ];
    }

    /** @param \Closure(): mixed $build */
    #[DataProvider('sweepRefusals')]
    public function testSweepRefusals(\Closure $build, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $build();
    }

    /** `ResponseAuditResult.php#ne-bloque-pas` — l'audit qualifie, il ne bloque jamais, incertain compris. */
    public function testTheAuditNeverBlocks(): void
    {
        self::assertSame(['none', 'limited', 'open', 'uncertain'], self::backingValues(ResponseClass::class));
        foreach (ResponseClass::cases() as $class) {
            self::assertFalse((new ResponseAuditResult($class, ['no ready rune']))->blocks(), $class->value);
        }
        self::assertFalse((new ResponseAuditResult(ResponseClass::None, []))->blocks());
    }

    public function testAnUncertainAuditSaysWhy(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('says what it could not read');

        new ResponseAuditResult(ResponseClass::Uncertain, []);
    }

    public function testALegalityResult(): void
    {
        self::assertSame(
            ['accepted' => true, 'refusal' => null, 'rule' => null],
            LegalityResult::accepted()->toArray(),
        );
        $refused = LegalityResult::refused(RefusalCode::CostNotPayable, '356.4');
        self::assertFalse($refused->accepted);
        self::assertSame(RefusalCode::CostNotPayable, $refused->refusal);

        $this->expectException(\InvalidArgumentException::class);
        new LegalityResult(true, RefusalCode::CostNotPayable, '356.4');
    }

    /** @return iterable<string, array{Gate, SweepResult|LegalityResult|ResponseAuditResult}> */
    public static function mismatches(): iterable
    {
        yield 'legality answered by a sweep' => [Gate::LegalityAndArithmetic, self::nothing(SweepGoal::OwnPoint)];
        yield 'forced win answered by an audit' => [Gate::ForcedWin, new ResponseAuditResult(ResponseClass::None, [])];
        yield 'audit answered by legality' => [Gate::ResponseAudit, LegalityResult::accepted()];
        yield 'forced win toward the opponent point' => [Gate::ForcedWin, self::nothing(SweepGoal::OpponentPoint)];
        yield 'loss to prevent toward our point' => [Gate::LossToPrevent, self::nothing(SweepGoal::OwnPoint)];
    }

    #[DataProvider('mismatches')]
    public function testAGateResultOfTheWrongTypeIsRefused(
        Gate $gate,
        SweepResult|LegalityResult|ResponseAuditResult $result,
    ): void {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('does not answer with');

        GateResult::spoke($gate, $result);
    }

    public function testNothingFoundLetsTheFirstTwoGatesSpeakOnly(): void
    {
        $results = new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE)),
            GateResult::spoke(Gate::LossToPrevent, self::nothing(SweepGoal::OpponentPoint)),
            GateResult::silent(Gate::LegalityAndArithmetic),
            GateResult::silent(Gate::ResponseAudit),
        ]);

        self::assertNull($results->decided());
        self::assertTrue($results->first(Gate::LegalityAndArithmetic)->silent);
        self::assertSame(
            ['forced_win', 'loss_to_prevent', 'legality_and_arithmetic', 'response_audit'],
            array_column($results->toArray(), 'gate'),
        );
        self::assertNull($results->toArray()[2]['result']);
        self::assertSame('473.1.b', $results->toArray()[2]['rule']);
    }

    /** ⚖️ E3-8 — une victoire trouvée, rejouée, auditée : la porte 2 se tait, la 1 a tranché, l'audit la qualifie. */
    public function testAForcedWinIsReplayedAndAudited(): void
    {
        $results = self::forcedWin(LegalityResult::accepted(), ResponseClass::Open);

        self::assertSame(Gate::ForcedWin, $results->decided());
        self::assertTrue($results->first(Gate::LossToPrevent)->silent);
        self::assertFalse($results->first(Gate::ResponseAudit)->silent);
        self::assertSame(
            ['class' => 'open', 'reasons' => ['ready rune']],
            $results->toArray()[3]['result'],
        );
    }

    /** Un refus du moteur ferme la porte : rien n'a tranché, et l'audit se tait. */
    public function testAnEngineRefusalClosesTheGate(): void
    {
        $results = self::forcedWin(LegalityResult::refused(RefusalCode::CostNotPayable, '356.4'), null);

        self::assertNull($results->decided());
        self::assertTrue($results->first(Gate::ResponseAudit)->silent);
    }

    public function testTheLossToPreventDecidesWhenItFindsTheOpponentPoint(): void
    {
        $results = new GateResults([
            GateResult::spoke(Gate::ForcedWin, self::nothing(SweepGoal::OwnPoint)),
            GateResult::spoke(Gate::LossToPrevent, SweepResult::found(SweepGoal::OpponentPoint, ['move:b'])),
            GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
            GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::None, [])),
        ]);

        self::assertSame(Gate::LossToPrevent, $results->decided());
    }

    /** @return iterable<string, array{list<GateResult>, string}> */
    public static function orderRefusals(): iterable
    {
        $first = GateResult::spoke(Gate::ForcedWin, self::nothing(SweepGoal::OwnPoint));
        $second = GateResult::spoke(Gate::LossToPrevent, self::nothing(SweepGoal::OpponentPoint));
        $third = GateResult::silent(Gate::LegalityAndArithmetic);
        $fourth = GateResult::silent(Gate::ResponseAudit);

        yield 'gate 2 before gate 1' => [[$second, $first, $third, $fourth], 'in order'];
        yield 'a gate missing' => [[$first, $second, $fourth], 'in order'];
        yield 'a gate twice' => [[$first, $first, $second, $third, $fourth], 'in order'];
        yield 'nothing' => [[], 'not nothing'];
        yield 'gate 2 speaks after a found in gate 1' => [
            [
                GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:a'])),
                $second,
                GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
                GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::None, [])),
            ],
            'loss_to_prevent speaks although',
        ];
        yield 'gate 1 silent' => [[GateResult::silent(Gate::ForcedWin), $second, $third, $fourth], 'is silent'];
        yield 'legality speaks with nothing found' => [
            [$first, $second, GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()), $fourth],
            'legality_and_arithmetic speaks although',
        ];
        yield 'legality silent after a found' => [
            [
                GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:a'])),
                GateResult::silent(Gate::LossToPrevent),
                $third,
                $fourth,
            ],
            'legality_and_arithmetic is silent',
        ];
    }

    /** @param list<GateResult> $results */
    #[DataProvider('orderRefusals')]
    public function testGateResultsAreMuteBeforeThePrevious(array $results, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new GateResults($results);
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

    private static function nothing(SweepGoal $goal): SweepResult
    {
        return SweepResult::notFound($goal, SweepResult::REASON_NO_GOAL_ACTION);
    }

    private static function forcedWin(LegalityResult $legality, ?ResponseClass $audit): GateResults
    {
        return new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:a', 'conquer:a'])),
            GateResult::silent(Gate::LossToPrevent),
            GateResult::spoke(Gate::LegalityAndArithmetic, $legality),
            null === $audit
                ? GateResult::silent(Gate::ResponseAudit)
                : GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult($audit, ['ready rune'])),
        ]);
    }
}

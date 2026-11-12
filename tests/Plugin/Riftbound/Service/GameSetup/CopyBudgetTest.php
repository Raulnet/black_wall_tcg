<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepOutcome;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Service\GameSetup\CopyBudget;
use PHPUnit\Framework\TestCase;

/**
 * **Le budget de copies d'une décision** (E3/3.5.1, ADR 0174) — `CopyBudget#ce-qui-compte` : la recherche est décomptée
 * et refusée à zéro, l'arrivée comptée jamais refusée, le rejeu décompté jamais refusé ; la première porte refusée est
 * celle que la trace et le journal nomment. Et la réponse d'un balayage au budget : `not_found`, jamais `found`.
 */
final class CopyBudgetTest extends TestCase
{
    public function testTheSearchIsRefusedAtZeroAndTheFirstRefusedGateIsNamed(): void
    {
        $budget = new CopyBudget(2);

        self::assertTrue($budget->spend(Gate::ForcedWin));
        self::assertTrue($budget->spend(Gate::ForcedWin));
        self::assertNull($budget->exhaustedAt(), 'reaching the budget without asking more is not exhausting it');
        self::assertFalse($budget->spend(Gate::LossToPrevent));
        self::assertFalse($budget->spend(Gate::ForcedWin));
        self::assertSame(Gate::LossToPrevent, $budget->exhaustedAt());
        self::assertSame(2, $budget->played());
    }

    public function testArrivalsAreCountedButNeverExhaustIt(): void
    {
        $budget = new CopyBudget(1);
        foreach (range(1, 12) as $ignored) {
            $budget->arrival();
        }

        self::assertTrue($budget->spend(Gate::ForcedWin), 'twelve arrivals leave the whole search budget');
        self::assertSame(13, $budget->played());
        self::assertNull($budget->exhaustedAt());
    }

    public function testTheReplayIsChargedButNeverRefused(): void
    {
        $budget = new CopyBudget(1);
        self::assertTrue($budget->spend(Gate::ForcedWin));
        $budget->replayed();
        $budget->replayed();
        $budget->knownState();

        self::assertNull($budget->exhaustedAt());
        self::assertSame(
            ['played' => 3, 'search' => 3, 'arrivals' => 0, 'budget' => 1, 'known_states' => 1, 'exhausted_at' => null],
            $budget->toArray(),
        );
        self::assertFalse($budget->spend(Gate::ForcedWin));
        self::assertSame('forced_win', $budget->toArray()['exhausted_at']);
    }

    public function testABudgetAllowsAtLeastOneCopy(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CopyBudget(0);
    }

    /** `CopyBudget#la-valeur` — un ordre de grandeur au-dessus des 6 à 18 copies de la 3.6 (et des 54 de la 3.7). */
    public function testTheValueIsAboveWhatNormalDecisionsPlay(): void
    {
        self::assertGreaterThanOrEqual(10 * 18, CopyBudget::PER_DECISION);
        self::assertSame(CopyBudget::PER_DECISION, (new CopyBudget())->copies);
    }

    /** `SweepResult#budget-de-copies` — non trouvé, dit, compté ; la clef n'existe que sous cette raison. */
    public function testAnExhaustedSweepIsNotFoundAndCarriesItsCopies(): void
    {
        $result = SweepResult::searchBudgetExhausted(SweepGoal::OpponentPoint, 200, true);

        self::assertFalse($result->isFound());
        self::assertTrue($result->isSearchBudgetExhausted());
        self::assertSame('search_budget_exhausted', $result->toArray()['reason']);
        self::assertSame(200, $result->toArray()['copies_played'] ?? null);
        self::assertTrue($result->uncertain);
        self::assertArrayNotHasKey(
            'copies_played',
            SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NO_GOAL_ACTION)->toArray(),
        );
    }

    public function testCopiesAreCarriedOnlyByAnExhaustedBudget(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SweepResult(
            SweepOutcome::NotFound,
            SweepGoal::OwnPoint,
            [],
            null,
            SweepResult::REASON_NO_GOAL_ACTION,
            false,
            3,
        );
    }
}

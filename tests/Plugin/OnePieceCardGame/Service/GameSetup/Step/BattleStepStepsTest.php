<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\BattleStepSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.2 (ADR 0477) — the battle's step crossed (`BattleStepSteps`) is served `battle_step {step, from}`,
 * last, without `partial`, on the ranks of real games of the protocol as a session writes them (`DraftRanks`): the
 * first rank of each case the closing measure of the E5/5.2 named — the step alone (Attack → Block, Attack → Counter,
 * Block → Counter), an effect that opens, one that closes, an outcome, a card an effect moves — found in the seventy
 * games, in their order (since one-piece E5/4.24.1 the first pair no longer plays them all). A rank that reaches the
 * End of the battle is not this one: `BattleEffectSteps` serves it (E5/5.2.3).
 */
final class BattleStepStepsTest extends TestCase
{
    private const string FIRST = 'black_teach_sabotee_yp_11_08_2026';

    private const string SECOND = 'koala_hand_cream_11_10_2026';

    /** The cases, by `PartialCause` and the steps left and reached. */
    private const array CASES = [
        'alone attack>block', 'alone attack>counter', 'alone block>counter', 'effect_opens attack>block',
        'effect_closes block>counter', 'outcome attack>counter', 'effect_opens +cards attack>block',
        'outcome +cards attack>counter',
    ];

    public function test_each_case_of_the_step_crossed_is_served_battle_step_last(): void
    {
        $found = [];
        foreach ($this->all() as $rank) {
            if (count($found) === count(self::CASES)) {
                break;
            }
            $case = self::case($rank);
            if (null === $case || isset($found[$case]) || !in_array($case, self::CASES, true)) {
                continue;
            }
            $moves = $rank->read();
            self::assertFalse($moves->partial, $rank->at);
            $last = $moves->moves[count($moves->moves) - 1];
            self::assertSame(StepMoveKind::BattleStep, $last->kind, $rank->at);
            self::assertSame(['step' => $rank->after->battle?->step->value,
                'from' => $rank->before->battle?->step->value], $last->fields, $rank->at);
            [$one, $other] = [$moves->served(new StepNames(0)), $moves->served(new StepNames(1))];
            self::assertSame($one[count($one) - 1], $other[count($other) - 1], $rank->at . ': both seats');
            self::assertSame(['kind' => 'battle_step', ...$last->fields], $one[count($one) - 1], $rank->at);
            self::assertCase($case, $moves->moves, $rank);
            $found[$case] = $rank->at;
        }
        self::assertSame(self::CASES, array_values(array_intersect(self::CASES, array_keys($found))));
    }

    public function test_a_rank_that_reaches_the_end_of_the_battle_or_changes_the_target_is_not_served_this_way(): void
    {
        $end = null;
        foreach ($this->ranks('robin_dalen_11_12_2026', [8]) as $rank) {
            if ('effect_opens +cards counter>end' === self::case($rank)) {
                $end = $rank;
                break;
            }
        }
        self::assertNotNull($end);
        self::assertNull(BattleStepSteps::imposed($end->before, $end->after, $end->texts, $end->power), $end->at);
        self::assertFalse($end->read()->partial, $end->at . ': served by `BattleEffectSteps` since E5/5.2.3');

        $alone = null;
        foreach ($this->ranks(self::SECOND, [1]) as $rank) {
            if ('alone attack>counter' === self::case($rank)) {
                $alone = $rank;
                break;
            }
        }
        self::assertNotNull($alone);
        $after = $alone->after->toArray();
        self::assertIsArray($after['battle']);
        $after['battle']['target'] = $alone->after->battle?->attacker;
        $moved = GameState::fromArray($after);
        self::assertNull(BattleStepSteps::imposed($alone->before, $moved, $alone->texts), $alone->at . ', arranged');
    }

    /** @param list<StepMove> $moves */
    private static function assertCase(string $case, array $moves, DraftRank $rank): void
    {
        $kinds = array_map(static fn (StepMove $move): string => $move->kind->value, $moves);
        if (str_starts_with($case, 'alone')) {
            self::assertSame(['battle_step'], $kinds, $rank->at);
            self::assertFalse($rank->plain()->partial, $rank->at . ', without the artefacts');

            return;
        }
        self::assertTrue($rank->plain()->partial, $rank->at . ': its effect is read in the artefacts');
        if (str_contains($case, '+cards')) {
            $cards = array_filter($moves, static fn (StepMove $move): bool => StepMoveKind::Move === $move->kind);
            self::assertNotSame([], $cards, $rank->at);
            self::assertSame(['draw'], array_values(array_unique(array_map(
                static fn (StepMove $move): ?string => $move->verb,
                $cards,
            ))), $rank->at);
        }
        if (!str_starts_with($case, 'effect_closes')) {
            self::assertContains('effect', $kinds, $rank->at);
        }
    }

    /** The case of a rank of the genre `imposed:battle_step`, null for any other. */
    private static function case(DraftRank $rank): ?string
    {
        if ('imposed:battle_step' !== StepGenre::of($rank->before, $rank->after, $rank->fact)) {
            return null;
        }
        [, $cause] = PartialCause::of($rank);

        return substr($cause, strlen('imposed:battle_step · ')) . ' ' . $rank->before->battle?->step->value . '>'
            . $rank->after->battle?->step->value;
    }

    /**
     * Each rank of the seventy games, in the order `DraftRanks::games()` names them — the first of each case is taken.
     *
     * @return \Generator<int, DraftRank>
     */
    private function all(): \Generator
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach (DraftRanks::games() as $name => [$first, $second, $seed]) {
            foreach (DraftRanks::game($first, $second, $seed) as $index => [$before, $after, $fact]) {
                yield new DraftRank(sprintf('%s, rank %d', $name, $index + 1), $before, $after, $fact, $power, $texts);
            }
        }
    }

    /**
     * @param list<int> $seeds
     *
     * @return \Generator<int, DraftRank> each rank of the games of `FIRST` against `$second`
     */
    private function ranks(string $second, array $seeds): \Generator
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach ($seeds as $seed) {
            foreach (DraftRanks::game(self::FIRST, $second, $seed) as $index => [$before, $after, $fact]) {
                $at = sprintf('%s / %s #%d, rank %d', self::FIRST, $second, $seed, $index + 1);
                yield new DraftRank($at, $before, $after, $fact, $power, $texts);
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\RequestSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.1 (ADR 0475 point 1) — the imposed rank that only poses the next request (`RequestSteps`) is served
 * by an empty list, without `partial`, on the ranks of real games of the protocol as a session writes them
 * (`DraftRanks`): the first such rank after each of the six facts the closing measure of the E5/5.2 named — `give_don`,
 * `counter`, `play_card`, `block`, `respond_to_effect`, `discard_character` — found in four games of the first pair
 * (seeds 1 to 4, where the measure of the 5.2 placed one of each). An imposed rank where anything else changed is not
 * served this way: a real one (the battle's step crossed) and an arranged one (a counter of the state moved).
 */
final class RequestStepsTest extends TestCase
{
    private const string FIRST = 'black_teach_sabotee_yp_11_08_2026';

    private const string SECOND = 'koala_hand_cream_11_10_2026';

    private const array AFTER = ['give_don', 'counter', 'play_card', 'block', 'respond_to_effect',
        'discard_character'];

    public function test_the_rank_that_only_poses_the_request_is_served_empty_after_each_of_the_six_facts(): void
    {
        $found = [];
        foreach ($this->ranks() as [$rank, $previous]) {
            if ('imposed:request' !== StepGenre::of($rank->before, $rank->after, $rank->fact)
                || isset($found[$previous]) || !in_array($previous, self::AFTER, true)) {
                continue;
            }
            self::assertNotSame($rank->before->pending?->toArray(), $rank->after->pending?->toArray(), $rank->at);
            self::assertSame([], RequestSteps::imposed($rank->before, $rank->after), $rank->at);
            $moves = $rank->read();
            self::assertFalse($moves->partial, $rank->at);
            self::assertSame([], $moves->moves, $rank->at);
            self::assertSame([], $moves->served(new StepNames(null)), $rank->at);
            self::assertFalse($rank->plain()->partial, $rank->at . ', without the artefacts');
            $found[$previous] = $rank->at;
        }
        self::assertSame(self::AFTER, array_values(array_intersect(self::AFTER, array_keys($found))));
    }

    public function test_an_imposed_rank_where_something_else_changes_is_not_served_this_way(): void
    {
        $request = null;
        $step = null;
        foreach ($this->ranks() as [$rank]) {
            $genre = StepGenre::of($rank->before, $rank->after, $rank->fact);
            $request ??= 'imposed:request' === $genre ? $rank : null;
            $step ??= 'imposed:battle_step' === $genre ? $rank : null;
            if (null !== $request && null !== $step) {
                break;
            }
        }
        self::assertNotNull($request);
        self::assertNotNull($step);

        self::assertNull(RequestSteps::imposed($step->before, $step->after), $step->at . ': the battle step crossed');
        self::assertNotSame([], $step->read()->moves, $step->at . ': served by its `battle_step` (E5/5.2.2)');

        $after = $request->after->toArray();
        $after['policyPicks'] = [$after['policyPicks'][0] + 1, $after['policyPicks'][1]];
        $moved = GameState::fromArray($after);
        self::assertNull(RequestSteps::imposed($request->before, $moved), $request->at . ': a counter moved too');
        $arranged = new DraftRank($request->at, $request->before, $moved, null, $request->power, $request->texts);
        self::assertTrue($arranged->read()->partial, $request->at . ', arranged');
        self::assertNull(RequestSteps::imposed($request->before, $request->before), 'nothing changed at all');
    }

    /** @return \Generator<int, array{DraftRank, string|null}> each rank of the four games, and the fact before it */
    private function ranks(): \Generator
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        for ($seed = 1; $seed <= 4; ++$seed) {
            $previous = null;
            foreach (DraftRanks::game(self::FIRST, self::SECOND, $seed) as $index => [$before, $after, $fact]) {
                $at = sprintf('%s / %s #%d, rank %d', self::FIRST, self::SECOND, $seed, $index + 1);
                yield [new DraftRank($at, $before, $after, $fact, $power, $texts), $previous];
                $previous = $fact->kind ?? $previous;
            }
        }
    }
}

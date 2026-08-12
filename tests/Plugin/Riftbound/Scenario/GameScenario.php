<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;

/**
 * One replayable scenario: **seed + decks + an ordered list of intents**, and what the engine is
 * expected to answer — the suite of step identifiers, and the facts the final state must hold.
 *
 * **It is data, and that is the whole design.** `.agent/roadmap.md` asks for a scenario test that
 * catches a skipped position of a turn, and the only way that test stays worth writing is if every
 * later slice (02 to 06) can add its own scenario by adding *one value* rather than one method of
 * a hundred lines. So a scenario declares nothing about how to run a game: the runner knows that,
 * and knows it once.
 *
 * **Decks and policies arrive as closures, not as objects**, for a reason the determinism test
 * would otherwise silently lose: it runs the same scenario twice, and reusing one `Deck` instance
 * across both runs would prove that a game replays from *the same objects* rather than from the
 * same *seed*. Rebuilding them is what makes the second run a genuine second run.
 */
final readonly class GameScenario
{
    /**
     * @param \Closure(): array{Deck, Deck}          $decks         seat 0's list, then seat 1's — the
     *                                                              order `RiftboundGameSetup` takes them in,
     *                                                              which is not the turn order (rule 115
     *                                                              draws that from the seed)
     * @param \Closure(): array<int, MulliganPolicy> $mulligans     seat index => how it answers rule 117;
     *                                                              empty means nobody is asked and setup
     *                                                              stops at 116, which leaves the turn
     *                                                              engine with nothing to walk (rule 118)
     * @param list<array{seat: int, action: string}> $intents       what a seat decides when the engine
     *                                                              stops and waits, in the order it is
     *                                                              asked. The run ends at the first
     *                                                              question this list does not answer
     * @param list<string>                           $expectedSteps the identifiers of every step the run
     *                                                              must take, in order — written by hand
     *                                                              from rules 315-317, never derived
     * @param array<string, mixed>                   $expectedFacts the facts of the final state, by the
     *                                                              keys `GameScenarioRunner` produces.
     *                                                              Partial on purpose: a scenario locks
     *                                                              what it is about
     */
    public function __construct(
        public int $seed,
        public \Closure $decks,
        public \Closure $mulligans,
        public array $intents,
        public array $expectedSteps,
        public array $expectedFacts = [],
    ) {
    }
}

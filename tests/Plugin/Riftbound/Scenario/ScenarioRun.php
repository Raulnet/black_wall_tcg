<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

/**
 * What running a scenario produced: the steps it took, the state it stopped in, and that state
 * verbatim.
 *
 * **`facts` and `payload` are the same state read twice, and both are needed.** `payload` is the
 * serialized `Boardgame` — exhaustive, so nothing can differ between two runs without it saying
 * so, and unreadable, so it can only ever say *that* they differ. `facts` is a small structured
 * digest — turn, phase, seats, zone sizes, points — which a failure prints as a diff naming the
 * key that moved. Asserting the digest first and the payload second is what turns "the replay
 * diverged" into "seat 1's Rune Deck has 9 cards and should have 10".
 *
 * A hash of the state would have been shorter and would have answered only the first question.
 */
final readonly class ScenarioRun
{
    /**
     * @param list<string>         $steps
     * @param array<string, mixed> $facts
     * @param string               $payload `json_encode` of the `Boardgame` the run stopped in
     */
    public function __construct(
        public array $steps,
        public array $facts,
        public string $payload,
    ) {
    }
}

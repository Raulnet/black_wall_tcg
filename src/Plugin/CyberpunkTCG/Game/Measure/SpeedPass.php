<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

/**
 * One pass of [`EngineSpeed`](EngineSpeed.php#ce-qui-est-compte): the number of games, the three durations in
 * nanoseconds — the setups only, the whole games, the replays of their facts —, and what the whole games counted.
 */
final readonly class SpeedPass
{
    public function __construct(
        public int $games,
        public int $setupNs,
        public int $gameNs,
        public int $replayNs,
        public int $facts,
        public int $steps,
    ) {
    }

    /** Whole games per second, the setup included in each (a whole game starts at the origin). */
    public function gamesPerSecond(): float
    {
        return 0 === $this->gameNs ? 0.0 : $this->games / ($this->gameNs / 1e9);
    }

    /** Milliseconds per game of the duration given, in nanoseconds over the whole pass. */
    public function perGame(int $nanoseconds): float
    {
        return 0 === $this->games ? 0.0 : $nanoseconds / 1e6 / $this->games;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * One pass of [`NativeGameSpeed`](NativeGameSpeed.php#ce-qui-est-compte): the number of games, the three durations in
 * nanoseconds — the engine alone, the service alone, the game as PHP sees it —, and the facts of the games.
 */
final readonly class NativeSpeedPass
{
    public function __construct(
        public int $games,
        public int $engineNs,
        public int $serviceNs,
        public int $phpNs,
        public int $facts,
    ) {
    }

    /** Whole games per second at the duration given, in nanoseconds over the whole pass. */
    public function gamesPerSecond(int $nanoseconds): float
    {
        return 0 === $nanoseconds ? 0.0 : $this->games / ($nanoseconds / 1e9);
    }

    /** Milliseconds per game of the duration given, in nanoseconds over the whole pass. */
    public function perGame(int $nanoseconds): float
    {
        return 0 === $this->games ? 0.0 : $nanoseconds / 1e6 / $this->games;
    }
}

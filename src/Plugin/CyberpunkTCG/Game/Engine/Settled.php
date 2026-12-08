<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Setup\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/** The imposed steps taken until the state rests — a request open, or the first turn begun — and that state. */
final readonly class Settled
{
    /** @param list<StepTaken> $steps in the order taken */
    public function __construct(
        public array $steps,
        public GameState $state,
    ) {
    }
}

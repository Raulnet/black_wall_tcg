<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What a trigger met left — cyberpunk E8/2.12: the state with the effects it made pending, how many, and whether a
 * line on that trigger was left skipped (`Turn\SkippedEffect`, ADR 0692).
 */
final readonly class Pended
{
    public function __construct(public GameState $state, public int $count, public bool $left)
    {
    }
}

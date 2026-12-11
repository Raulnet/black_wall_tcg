<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What a trigger keyword met left — cyberpunk E8/2.13 ([`Triggering`](Triggering.php#les-declencheurs)): the state
 * with the effects made pending, how many, and the effects left skipped. A gesture that made one pending or more
 * closes its request: no game action until they are resolved (10.11.1).
 */
final readonly class Reached
{
    /** @param list<SkippedEffect> $skipped */
    public function __construct(public GameState $state, public int $count, public array $skipped)
    {
    }

    /** This, then `$next` met on its state (E8/2.18: one gesture, several triggers met in turn). */
    public function then(?self $next): self
    {
        return null === $next ? $this : new self(
            $next->state,
            $this->count + $next->count,
            [...$this->skipped, ...$next->skipped],
        );
    }

    /** The state, its request closed when an effect is pending (10.11.1) — kept as it is otherwise. */
    public function closed(): GameState
    {
        return $this->count > 0 ? $this->state->withRequest(null) : $this->state;
    }
}

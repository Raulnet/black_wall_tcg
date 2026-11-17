<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * THE PLACE of the effects in progress with their duration (E5-5) — empty, and typed.
 *
 * Fiche 3.1 gives an effect its shape (what it modifies, its source, its duration: `this_turn` ending at the End
 * phase 6.6.1, `this_battle`, the opponent's next turn…). Until then nothing produces one, so a payload that carries
 * any is refused on re-read rather than silently dropped.
 */
#[Draft]
final readonly class ActiveEffects
{
    public function isEmpty(): bool
    {
        return true;
    }

    /** @return list<never> */
    public function toArray(): array
    {
        return [];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        if ([] !== $data) {
            throw new \InvalidArgumentException('No effect in progress has a shape before fiche 3.1.');
        }

        return new self();
    }
}

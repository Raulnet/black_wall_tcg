<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A game being played, in memory: its recorded state and, BESIDE it, the payment buffer.
 *
 * The Draft runs in memory (E5-1), so the transient buffer is a field of the running game (E5-3) rather than of the
 * state: `$state` is what a snapshot would keep and what replaying the facts rebuilds; `$buffer` is what only the
 * server holds between two calls. Leaving the Draft gives the buffer a volatile slot without history.
 */
#[Draft]
final readonly class LiveGame
{
    public function __construct(
        public GameState $state,
        public PaymentBuffer $buffer = new PaymentBuffer(),
    ) {
    }

    public function withState(GameState $state): self
    {
        return new self($state, $this->buffer);
    }

    public function withBuffer(PaymentBuffer $buffer): self
    {
        return new self($this->state, $buffer);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A game being played, in memory: its recorded state, the facts that made it, and, BESIDE them, the payment buffer.
 *
 * The Draft runs in memory (E5-1), so the transient buffer is a field of the running game (E5-3) rather than of the
 * state: `$state` is what a snapshot would keep and what replaying `$log` rebuilds; `$buffer` is what only the server
 * holds between two calls. Leaving the Draft gives the buffer a volatile slot without history.
 *
 * <a id="deux-chemins"></a>
 * **The state changes only by a fact**, on two paths: `record()` — any fact, a `give_don` among them, or a play a CPU
 * seat decides with its payment (it never decides a DON!! gesture, ADR 0224) — and `pay()`, which settles the buffer
 * into its one fact and records it. A gesture of the buffer (`openPayment`, `engage`, `disengage`, `abandonPayment`)
 * changes the buffer only: no fact, no state. `record()` leaves the buffer as it is; `pay()` checks its DON!! again.
 */
#[Draft]
final readonly class LiveGame
{
    public FactLog $log;

    /** @param FactLog|null $log the facts that made `$state` from their origin; none: `$state` IS the origin */
    public function __construct(
        public GameState $state,
        public PaymentBuffer $buffer = new PaymentBuffer(),
        ?FactLog $log = null,
    ) {
        $this->log = $log ?? new FactLog($state);
    }

    public function withBuffer(PaymentBuffer $buffer): self
    {
        return new self($this->state, $buffer, $this->log);
    }

    public function record(Fact $fact, FactApplier $rules): self
    {
        return new self($rules->apply($this->state, $fact), $this->buffer, $this->log->append($fact));
    }

    /** @param list<string> $about */
    public function openPayment(Fact $for, int $dueRest, int $dueReturn = 0, int $cardsDue = 0, array $about = []): self
    {
        return $this->withBuffer($this->buffer->open($for, $dueRest, $dueReturn, $cardsDue, $about));
    }

    public function engage(string $donId, PaymentMode $mode): self
    {
        return $this->withBuffer($this->buffer->engage($this->state, $donId, $mode));
    }

    public function disengage(string $donId): self
    {
        return $this->withBuffer($this->buffer->disengage($donId));
    }

    public function abandonPayment(): self
    {
        return $this->withBuffer(new PaymentBuffer());
    }

    /** The payment made: the buffer empties and its ONE fact is recorded. */
    public function pay(FactApplier $rules): self
    {
        $fact = $this->buffer->settle($this->state);

        return (new self($this->state, new PaymentBuffer(), $this->log))->record($fact, $rules);
    }

    /**
     * Back to the recorded state after the first `$facts` facts: replayed, and the buffer LOST (ADR 0224). Replayed
     * as such, never advanced: `Referee::rewind()` is the one a game goes back through (zero facts → the first request).
     */
    public function rewind(int $facts, FactApplier $rules): self
    {
        $log = $this->log->upTo($facts);

        return new self($log->replay($rules), new PaymentBuffer(), $log);
    }

    /**
     * What every call serves, the same to BOTH seats (no projection in the Draft, E5-7): the state, and beside it the
     * payment in progress — two forms, the second never inside the first.
     *
     * @return array{state: array<string, mixed>, payment: array<string, mixed>}
     */
    public function served(): array
    {
        return ['state' => $this->state->toArray(), 'payment' => $this->buffer->toArray()];
    }
}

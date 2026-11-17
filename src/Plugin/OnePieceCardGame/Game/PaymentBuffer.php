<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

/**
 * THE PLACE of the payment in progress (ADR 0224, E5-3) — the DON!! a seat is engaging to pay a cost, before the
 * payment is made.
 *
 * Held by the server and shown to BOTH seats on every call, so that the screen can show the DON!! being rested; never
 * in a serialised state, a snapshot or the log. Returning to a recorded state loses it, on purpose: no payment had
 * happened. When the payment is made, the buffer is emptied and ONE fact is written — the play with its payment, a
 * number (fiche 1.2). Giving a DON!! (6.5.5) never goes through it: that is an action, recorded as a fact.
 *
 * Empty and without producer until fiche 1.2, which gives it its gestures and their checks (only an active DON!! of
 * the cost area can be engaged, 3.9.2, 8.3.1.5). It names DON!! by identity (`DonCard`), since the screen shows WHICH
 * cards are rested.
 */
#[Draft]
final readonly class PaymentBuffer
{
    /** @param list<string> $engaged ids of the DON!! engaged, in the order they were engaged */
    public function __construct(
        public array $engaged = [],
    ) {
    }

    public function isEmpty(): bool
    {
        return [] === $this->engaged;
    }

    /** @return array{engaged: list<string>} what both seats are served, beside — never inside — the state */
    public function toArray(): array
    {
        return ['engaged' => $this->engaged];
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

/**
 * Why {@see OnePieceDeckMutator} refused a write — one-piece E2/3.4. A closed vocabulary of the plugin.
 *
 * The value is a **stable code**, the one the builder's API (E2/4.2) returns: the first two are about WHO may write
 * (403), the others about WHAT is written (422). The message is for a reader; the code is what a caller branches on.
 *
 * None of these is a construction rule: the mutator refuses only what it cannot write at all. A fifth copy, a card the
 * Leader's colours exclude, a deck of 49 — all are written, and the legality (3.1) says they fail.
 */
enum OnePieceDeckMutationRefusal: string
{
    /** The deck is rebuilt from `Resources/Decks/` on every import: an edit would be reverted without a trace. */
    case ImportedDeck = 'imported_deck';

    /** The deck belongs to another player. */
    case NotYours = 'not_yours';

    /** A quantity below zero; zero removes the card. */
    case NegativeQuantity = 'negative_quantity';

    /** No base printing of this number in the deck's game — unknown, or printed only in parallel (ADR 0196 §3). */
    case UnknownCard = 'unknown_card';

    /** A Leader is placed by the Leader operation, never by a quantity (5.1.2: exactly one Leader card). */
    case LeaderByQuantity = 'leader_by_quantity';

    /** Only a card of category Leader goes in the Leader section (2.2.3). */
    case NotALeader = 'not_a_leader';

    /** The HTTP status the API gives this refusal: 403 for who writes, 422 for what is written. */
    public function httpStatus(): int
    {
        return match ($this) {
            self::ImportedDeck, self::NotYours => 403,
            default => 422,
        };
    }

    /** The rule the refusal leans on, when one exists — the first two are about the deck, not the game. */
    public function rule(): ?string
    {
        return match ($this) {
            self::LeaderByQuantity => '5.1.2',
            self::NotALeader => '2.2.3',
            default => null,
        };
    }
}

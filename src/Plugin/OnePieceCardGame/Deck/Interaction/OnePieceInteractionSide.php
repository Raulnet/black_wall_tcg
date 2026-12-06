<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

/**
 * The side of a demand — one-piece E8/2.1, the four `sides` of `Resources/Dictionary/interactions.json`
 * (`document/deck-analyse/interactions.md#cotes`).
 *
 * - `Own`: the player's — « your Characters », « from your hand », « If you have »;
 * - `Unsided`: no side named — « If there is a Character with a cost of 12 or more »; the screen marks it « Your
 *   opponent can also fill it » (ADR 0616);
 * - `Self`: the card feeds itself — `owner: this`, `[DON!! xN]`, `[On K.O.]`; no characteristic key, the rule feeds it
 *   (ADR 0614);
 * - `Opponent`: the opponent's — « your opponent's Characters », « your opponent has » (ADR 0615).
 */
enum OnePieceInteractionSide: string
{
    case Own = 'own';
    case Unsided = 'unsided';
    case Self = 'self';
    case Opponent = 'opponent';
}

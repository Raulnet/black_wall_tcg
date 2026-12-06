<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction;

/**
 * A demand the index does not turn into a key — one-piece E8/2.1. Never guessed: named with its form, where the
 * CardAst carries it, its English text and a detail.
 *
 * - `description_unread`: a description {@see \App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription::unread()}
 *   does not read (`filter:has_counter`…) — no card can be said to answer it, as in the KPI;
 * - `leader_condition_unread`: a Leader leaf on a form the KPI `leader_conditions` does not read (its power, its
 *   state) — the `withoutKey` entry of the dictionary; the read leaves of the same condition still make their key
 *   (ADR 0621, OP09-017);
 * - `opponent_characteristic`: a printed characteristic of an opponent's card (type, name…) — the `withoutKey` entry;
 * - `absence`: a condition of absence (« if you have no other [King] »), which asks that a card NOT be there;
 * - `outside_vocabulary`: a form the dictionary does not declare on this side (`given_don` of the player's Characters,
 *   the opponent's high Life, a state other than rested).
 */
final readonly class OnePieceInteractionUnread
{
    public const string DESCRIPTION = 'description_unread';
    public const string LEADER_FORM = 'leader_condition_unread';
    public const string OPPONENT_CHARACTERISTIC = 'opponent_characteristic';
    public const string ABSENCE = 'absence';
    public const string OUTSIDE = 'outside_vocabulary';

    public function __construct(
        public string $reason,
        public string $form,
        public string $detail,
        public string $printed,
        public string $effect,
        public string $node,
    ) {
    }
}

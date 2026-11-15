<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck;

/**
 * The sections of a One Piece deck list, a closed vocabulary of the plugin — one-piece E2/1.2.
 *
 * The value is what `DeckCard::$section` stores: the Core keeps that column an opaque string, and this enum is the
 * closed list the plugin accepts in it. Règles complètes 5.1.2: « Chaque joueur a besoin d'exactement 1 carte Leader,
 * d'un deck de 50 cartes et d'un deck DON!! de 10 cartes ». Three things are prepared (5.1.1), and only two are
 * composed by a list:
 *
 * - `leader` — the one Leader card (5.1.2, placed in the Leader area by 5.2.1.3);
 * - `main` — the deck itself, Personnage, Événement and Lieu cards (5.1.2.1).
 *
 * **The DON!! deck is not a section** (⚖️ E2-2, ADR 0193): it is ten DON!! cards for every player, a fact of the game
 * that no list composes, so no `DeckCard` row ever carries it. Its size is {@see self::DON_DECK_SIZE}.
 *
 * The label is on the enum, unlike the card vocabularies of `Entity/` whose words live in `Query/OnePieceLabels`: those
 * enums are stored characteristics of a card, this one is the deck list's own vocabulary, and its label is the name
 * the rules give each part (5.1.2) wherever a deck is shown.
 */
enum OnePieceDeckSection: string
{
    /** 5.1.2 — exactly one card, whose category is Leader (2.2.3). */
    case Leader = 'leader';

    /** 5.1.2, 5.1.2.1 — the deck: Personnage, Événement and Lieu cards. */
    case Main = 'main';

    /**
     * 5.1.2 — « un deck DON!! de 10 cartes ». A fact of the game, never composed by a list (⚖️ E2-2).
     */
    public const DON_DECK_SIZE = 10;

    public function label(): string
    {
        return match ($this) {
            self::Leader => 'Leader',
            self::Main => 'Deck',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame;

/**
 * **The One Piece Card Game's row in the `game` table** — its slug (ADR 0179) and its name, written once for the
 * plugin (one-piece E1/4.2): the rules import, the cards import, the game creation and the catalogue all read them
 * here, so the command that finds the row and the one that creates it can never disagree on which row it is.
 */
final class OnePieceGame
{
    public const SLUG = 'one_piece';

    public const NAME = 'One Piece Card Game';
}

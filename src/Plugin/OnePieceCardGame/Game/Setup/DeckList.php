<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A deck as 5.2.1.1 presents it, CHECKED against 5.1.2: its name, its one Leader, its fifty card numbers in list
 * order (one entry per copy, in the order of the list's first line for each number). Built only by `DeckCheck`.
 *
 * The DON!! deck is not in it: ten DON!! are a fact of the game (5.1.2), never a line of a list.
 */
#[Draft]
final readonly class DeckList
{
    /** @param list<string> $deck */
    public function __construct(
        public string $name,
        public string $leader,
        public array $deck,
    ) {
    }
}

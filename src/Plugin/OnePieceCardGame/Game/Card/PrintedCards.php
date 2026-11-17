<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * THE PORT from the engine to the card corpus: a printed characteristic, by card number, without a database.
 *
 * <a id="le-port"></a>
 * The engine runs in memory (E5-1) and a state names a card by its number only (`CardInstance::$cardNumber`): every
 * rule that needs what a card prints — the Life of a Leader (5.2.1.7), and later its cost, its power, its category,
 * its Counter — reads it through this one interface. The tracked corpus is its implementation (`TrackedCorpus`).
 *
 * An unknown number THROWS: a game is built only from lists whose every number exists (5.2.1.1).
 */
#[Draft]
interface PrintedCards
{
    public function card(string $number): PrintedCard;

    public function knows(string $number): bool;
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The four RAM colors of Cyberpunk TCG — cyberpunk E4/2.2. Rule 3.20.4: « *By default, decks have a RAM Limit of 0
 * in all colors (0 Red, 0 Green, 0 Blue, and 0 Yellow)* » — the rule lists the four, and the value is the corpus's
 * `color` field as printed (`Red`, `Green`, `Blue`, `Yellow`, the only four values of the 154 cards).
 */
enum CyberpunkColor: string
{
    case Red = 'Red';
    case Green = 'Green';
    case Blue = 'Blue';
    case Yellow = 'Yellow';
}

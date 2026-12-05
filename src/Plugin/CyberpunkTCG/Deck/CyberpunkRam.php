<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * A RAM value — cyberpunk E4/2.2. Rule 3.20.1: « *A RAM value consists of a number and a color. (i.e. "2 Red," "6
 * Yellow," etc.)* ». Its color is the card's color (3.20.1.2: the RAM color is shown by the symbol's corners « *as
 * well as the card's border color* »), which is how the corpus carries it: a `color` and a `ram` number.
 *
 * A card that prints no RAM has no `CyberpunkRam` at all (`null`), never a RAM of 0: the two say different things.
 */
final readonly class CyberpunkRam
{
    public function __construct(public CyberpunkColor $color, public int $amount)
    {
        if ($amount < 0) {
            throw new \InvalidArgumentException(sprintf('A RAM value is never negative, %d given.', $amount));
        }
    }
}

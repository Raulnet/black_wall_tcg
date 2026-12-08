<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Deck;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Game\Card\PrintedCard;

/**
 * One line of a deck list resolved to its card — cyberpunk E8/2.2: its number in the list, its section (`legends` or
 * `main`; the sideboard is never resolved, ADR 0664), its quantity and the printed card it names.
 */
final readonly class DeckLine
{
    public function __construct(
        public int $lineNumber,
        public CyberpunkDeckSection $section,
        public int $quantity,
        public PrintedCard $card,
    ) {
    }
}

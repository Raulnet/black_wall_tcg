<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * A Riftbound deck read once, in the shape the KPI need: the drawable main deck on one
 * side, the separate rune deck on the other.
 *
 * The split matters — rule 103.3 makes the rune deck a second, independent 12-card pile,
 * so a rune is never a card you could have drawn, and a main deck card is never a rune
 * you could have channelled. Every KPI reasons on one population or the other, never on
 * the deck as a whole.
 *
 * Cards are keyed by `Card::getOriginId()`, which is also how the payloads are keyed.
 */
final readonly class RiftboundDeckComposition
{
    /**
     * Drawable cards are keyed by origin id; `$mainDeckSize` counts copies (rule 103.2:
     * at least 40), `$runeSplit` maps a domain origin id to its runes, and
     * `$runeDeckSize` is the pile of rule 103.3.a: exactly 12.
     *
     * @param array<string, array{card: CardRiftbound, quantity: int}> $mainCards
     * @param array<string, int>                                       $runeSplit
     */
    public function __construct(
        public array $mainCards,
        public int $mainDeckSize,
        public array $runeSplit,
        public int $runeDeckSize,
        public ?CardRiftbound $championLegend = null,
        public ?CardRiftbound $chosenChampion = null,
    ) {
    }
}

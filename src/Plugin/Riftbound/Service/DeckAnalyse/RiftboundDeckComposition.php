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
     * `$sideboardCards` is **not a population**: no KPI reads it, nothing is ever drawn
     * from it. It is carried here only so a caller-declared substitution can be checked
     * against what the deck actually holds in reserve
     * (`RiftboundSideboardSubstitution`) — an unchecked substitution would silently
     * analyse a deck the player could not build.
     *
     * `$battlefields` is not a population either: a Battlefield is never drawn and never
     * channelled. It is carried because rule 485.5 still makes it a random draw — one of the
     * three provided is selected at setup — and `RiftboundBoardKpi::battlefieldSelection()`
     * is what turns that into a weight instead of an assumption.
     *
     * `$runeCards` holds the same pile as `$runeSplit`, keyed by card rather than by
     * colour. No KPI reads it — a rune is only ever a colour to them, which is why
     * `$runeSplit` exists — but the composition snapshot stored on a `DeckAnalyse` has to
     * name the actual cards, and a colour count cannot be turned back into them.
     *
     * @param array<string, array{card: CardRiftbound, quantity: int}> $mainCards
     * @param array<string, int>                                       $runeSplit
     * @param array<string, array{card: CardRiftbound, quantity: int}> $runeCards
     * @param array<string, array{card: CardRiftbound, quantity: int}> $sideboardCards
     * @param array<string, array{card: CardRiftbound, quantity: int}> $battlefields
     */
    public function __construct(
        public array $mainCards,
        public int $mainDeckSize,
        public array $runeSplit,
        public int $runeDeckSize,
        public ?CardRiftbound $championLegend = null,
        public ?CardRiftbound $chosenChampion = null,
        public array $sideboardCards = [],
        public array $battlefields = [],
        public array $runeCards = [],
    ) {
    }
}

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
     * Drawable cards are keyed by origin id; `$runeSplit` maps a domain origin id to its
     * runes, and `$runeDeckSize` is the pile of rule 103.3.a: exactly 12.
     *
     * **`$mainDeckSize` is the one drawable population of this plugin, and it is 39, not 40.**
     * Rule 103.2 builds a Main Deck of at least 40 cards *including* the Chosen Champion, but
     * 103.2.a.1 sets that copy aside in the Champion Zone before the first draw: it is never
     * in the pile, and a hypergeometric drawing from 40 would be answering a question no game
     * ever asks. The exclusion is structural rather than subtracted — the deck lists give the
     * Champion its own section (`RiftboundDeckListParser::SECTIONS['champion']`), and only the
     * `maindeck` section feeds this counter — so there is no "minus one" anywhere to forget.
     * A second copy of the same card listed in the main deck is counted, and correctly so: it
     * is drawn like any other.
     *
     * Every KPI samples this number or `$runeDeckSize`, never a population of its own, and
     * `RiftboundDrawablePopulationTest` enforces exactly that by watching each
     * `Hypergeometric` call of every public KPI method — including those of a KPI that does
     * not exist yet.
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

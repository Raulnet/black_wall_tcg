<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckImport;

/**
 * Why the importer refuses a Cyberpunk deck list — cyberpunk E4/3.2. A closed list; one of them refuses the WHOLE list,
 * a deck is never half-imported.
 *
 * The first two come from the parser (E4/2.1): the importer does not write a list the parser could not read whole.
 * The other five need the corpus, which the parser never reads: the name, and the card's type against its section
 * (rule 7.3 defines the Legends and the main deck by the type; the sideboard takes no Legend, ADR 0566).
 */
enum CyberpunkDeckImportIssueReason: string
{
    /** The list has no `#` title, so no deck name. */
    case Untitled = 'untitled';

    /** A line the parser refused (`CyberpunkDeckListRefusalReason`), quoted in the issue's detail. */
    case UnreadableLine = 'unreadable_line';

    /** No default printing of this game carries the name. */
    case UnknownCard = 'unknown_card';

    /** Several default printings of this game carry the name. */
    case AmbiguousCard = 'ambiguous_card';

    /** A Legend under a main-deck heading (`Units`, `Gears`, `Programs`) — 7.3: the main deck is non-Legend cards. */
    case LegendInMainDeck = 'legend_in_main_deck';

    /** A card that is not a Legend under `Legends` — 7.3: three Legend cards. */
    case NotALegend = 'not_a_legend';

    /** A Legend under `Sideboard` — ADR 0566: the sideboard takes Units, Gears and Programs only. */
    case LegendInSideboard = 'legend_in_sideboard';

    public function message(): string
    {
        return match ($this) {
            self::Untitled => 'the list has no « # title » line',
            self::UnreadableLine => 'the parser refused this line',
            self::UnknownCard => 'no card of the game carries this name',
            self::AmbiguousCard => 'several cards of the game carry this name',
            self::LegendInMainDeck => 'a Legend under a main-deck heading (rule 7.3)',
            self::NotALegend => 'a card that is not a Legend under « Legends » (rule 7.3)',
            self::LegendInSideboard => 'a Legend under « Sideboard » (ADR 0566)',
        };
    }
}

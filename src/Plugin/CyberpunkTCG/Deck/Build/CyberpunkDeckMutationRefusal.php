<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

/**
 * Why {@see CyberpunkDeckMutator} refused a write — cyberpunk E4/3.4. A closed vocabulary of the plugin.
 *
 * The value is a **stable code**, the one the builder's API (E4/4.2) returns: the first two are about WHO may write
 * (403), the others about WHAT is written (422). None is a legality rule: a fourth copy, a fourth Legend, a card above
 * the RAM Limits are written, and the checklist (E4/3.1) says they fail. The mutator refuses only what breaks the
 * STRUCTURE of the sections (rule 7.3) or what it cannot write at all.
 */
enum CyberpunkDeckMutationRefusal: string
{
    /** The deck is rebuilt from `Resources/Decks/` on every import: an edit would be reverted without a trace. */
    case ImportedDeck = 'imported_deck';

    /** The deck belongs to another player. */
    case NotYours = 'not_yours';

    /** No card of the deck's game carries this id. */
    case UnknownCard = 'unknown_card';

    /** A number of copies below 1 (add, remove), or a quantity below 0 (set; 0 removes the card). */
    case InvalidQuantity = 'invalid_quantity';

    /** A Legend outside the `legends` section — 7.3: the main deck is non-Legend cards. */
    case LegendOutsideLegends = 'legend_outside_legends';

    /** A card that is not a Legend under `legends` — 7.3: three Legend cards. */
    case NotALegend = 'not_a_legend';

    /** A name empty once trimmed, or longer than the 255 characters `deck.name` holds. */
    case InvalidName = 'invalid_name';

    /** The HTTP status the API gives this refusal: 403 for who writes, 422 for what is written. */
    public function httpStatus(): int
    {
        return match ($this) {
            self::ImportedDeck, self::NotYours => 403,
            default => 422,
        };
    }

    /** The rule the refusal leans on, when one exists. */
    public function rule(): ?string
    {
        return match ($this) {
            self::LegendOutsideLegends, self::NotALegend => '7.3',
            default => null,
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * Whether a card fits its color's RAM Limit — cyberpunk E4/2.2, rule 3.20.5.2: « *Your deck may include any card
 * with RAM less than or equal to your deck's RAM Limit for its color.* »
 */
enum CyberpunkRamFit: string
{
    /** Its RAM is less than or equal to the limit of its color. */
    case Within = 'within';

    /** Its RAM is above the limit of its color: the deck may not include it (3.20.5.2, 7.3.4). */
    case Over = 'over';

    /**
     * The card prints no RAM: rule 3.20.5.2 speaks of « *any card with RAM* » and says nothing of a card without, and
     * the FAQ is silent. Said as such, never folded into the two others; whether it is ADMITTED is the open ⚖️ of
     * E4/2.2 — the delivered reading (A) admits it, nothing bounding it ({@see self::admitted()}).
     */
    case NoRam = 'no_ram';

    /** Lecture A of the E4/2.2 ⚖️ for `NoRam`: always admitted. */
    public function admitted(): bool
    {
        return self::Over !== $this;
    }
}

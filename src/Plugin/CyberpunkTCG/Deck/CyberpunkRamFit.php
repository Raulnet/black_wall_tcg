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
     * the FAQ is silent. Said as such, never folded into the two others; it is REFUSED (ADR 0571: the three cards of
     * the corpus without RAM are unusable promo cards) — {@see self::admitted()}.
     */
    case NoRam = 'no_ram';

    /** Only a card within its limit is admitted: `Over` by 3.20.5.2, `NoRam` by ADR 0571. */
    public function admitted(): bool
    {
        return self::Within === $this;
    }
}

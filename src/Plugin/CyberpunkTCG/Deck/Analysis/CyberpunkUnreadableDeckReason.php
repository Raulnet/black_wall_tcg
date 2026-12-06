<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * Why a deck has no analysis population — cyberpunk E5/2.1. Rule 7.3: « A legal deck of Cyberpunk TCG cards contains
 * 3 Legend cards and a “main deck” of 40-50 non-Legend cards »; a deck that is illegal but has both is still read
 * (ADR 0585), one that lacks either has no population, and is refused with this reason.
 */
enum CyberpunkUnreadableDeckReason: string
{
    /** 7.3 — the Legends section does not hold exactly 3 cards. */
    case Legends = 'legends';

    /** 7.3 — the main deck holds no card. */
    case NoMainDeck = 'no_main_deck';

    public function message(int $count): string
    {
        return match ($this) {
            self::Legends => \sprintf('Le deck porte %d Legend(s), sa population en demande 3 (7.3).', $count),
            self::NoMainDeck => 'Le deck n\'a pas de main deck : aucune population à tirer (7.3).',
        };
    }
}

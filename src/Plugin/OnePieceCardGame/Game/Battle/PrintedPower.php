<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;

/**
 * 2.6 — THE ONE READING of the power a Leader or a Character PRINTS: where an open question of rule is decided.
 *
 * <a id="la-puissance-non-imprimee"></a>
 * **A power printed « - » is an OPEN QUESTION**, not a value: the official list prints « - » on 175 Leaders and
 * Characters of the tracked corpus (`power: null` once imported), and 2.6 says only « Seules les cartes Leader et les
 * cartes Personnage ont une puissance ». Raulnet decides what it is worth; until then it is UNKNOWN — returned null,
 * never read as zero — and the PROVISIONAL restriction of `UnknownPowers` keeps such a card out of every battle. The
 * day it is decided, the decision is THIS one line (`?? 0`, or whatever is decided) and `UnknownPowers` empties.
 */
#[Draft]
final readonly class PrintedPower
{
    public function __construct(private PrintedCards $cards)
    {
    }

    public function of(CardInstance $card): ?int
    {
        return $this->cards->card($card->cardNumber)->power;
    }
}

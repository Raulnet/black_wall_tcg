<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCard;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;

/**
 * 2.6.2 — THE ONE READING of the power a card PRINTS: « Seules les cartes Leader et les cartes Personnage ont une
 * puissance. »
 *
 * <a id="la-puissance-non-imprimee"></a>
 * **A power printed « - » is ZERO** (ADR 0253): the official list prints « - » on some Leaders and Characters
 * (`power: null` once imported). The corpus is not rewritten — the value stays absent in `Cards/*.json` —, it is its
 * READING that is zero, here, so such a card battles, blocks and satisfies a power filter at 0. A card of another category (an Event, a Stage) has NO power: null, the
 * absence of the characteristic, never a zero this class would invent.
 */
#[Draft]
final readonly class PrintedPower
{
    private const array POWERED = [OnePieceCardCategory::Leader, OnePieceCardCategory::Character];

    public function __construct(private PrintedCards $cards)
    {
    }

    /** The printed power of `$card`, « - » read as 0 — null when its category has no power (2.6.2). */
    public function of(CardInstance $card): ?int
    {
        return self::value($this->cards->card($card->cardNumber));
    }

    public static function value(PrintedCard $printed): ?int
    {
        return in_array($printed->category, self::POWERED, true) ? $printed->power ?? 0 : null;
    }
}

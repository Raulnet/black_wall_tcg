<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCard;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 2.7.5 — THE ONE READING of the cost a card PRINTS: « Seules les cartes Personnage, les cartes Événement et les
 * cartes Lieu possèdent un coût. »
 *
 * <a id="le-cout-non-imprime"></a>
 * **A cost printed « - » is ZERO** (ADR 0253): the official list prints « - » on some Events (`cost: null` once
 * imported). The corpus is not rewritten, its READING is zero, here: such a card is played without resting a DON!! and satisfies a cost filter at 0. The cost an
 * EFFECT of the card prints (« You may trash 1 card from your hand: », `DON!! −2:`) is not this one and stays owed.
 * A card of another category (a Leader, a DON!!) has NO cost: null, the absence of the characteristic.
 */
#[Draft]
final class PrintedCost
{
    public const array COSTED = [
        OnePieceCardCategory::Character, OnePieceCardCategory::Event, OnePieceCardCategory::Stage,
    ];

    /** The printed cost of `$printed`, « - » read as 0 — null when its category has no cost (2.7.5). */
    public static function value(PrintedCard $printed): ?int
    {
        return in_array($printed->category, self::COSTED, true) ? $printed->cost ?? 0 : null;
    }
}

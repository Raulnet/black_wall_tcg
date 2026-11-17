<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.10, 7.1.3.1.1 — the (Symbole) Contre: what a Character of the hand adds to a power when it is trashed at the
 * Counter step, and to which cards it may be added.
 *
 * <a id="la-valeur"></a>
 * **The value** is the one the corpus prints (`PrintedCard::$counter`, 2.10.1), on a Character only (2.10.2): a card
 * that prints none — an Event, a Character with « - » — has no Counter and cannot be trashed this way. A card prints
 * one value, so 2.10.4 (several symbols, the highest) has nothing to choose. 2.10.3 (an effect makes the value differ)
 * would be a permanent modifying the Counter, which no permanent the engine reads does (`Effect/FieldPermanents` reads
 * power and cost): the printed value is the one read, the gap named in fiche 3.5.
 *
 * <a id="qui-recoit"></a>
 * **Who receives it** (7.1.3.1.1, « la puissance de son Leader ou de 1 de ses cartes Personnage »): ANY of the
 * attacked seat's Leader and Characters, active or rested, not only the card attacked — the rule names no other
 * restriction. A Character whose printed power is « - » may receive it: the rule does not exclude it, and it still
 * fights no battle (`AttackRights`, the provisional restriction of fiche 3.1).
 */
#[Draft]
final readonly class CounterValues
{
    public function __construct(private PrintedCards $cards)
    {
    }

    /** 2.10.1, 2.10.2 — the Counter value printed on `$number`, null when it prints none or is not a Character. */
    public function of(string $number): ?int
    {
        $card = $this->cards->card($number);
        if (OnePieceCardCategory::Character !== $card->category || null === $card->counter || $card->counter < 1) {
            return null;
        }

        return $card->counter;
    }

    /** @return list<string> the cards of `$seat`'s hand that have a Counter, in hand order */
    public function inHand(GameState $state, int $seat): array
    {
        $ids = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (null !== $this->of($card->cardNumber)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /** @return list<string> the cards that may receive a Counter of `$seat`: its Leader, then its Characters */
    public static function receivers(GameState $state, int $seat): array
    {
        $side = $state->seat($seat);

        return [...$side->zone(ZoneKind::Leader)->ids(), ...$side->zone(ZoneKind::Character)->ids()];
    }
}

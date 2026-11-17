<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.10, 7.1.3.1.1 — the (Symbole) Contre: what a Character of the hand adds to a power when it is trashed at the
 * Counter step, and to which cards it may be added.
 *
 * <a id="la-valeur"></a>
 * **The value** is the one the corpus prints (`PrintedCard::$counter`, 2.10.1), on a Character only (2.10.2): a card
 * that prints none — an Event, a Character with « - » — has no Counter, unless an effect gives it one.
 *
 * <a id="contre-accorde"></a>
 * **A Counter an effect gives** (2.10.3, « Selon l'effet, la valeur du (Symbole) Contre peut être différente de la
 * valeur inscrite ») — « All Character cards in your hand without a Counter have a +1000 Counter »: a permanent of a
 * card in play of the same seat (its Leader, Character or Stage area, 8.1.3.3), its restrictions holding
 * (`Cost/Restrictions`), read in the one form `Effect/PermanentReading::counters()` knows. The card gets that Counter
 * when it is a Character card of the hand that its filter keeps (a printed Counter or none). A Counter that « becomes »
 * a value (« The counter of all of your Character cards with 8000 power in your hand becomes +2000 ») REPLACES the
 * printed one, on the cards whose printed power its filter keeps. **Several Counters, the highest** (2.10.4): the
 * printed value — or the one it became — and every value given, never their sum.
 *
 * <a id="qui-recoit"></a>
 * **Who receives it** (7.1.3.1.1, « la puissance de son Leader ou de 1 de ses cartes Personnage »): ANY of the
 * attacked seat's Leader and Characters, active or rested, not only the card attacked — the rule names no other
 * restriction. A Character whose printed power is « - » receives it on its power of 0 (ADR 0253).
 */
#[Draft]
final readonly class CounterValues
{
    public function __construct(private PrintedCards $cards, private ?CompiledTexts $texts = null)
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

    /**
     * 2.10.3, 2.10.4 — the Counter of `$card`, a card of `$seat`'s hand, now: the highest of the printed one and of
     * those the permanents in play give it; null when it has none.
     */
    public function value(GameState $state, int $seat, CardInstance $card): ?int
    {
        $printed = $this->of($card->cardNumber);
        if (OnePieceCardCategory::Character !== $this->cards->card($card->cardNumber)->category) {
            return $printed;
        }
        [$set, $given] = $this->given($state, $seat, $card, null !== $printed);
        $values = [] !== $set ? [max($set)] : (null === $printed ? [] : [$printed]);
        array_push($values, ...$given);

        return [] === $values ? null : max($values);
    }

    /** @return list<string> the cards of `$seat`'s hand that have a Counter, in hand order */
    public function inHand(GameState $state, int $seat): array
    {
        $ids = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (null !== $this->value($state, $seat, $card)) {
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

    /**
     * The Counter values the permanents of `$seat`'s cards in play give a Character card of its hand, which has a
     * printed Counter or not (`$printed`).
     *
     * @return array{0: list<int>, 1: list<int>} the values it BECOMES, then the values given
     */
    private function given(GameState $state, int $seat, CardInstance $card, bool $printed): array
    {
        if (null === $this->texts) {
            return [[], []];
        }
        $power = PrintedPower::value($this->cards->card($card->cardNumber)) ?? 0; // in the hand: the printed power
        $set = [];
        $values = [];
        $side = $state->seat($seat);
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $carrier) {
                foreach ($this->texts->effects($carrier->cardNumber) as $effect) {
                    $reads = PermanentReading::counters($effect);
                    if (null === $reads || null !== Restrictions::failed($state, $seat, $carrier->id, $effect->node)) {
                        continue;
                    }
                    foreach ($reads as $read) {
                        if ($read['sets'] && self::compared($power, $read['power'])) {
                            $set[] = $read['value'];
                        } elseif (!$read['sets'] && (null === $read['printed'] || $read['printed'] === $printed)) {
                            $values[] = $read['value'];
                        }
                    }
                }
            }
        }

        return [$set, $values];
    }

    /** @param array{0: string, 1: int}|null $filter */
    private static function compared(int $power, ?array $filter): bool
    {
        return null === $filter || match ($filter[0]) {
            'or_more' => $power >= $filter[1],
            'or_less' => $power <= $filter[1],
            default => $power === $filter[1],
        };
    }
}

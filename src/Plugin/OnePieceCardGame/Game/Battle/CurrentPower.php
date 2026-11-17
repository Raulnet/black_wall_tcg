<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\DerivedValue;
use App\Plugin\OnePieceCardGame\Game\Effect\NoCountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\NoPermanentEffects;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentEffects;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;

/**
 * 2.6.3, 6.5.5.2, 7.1.4.1 — THE ONE READING of a Leader's or a Character's power, at a state, recomputed at each read.
 *
 * <a id="une-lecture"></a>
 * **The formula**: the printed power (`PrintedPower`) — or the BASE power an effect sets, the highest of several
 * (4.9.2.1) —, plus every raise and reduction of the effects in progress on the card (`GameState::$effects`) and of
 * the permanent effects valid now (`Effect/PermanentEffects`), a Count counted now (`Effect/DerivedValue`), plus 1000
 * for each DON!! given to the card — but only « pendant votre tour » (6.5.5.2), the turn of the seat that owns the
 * card: the attacker counts its DON!!, the attacked card does NOT count those it still holds from its own turn.
 *
 * **Never clamped**: « La puissance peut parfois être négative » (1.3.6.1), and a card of negative power stays where it
 * is (1.3.6.1.1). Never stored in a state (E5-5).
 *
 * A power printed « - » is read as 0 (`PrintedPower`, ADR 0253). Only a card of a category without power (an Event, a
 * Stage, 2.6.2) has none: null, which a power filter reads as « not satisfied » and a battle never meets.
 */
#[Draft]
final readonly class CurrentPower
{
    private const int PER_DON = 1000;

    private PrintedPower $printed;
    private DerivedValue $derived;

    public function __construct(
        PrintedCards $cards,
        PermanentEffects $permanents = new NoPermanentEffects(),
        CountedValues $counts = new NoCountedValues(),
    ) {
        $this->printed = new PrintedPower($cards);
        $this->derived = new DerivedValue($permanents, $counts);
    }

    /** The power of `$card`, which belongs to `$seat` — null when its category has no power (2.6.2). */
    public function of(GameState $state, int $seat, CardInstance $card): ?int
    {
        $printed = $this->printed->of($card);
        if (null === $printed) {
            return null;
        }
        $power = $this->derived->of($state, $card, $printed, ModifiedValue::BasePower, ModifiedValue::Power);
        if ($state->activeSeat !== $seat) {
            return $power;
        }

        return $power + self::PER_DON * count($state->seat($seat)->donsGivenTo($card->id));
    }

    /** 4.9.2, 4.9.2.1 — the base power: printed, or fixed by an effect (the highest); null when it has no power. */
    public function base(GameState $state, CardInstance $card): ?int
    {
        $printed = $this->printed->of($card);

        return null === $printed ? null : $this->derived->base($state, $card, $printed, ModifiedValue::BasePower);
    }
}

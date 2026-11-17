<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 6.5.5.2, 7.1.4.1 — THE ONE READING of a Leader's or a Character's power, at a state.
 *
 * <a id="une-lecture"></a>
 * Today the minimal reading: the PRINTED power (`PrintedCards`), plus 1000 for each DON!! given to the card — but only
 * « pendant votre tour » (6.5.5.2), the turn of the seat that owns the card. So the attacker, whose turn it is, counts
 * its DON!!; the attacked card does NOT count the DON!! it still holds from its own turn (they come back at its owner's
 * Refresh phase, 6.2.3). Fiche 3.1 replaces the body of `of()` by the derived value, read from
 * `GameState::$effects` (a Counter, a « +1000 pour ce combat »). Everything that compares powers asks here; never
 * stored in a state (E5-5).
 *
 * A Leader or a Character whose corpus entry prints no power THROWS: a power is never guessed as zero.
 */
#[Draft]
final readonly class CurrentPower
{
    private const int PER_DON = 1000;

    public function __construct(private PrintedCards $cards)
    {
    }

    /** The power of `$card`, which belongs to `$seat`. */
    public function of(GameState $state, int $seat, CardInstance $card): int
    {
        $printed = $this->cards->card($card->cardNumber)->power ?? throw new \LogicException(sprintf(
            'Card %s (%s) prints no power: only a Leader or a Character is compared in a battle (7.1.4.1).',
            $card->id,
            $card->cardNumber,
        ));
        if ($state->activeSeat !== $seat) {
            return $printed;
        }

        return $printed + self::PER_DON * count($state->seat($seat)->donsGivenTo($card->id));
    }
}

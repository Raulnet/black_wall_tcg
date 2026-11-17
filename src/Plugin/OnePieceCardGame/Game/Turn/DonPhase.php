<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;

/**
 * 6.4 — the DON!! phase, then the Main phase and what activates at its start.
 *
 * - **6.4.1** « Placez face visible 2 cartes DON!! de votre deck DON!! dans votre zone de Coût », one only during the
 *   first turn of the player who plays first (`FirstTurn::ofTheFirstPlayer()`); placed active (3.9.3);
 * - **6.4.2** one left in the DON!! deck, one is placed; **6.4.3** none left, none is placed.
 *
 * Which DON!! of the DON!! deck: they are interchangeable (3.9.2), the first in identity order — the canonical choice
 * of a rule that leaves one, never a preference.
 *
 * <a id="debut-de-la-phase-principale"></a>
 * **6.5.1 is called here**, on the transition into the Main phase: the state does not tell « the Main phase has just
 * begun » from « an action of the Main phase was just resolved » (both are Main with nothing pending), so the start of
 * the phase is the step that enters it.
 */
#[Draft]
final readonly class DonPhase implements Procedure
{
    /** 6.4.1 — two DON!! per turn, one on the first turn of the player who plays first. */
    public const int PER_TURN = 2;

    public function __construct(private TurnEffects $effects)
    {
    }

    public function rule(): string
    {
        return '6.4';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::Don !== $state->phase || null === $active || null !== $state->pending) {
            return null;
        }
        $count = FirstTurn::ofTheFirstPlayer($state) ? 1 : self::PER_TURN;
        $state = $state->withSeat(self::place($state->seat($active), $count));

        return $this->effects->startOfMainPhase($state->withTurn($state->turn, $active, Phase::Main));
    }

    /** 6.4.1 → 6.4.3, 3.9.3 — up to `$count` DON!! of the DON!! deck placed active in the cost area. */
    public static function place(SeatState $seat, int $count): SeatState
    {
        $dons = [];
        foreach ($seat->dons as $don) {
            if (DonState::Deck === $don->state && $count > 0) {
                $don = $don->withState(DonState::Active);
                --$count;
            }
            $dons[] = $don;
        }

        return $seat->withDons($dons);
    }
}

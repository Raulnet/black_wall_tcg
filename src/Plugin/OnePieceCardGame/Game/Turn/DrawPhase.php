<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.3.1 — « Le joueur au tour actif pioche 1 carte de son deck. Notez que le joueur jouant en premier ne pioche pas de
 * carte durant son premier tour. » Then the DON!! phase.
 *
 * <a id="deck-vide"></a>
 * **A draw from an empty deck does not happen** (1.3.2: « Si un joueur doit effectuer une action impossible […], cette
 * action n'est pas réalisée »): the phase goes on with no card drawn and nothing thrown. The empty deck is a defeat
 * condition (1.2.1.1.2, 9.2.1.2), checked by the rule processing, fiche 2.6 — not here: this class declares no
 * defeat. Once 2.6 checks it, a deck that reaches zero ends the game the moment its last card is drawn (9.1.2), so
 * this branch is the case the rule processing has not seen yet, never a game that goes on.
 */
#[Draft]
final readonly class DrawPhase implements Procedure
{
    public function rule(): string
    {
        return '6.3.1';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::Draw !== $state->phase || null === $active || null !== $state->pending) {
            return null;
        }
        if (!FirstTurn::ofTheFirstPlayer($state)) {
            $state = $state->withSeat(self::drawOne($state->seat($active)));
        }

        return $state->withTurn($state->turn, $active, Phase::Don);
    }

    /** 4.5.2 — one card from the top of the deck, or none when the deck is empty (1.3.2). */
    public static function drawOne(SeatState $seat): SeatState
    {
        return 0 === $seat->zone(ZoneKind::Deck)->count() ? $seat : Draw::cards($seat, 1);
    }
}

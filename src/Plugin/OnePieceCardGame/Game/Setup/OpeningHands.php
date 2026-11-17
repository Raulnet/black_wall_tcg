<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 5.2.1.6, first sentence — « Chaque joueur pioche 5 cartes de son deck pour former sa main de départ. » Then,
 * « commençant par le joueur jouant en premier », it asks the first player the `mulligan` request.
 *
 * Both seats draw from their own deck, with no chance: which one draws first changes no byte, and the state draws
 * seat 0's hand then seat 1's.
 *
 * It starts once the first player is known (5.2.1.5) and both hands and both Life areas are still empty.
 */
#[Draft]
final readonly class OpeningHands implements Procedure
{
    /** 5.2.1.6, 5.2.1.6.1 — five cards, drawn and redrawn. */
    public const int SIZE = 5;

    public function rule(): string
    {
        return '5.2.1.6';
    }

    public function next(GameState $state): ?GameState
    {
        $first = $state->firstPlayer;
        if (0 !== $state->turn || null === $first || null !== $state->pending) {
            return null;
        }
        foreach ($state->seats as $seat) {
            if (0 !== $seat->zone(ZoneKind::Hand)->count() || 0 !== $seat->zone(ZoneKind::Life)->count()) {
                return null;
            }
        }
        foreach ([0, 1] as $index) {
            $state = $state->withSeat(Draw::cards($state->seat($index), self::SIZE));
        }

        return $state->withPending(new PendingRequest($first, RequestKind::Mulligan));
    }
}

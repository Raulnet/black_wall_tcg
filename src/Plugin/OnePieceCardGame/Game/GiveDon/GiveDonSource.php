<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\GiveDon;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.5.1, 6.5.5.3 — « Placez 1 carte DON!! redressée de votre zone de Coût sous votre Leader ou une carte
 * Personnage », as many times as possible: one source of `main` among several, next to the end of the phase
 * (6.5.2.1) and the play of a card (6.5.3), none of which knows the others.
 *
 * <a id="forme-de-l-offre"></a>
 * **One action per (receiver, n)** (E5-4: one fact per call, « give n DON!! to this card »): for the Leader and each
 * Character of the asked seat, n from 1 to its number of active DON!! in the cost area — `give_don:s0-c00=3`. The
 * receiver is the one designation, n the value. No preference: every receiver, every n, sorted by `Offer`.
 *
 * It offers nothing outside the Main phase of the asked seat, nor when it has no active DON!!. While a `pay` request
 * is pending it is not asked at all: only the sources of the request pending are (`LegalActionSources`).
 */
#[Draft]
final readonly class GiveDonSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Main;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $pending = $state->pending;
        if (null === $pending || RequestKind::Main !== $pending->kind || Phase::Main !== $state->phase
            || $pending->seat !== $state->activeSeat) {
            return [];
        }
        $seat = $state->seat($pending->seat);
        $active = count($seat->donsIn(DonState::Active));
        $actions = [];
        foreach ([...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()] as $receiver) {
            for ($n = 1; $n <= $active; ++$n) {
                $actions[] = new LegalAction(ActionKind::GiveDon, [$receiver], $n);
            }
        }

        return $actions;
    }
}

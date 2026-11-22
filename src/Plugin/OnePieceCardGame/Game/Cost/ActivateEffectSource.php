<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * 6.5.4.1 — a source of `main`: « Activer cet effet » (`activate_effect:{card}=n`) for each `[Activation : Principale]`
 * effect the active player may activate now (`ActivatedEffects`), the card designated and the number of the effect in
 * its text as the value (`t1` → 1). Nothing outside the active player's Main phase.
 */
#[Draft]
final readonly class ActivateEffectSource implements LegalActionSource
{
    public function __construct(private ActivatedEffects $effects)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Main;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $pending = $state->pending;
        if (null === $pending || RequestKind::Main !== $pending->kind || Phase::Main !== $state->phase
            || $pending->seat !== $state->activeSeat || null !== $state->battle) {
            return [];
        }

        $seat = $pending->seat;

        return array_map(
            fn (array $offer): LegalAction => new LegalAction(
                ActionKind::ActivateEffect,
                [$offer['card']],
                (int) substr($offer['effect']->id(), 1),
                $this->effects->idle($state, $seat, $offer['card'], $offer['effect']), // ADR 0309: a view
            ),
            $this->effects->offered($state, $seat),
        );
    }
}

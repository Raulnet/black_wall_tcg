<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Battle;

/**
 * 8.1.3.4, 8.1.3.4.1 — the `choice` of the player who would take a damage that a replacement in play may replace
 * (`DamageReplacements`): « Appliquer ce remplacement » (`apply_replacement:{carte}=n`, `n` the number of the effect in
 * its card's text) for each card that can, « Ne pas appliquer ce remplacement » when each says « you may ». The same
 * two actions as the replacement of a K.O., answering the same `respond_to_effect`.
 */
#[Draft]
final readonly class DamageReplacementSource implements LegalActionSource
{
    public function __construct(private DamageReplacements $replacements)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Choice;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $seat = $state->pending?->seat;
        if (Battle::ASKED !== $state->battle?->replacement || null === $seat) {
            return [];
        }
        $actions = [];
        $optional = true;
        foreach ($this->replacements->choices($state, $seat) as [$queued, $effect]) {
            $index = (int) substr($queued->effect, 1);
            $actions[] = new LegalAction(ActionKind::ApplyReplacement, [$queued->card], $index);
            $optional = $optional && DamageReplacements::optional($effect);
        }

        return $optional ? [...$actions, new LegalAction(ActionKind::DeclineReplacement)] : $actions;
    }
}

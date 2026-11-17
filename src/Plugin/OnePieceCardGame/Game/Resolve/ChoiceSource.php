<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 8.1.2 — the answers to a « vous pouvez » of an instruction: « Appliquer cet effet » or « Ne pas activer cet effet »,
 * the refusal named by what it refuses. The request is about the card the effect comes from.
 */
#[Draft]
final readonly class ChoiceSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Choice;
    }

    public function actions(LiveGame $game): array
    {
        if (null === $game->state->resolution->current || null !== $game->state->resolution->knockOut) {
            return [];
        }

        return [new LegalAction(ActionKind::ApplyEffect), new LegalAction(ActionKind::DeclineEffect)];
    }
}

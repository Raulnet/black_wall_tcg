<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 10.1.5.1, 10.1.5.2 — the two answers of the `trigger` request, each designating the Life card taken (`about`):
 * « Révéler et activer » (`reveal_trigger:{card}`) and « Ajouter à ma main » (`add_to_hand:{card}`), named by what
 * each does. The request is posed only for a Life card with a [Déclenchement] (`LeaderDamage`), so the offer always
 * holds both.
 */
#[Draft]
final readonly class TriggerSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Trigger;
    }

    public function actions(LiveGame $game): array
    {
        $pending = $game->state->pending;
        if (null === $pending || RequestKind::Trigger !== $pending->kind || 1 !== count($pending->about)) {
            return [];
        }

        return [
            new LegalAction(ActionKind::RevealTrigger, $pending->about),
            new LegalAction(ActionKind::AddToHand, $pending->about),
        ];
    }
}

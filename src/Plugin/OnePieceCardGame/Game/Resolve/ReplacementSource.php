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
 * 8.1.3.4, 8.1.3.4.1 — the answers to a K.O. that waits for its replacement (`State/PendingKnockOut`): « Appliquer ce
 * remplacement » once per replacement the asked seat may apply and per way to apply it (the DON!! returned, by origin —
 * `KoReplacements::choices()`), its card then what it designates, the effect's number in the action's value; and
 * « Ne pas appliquer ce remplacement » when every one of them says « you may » (8.1.2) — the K.O. then happens, unless
 * the other seat applies one of its own (8.1.3.4.2).
 */
#[Draft]
final readonly class ReplacementSource implements LegalActionSource
{
    public function __construct(private KoReplacements $replacements)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Choice;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $knockOut = $state->resolution->knockOut;
        $seat = $state->pending?->seat;
        if (null === $knockOut || null === $seat) {
            return [];
        }
        $actions = [];
        $optional = true;
        foreach ($this->replacements->choices($state, $knockOut, $seat) as [$queued, $effect, $designates]) {
            $actions[] = new LegalAction(
                ActionKind::ApplyReplacement,
                KoReplacements::named($designates),
                (int) substr($queued->effect, 1),
            );
            $optional = $optional && KoReplacements::optional($effect);
        }

        return $optional ? [...$actions, new LegalAction(ActionKind::DeclineReplacement)] : $actions;
    }
}

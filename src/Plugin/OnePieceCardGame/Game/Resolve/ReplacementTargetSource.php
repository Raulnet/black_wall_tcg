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
 * 8.1.3.4, 8.4.4, 3.1.7 — the answers to the `target` requests of a replacement being applied
 * (`KoReplacements#en-plusieurs-demandes`): « Choisir cette cible » once per card of its player's trash not chosen
 * yet, then « Placer dans cet ordre » once per order of the cards chosen (`Pick::inOrder()`). No « Ne rien choisir »:
 * the replacement applied places its N cards, which 8.1.3.4.5 made sure the trash holds.
 */
#[Draft]
final readonly class ReplacementTargetSource implements LegalActionSource
{
    public function __construct(private KoReplacements $replacements)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Target;
    }

    public function actions(LiveGame $game): array
    {
        $knockOut = $game->state->resolution->knockOut;
        $pick = null === $knockOut?->applying ? null : $this->replacements->pick($game->state, $knockOut);
        if (null === $pick) {
            return [];
        }
        $kind = $pick->ordered ? ActionKind::PlaceInOrder : ActionKind::ChooseTarget;

        return array_map(static fn (array $ids): LegalAction => new LegalAction($kind, $ids), $pick->options());
    }
}

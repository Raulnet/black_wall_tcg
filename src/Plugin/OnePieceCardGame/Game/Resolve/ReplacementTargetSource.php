<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 8.1.3.4, 8.4.4, 3.1.7 — the answers to the `target` requests of a replacement being applied
 * (`KoReplacements#en-plusieurs-demandes`): « Choisir cette cible » once per card of its player's trash not chosen
 * yet, then the order of the cards chosen (`Pick::inOrder()`), one verified « Placer dans cet ordre » (ADR 0310).
 * No « Ne rien choisir »: the replacement applied places its N cards, which 8.1.3.4.5 made sure the trash holds.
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
        return $pick->legal();
    }
}

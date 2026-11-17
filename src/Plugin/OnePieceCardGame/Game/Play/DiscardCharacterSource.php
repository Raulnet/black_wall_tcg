<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 3.7.6.1 — « défausser 1 des cartes Personnage qui se trouve déjà dans sa zone de Personnage » : « Défausser ce
 * Personnage » (`discard_character:{card}`) for each of the five Characters of the asked seat. No refusal: the cost
 * is paid, the card is revealed, and the rule says the player MUST discard one (3.7.6.1.1: a rule processing).
 */
#[Draft]
final readonly class DiscardCharacterSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::DiscardCharacter;
    }

    public function actions(LiveGame $game): array
    {
        $seat = $game->state->pending?->seat;
        if (null === $seat) {
            return [];
        }

        return array_map(
            static fn (string $id): LegalAction => new LegalAction(ActionKind::DiscardCharacter, [$id]),
            $game->state->seat($seat)->zone(ZoneKind::Character)->ids(),
        );
    }
}

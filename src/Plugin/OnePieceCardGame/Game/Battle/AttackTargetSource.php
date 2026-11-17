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
 * 7.1.1.2 — « Puis, le joueur choisit la cible de son attaque » : the answers of the `attack_target` request, one per
 * legal target (`attack_target:{card}`, « Attaquer cette carte ») — the opponent's Leader and its RESTED Characters
 * (`AttackRights::targets()`). The request is about `GameState::$battle`, whose attacker is already rested.
 */
#[Draft]
final readonly class AttackTargetSource implements LegalActionSource
{
    public function __construct(private AttackRights $rights)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::AttackTarget;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        if (null === $state->battle || null !== $state->battle->target) {
            return [];
        }

        return array_map(
            static fn (string $target): LegalAction => new LegalAction(ActionKind::AttackTarget, [$target]),
            $this->rights->targets($state, $state->battle->attacker),
        );
    }
}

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
 * 7.1.1.1 — « le joueur au tour actif déclare son attaque en épuisant sa carte Leader redressée ou 1 carte Personnage
 * redressée »: one source of `main` among several, next to the end of the phase, the play of a card and the gift of
 * DON!!, none of which knows the others.
 *
 * <a id="declarer"></a>
 * **One action per attacker** (`declare_attack:{card}`, « Attaquer avec cette carte »), the cards `AttackRights`
 * allows. Declaring and choosing the target are two acts of the rulebook (7.1.1.1 « d'abord », 7.1.1.2 « puis »):
 * the target is the next request, `attack_target`.
 *
 * **Offered only when a target exists** (1.3.2: an action that cannot be carried out is not carried out). Read
 * literally, a declaration with nothing to attack would rest a card for no battle; the opponent's Leader is always a
 * legal target (3.6.1: exactly one Leader) — except for a Character attacking by [Initiative : Personnage] alone
 * (10.1.6.1), which needs a rested opposing Character: the targets are read per attacker.
 */
#[Draft]
final readonly class DeclareAttackSource implements LegalActionSource
{
    public function __construct(private AttackRights $rights)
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
        if (null === $pending || RequestKind::Main !== $pending->kind || $pending->seat !== $state->activeSeat) {
            return [];
        }
        $attackers = array_filter(
            $this->rights->attackers($state),
            fn (string $attacker): bool => [] !== $this->rights->targets($state, $attacker),
        );

        return array_values(array_map(
            static fn (string $attacker): LegalAction => new LegalAction(ActionKind::DeclareAttack, [$attacker]),
            $attackers,
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Battle\AttackRights;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * `legalActions` as the projection serves them (one-piece E5/4.4): each action of the offer in its shape
 * (`LegalAction::toArray()`).
 *
 * <a id="cibles"></a>
 * **Each `declare_attack` also carries `targets`** (one-piece E5/4.13.1, ADR 0384): the cards this attacker may aim
 * at, `AttackRights::targets()` read on the state served — what the `attack_target` request will offer once the attack
 * is declared, if nothing changes in between, and in its order. The screen lets the player aim, then validate,
 * before anything is sent. A VIEW, the stance of `LegalAction::$idle`: the identifier of the action and its fact do not change, nothing of it
 * enters a snapshot or a trace, no policy reads it, and the engine still checks the target answered (7.1.1.2). No
 * other action carries the key.
 */
final class OnePieceLegalActions
{
    /** @return list<array<string, mixed>> */
    public static function of(Offer $offer, GameState $state, AttackRights $rights): array
    {
        return array_map(static fn (LegalAction $action): array => ActionKind::DeclareAttack === $action->kind
            ? [...$action->toArray(), 'targets' => self::targets($rights, $state, $action->designates[0])]
            : $action->toArray(), $offer->actions);
    }

    /** @return list<string> in the order of the `attack_target` offer — `Offer` sorts its identifiers as strings */
    private static function targets(AttackRights $rights, GameState $state, string $attacker): array
    {
        $targets = $rights->targets($state, $attacker);
        sort($targets, SORT_STRING);

        return $targets;
    }
}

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
 *
 * <a id="idle"></a>
 * **An action whose head « si » is false carries `idle: true`** (one-piece E5/4.23, `LegalAction#idle`): offered,
 * legal, and chosen its cost is paid and nothing happens for what the « si » governs — the « activable · sans effet »
 * the screen shows (6.13). Written only when true; a view, the identifier and the fact unchanged.
 */
final class OnePieceLegalActions
{
    /**
     * <a id="d-avance"></a>
     * **The DON!! engaged ahead of any card** (one-piece E5/4.29, `OnePieceDonsAhead`): `$ahead` are their gestures
     * (`engage_don`, `disengage_don`), served beside the `main` offer and sorted with it as `Offer` sorts — the
     * engine's `main` request offers neither —, and a `give_don` that would give one of them is left out.
     *
     * @param list<LegalAction> $gestures
     *
     * @return list<array<string, mixed>>
     */
    public static function of(
        Offer $offer,
        GameState $state,
        AttackRights $rights,
        array $gestures = [],
        OnePieceDonsAhead $ahead = new OnePieceDonsAhead(),
    ): array {
        $byId = [];
        foreach ([...$offer->actions, ...$gestures] as $action) {
            if ($ahead->allows($state, $action)) {
                $byId[$action->id] = $action;
            }
        }
        if ([] !== $gestures) {
            ksort($byId, SORT_STRING);
        }

        return array_map(static fn (LegalAction $action): array => [
            ...$action->toArray(),
            ...ActionKind::DeclareAttack === $action->kind
                ? ['targets' => self::targets($rights, $state, $action->designates[0])] : [],
            ...$action->idle ? ['idle' => true] : [],
        ], array_values($byId));
    }

    /** @return list<string> in the order of the `attack_target` offer — `Offer` sorts its identifiers as strings */
    private static function targets(AttackRights $rights, GameState $state, string $attacker): array
    {
        $targets = $rights->targets($state, $attacker);
        sort($targets, SORT_STRING);

        return $targets;
    }
}

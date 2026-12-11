<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * `sell_call_play_activate_attack_pass` — the answer of `baseline` to the open Main Phase (8.10): the first legal
 * action in the order written HERE (ADR 0693, ADR 0699), never the place of an action in the offer.
 *
 * <a id="l-ordre"></a>
 * 1. **sell** the first card it can (`sell_for_turn`, 8.11.1);
 * 2. otherwise **call** the first face-down Legend it can (`call_legend`, 11.14.2.1);
 * 3. otherwise **play** the first card it can pay (`play_unit`, `play_gear`, `play_program`, `play_legend` — the
 *    offer holds only the payable ones, 11.1.2): the first card by identity, then, for a Gear, the first holder;
 * 4. otherwise **activate** the first effect it can (`activate`, 10.18, 8.14): the first card by identity, then its
 *    first line by index;
 * 5. otherwise **attack** as soon as a target exists, the Gig area first (9.3.2.2), then a spent rival Unit
 *    (9.3.2.1): the first attacker by identity, then the first target;
 * 6. otherwise **pass** the turn (`pass_turn`, 8.9), always offered.
 *
 * « First » among cards, Units and holders is the byte order of their identities (`strcmp`): stable, and independent
 * of the order the offer was built in. The React Step is not this policy's: `baseline` never reacts, so it never
 * calls a Legend as a reaction (`react_call_legend`, 11.14.2.2 — `end_react_step`).
 *
 * <a id="terminaison"></a>
 * **A Main Phase of this policy ends as long as no effect runs**: each action before `pass_turn` consumes something
 * the Main Phase does not give back — the sale of the turn (8.11.1), the call of the turn (11.14.2), a card leaving
 * the hand or the Legends area, a ready Unit spent by its attack (9.3.3), an activation its source: every activated
 * line the registry executes costs {Spend} (11.20, E8/2.19), and nothing readies a source during the Main Phase but an
 * effect. An activation whose cost would consume nothing is a defect to name (ADR 0699), which the measure's bound of
 * turns raises.
 */
final readonly class SellCallPlayActivateAttackPass implements SeatPolicy
{
    private const array PLAYS = [
        ActionKind::PlayUnit,
        ActionKind::PlayGear,
        ActionKind::PlayProgram,
        ActionKind::PlayLegend,
    ];

    public function name(): PolicyName
    {
        return PolicyName::SellCallPlayActivateAttackPass;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        $name = $this->name();
        OrderedPolicy::check($name, $offer);
        $ordered = array_values(array_filter(
            $offer->actions,
            static fn (LegalAction $action): bool => null !== self::step($action),
        ));
        $first = OrderedPolicy::first($ordered, static fn (LegalAction $action): array => self::rank($action));

        return null === $first ? OrderedPolicy::none($name, $offer) : PolicyAnswer::decided($name, $first->id);
    }

    /**
     * The key an action is ranked by: its step, then its designations by byte order — but the line of an activation
     * by its index, so that `l10` does not come before `l2`.
     *
     * @return list<int|string>
     */
    private static function rank(LegalAction $action): array
    {
        $step = (int) self::step($action);
        if (ActionKind::Activate === $action->kind) {
            return [$step, $action->designates[0] ?? '', Designation::indexOf('l', $action->designates[1] ?? '') ?? 0];
        }

        return [$step, ...$action->designates];
    }

    /** The rank of an action in the written order, `null` for an action the order never takes. */
    private static function step(LegalAction $action): ?int
    {
        return match (true) {
            ActionKind::SellForTurn === $action->kind => 1,
            ActionKind::CallLegend === $action->kind => 2,
            \in_array($action->kind, self::PLAYS, true) => 3,
            ActionKind::Activate === $action->kind => 4,
            ActionKind::Attack === $action->kind => null === Designation::gigAreaOf($action->designates[1] ?? '')
                ? 6
                : 5,
            ActionKind::PassTurn === $action->kind => 7,
            default => null,
        };
    }
}

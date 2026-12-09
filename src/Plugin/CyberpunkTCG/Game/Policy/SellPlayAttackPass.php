<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * `sell_play_attack_pass` — the answer of `baseline` to the open Main Phase (8.10): the first legal action in the
 * order written HERE (ADR 0693), never the place of an action in the offer.
 *
 * <a id="l-ordre"></a>
 * 1. **sell** the first card it can (`sell_for_turn`, 8.11.1);
 * 2. otherwise **play** the first card it can pay (`play_unit`, `play_gear`, `play_program`, `play_legend` — the
 *    offer holds only the payable ones, 11.1.2): the first card by identity, then, for a Gear, the first holder;
 * 3. otherwise **attack** as soon as a target exists, the Gig area first (9.3.2.2), then a spent rival Unit
 *    (9.3.2.1): the first attacker by identity, then the first target;
 * 4. otherwise **pass** the turn (`pass_turn`, 8.9), always offered.
 *
 * « First » among cards, Units and holders is the byte order of their identities (`strcmp`): stable, and independent
 * of the order the offer was built in. **It never calls a Legend** (`call_legend`, 11.14.2.1): ADR 0693 does not put
 * it in the order.
 *
 * <a id="terminaison"></a>
 * **A Main Phase of this policy always ends**: each action before `pass_turn` consumes something the Main Phase does
 * not give back at palier B (no effect runs, ADR 0692) — the sale of the turn (8.11.1), a card leaving the hand or the
 * Legends area, a ready Unit spent by its attack (9.3.3).
 */
final readonly class SellPlayAttackPass implements SeatPolicy
{
    private const array PLAYS = [
        ActionKind::PlayUnit,
        ActionKind::PlayGear,
        ActionKind::PlayProgram,
        ActionKind::PlayLegend,
    ];

    public function name(): PolicyName
    {
        return PolicyName::SellPlayAttackPass;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        $name = $this->name();
        OrderedPolicy::check($name, $offer);
        $ordered = array_values(array_filter(
            $offer->actions,
            static fn (LegalAction $action): bool => null !== self::step($action),
        ));
        $first = OrderedPolicy::first(
            $ordered,
            static fn (LegalAction $action): array => [(int) self::step($action), ...$action->designates],
        );

        return null === $first ? OrderedPolicy::none($name, $offer) : PolicyAnswer::decided($name, $first->id);
    }

    /** The rank of an action in the written order, `null` for an action the order never takes. */
    private static function step(LegalAction $action): ?int
    {
        return match (true) {
            ActionKind::SellForTurn === $action->kind => 1,
            \in_array($action->kind, self::PLAYS, true) => 2,
            ActionKind::Attack === $action->kind => null === Designation::gigAreaOf($action->designates[1] ?? '')
                ? 4
                : 3,
            ActionKind::PassTurn === $action->kind => 5,
            default => null,
        };
    }
}

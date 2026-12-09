<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * The first die of the offer in the ORDER OF THE DICE (ADR 0693): fewest sides first — the order 6.1.1 lists the
 * shapes in and 7.8.1 stacks them in, d4 to d20 —, then the owner's seat. Two policies follow it:
 *
 * - `roll_smallest_gig` — to `roll_in` (8.6.5.1), the smallest Gig of the fixer area (the d20 is offered alone only,
 *   8.6.5.1.1, which the offer already says);
 * - `steal_first_gig` — to `steal` (11.5.1.4.2), the first Gig of the defending Gig area in that same order.
 *
 * <a id="l-ordre-des-des"></a>
 * The die is read from the designation of the action (`Designation::dieOf()`), never from the state. The byte order
 * of the identifiers would put `s0-d10` before `s0-d4`: an order that means nothing, hence not the one followed.
 */
final readonly class FirstDie implements SeatPolicy
{
    private ActionKind $gesture;

    public function __construct(private PolicyName $name)
    {
        $this->gesture = match ($name) {
            PolicyName::RollSmallestGig => ActionKind::RollGig,
            PolicyName::StealFirstGig => ActionKind::StealGig,
            default => throw new \LogicException(sprintf('The policy `%s` does not choose a die.', $name->value)),
        };
    }

    public function name(): PolicyName
    {
        return $this->name;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        OrderedPolicy::check($this->name, $offer);
        $dice = array_values(array_filter(
            $offer->actions,
            fn (LegalAction $action): bool => $action->kind === $this->gesture,
        ));
        $first = OrderedPolicy::first($dice, static function (LegalAction $action): array {
            $die = Designation::dieOf($action->designates[0] ?? '');

            return null === $die ? [PHP_INT_MAX, PHP_INT_MAX] : [$die->shape->sides(), $die->owner];
        });

        return null === $first
            ? OrderedPolicy::none($this->name, $offer)
            : PolicyAnswer::decided($this->name, $first->id);
    }
}

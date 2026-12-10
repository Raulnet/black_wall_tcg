<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * `highest_number` — the answer of `baseline` to `choose_number` (10.31.3): the HIGHEST number offered, read from its
 * designation (`n3`, `n-1`, `Designation::indexOf('n', …)`), never its place. « Up to N » is chosen at N (ADR 0698).
 *
 * <a id="a-n"></a>
 * **« At N » is `n{N}` for an adjustment too**: the offer of an adjustment (6.4) is signed, `n{N}`, `n-{N}`, …, `n0`,
 * and N is its highest value — the bound the printed « by up to N » names. It is also the first number the engine
 * serves (`Effect\EffectOffer#l-offre`): the highest and the first agree on every offer the engine builds; the policy
 * reads the value so that it does not depend on that agreement.
 */
final readonly class HighestNumber implements SeatPolicy
{
    public function name(): PolicyName
    {
        return PolicyName::HighestNumber;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        $name = $this->name();
        OrderedPolicy::check($name, $offer);
        $numbers = array_values(array_filter(
            $offer->actions,
            static fn (LegalAction $action): bool => ActionKind::ChooseNumber === $action->kind
                && null !== Designation::indexOf('n', $action->designates[0] ?? ''),
        ));
        $first = OrderedPolicy::first(
            $numbers,
            static fn (LegalAction $action): array => [-(int) Designation::indexOf('n', $action->designates[0] ?? '')],
        );

        return null === $first ? OrderedPolicy::none($name, $offer) : PolicyAnswer::decided($name, $first->id);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * The admission that always gives the same answer — `go_first` (7.5.2) or `keep_hand` (7.9.2), ADR 0663, and
 * `end_react_step` (9.12): `baseline` never reacts (ADR 0693).
 *
 * <a id="par-le-genre"></a>
 * **It chooses by the KIND of the action, never by its place**: the offer is sorted by identifier
 * (`Offer#l-ordre`), an order that means nothing, so the first action is not a preference. No threshold, no number,
 * no reading of the hand: the answer is the one its name says.
 *
 * An offer of another request, or one that does not hold the answer, is a defect of the caller and raises — the
 * policy does not fall back on another action.
 */
final readonly class GivesAnswer implements SeatPolicy
{
    private ActionKind $answer;

    public function __construct(private PolicyName $name)
    {
        $this->answer = $name->gives() ?? throw new \LogicException(sprintf(
            'The policy `%s` follows an order: it gives more than one answer.',
            $name->value,
        ));
    }

    public function name(): PolicyName
    {
        return $this->name;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        if ($offer->request->kind !== $this->name->answers()) {
            throw new \LogicException(sprintf(
                'The policy `%s` answers a `%s` request, not `%s`.',
                $this->name->value,
                $this->name->answers()->value,
                $offer->request->kind->value,
            ));
        }
        foreach ($offer->actions as $action) {
            if ($action->kind === $this->answer) {
                return PolicyAnswer::decided($this->name, $action->id);
            }
        }

        throw new \LogicException(sprintf(
            'The policy `%s` finds no `%s` action in the `%s` offer.',
            $this->name->value,
            $this->answer->value,
            $offer->request->kind->value,
        ));
    }
}

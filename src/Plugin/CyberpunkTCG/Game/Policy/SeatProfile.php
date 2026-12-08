<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/**
 * A COMPLETE profile (ADR 0087): the behaviour of a CPU seat, one policy per request kind.
 *
 * <a id="repondre"></a>
 * **Answering an offer**, in this order:
 *
 * 1. the policy of the offer's request kind is looked up — a kind without one raises {@see NoPolicyForRequest} with
 *    its name, even when the offer holds one action: a profile that cannot answer a request is incomplete, and that
 *    is said the first time the request is asked, not the first time it offers a choice;
 * 2. an offer of ONE action is answered by that action, `only_legal_action` (`PolicyAnswer#only-legal-action`): the
 *    policy is not asked, nothing is decided;
 * 3. otherwise the policy chooses.
 *
 * It reads the offer only, never the state (ADR 0065).
 */
final readonly class SeatProfile
{
    /** @var array<string, SeatPolicy> keyed by `RequestKind` value */
    private array $policies;

    public function __construct(
        public CpuBehaviour $behaviour,
        SeatPolicy ...$policies,
    ) {
        $byRequest = [];
        foreach ($policies as $policy) {
            $kind = $policy->name()->answers()->value;
            if (isset($byRequest[$kind])) {
                throw new \LogicException(sprintf(
                    'The behaviour `%s` has two policies for the `%s` request.',
                    $behaviour->value,
                    $kind,
                ));
            }
            $byRequest[$kind] = $policy;
        }
        $this->policies = $byRequest;
    }

    /** @throws NoPolicyForRequest */
    public function policyFor(RequestKind $kind): SeatPolicy
    {
        return $this->policies[$kind->value] ?? throw NoPolicyForRequest::of($this->behaviour, $kind);
    }

    /** @throws NoPolicyForRequest */
    public function answer(Offer $offer): PolicyAnswer
    {
        $policy = $this->policyFor($offer->request->kind);
        if (1 === count($offer->actions)) {
            return PolicyAnswer::onlyLegalAction($offer->actions[0]->id);
        }

        return $policy->choose($offer);
    }
}

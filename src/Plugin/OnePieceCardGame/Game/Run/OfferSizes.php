<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * The size of the offers a game served (fiche 5.1) — what neither the log nor the state can say afterwards, since an
 * offer is recomputed on each reading and never stored.
 *
 * By request kind: how many requests of that kind were asked, the largest offer the ENGINE served (what a human seat
 * would see, the gestures of the payment buffer included) and the largest a CPU seat was given (`Policy/CpuAnswers`,
 * without those gestures, ADR 0224). By action kind: the most actions of that kind one offer held — `give_don` per
 * recipient and per number, `place_in_order` per permutation. Never written into a trace: a trace's bytes stay what
 * they were.
 */
#[Draft]
final readonly class OfferSizes
{
    /**
     * @param array<string, array{asked: int, offer: int, cpu: int}> $requests by request kind
     * @param array<string, int>                                       $actions  by action kind, the most in one offer
     */
    public function __construct(
        public array $requests = [],
        public array $actions = [],
    ) {
    }

    public function seen(Offer $offer): self
    {
        $kind = $offer->request->kind->value;
        $cpu = CpuAnswers::of($offer);
        $known = $this->requests[$kind] ?? ['asked' => 0, 'offer' => 0, 'cpu' => 0];
        $requests = $this->requests;
        $requests[$kind] = [
            'asked' => $known['asked'] + 1,
            'offer' => max($known['offer'], count($offer->actions)),
            'cpu' => max($known['cpu'], null === $cpu ? 0 : count($cpu->actions)),
        ];
        ksort($requests, SORT_STRING);
        $counted = [];
        foreach ($offer->actions as $action) {
            $counted[$action->kind->value] = ($counted[$action->kind->value] ?? 0) + 1;
        }
        $actions = $this->actions;
        foreach ($counted as $action => $count) {
            $actions[$action] = max($actions[$action] ?? 0, $count);
        }
        ksort($actions, SORT_STRING);

        return new self($requests, $actions);
    }

    /** The two games' sizes together: the requests added, the largest offers kept. */
    public function with(self $other): self
    {
        $requests = $this->requests;
        foreach ($other->requests as $kind => $sizes) {
            $known = $requests[$kind] ?? ['asked' => 0, 'offer' => 0, 'cpu' => 0];
            $requests[$kind] = [
                'asked' => $known['asked'] + $sizes['asked'],
                'offer' => max($known['offer'], $sizes['offer']),
                'cpu' => max($known['cpu'], $sizes['cpu']),
            ];
        }
        ksort($requests, SORT_STRING);
        $actions = $this->actions;
        foreach ($other->actions as $kind => $count) {
            $actions[$kind] = max($actions[$kind] ?? 0, $count);
        }
        ksort($actions, SORT_STRING);

        return new self($requests, $actions);
    }
}

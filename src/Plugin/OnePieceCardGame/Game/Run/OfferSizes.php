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
 * recipient and per number — and how many times an action of that kind was offered IDLE (`LegalAction::$idle`, ADR
 * 0309: an effect whose head « si » is false, which the default policy declines). A VERIFIED answer (`Arrangement`,
 * ADR 0310) is one entry of its offer, whatever the selections it stands for, and `verified` counts, by action kind,
 * the offers that described one.
 * Never written into a trace: a trace's bytes stay what they were.
 */
#[Draft]
final readonly class OfferSizes
{
    /**
     * @param array<string, array{asked: int, offer: int, cpu: int}> $requests by request kind
     * @param array<string, int>                                       $actions  by action kind, the most in one offer
     * @param array<string, int>                                       $idle     by action kind, the idle ones offered
     * @param array<string, int>                                       $verified by action kind, the verified answers
     */
    public function __construct(
        public array $requests = [],
        public array $actions = [],
        public array $idle = [],
        public array $verified = [],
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
            'offer' => max($known['offer'], count($offer->actions) + count($offer->arrangements)),
            'cpu' => max($known['cpu'], null === $cpu ? 0 : count($cpu->actions) + count($cpu->arrangements)),
        ];
        ksort($requests, SORT_STRING);
        $counted = [];
        $idle = $this->idle;
        foreach ($offer->actions as $action) {
            $counted[$action->kind->value] = ($counted[$action->kind->value] ?? 0) + 1;
            if ($action->idle) {
                $idle[$action->kind->value] = ($idle[$action->kind->value] ?? 0) + 1;
            }
        }
        ksort($idle, SORT_STRING);
        $verified = $this->verified;
        foreach ($offer->arrangements as $arrangement) {
            $counted[$arrangement->kind->value] = ($counted[$arrangement->kind->value] ?? 0) + 1;
            $verified[$arrangement->kind->value] = ($verified[$arrangement->kind->value] ?? 0) + 1;
        }
        ksort($verified, SORT_STRING);
        $actions = $this->actions;
        foreach ($counted as $action => $count) {
            $actions[$action] = max($actions[$action] ?? 0, $count);
        }
        ksort($actions, SORT_STRING);

        return new self($requests, $actions, $idle, $verified);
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
        $idle = $this->idle;
        foreach ($other->idle as $kind => $count) {
            $idle[$kind] = ($idle[$kind] ?? 0) + $count;
        }
        ksort($idle, SORT_STRING);

        return new self($requests, $actions, $idle, self::added($this->verified, $other->verified));
    }

    /**
     * @param array<string, int> $one
     * @param array<string, int> $other
     *
     * @return array<string, int>
     */
    private static function added(array $one, array $other): array
    {
        foreach ($other as $kind => $count) {
            $one[$kind] = ($one[$kind] ?? 0) + $count;
        }
        ksort($one, SORT_STRING);

        return $one;
    }
}

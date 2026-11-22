<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 8.6.1.1, ADR 0296 — the fact `order_effects`: the effect its seat chose to resolve first, among the group the `order`
 * request asks about (`EffectOrder::asking()`), goes to the head of the queue; the executor starts it at the next
 * step. Anything else is refused: the rule applies a fact, it chooses nothing.
 */
#[Draft]
final readonly class OrderApplier implements FactApplier
{
    public function __construct(private EffectOrder $order)
    {
    }

    public function kinds(): array
    {
        return [FactKind::OrderEffects];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        if ($fact->seat !== $state->pending?->seat) {
            throw new \DomainException(sprintf('Seat %d orders no effects (8.6.1.1).', $fact->seat));
        }
        $queue = $state->resolution->queue;
        foreach ($this->order->asking($state) as $position => $index) {
            if ([$queue[$position]->card] === $fact->cards && sprintf('e%d', $index) === $fact->option) {
                return EffectOrder::chosen($state, $position);
            }
        }

        throw new \DomainException(sprintf(
            'Seat %d has no effect %s of [%s] to resolve first (8.6.1.1).',
            $fact->seat,
            (string) $fact->option,
            implode(', ', $fact->cards),
        ));
    }
}

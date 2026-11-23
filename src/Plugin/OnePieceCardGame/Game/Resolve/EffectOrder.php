<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 8.6.1, 8.6.1.1, ADR 0296 — the ORDER of the effects one event opened together: the active player's resolve first, in
 * the order that player chooses, then the other player's, in the order the other chooses.
 *
 * <a id="le-groupe"></a>
 * - **The group** (`queued()`): every place that opens windows hands the effects ONE event opened to this class, which
 *   puts them in the queue seat by seat (the active seat first is the executor's rule, 8.6.1); a seat that has several
 *   gets a group (`QueuedEffect::$together`), a seat that has one waits alone. An effect opened LATER, during a
 *   resolution (8.6.3) or by another event, is never part of a group already waiting: 8.6.1.1 — « l'effet C peut être
 *   résolu après la résolution de l'effet B » — is the queue's own order, a group waiting before what came after it.
 * - **The question** (`asked()`): when the effect the executor would start next waits in a group of two or more, the
 *   `order` request is written to its seat instead, about the cards of the group; nothing starts.
 * - **The answer** (`chosen()`, the fact `order_effects`): the effect chosen goes to the head of the queue, out of its
 *   group, and starts at the next step; the rest of the group asks again once it is resolved, and the last one waits
 *   alone. The effect is named by its card and its index among the card's effects (`CompiledTexts::effects()`), the
 *   action's value, so that two effects of one card stay two answers.
 */
#[Draft]
final readonly class EffectOrder
{
    public function __construct(private CompiledTexts $texts)
    {
    }

    /**
     * [Above](#le-groupe) — the effects one event opened, in the queue.
     *
     * @param list<QueuedEffect> $opened
     */
    public static function queued(EffectResolution $resolution, array $opened): EffectResolution
    {
        foreach ([0, 1] as $seat) {
            $mine = array_values(array_filter($opened, static fn (QueuedEffect $one): bool => $one->seat === $seat));
            $group = count($mine) > 1 ? self::nextGroup($resolution) : null;
            foreach ($mine as $queued) {
                $resolution = $resolution->queued($queued->withTogether($group));
            }
        }

        return $resolution;
    }

    /**
     * [Above](#le-groupe) — the state, the effects one event opened in its queue.
     *
     * @param list<QueuedEffect> $opened
     */
    public static function opening(GameState $state, array $opened): GameState
    {
        return [] === $opened ? $state : StateResolution::replaced($state, self::queued($state->resolution, $opened));
    }

    /**
     * The positions in the queue of the effects waiting in the group of the one at `$index`: that one alone when it
     * waits alone.
     *
     * @return list<int>
     */
    public static function group(EffectResolution $resolution, int $index): array
    {
        $queued = $resolution->queue[$index] ?? throw new \LogicException(sprintf('No effect waits at %d.', $index));
        if (null === $queued->together) {
            return [$index];
        }

        return array_keys(array_filter(
            $resolution->queue,
            static fn (QueuedEffect $other): bool => $other->seat === $queued->seat
                && $other->together === $queued->together,
        ));
    }

    /** [Above](#le-groupe) — the `order` request, when the effect at `$index` waits in a group of two or more. */
    public static function asked(GameState $state, int $index): ?GameState
    {
        $group = self::group($state->resolution, $index);
        if (count($group) < 2) {
            return null;
        }
        $cards = [];
        foreach ($group as $position) {
            $cards[] = $state->resolution->queue[$position]->card;
        }
        $seat = $state->resolution->queue[$index]->seat;

        return $state->withPending(new PendingRequest($seat, RequestKind::Order, array_values(array_unique($cards))));
    }

    /** The index of the effect among the effects of its card's artefact: what an `order` answer names it by. */
    public function index(QueuedEffect $queued): int
    {
        foreach ($this->texts->effects($queued->number) as $index => $effect) {
            if ($effect->id() === $queued->effect) {
                return $index;
            }
        }

        throw new \LogicException(sprintf('The %s artefact has no effect %s.', $queued->number, $queued->effect));
    }

    /**
     * The positions of the group asked about, with the index each effect is named by — the one group an `order` request
     * of `$state` waits on, or nothing.
     *
     * @return array<int, int> position in the queue => index of the effect in its card's artefact
     */
    public function asking(GameState $state): array
    {
        if (RequestKind::Order !== $state->pending?->kind) {
            return [];
        }
        $resolution = $state->resolution;
        foreach ($resolution->queue as $index => $queued) {
            if ($queued->seat === $state->pending->seat && null !== $queued->together) {
                $named = [];
                foreach (self::group($resolution, $index) as $position) {
                    $named[$position] = $this->index($resolution->queue[$position]);
                }

                return $named;
            }
        }

        return [];
    }

    /**
     * [Above](#le-groupe) — the effect at `$position` chosen to resolve first: at the head of the queue, out of its
     * group.
     */
    public static function chosen(GameState $state, int $position): GameState
    {
        $resolution = $state->resolution;
        $queue = $resolution->queue;
        $chosen = $queue[$position] ?? throw new \LogicException(sprintf('No effect waits at %d.', $position));
        array_splice($queue, $position, 1);
        $ordered = new EffectResolution(
            [$chosen->withTogether(null), ...$queue],
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $resolution->activated,
            $resolution->knockOut,
            $resolution->revealed,
        );

        return StateResolution::replaced($state->withPending(null), $ordered);
    }

    private static function nextGroup(EffectResolution $resolution): int
    {
        $groups = array_map(static fn (QueuedEffect $queued): int => (int) $queued->together, $resolution->queue);

        return 1 + max([0, ...$groups]);
    }
}

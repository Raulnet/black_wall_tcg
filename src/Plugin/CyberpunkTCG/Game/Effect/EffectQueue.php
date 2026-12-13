<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="la-file"></a>
 * The queue of the pending effects — cyberpunk E8/2.12, 10.11 to 10.14: with nothing resolving, which pending effect
 * opens next.
 *
 * **The turn player resolves all their pending effects before their Rival** (10.13): the seat served is the turn
 * player while they have one pending, else the Rival. **One pending effect opens at once**; two or more ask the seat
 * `order_effects` (10.12, FAQ A19, A20), whose answer opens the one named (`EffectAnswers`). An effect that becomes
 * pending while another resolves (10.14, 10.2.4) only joins `effects.pending`, and waits until that one is finished.
 *
 * **The seat resolving finishes its own first, the new ones included** (10.14.1, E8/2.13): opening an effect writes
 * its controller to `effects.resolver`, served before the turn player while it has one pending; the executor clears it
 * once nothing is pending any more.
 *
 * **Opening reads the head condition** (`Ability::$condition`, 10.16.1.1: checked when it resolves, not when it
 * triggers; 10.15.1): false, the effect resolves with nothing done — its next place is past its last instruction.
 */
final readonly class EffectQueue
{
    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Handlers $handlers,
    ) {
    }

    /** `null` when nothing is pending; the effect resolving is the executor's (`Executor`). */
    public function next(GameState $state): ?StepTaken
    {
        $pending = $state->effects->pending;
        if ([] === $pending) {
            return null;
        }
        $seat = self::served($state, $pending);
        $own = self::of($pending, $seat);
        if (\count($own) >= 2) {
            return new StepTaken(
                EffectStep::AskEffectOrder,
                $seat,
                $state->withRequest(new PendingRequest($seat, RequestKind::OrderEffects)),
                ['effects' => array_map(static fn (EffectInstance $one): int => $one->id, $own)],
            );
        }
        [$opened, $revealed] = $this->open($state, $own[0]);

        return new StepTaken(EffectStep::OpenEffect, $seat, $opened, $revealed);
    }

    /**
     * The pending effect starts resolving: out of `effects.pending`, into `effects.resolving` at its first instruction,
     * its head condition read now.
     *
     * @return array{GameState, array<string, mixed>} the state, and what the step shows
     */
    public function open(GameState $state, EffectInstance $effect): array
    {
        $pending = array_values(array_filter(
            $state->effects->pending,
            static fn (EffectInstance $one): bool => $one->id !== $effect->id,
        ));
        $first = Paths::first($effect);
        $queued = $state->effects->queued($pending, new Resolution($effect, $first));
        $state = $state->withEffects($queued->resolvedBy($effect->controller)); // 10.14.1: its seat resolves now
        $context = Resolving::of($state, $this->abilities, $this->cards);
        $condition = self::condition($context);
        $holds = null === $condition
            ? null
            : $this->handlers->condition((string) ($condition['test'] ?? ''))->holds($context, $condition);
        if (false === $holds) {
            $state = $context->moved($state, Paths::end($context->ability, $first));
        }

        return [$state, [
            'effect' => $effect->id,
            'card' => $effect->source->id,
            'printed' => $effect->source->card,
            'line' => $effect->line,
            'condition' => $holds,
        ]];
    }

    /**
     * The condition read when the effect opens: the line's head condition (10.16.1.1) — or, for the effects a created
     * trigger brings, its own condition when it is checked when it fires (E8/2.23.3, `since: resolution`, ADR 0544:
     * one `checkedAt: resolution` was checked when the trigger was created).
     *
     * @return array<string, mixed>|null
     */
    private static function condition(Resolving $context): ?array
    {
        $node = $context->effect()->node;
        $condition = null === $node ? null : (Paths::node($context->ability, $node)?->fields['condition'] ?? null);
        if (!\is_array($condition) || 'resolution' === ($condition['checkedAt'] ?? null)) {
            return $context->ability->condition;
        }
        $fields = [];
        foreach ($condition as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }

    /**
     * <a id="l-ordre-de-la-file"></a>
     * The pending effects in the order the queue serves them as the state stands (cyberpunk E8/4.8): the seat
     * [served](#la-file) first, its own in their order of arrival, then the other seat's. An effect that becomes
     * pending later, or an `order_effects` answer, may reorder what follows; this is the order a screen shows now.
     *
     * @return list<EffectInstance>
     */
    public static function order(GameState $state): array
    {
        $pending = $state->effects->pending;
        if ([] === $pending) {
            return [];
        }
        $seat = self::served($state, $pending);

        return [...self::of($pending, $seat), ...self::of($pending, 1 - $seat)];
    }

    /**
     * The seat whose pending effects come next: the seat resolving its own while it has one pending, the new ones
     * included (10.14.1); else the turn player while they have one (10.13); else their Rival.
     *
     * @param non-empty-list<EffectInstance> $pending
     */
    private static function served(GameState $state, array $pending): int
    {
        $resolver = $state->effects->resolver;
        if (null !== $resolver && [] !== self::of($pending, $resolver)) {
            return $resolver;
        }
        $turn = $state->activeSeat ?? $pending[0]->controller;

        return [] === self::of($pending, $turn) ? 1 - $turn : $turn;
    }

    /**
     * @param list<EffectInstance> $pending
     *
     * @return list<EffectInstance>
     */
    private static function of(array $pending, int $seat): array
    {
        return array_values(array_filter(
            $pending,
            static fn (EffectInstance $one): bool => $one->controller === $seat,
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * The effects of a game, contract 1.5 to 1.9 (cyberpunk E8/1.7, E8/2.21, chapter 10): the root key `effects`, and
 * only what nothing re-derives.
 *
 * - `sequence` — how many effects have become pending or been activated in the game: the `id` of the last one
 *   ([`EffectInstance`](EffectInstance.php)). Each effect ranks itself by it, never reused;
 * - `pending` — the effects waiting to resolve (10.11), **in their order of arrival**, ids increasing: who resolves
 *   which first is read from the turn player (10.13, 10.14.1) and asked when a player has several (10.12, E8/1.8);
 * - `resolving` — [the effect under resolution](Resolution.php) and where it stands, `null` when none (10.2.3);
 * - `lasting` — [the effects with a duration still applying](LastingEffect.php) (10.23), in the order they began;
 * - `delayed` — [the triggers an effect created](DelayedTrigger.php), waiting for their moment, in that order;
 * - `oncePerTurn` — [the « first time … each turn » already past](TurnMark.php) this turn;
 * - `resolver` — the seat currently resolving its pending effects (10.14.1, contract 1.7, E8/2.13): set when one of its
 *   effects opens, kept while it has one pending — the new ones included — and `null` once nothing is pending any
 *   more. `null`, the turn player is served first (10.13);
 * - `replaced` — [the replacement effects met by an action that waits](ReplacedMark.php) (contract 1.9, 10.24 to
 *   10.29): what a gesture stopped by a replacement resumes with, cleared once the action is done or replaced;
 * - `suspended` — the effect whose instruction a replacement stopped (10.25: it applies BEFORE the action), back to
 *   `resolving` once the replacement has finished (contract 1.9); `null` when none.
 *
 * Not stored, because it is read: a persistent effect (10.22, from its source's CardAst), the validity of an effect
 * (10.5, 10.10), a condition (10.3.3, 10.16.1.1), a Power (3.17.2), the order a player resolves its pending effects
 * in (asked, not kept), the open request of an effect (`GameState::$request`).
 *
 * Contract 1.4 and before carry no `effects`: such a payload reads with [`none()`](#none) — the palier B executes no
 * card effect (ADR 0692).
 */
final readonly class Effects
{
    private const array KEYS = [
        'sequence', 'pending', 'resolving', 'lasting', 'delayed', 'oncePerTurn', 'resolver', 'replaced', 'suspended',
    ];

    /**
     * @param list<EffectInstance> $pending
     * @param list<LastingEffect>  $lasting
     * @param list<DelayedTrigger> $delayed
     * @param list<TurnMark>       $oncePerTurn
     * @param list<ReplacedMark>   $replaced
     */
    public function __construct(
        public int $sequence = 0,
        public array $pending = [],
        public ?Resolution $resolving = null,
        public array $lasting = [],
        public array $delayed = [],
        public array $oncePerTurn = [],
        public ?int $resolver = null,
        public array $replaced = [],
        public ?Resolution $suspended = null,
    ) {
        if (null !== $suspended && null === $resolving) {
            throw new \InvalidArgumentException('An effect is suspended only by a replacement resolving (10.25).');
        }
        if ($sequence < 0) {
            throw new \InvalidArgumentException(sprintf('Effects are counted from 0, not %d.', $sequence));
        }
        if (null !== $resolver) {
            AbilityPath::seat($resolver, 'seat resolving its pending effects');
        }
    }

    /** <a id="none"></a> No effect, as every state of the palier B: what a payload before 1.5 means. */
    public static function none(): self
    {
        return new self();
    }

    /**
     * The queue rewritten (E8/2.12): the effects pending in their order of arrival, `$sequence` the rank of the last
     * one, and the effect resolving — the rest kept.
     *
     * @param list<EffectInstance> $pending
     */
    public function queued(array $pending, ?Resolution $resolving, ?int $sequence = null): self
    {
        return new self(
            $sequence ?? $this->sequence,
            $pending,
            $resolving,
            $this->lasting,
            $this->delayed,
            $this->oncePerTurn,
            $this->resolver,
            $this->replaced,
            $this->suspended,
        );
    }

    /** 10.14.1: the seat now resolving its pending effects, `null` once none is pending (E8/2.13). */
    public function resolvedBy(?int $seat): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $this->resolving,
            $this->lasting,
            $this->delayed,
            $this->oncePerTurn,
            $seat,
            $this->replaced,
            $this->suspended,
        );
    }

    /**
     * The effects with a duration rewritten (E8/2.15): one given, one ended (10.23.1), a card it named gone — the rest
     * kept.
     *
     * @param list<LastingEffect> $lasting
     */
    public function withLasting(array $lasting): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $this->resolving,
            $lasting,
            $this->delayed,
            $this->oncePerTurn,
            $this->resolver,
            $this->replaced,
            $this->suspended,
        );
    }

    /**
     * The triggers effects created rewritten (E8/2.17): one created, one fired or gone at its deadline — the rest kept.
     *
     * @param list<DelayedTrigger> $delayed
     */
    public function withDelayed(array $delayed): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $this->resolving,
            $this->lasting,
            $delayed,
            $this->oncePerTurn,
            $this->resolver,
            $this->replaced,
            $this->suspended,
        );
    }

    /**
     * The « first time … each turn » past rewritten (E8/2.18): one marked when its event happens, all gone when the
     * turn changes — the rest kept.
     *
     * @param list<TurnMark> $oncePerTurn
     */
    public function withOncePerTurn(array $oncePerTurn): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $this->resolving,
            $this->lasting,
            $this->delayed,
            $oncePerTurn,
            $this->resolver,
            $this->replaced,
            $this->suspended,
        );
    }

    /**
     * The replacements met rewritten (E8/2.21): marked, decided, or cleared once their action is done.
     *
     * @param list<ReplacedMark> $replaced
     */
    public function withReplaced(array $replaced): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $this->resolving,
            $this->lasting,
            $this->delayed,
            $this->oncePerTurn,
            $this->resolver,
            $replaced,
            $this->suspended,
        );
    }

    /**
     * E8/2.21, 10.25: `$replacement` resolves in place of the effect resolving, which waits in `suspended` — or, with
     * `null`, the effect suspended resolves again.
     */
    public function replacing(?Resolution $replacement): self
    {
        return new self(
            $this->sequence,
            $this->pending,
            $replacement ?? $this->suspended,
            $this->lasting,
            $this->delayed,
            $this->oncePerTurn,
            $this->resolver,
            $this->replaced,
            null === $replacement ? null : $this->resolving,
        );
    }

    /** 10.11.1, 10.18.1: an effect is pending or resolving — no game action may be taken. */
    public function busy(): bool
    {
        return [] !== $this->pending || null !== $this->resolving;
    }

    /**
     * The pending effects in their order of arrival, then the one resolving, then the one a replacement suspended.
     *
     * @return list<EffectInstance>
     */
    public function instances(): array
    {
        return [
            ...$this->pending,
            ...(null === $this->resolving ? [] : [$this->resolving->effect]),
            ...(null === $this->suspended ? [] : [$this->suspended->effect]),
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'sequence' => $this->sequence,
            'pending' => array_map(static fn (EffectInstance $effect): array => $effect->toArray(), $this->pending),
            'resolving' => $this->resolving?->toArray(),
            'lasting' => array_map(static fn (LastingEffect $effect): array => $effect->toArray(), $this->lasting),
            'delayed' => array_map(static fn (DelayedTrigger $trigger): array => $trigger->toArray(), $this->delayed),
            'oncePerTurn' => array_map(static fn (TurnMark $mark): array => $mark->toArray(), $this->oncePerTurn),
            'resolver' => $this->resolver,
            'replaced' => array_map(static fn (ReplacedMark $mark): array => $mark->toArray(), $this->replaced),
            'suspended' => $this->suspended?->toArray(),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'effects');

        return new self(
            StateReader::int($data, 'sequence'),
            array_map(EffectInstance::fromArray(...), StateReader::listOfArrays($data, 'pending')),
            null === $data['resolving'] ? null : Resolution::fromArray(StateReader::array($data, 'resolving')),
            array_map(LastingEffect::fromArray(...), StateReader::listOfArrays($data, 'lasting')),
            array_map(DelayedTrigger::fromArray(...), StateReader::listOfArrays($data, 'delayed')),
            array_map(TurnMark::fromArray(...), StateReader::listOfArrays($data, 'oncePerTurn')),
            StateReader::nullableInt($data, 'resolver'),
            array_map(ReplacedMark::fromArray(...), StateReader::listOfArrays($data, 'replaced')),
            null === $data['suspended'] ? null : Resolution::fromArray(StateReader::array($data, 'suspended')),
        );
    }
}

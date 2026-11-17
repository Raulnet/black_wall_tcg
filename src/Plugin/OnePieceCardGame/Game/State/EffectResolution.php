<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 8.6 — the effects of the game between their window and their end, WITHOUT a stack: what waits, what resolves, and
 * what the last fact made of the effects it opened.
 *
 * <a id="la-file"></a>
 * - `queue` — the effects whose window opened and that wait, in the order they opened. One resolves at a time: an
 *   effect whose window opens DURING a resolution waits for its end (8.6.3); among the waiting ones, the active
 *   player's first (8.6.1). It is part of the game — a rewind finds it — so it is in the state.
 * - `current` — the effect being resolved (`ResolvingEffect`), or null.
 * - `outcomes` — what became of each effect whose window opened SINCE THE LAST FACT (`EffectOutcome`): executed,
 *   skipped with its cause, or not activated. It is not history: `Procedure/AdvancingRules` empties it before each
 *   fact, and the game's runner (`Run/DraftGame`) gathers it after each one into the trace (`skippedEffects`). A
 *   replay of the same facts writes the same outcomes at the same places.
 *
 * Serialised as `null` when all three are empty: a state with no effect in flight says nothing more than before.
 */
#[Draft]
final readonly class EffectResolution
{
    /**
     * @param list<QueuedEffect>  $queue
     * @param list<EffectOutcome> $outcomes
     */
    public function __construct(
        public array $queue = [],
        public ?ResolvingEffect $current = null,
        public array $outcomes = [],
    ) {
    }

    /** No effect waits and none resolves: the game may ask its next ordinary request. */
    public function isIdle(): bool
    {
        return [] === $this->queue && null === $this->current;
    }

    public function isEmpty(): bool
    {
        return $this->isIdle() && [] === $this->outcomes;
    }

    public function queued(QueuedEffect $effect): self
    {
        return new self([...$this->queue, $effect], $this->current, $this->outcomes);
    }

    /** The queued effect at `$index` taken out of the queue; `$current` the resolution it starts, if any. */
    public function taking(int $index, ?ResolvingEffect $current, EffectOutcome $outcome): self
    {
        $queue = $this->queue;
        array_splice($queue, $index, 1);

        return new self($queue, $current, [...$this->outcomes, $outcome]);
    }

    public function resolving(?ResolvingEffect $current): self
    {
        return new self($this->queue, $current, $this->outcomes);
    }

    public function noting(EffectOutcome $outcome): self
    {
        return new self($this->queue, $this->current, [...$this->outcomes, $outcome]);
    }

    public function withoutOutcomes(): self
    {
        return new self($this->queue, $this->current);
    }

    /** @return array<string, mixed>|null */
    public function toArray(): ?array
    {
        if ($this->isEmpty()) {
            return null;
        }

        return [
            'queue' => array_map(static fn (QueuedEffect $effect): array => $effect->toArray(), $this->queue),
            'current' => $this->current?->toArray(),
            'outcomes' => array_map(static fn (EffectOutcome $outcome): array => $outcome->toArray(), $this->outcomes),
        ];
    }

    /** @param array<mixed>|null $data */
    public static function fromArray(?array $data): self
    {
        if (null === $data) {
            return new self();
        }
        $current = ArrayReader::nullableArray($data, 'current');
        $resolution = new self(
            array_map(QueuedEffect::fromArray(...), ArrayReader::listOfArrays($data, 'queue')),
            null === $current ? null : ResolvingEffect::fromArray($current),
            array_map(EffectOutcome::fromArray(...), ArrayReader::listOfArrays($data, 'outcomes')),
        );
        if ($resolution->isEmpty()) {
            throw new \InvalidArgumentException('An empty resolution is written null.');
        }

        return $resolution;
    }
}

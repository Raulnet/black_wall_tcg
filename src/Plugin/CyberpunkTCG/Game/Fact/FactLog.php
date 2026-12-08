<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Fact;

use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * The facts of a game since its origin, in the order they were accepted — what suffices to replay it.
 *
 * <a id="rejouer"></a>
 * **The origin and the facts, nothing else**: the origin carries the seed (or `null` for a declared game, whose draws
 * are declared — fiche 2.4), and every state after it is `FactApplier::apply()` of the one before. No intermediate
 * state is stored here: a snapshot is a copy kept for reading, never a source of the replay.
 *
 * Immutable: `append()` returns a new log.
 */
final readonly class FactLog
{
    private const array KEYS = ['origin', 'facts'];

    /** @param list<Fact> $facts */
    public function __construct(
        public GameState $origin,
        public array $facts = [],
    ) {
    }

    public function append(Fact $fact): self
    {
        return new self($this->origin, [...$this->facts, $fact]);
    }

    public function count(): int
    {
        return count($this->facts);
    }

    /** The state after every fact, each applied to the state the one before left. */
    public function replay(FactApplier $applier): GameState
    {
        $state = $this->origin;
        foreach ($this->facts as $fact) {
            $state = $applier->apply($state, $fact);
        }

        return $state;
    }

    /** @return array{origin: array<string, mixed>, facts: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return [
            'origin' => $this->origin->toArray(),
            'facts' => array_map(static fn (Fact $fact): array => $fact->toArray(), $this->facts),
        ];
    }

    /** @param array<mixed> $data a payload this class wrote; anything else THROWS */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'fact log');

        return new self(
            GameState::fromArray(StateReader::array($data, 'origin')),
            array_map(Fact::fromArray(...), StateReader::listOfArrays($data, 'facts')),
        );
    }
}

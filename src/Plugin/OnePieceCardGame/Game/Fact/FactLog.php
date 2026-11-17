<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ArrayReader;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A game as what it IS: its origin and the ordered list of its facts (ADR 0224, E5-3).
 *
 * The origin is the state before the first fact — the two lists with their identities and the seed (E5-6), built by
 * `NewGameState`; whatever the setup draws from the seed is the rule that applies the first facts (fiche 2.1). Every
 * later state is `replay()`: the facts applied in order by a pure `FactApplier`, which rebuilds the state byte for
 * byte. Nothing else is in it: no gesture of the payment buffer, no snapshot, no rendering.
 *
 * `upTo(k)` is the game as it was after its first k facts — what returning to a recorded state means here. In the
 * Draft, which runs in memory, the later facts are simply not kept; whether a stored game keeps the abandoned branch
 * is a question for leaving the Draft.
 */
#[Draft]
final readonly class FactLog
{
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

    public function upTo(int $length): self
    {
        if ($length < 0 || $length > count($this->facts)) {
            throw new \OutOfRangeException(
                sprintf('No state after %d facts: the game has %d.', $length, $this->count()),
            );
        }

        return new self($this->origin, array_slice($this->facts, 0, $length));
    }

    public function replay(FactApplier $applier): GameState
    {
        return array_reduce(
            $this->facts,
            static fn (GameState $state, Fact $fact): GameState => $applier->apply($state, $fact),
            $this->origin,
        );
    }

    /** @return array{origin: array<string, mixed>, facts: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return [
            'origin' => $this->origin->toArray(),
            'facts' => array_map(static fn (Fact $fact): array => $fact->toArray(), $this->facts),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            GameState::fromArray(ArrayReader::array($data, 'origin')),
            array_map(Fact::fromArray(...), ArrayReader::listOfArrays($data, 'facts')),
        );
    }
}

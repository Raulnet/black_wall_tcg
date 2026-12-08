<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * One Gig die (6.1): its shape, its owner, and its value when it has one.
 *
 * - **its identity is its owner and its shape**: a player brings exactly one die of each of the six shapes (7.2), so
 *   no other identifier is needed.
 * - `$owner` is the seat that brought it (1.7.1); it never changes (1.7.3). Its controller is the seat whose Gig area
 *   holds it, whoever owns it (6.1.2, 6.8) — never stored (`GameState::controllerOf()` reads cards; a die's controller
 *   is the seat of the `SeatState` that lists it in `gig`).
 * - **its ZONE is not stored on it**: it is the list that holds it, the fixer area or the Gig area of a seat.
 * - `$value` is its current top face (6.3) while it is in a Gig area, from 1 to its number of sides (6.3.3); a die in
 *   the fixer area has not been rolled in (5.10.1, 8.6.5) and no effect reads it (5.10.4), so its value is null.
 */
final readonly class GigDie
{
    private const array KEYS = ['owner', 'shape', 'value'];

    public function __construct(
        public int $owner,
        public DieShape $shape,
        public ?int $value = null,
    ) {
        if (0 !== $owner && 1 !== $owner) {
            throw new \InvalidArgumentException(sprintf('A Gig die is owned by seat 0 or 1, not %d.', $owner));
        }
        if (null !== $value && !$shape->allows($value)) {
            throw new \InvalidArgumentException(sprintf(
                'A %s shows a value from 1 to %d (6.3.3), not %d.',
                $shape->value,
                $shape->sides(),
                $value,
            ));
        }
    }

    public function withValue(?int $value): self
    {
        return new self($this->owner, $this->shape, $value);
    }

    /** 6.3.1: a min Gig is at its lowest value. */
    public function isMin(): bool
    {
        return 1 === $this->value;
    }

    /** 6.3.2: a max Gig is at its highest value. */
    public function isMax(): bool
    {
        return $this->shape->sides() === $this->value;
    }

    /** @return array{owner: int, shape: string, value: int|null} */
    public function toArray(): array
    {
        return ['owner' => $this->owner, 'shape' => $this->shape->value, 'value' => $this->value];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'Gig die');

        return new self(
            StateReader::int($data, 'owner'),
            DieShape::from(StateReader::string($data, 'shape')),
            StateReader::nullableInt($data, 'value'),
        );
    }
}

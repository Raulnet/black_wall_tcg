<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * Which Gig die, without its value: its owner and its shape, since each player brings exactly one die of each shape
 * (7.2) — the identity `GigDie` documents. It names a die chosen before it moves (11.5.1.4), whose value stays on the
 * die itself (11.5.1.2).
 */
final readonly class DieIdentity
{
    private const array KEYS = ['owner', 'shape'];

    public function __construct(public int $owner, public DieShape $shape)
    {
        if (0 !== $owner && 1 !== $owner) {
            throw new \InvalidArgumentException(sprintf('A Gig die is owned by seat 0 or 1, not %d.', $owner));
        }
    }

    public function names(GigDie $die): bool
    {
        return $die->owner === $this->owner && $die->shape === $this->shape;
    }

    /** @return array{owner: int, shape: string} */
    public function toArray(): array
    {
        return ['owner' => $this->owner, 'shape' => $this->shape->value];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'die identity');

        return new self(StateReader::int($data, 'owner'), DieShape::from(StateReader::string($data, 'shape')));
    }
}

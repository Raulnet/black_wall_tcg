<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * How a game ended: the seat that won, **`null` for a tie** — both players winning (1.13.1) or losing (1.17.1) at the
 * same time —, and the cause ([`GameEnd`](GameEnd.php)). Winning and losing are instant (1.13, 1.17): a game can end
 * in the middle of an action, and the final state carries it as it stands.
 */
final readonly class GameResult
{
    private const array KEYS = ['winner', 'cause'];

    public function __construct(public ?int $winner, public GameEnd $cause)
    {
        if (null !== $winner && 0 !== $winner && 1 !== $winner) {
            throw new \InvalidArgumentException(sprintf('The winner is seat 0 or 1, or nobody, not %d.', $winner));
        }
    }

    public function isTie(): bool
    {
        return null === $this->winner;
    }

    /** @return array{winner: ?int, cause: string} */
    public function toArray(): array
    {
        return ['winner' => $this->winner, 'cause' => $this->cause->value];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'game result');

        return new self(
            StateReader::nullableInt($data, 'winner'),
            GameEnd::from(StateReader::string($data, 'cause')),
        );
    }
}

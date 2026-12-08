<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * The one request open in a state: which seat must answer, and what it is asked.
 *
 * Part of the state (`GameState::$request`), so that a state re-read says who the game waits for. Its answers are not
 * stored: they are read from the request (`LegalActions::offer()`), never kept beside it.
 *
 * Nothing designates a card or a die yet — the two requests of the setup are about the whole game or the whole hand.
 * The first request that is about a piece (a target, a Gig) adds what it is about here, by a version of the state
 * contract.
 */
final readonly class PendingRequest
{
    private const array KEYS = ['seat', 'kind'];

    public function __construct(
        public int $seat,
        public RequestKind $kind,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('A request is asked to seat 0 or 1, not %d.', $seat));
        }
    }

    /** @return array{seat: int, kind: string} */
    public function toArray(): array
    {
        return ['seat' => $this->seat, 'kind' => $this->kind->value];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'pending request');

        return new self(
            StateReader::int($data, 'seat'),
            RequestKind::from(StateReader::string($data, 'kind')),
        );
    }
}

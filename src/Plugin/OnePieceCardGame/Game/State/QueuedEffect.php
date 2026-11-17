<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;

/**
 * An effect whose window OPENED and which waits to be resolved (8.6): whose it is, the card it comes from (identity
 * and number), the effect (its artefact id) and the window that opened it (`on_play`).
 *
 * Nothing of the effect itself is copied: the artefact is read again when it resolves (`Card/CompiledTexts`).
 */
#[Draft]
final readonly class QueuedEffect
{
    public function __construct(
        public int $seat,
        public string $card,
        public string $number,
        public string $effect,
        public string $window,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('An effect belongs to seat 0 or 1, not %d.', $seat));
        }
        Identities::check([$card], 'The card of a queued effect');
    }

    /** @return array{seat: int, card: string, number: string, effect: string, window: string} */
    public function toArray(): array
    {
        return ['seat' => $this->seat, 'card' => $this->card, 'number' => $this->number, 'effect' => $this->effect,
            'window' => $this->window];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            ArrayReader::int($data, 'seat'),
            ArrayReader::string($data, 'card'),
            ArrayReader::string($data, 'number'),
            ArrayReader::string($data, 'effect'),
            ArrayReader::string($data, 'window'),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * THE PLACE of the request waiting for an answer — the seat that must answer, nothing more yet.
 *
 * Fiche 1.3 gives it its kind (the closed `awaiting.kind` vocabulary, `pay` included — E5-10) and the shape of a
 * legal action; the rule tasks of waves 2 and 3 produce it. Until then no state carries one, and the field stays
 * typed rather than absent so that its arrival changes no reader of the state.
 */
#[Draft]
final readonly class PendingRequest
{
    public function __construct(
        public int $seat,
    ) {
    }

    /** @return array{seat: int} */
    public function toArray(): array
    {
        return ['seat' => $this->seat];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(ArrayReader::int($data, 'seat'));
    }
}

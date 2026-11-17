<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * How a game ended (1.2): the winning seat and the cause.
 *
 * The winner is null when nobody wins — the draw of 11.1.1.1, or two players meeting a defeat condition at the same
 * rule processing (9.2.1, « ces joueurs perdent »). Which of these the rule processing writes is fiche 2.6's.
 */
#[Draft]
final readonly class GameOutcome
{
    public function __construct(
        public ?int $winner,
        public EndCause $cause,
    ) {
    }

    /** @return array{winner: int|null, cause: string} */
    public function toArray(): array
    {
        return ['winner' => $this->winner, 'cause' => $this->cause->value];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(ArrayReader::nullableInt($data, 'winner'), EndCause::from(ArrayReader::string($data, 'cause')));
    }
}

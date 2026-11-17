<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * How a game ended (1.2): the winning seat and the cause.
 *
 * The winner is the opponent of the seat that loses (1.2.1). It is null when nobody wins: two players meeting a
 * defeat condition at the same rule processing (9.2.1, « ces joueurs perdent », `End/RuleProcessing`), or the draw of
 * 11.1.1.1, the only « match nul » the rulebook names. The turn of the end is `GameState::$turn`, which no step moves
 * once the game is over: it is not stored twice.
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

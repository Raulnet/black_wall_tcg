<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * How a game ended (1.2): its result (`GameResult`), the winning seat, and the cause EACH seat carries (ADR 0295).
 *
 * <a id="les-trois-fins"></a>
 * - a **victory** (`victory()`): the winner is the opponent of the seat that loses (1.2.1); the loser carries its cause,
 *   the winner none;
 * - a **double defeat** (`doubleDefeat()`): both seats meet a defeat condition at the same rule processing (9.2.1) and
 *   both lose, no winner — each carries its own cause, the same or not (one by the deck, the other by its Leader);
 * - a **draw** (`draw()`): no winner, both seats carrying the same cause — the infinite loop of 11.1.1.1 (`loop`), which
 *   no rule of the Draft produces yet, or six turns passed in a row, three by each player (`idle_turns`, a rule of the
 *   platform, ADR 0462, `End/IdleTurns`). A draw is never written as a double defeat.
 *
 * The turn of the end is `GameState::$turn`, which no step moves once the game is over: it is not stored twice. A
 * re-read throws on an outcome whose result, winner and causes disagree.
 */
#[Draft]
final readonly class GameOutcome
{
    /** The cause of a victory — the loser's; for a double defeat or a draw, the cause of seat 0. */
    public EndCause $cause;

    /** @param array{0: EndCause|null, 1: EndCause|null} $causes the cause each seat carries, by seat */
    private function __construct(
        public GameResult $result,
        public ?int $winner,
        public array $causes,
    ) {
        $this->cause = $causes[0] ?? $causes[1] ?? throw new \LogicException('An outcome carries a cause.');
    }

    /** 1.2.1 — `$winner` wins; its opponent loses by `$cause`. */
    public static function victory(int $winner, EndCause $cause): self
    {
        if (!in_array($winner, [0, 1], true)) {
            throw new \InvalidArgumentException(sprintf('No seat %d wins a two-player game.', $winner));
        }

        return new self(GameResult::Victory, $winner, 0 === $winner ? [null, $cause] : [$cause, null]);
    }

    /** 9.2.1, ADR 0295 — both seats lose at the same rule processing, each by its own cause. */
    public static function doubleDefeat(EndCause $seat0, EndCause $seat1): self
    {
        return new self(GameResult::DoubleDefeat, null, [$seat0, $seat1]);
    }

    /** 11.1.1.1 — the « match nul » of a loop nobody can stop; ADR 0462 — that of six turns passed in a row. */
    public static function draw(EndCause $cause = EndCause::UnstoppableLoop): self
    {
        if (!$cause->draws()) {
            throw new \InvalidArgumentException(sprintf('A draw is not ended by %s.', $cause->value));
        }

        return new self(GameResult::Draw, null, [$cause, $cause]);
    }

    /**
     * The rule of the end: the cause's for a victory or a draw — the losing seat's, or the one both seats carry
     * (`11.1.1.1`, `ADR 0462`) —, the result's own for a double defeat (9.2.1).
     */
    public function rule(): string
    {
        return GameResult::DoubleDefeat === $this->result ? $this->result->rule() : $this->cause->rule();
    }

    /** How a trace names the end: the loser's cause for a victory (`no_life`), else `double_defeat:no_life,deck_out`. */
    public function label(): string
    {
        if (GameResult::Victory === $this->result) {
            return $this->cause->value;
        }

        return $this->result->value . ':' . implode(',', array_map(
            static fn (?EndCause $cause): string => (string) $cause?->value,
            $this->causes,
        ));
    }

    /** @return array{result: string, winner: int|null, causes: array{0: string|null, 1: string|null}} */
    public function toArray(): array
    {
        return [
            'result' => $this->result->value,
            'winner' => $this->winner,
            'causes' => [$this->causes[0]?->value, $this->causes[1]?->value],
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $causes = ArrayReader::array($data, 'causes');
        if (2 !== count($causes) || !array_is_list($causes)) {
            throw new \UnexpectedValueException('An outcome carries one cause per seat.');
        }
        $read = array_map(
            static fn (mixed $cause): ?EndCause => null === $cause ? null : EndCause::from((string) $cause),
            $causes,
        );
        $winner = ArrayReader::nullableInt($data, 'winner');
        $outcome = match (GameResult::from(ArrayReader::string($data, 'result'))) {
            GameResult::Victory => self::victory((int) $winner, $read[1 - (int) $winner] ?? EndCause::Concession),
            GameResult::DoubleDefeat => self::doubleDefeat(
                $read[0] ?? throw new \UnexpectedValueException('Seat 0 of a double defeat carries a cause.'),
                $read[1] ?? throw new \UnexpectedValueException('Seat 1 of a double defeat carries a cause.'),
            ),
            GameResult::Draw => self::draw(
                $read[0] ?? throw new \UnexpectedValueException('Both seats of a draw carry its cause.'),
            ),
        };
        if ($outcome->toArray() !== ['result' => $data['result'], 'winner' => $winner, 'causes' => $causes]) {
            throw new \UnexpectedValueException('An outcome whose result, winner and causes disagree.');
        }

        return $outcome;
    }
}

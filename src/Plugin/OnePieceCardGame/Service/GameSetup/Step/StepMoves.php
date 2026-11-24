<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The moves of ONE step — a pure function of three readings (one-piece E5/4.6, ADR 0365 point 2): the state of the
 * previous rank, the state of the rank read, the fact of its journal line if it has one. No instrumentation of the
 * engine, no table, no key of the state: read twice, a rank gives the same list to the byte.
 *
 * <a id="partiel"></a>
 * **A step the vocabulary cannot say yet** — a fact of the game, a battle, an effect, the phases of a turn — gives what
 * the difference of the two states gives (`StepPlaces::difference()`: the turn begun, the phase reached, every card
 * whose place changed) and `partial: true`: an admission, not a silence. A step of the setup whose ordered moves do
 * not end where the state says every card is gets the same admission — the written order is never served against
 * the state.
 */
final readonly class StepMoves
{
    /** @param list<StepMove> $moves */
    private function __construct(
        public array $moves,
        public bool $partial,
    ) {
    }

    public static function of(GameState $before, GameState $after, ?StepFact $fact): self
    {
        $moves = null === $fact ? SetupSteps::imposed($before, $after) : SetupSteps::fact($before, $after, $fact);
        if (null !== $moves && self::covers($before, $after, $moves)) {
            return new self($moves, false);
        }

        return new self([...self::turn($before, $after), ...StepPlaces::difference($before, $after)], true);
    }

    /** @return list<array<string, mixed>> */
    public function served(StepNames $names): array
    {
        return array_map(static fn (StepMove $move): array => $move->toArray($names), $this->moves);
    }

    /**
     * Whether the ordered moves end where `$after` puts every card: each card the difference moves has a move, and
     * the last move of each card reaches its place in `$after`.
     *
     * @param list<StepMove> $moves
     */
    private static function covers(GameState $before, GameState $after, array $moves): bool
    {
        $reached = [];
        foreach ($moves as $move) {
            if (null !== $move->card) {
                $reached[$move->card] = $move->fields['to'];
            }
        }
        $places = StepPlaces::of($after);
        foreach (StepPlaces::difference($before, $after) as $move) {
            if (!isset($reached[(string) $move->card])) {
                return false;
            }
        }
        foreach ($reached as $id => $place) {
            if (($places[$id] ?? null) !== $place) {
                return false;
            }
        }

        return true;
    }

    /** @return list<StepMove> the turn begun and the phase reached, when they changed */
    private static function turn(GameState $before, GameState $after): array
    {
        $moves = [];
        if ($after->turn !== $before->turn && null !== $after->activeSeat) {
            $moves[] = StepMove::plain(StepMoveKind::TurnStart, ['turn' => $after->turn, 'seat' => $after->activeSeat]);
        }
        if (null !== $after->phase && ($after->phase !== $before->phase || $after->turn !== $before->turn)) {
            $moves[] = StepMove::plain(StepMoveKind::Phase, ['phase' => $after->phase->value]);
        }

        return $moves;
    }
}

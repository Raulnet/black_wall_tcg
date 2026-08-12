<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Step;

/**
 * Where a turn is: one Phase, and the Step inside it when that Phase has any.
 *
 * **The sequence is derived, never written down twice.** `Phase::cases()` is already declared to
 * mirror GameStructure.json's `turnStructure` list in order, and `Phase::steps()` already names
 * the Steps of the two Phases that have them. A second ordered list here would be a copy that
 * drifts the day a Phase is inserted — and rule 318's Cleanup is exactly the kind of thing that
 * would be inserted. So the eight positions of a turn are computed from those two, and a test
 * asserts the shape rather than a hand-written list asserting itself.
 *
 * Note what that ordering rests on: **the declaration order of the `Phase` enum is a rule fact**,
 * not a style choice. Reordering its cases reorders the turn.
 */
final readonly class TurnPosition
{
    public function __construct(
        public Phase $phase,
        public ?Step $step,
    ) {
    }

    /**
     * The eight positions of a turn, in the order rules 315-317 put them.
     *
     * @return list<self>
     */
    public static function sequence(): array
    {
        $positions = [];

        foreach (Phase::cases() as $phase) {
            $steps = $phase->steps();
            if ($steps === []) {
                // A Phase with no named Step is one position, and its `currentStep` is null —
                // the convention `Step`'s own docblock states.
                $positions[] = new self($phase, null);

                continue;
            }

            foreach ($steps as $step) {
                $positions[] = new self($phase, $step);
            }
        }

        return $positions;
    }

    public static function of(Boardgame $game): self
    {
        return new self($game->currentPhase(), $game->currentStep());
    }

    public function is(self $other): bool
    {
        return $this->phase === $other->phase && $this->step === $other->step;
    }

    /**
     * The task the rules attach to this position, or `null` where they attach none.
     *
     * **Not "what is Outstanding right now"** — the Main Phase answers 316.3 here whether or not
     * it has already been carried out, because that is a fact about the board and a position knows
     * none. `RiftboundTurnEngine::outstanding()` is the one that asks the board.
     */
    public function task(): ?TurnTaskId
    {
        return TurnTaskId::at($this->phase, $this->step);
    }

    /**
     * The next position of the turn, or `null` at the last one — which is not "the turn is stuck"
     * but rule 317.3: what follows the Expiration Step is another player's turn, and only
     * `Boardgame::advanceToNextTurn()` may say so. Returning a position here would let a caller
     * walk past the end of a turn without ever changing the Turn Player.
     */
    public function next(): ?self
    {
        $sequence = self::sequence();

        foreach ($sequence as $index => $position) {
            if ($position->is($this)) {
                return $sequence[$index + 1] ?? null;
            }
        }

        $step = $this->step;

        throw new \LogicException(sprintf(
            'Phase "%s" with step "%s" is not a position of a turn.',
            $this->phase->value,
            $step === null ? 'none' : $step->value,
        ));
    }
}

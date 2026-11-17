<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;

/** A game played by `DraftGame`: the game as it stopped (its state, its log, its buffer), how, and what it counted. */
#[Draft]
final readonly class DraftResult
{
    public function __construct(
        public LiveGame $game,
        public GameEnd $end,
        public Tally $tally,
    ) {
    }

    /** The turns played: the turn reached, or the limit when a limit stopped the game on the turn after it. */
    public function turnsPlayed(): int
    {
        return EndKind::TurnLimit === $this->end->kind ? (int) $this->end->limit : $this->game->state->turn;
    }
}

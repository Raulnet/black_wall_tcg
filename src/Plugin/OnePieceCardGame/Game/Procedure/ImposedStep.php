<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * ONE imposed step (`Advance::step()`): the procedure that applied — the rule processing or a procedure of the list —
 * and the state it returned. What a caller that writes a snapshot per step needs to name what happened (one-piece
 * E5/4.4).
 */
#[Draft]
final readonly class ImposedStep
{
    public function __construct(
        public Procedure $procedure,
        public GameState $state,
    ) {
    }

    /** The procedure's own name, in snake case (`shuffle_and_designate`) — an identifier, never a rule number. */
    public function name(): string
    {
        $short = (new \ReflectionClass($this->procedure))->getShortName();

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $short));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The rules of the game as ONE `FactApplier`: the fact applied by the rule that writes its kind, then the engine
 * advanced to the next request.
 *
 * It advances BEFORE the fact too: the origin of a `FactLog` is the state before any imposed step (the two lists and
 * the seed), and advancing a state at rest changes nothing — so `FactLog::replay()` with these rules redoes every
 * shuffle and every draw, and lands on the same bytes as the game that was played.
 */
#[Draft]
final readonly class AdvancingRules implements FactApplier
{
    public function __construct(
        private FactApplier $rules,
        private Advance $advance,
    ) {
    }

    public function kinds(): array
    {
        return $this->rules->kinds();
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        return $this->advance->advance($this->rules->apply($this->advance->advance($state), $fact));
    }

    public function advance(GameState $state): GameState
    {
        return $this->advance->advance($state);
    }
}

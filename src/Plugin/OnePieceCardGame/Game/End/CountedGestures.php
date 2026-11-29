<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The rules of the game, with the turn of the last gesture that counts written down (ADR 0463, `IdleTurns`): every
 * fact goes to the rules it wraps; a fact that counts (`IdleTurns::counts()`), once applied, marks its turn
 * (`GameState::withLastGestureTurn()`). A fact the rules refuse marks nothing — it is not applied.
 *
 * It wraps the composition rather than each applier: the three kinds that count are written by three rules
 * (`Play/`, `Battle/`, `Cost/`), and the count is none of theirs — it is the platform's (ADR 0462). Pure, as every
 * applier: the mark depends on the state and the fact only.
 */
#[Draft]
final readonly class CountedGestures implements FactApplier
{
    public function __construct(private FactApplier $rules)
    {
    }

    public function kinds(): array
    {
        return $this->rules->kinds();
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $applied = $this->rules->apply($state, $fact);
        if (!IdleTurns::counts($state, $fact) || $applied->turn !== $state->turn) {
            return $applied;
        }

        return $applied->withLastGestureTurn();
    }
}

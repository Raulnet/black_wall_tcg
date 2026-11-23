<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * The rules of the game as ONE `FactApplier`: the fact applied by the rule that writes its kind, then the engine
 * advanced to the next request.
 *
 * It advances BEFORE the fact too: the origin of a `FactLog` is the state before any imposed step (the two lists and
 * the seed), and advancing a state at rest changes nothing — so `FactLog::replay()` with these rules redoes every
 * shuffle and every draw, and lands on the same bytes as the game that was played.
 *
 * <a id="les-issues-d-un-fait"></a>
 * **What the effects became is per fact**: the outcomes the previous fact left (`EffectResolution::$outcomes`) are
 * emptied before a fact applies, so that a state carries what ITS last fact made of the effects it opened, and no
 * more (fiche 3.2).
 *
 * <a id="une-partie-finie"></a>
 * **A game over takes no fact** (1.2.1: « la partie se termine »): any fact, a concession included, is refused
 * (`\DomainException`) with the rule of its end — the same refusal `LegalActionSources::judge()` gives an answer.
 */
#[Draft]
final readonly class AdvancingRules implements FactApplier
{
    /**
     * @param bool $settles whether a fact applied is advanced to the next request (the Draft's loop); `false` leaves
     *                      the imposed steps to the caller, one at a time (`Referee::stepwise()`, one-piece E5/4.4)
     */
    public function __construct(
        private FactApplier $rules,
        private Advance $advance,
        private bool $settles = true,
    ) {
    }

    public function kinds(): array
    {
        return $this->rules->kinds();
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $state = $this->advance->advance($state);
        if (null !== $state->outcome) {
            throw new \DomainException(sprintf(
                'The game is over (%s): no %s fact is applied to it.',
                $state->outcome->rule(),
                $fact->kind->value,
            ));
        }

        $state = StateResolution::replaced($state, $state->resolution->withoutOutcomes());

        $applied = $this->rules->apply($state, $fact);

        return $this->settles ? $this->advance->advance($applied) : $applied;
    }

    public function advance(GameState $state): GameState
    {
        return $this->advance->advance($state);
    }

    /** One imposed step ({@see Advance::step()}). */
    public function step(GameState $state): ?ImposedStep
    {
        return $this->advance->step($state);
    }
}

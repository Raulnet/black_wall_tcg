<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * « Avancer » — what the engine does between two answers: it applies the imposed steps (`Procedure`) one after the
 * other until a request is pending, the game is over, or no step applies any more.
 *
 * <a id="le-traitement-des-regles"></a>
 * **The rule processing comes first, at every step, before the pending request is even looked at** (9.1.2: « résolu
 * immédiatement […] même si d'autres actions sont en train d'être effectuées »): a state a fact left with a request
 * AND a defeat condition ends there, the request never served; no imposed step is taken on a game that is lost.
 *
 * <a id="au-repos"></a>
 * - **At rest** (a request pending, or an outcome) it changes nothing: advancing twice is advancing once, so it can be
 *   called before and after every fact (`AdvancingRules`) without changing what a replay rebuilds.
 * - **Stopped without a request** is a state whose next step no rule writes yet. `LegalActionSources::judge()` names
 *   it; this class does not throw on it.
 * - A step that would apply forever is a defect of its procedure: it is refused after `LIMIT` steps.
 */
#[Draft]
final readonly class Advance
{
    private const int LIMIT = 10000;

    /** @var list<Procedure> */
    private array $procedures;

    /** @param iterable<Procedure> $procedures */
    public function __construct(private Procedure $ruleProcessing, iterable $procedures)
    {
        $this->procedures = array_values([...$procedures]);
    }

    public function advance(GameState $state): GameState
    {
        for ($steps = 0; $steps < self::LIMIT; ++$steps) {
            $step = $this->step($state);
            if (null === $step) {
                return $state;
            }
            $state = $step->state;
        }

        throw new \LogicException(sprintf('The engine took %d imposed steps without stopping.', self::LIMIT));
    }

    /**
     * <a id="un-pas"></a>
     * **ONE imposed step, or null when the state is at rest** (one-piece E5/4.4): the rule processing first, then the
     * pending request, then the first procedure that applies — the body of `advance()`, which is nothing but this step
     * repeated. A caller that writes one snapshot per step goes through here and lands on the same bytes.
     */
    public function step(GameState $state): ?ImposedStep
    {
        if (null !== $state->outcome) {
            return null;
        }
        $processed = $this->ruleProcessing->next($state);
        if (null !== $processed) {
            return new ImposedStep($this->ruleProcessing, $processed);
        }
        if (null !== $state->pending) {
            return null;
        }
        foreach ($this->procedures as $procedure) {
            $next = $procedure->next($state);
            if (null !== $next) {
                return new ImposedStep($procedure, $next);
            }
        }

        return null;
    }
}

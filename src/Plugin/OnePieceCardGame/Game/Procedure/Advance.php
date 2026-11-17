<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * « Avancer » — what the engine does between two answers: it applies the imposed steps (`Procedure`) one after the
 * other until a request is pending, the game is over, or no step applies any more.
 *
 * <a id="au-repos"></a>
 * - **At rest** (a request pending, or an outcome) it changes nothing: advancing twice is advancing once, so it can be
 *   called before and after every fact (`AdvancingRules`) without changing what a replay rebuilds.
 * - **Stopped without a request** is a state whose next step no rule writes yet — the first turn's Refresh phase, until
 *   fiche 2.2. `LegalActionSources::judge()` names it; this class does not throw on it.
 * - A step that would apply forever is a defect of its procedure: it is refused after `LIMIT` steps.
 */
#[Draft]
final readonly class Advance
{
    private const int LIMIT = 10000;

    /** @var list<Procedure> */
    private array $procedures;

    /** @param iterable<Procedure> $procedures */
    public function __construct(iterable $procedures)
    {
        $this->procedures = array_values([...$procedures]);
    }

    public function advance(GameState $state): GameState
    {
        for ($steps = 0; $steps < self::LIMIT; ++$steps) {
            if (null !== $state->pending || null !== $state->outcome) {
                return $state;
            }
            $next = $this->step($state);
            if (null === $next) {
                return $state;
            }
            $state = $next;
        }

        throw new \LogicException(sprintf('The engine took %d imposed steps without stopping.', self::LIMIT));
    }

    private function step(GameState $state): ?GameState
    {
        foreach ($this->procedures as $procedure) {
            $next = $procedure->next($state);
            if (null !== $next) {
                return $next;
            }
        }

        return null;
    }
}

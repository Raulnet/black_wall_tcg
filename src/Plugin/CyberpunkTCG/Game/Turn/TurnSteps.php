<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;

/**
 * The imposed steps of the turn, by phase — cyberpunk E8/2.6. `Engine\Referee` asks it once the pre-game setup has
 * none left (`Setup\SetupSteps`).
 *
 * <a id="l-accueil"></a>
 * **Where a step of the turn lives**: one class per family of steps, each a pure function of the state, asked here
 * by the phase the state stands in:
 *
 * | Phase | Its steps | Fiche |
 * |---|---|---|
 * | `start` | [`StartPhaseSteps`](StartPhaseSteps.php) | 2.6 |
 * | `main` | none yet: the steps of an attack (9.4 → 9.24) | 2.9 |
 * | `end` | none yet: the End of Turn check (8.16 → 8.18) | 2.10 |
 *
 * **No step while a seat is asked, before the first turn, or once the game has ended** (1.13, 1.17). A family that
 * needs chance takes `Chance\Chance` in its constructor, as `Setup\SetupSteps` does; a seat's answer is not a step —
 * its consequence is [`TurnAnswers`](TurnAnswers.php).
 */
final readonly class TurnSteps
{
    private StartPhaseSteps $start;

    public function __construct()
    {
        $this->start = new StartPhaseSteps();
    }

    public function next(GameState $state): ?StepTaken
    {
        if (0 === $state->turn || null !== $state->request || null !== $state->result) {
            return null;
        }

        return match ($state->phase) {
            Phase::Start => $this->start->next($state),
            default => null,
        };
    }
}

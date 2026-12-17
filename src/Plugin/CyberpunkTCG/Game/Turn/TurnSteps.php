<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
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
 * | `main` | an attack in progress: [`AttackSteps`](AttackSteps.php) (9.4 → 9.24) | 2.9 |
 * | `end` | the End of Turn check: [`EndOfTurnSteps`](EndOfTurnSteps.php#la-fin-du-tour) (8.16 → 8.18) | 2.10 |
 *
 * **Before any of them, the effects** (10.11.1, E8/2.12): composed with an [`EffectEngine`](
 * ../Effect/EffectEngine.php#le-moteur-des-effets), a pending or resolving effect takes its steps first, and a Main
 * Phase whose gesture made an effect pending opens its request again once nothing is left.
 *
 * **No step while a seat is asked, before the first turn, or once the game has ended** (1.13, 1.17). A family that
 * needs chance takes `Chance\Chance` in its constructor, as `Setup\SetupSteps` does, and one that reads the
 * cards the reader (`AttackSteps`); a seat's answer is not a step —
 * its consequence is [`TurnAnswers`](TurnAnswers.php).
 */
final readonly class TurnSteps
{
    private StartPhaseSteps $start;

    private ?AttackSteps $attack;

    private EndOfTurnSteps $end;

    public function __construct(?CharacteristicsReader $cards = null, private ?EffectEngine $effects = null)
    {
        $triggering = null === $cards ? null : new Triggering($cards, $effects);
        $this->start = new StartPhaseSteps($triggering, null === $cards ? null : Restrictions::of($cards));
        $this->end = new EndOfTurnSteps($triggering);
        $this->attack = null === $cards ? null : new AttackSteps($cards, $effects);
    }

    public function next(GameState $state): ?StepTaken
    {
        if (0 === $state->turn || null !== $state->request || null !== $state->result) {
            return null;
        }
        $effect = $this->effects?->next($state);
        if (null !== $effect) {
            return $effect; // 10.11.1: a pending or resolving effect comes before any step of the phase
        }

        return match ($state->phase) {
            Phase::Start => $this->start->next($state),
            Phase::Main => null === $state->attack && [] === $state->effects->replaced ? null : (
                $this->attack ?? throw new \LogicException(
                    'The steps of an attack read power: this referee has no reader of the cards.',
                )
            )->next($state),
            Phase::End => $this->end->next($state),
            null => null,
        };
    }
}

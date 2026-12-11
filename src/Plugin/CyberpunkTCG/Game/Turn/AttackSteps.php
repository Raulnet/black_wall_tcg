<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The imposed steps of an attack — 9.4 → 9.24, cyberpunk E8/2.9, kit B6, B7, B8. `TurnSteps` asks it in the Main
 * Phase while an attack is in progress and nobody is asked; the attack's step (`Attack::$step`) names the next:
 *
 * | Attack step | Imposed step | Rules |
 * |---|---|---|
 * | `declare` | `open_react_step` — on to the React Step, the defending player asked (`react`) | 9.6, 9.7 |
 * | `fight` | `fight` — [the fight](Fight.php#le-fight), its defeats, the end of the attack | 9.16, 11.4, 11.6, 9.24 |
 * | `steal` | `open_steal_step`, then `steal` once every Gig is chosen — [the steal](Steal.php#le-steal) | 9.20, 11.5 |
 *
 * The answers between them (`attack`, `react_call_legend`, `end_react_step`, `steal_gig`) are
 * [`AttackAnswers`](AttackAnswers.php#les-reponses)'. Every step reads power, so a referee without a reader of the
 * cards cannot take them.
 */
final readonly class AttackSteps
{
    private Fight $fight;

    private Steal $steal;

    public function __construct(CharacteristicsReader $cards, ?EffectEngine $effects = null)
    {
        $reading = new AttackReading($cards);
        $this->fight = new Fight($reading, new Defeat($cards), new Triggering($cards, $effects));
        $this->steal = new Steal($reading);
    }

    public function next(GameState $state): StepTaken
    {
        return match (AttackReading::of($state)->step) {
            AttackStep::Declare => self::openReactStep($state),
            AttackStep::Fight => $this->fight->step($state),
            AttackStep::Steal => $this->steal->next($state),
            AttackStep::React => throw new \LogicException('The React Step ends by an answer (9.12).'),
        };
    }

    /**
     * 9.6, 9.7: the {ATTACK} effects resolved (the steps of the effects come first, 10.11.1, 11.25.2.2), the attack
     * goes on — the defending player is asked to react. 9.6's « the attacker or the defending Unit is no longer in the
     * field » cannot hold yet: no effect executed moves a piece (E8/2.13; the verbs of the field are E8/2.15's).
     */
    private static function openReactStep(GameState $state): StepTaken
    {
        $defending = 1 - (int) $state->activeSeat;
        $attack = AttackReading::of($state)->withStep(AttackStep::React);

        return new StepTaken(
            TurnStep::OpenReactStep,
            $defending,
            $state->withAttack($attack)->withRequest(new PendingRequest($defending, RequestKind::React)),
        );
    }
}

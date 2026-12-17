<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replacements;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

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
        $triggering = new Triggering($cards, $effects);
        $replacing = null === $effects ? null : Replacements::of($cards); // E8/2.21: none at the palier B
        $gestures = null === $effects ? null : Gestures::of($cards); // E8/2.23.4: a fight won by an effect
        $this->fight = new Fight($reading, new Defeat($cards), $triggering, $replacing, $gestures);
        $this->steal = new Steal($reading, $triggering, $replacing);
    }

    /**
     * The next step of the attack — or, the attack ended while a loser of its fight still waits for its replacement
     * (9.13, E11/2.2.2), [the remainder of that fight](Fight.php#le-reste).
     */
    public function next(GameState $state): StepTaken
    {
        if (null === $state->attack) {
            return $this->fight->remainder($state);
        }

        return match (AttackReading::of($state)->step) {
            AttackStep::Declare => self::openReactStep($state),
            AttackStep::Fight => $this->fight->step($state),
            AttackStep::Steal => $this->steal->next($state),
            AttackStep::React => throw new \LogicException('The React Step ends by an answer (9.12).'),
        };
    }

    /**
     * 9.6, 9.7: the {ATTACK} effects resolved (the steps of the effects come first, 10.11.1, 11.25.2.2), the attack
     * goes on — the defending player is asked to react. **9.6**: once they are resolved, if the attacker or the
     * defending Unit is no longer in the field — an {ATTACK} that bottom-decks a rival Unit, E8/2.14 —, the attack
     * ends instead (9.21 → 9.24), the step serving `revealed.ended`. Played by the referee, the attack has already
     * ended at the state the piece left ([`AttackReading::left()`](AttackReading.php#la-fin-anticipee), E11/2.2.2):
     * this check answers only a state handed to these steps without the loop.
     */
    private static function openReactStep(GameState $state): StepTaken
    {
        $active = (int) $state->activeSeat;
        $defending = 1 - $active;
        $attack = AttackReading::of($state)->withStep(AttackStep::React);
        $gone = ZoneKind::Field !== $state->seat($active)->zoneOf($attack->attacker)
            || (null !== $attack->target && ZoneKind::Field !== $state->seat($defending)->zoneOf($attack->target));
        if ($gone) {
            return new StepTaken(TurnStep::OpenReactStep, $active, AttackReading::ended($state), ['ended' => '9.6']);
        }

        return new StepTaken(
            TurnStep::OpenReactStep,
            $defending,
            $state->withAttack($attack)->withRequest(new PendingRequest($defending, RequestKind::React)),
        );
    }
}

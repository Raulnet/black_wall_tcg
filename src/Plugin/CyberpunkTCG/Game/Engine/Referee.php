<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Chance\ChanceSource;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredDraws;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactApplier;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupAnswers;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupSteps;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\AttackReading;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnAnswers;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnSteps;

/**
 * The loop of the engine — cyberpunk E8/2.3: imposed steps until a seat is asked, an answer judged by the offer, a
 * fact, then imposed steps again. Every later rule passes through it.
 *
 * <a id="la-boucle"></a>
 * - `advance()` takes ONE imposed step — the setup's (`SetupSteps`) until the first turn has begun, then the turn's
 *   (`Turn\TurnSteps`, E8/2.6) —, or none when the state rests: a request open, or the game ended. `settle()` takes
 *   them all.
 * - `answer()` judges a seat's action identifier against `LegalActions::offer()` of the state (`Offer::judge()`, the
 *   one definition of legal). Refused, the state comes back unchanged with the rule and the reason; with no request
 *   open, the refusal cites 7.4 during the setup (its steps come in their listed order) and 8.1 after it. Accepted,
 *   the answer becomes a `Fact` and its consequence is applied (`SetupAnswers`, `Turn\TurnAnswers`); the steps that
 *   follow are not taken; the answer carries what was paid and the effects skipped (E8/2.7). Every legal action is
 *   played since E8/2.10 ([ce qui se joue](../Turn/TurnAnswers.php#ce-qui-se-joue)): a request open is a request a
 *   CPU seat can be asked.
 * - the game ended (`GameState::$result`, 1.13, 1.17), nothing is asked and no step is taken any more; a concession
 *   (1.16) is not an answer to a request but an act at any point, [`Concession`](Concession.php).
 * - `apply()` is the `FactApplier` the replay uses (`FactLog::replay()`): settle, judge the fact against the offer —
 *   a fact that is not legal there THROWS, a log that does not replay is not a game —, apply it, settle. Playing and
 *   replaying therefore cross the same code, and the state after the last fact is the same, to the byte.
 *
 * <a id="le-repos"></a>
 * **The origin is not at rest**: it has the throw of 7.5.1 to take. `FactLog::replay()` over no fact returns the
 * origin; over one fact or more it returns the state at rest after the last, because `apply()` settles before and
 * after.
 *
 * Its chance is composed once (`for()`, `ChanceSource::for()`), from the seed of the origin or the declaration of a
 * declared game (ADR 0665); every draw goes on with the state it returns. Its reader of the cards
 * (`Card\CharacteristicsReader`) serves the offers of the turn that read them (`offer()`): a referee composed without
 * one plays the setup and the Start Phase, and raises on the offer of the Main Phase.
 * Its reader of the CardAst (`Ability\Abilities`, E8/1.8) serves the requests of the effects and `activate`; with
 * both readers it composes [the effects](../Effect/EffectEngine.php#le-moteur-des-effets) (E8/2.12): a trigger met
 * makes a line pending, its steps come before the phase's, and an answer to an effect request is theirs. Without the
 * CardAst, no effect is pending and every {PLAY} stays skipped, as at the palier B.
 *
 * **Every step and every answer leaves the effects with a duration kept** (E8/2.15,
 * [`Lasting::kept()`](../Effect/Lasting.php#une-piece-partie)): a card that has left the field and the Legends area is
 * no longer named by them — this loop is the one place every move crosses. **An attack whose attacker or defending
 * Unit has left the field ends there too** (9.13, E11/2.2.2), whatever its step.
 */
final readonly class Referee implements FactApplier
{
    private SetupSteps $setup;

    private TurnSteps $turn;

    private TurnAnswers $answers;
    private ?EffectEngine $effects;

    public function __construct(
        Chance $chance,
        private ?CharacteristicsReader $cards = null,
        private ?Abilities $abilities = null,
    ) {
        $this->setup = new SetupSteps($chance);
        $this->effects = null === $cards || null === $abilities ? null : new EffectEngine(
            $cards,
            $abilities,
            chance: $chance,
        );
        $this->turn = new TurnSteps($cards, $this->effects);
        $this->answers = new TurnAnswers($chance, $cards, $this->effects, $abilities);
    }

    public static function for(
        GameState $origin,
        ?DeclaredDraws $declared = null,
        ?CharacteristicsReader $cards = null,
        ?Abilities $abilities = null,
    ): self {
        return new self(ChanceSource::for($origin->seed, $declared), $cards, $abilities);
    }

    public function advance(GameState $state): ?StepTaken
    {
        if (null !== $state->result) {
            return null; // 1.13, 1.17: the game has ended — during a turn, or conceded during the setup (1.16)
        }

        $step = $this->setup->next($state) ?? $this->turn->next($state);

        return null === $step ? null : new StepTaken(
            $step->step,
            $step->seat,
            self::kept($step->state),
            $step->revealed,
            $step->draws,
            $step->skipped,
        );
    }

    /** The offer of the request open, read with this referee's reader of the cards; `null` when nobody is asked. */
    public function offer(GameState $state): ?Offer
    {
        return LegalActions::offer($state, $this->cards, $this->abilities);
    }

    public function settle(GameState $state): Settled
    {
        $steps = [];
        while (null !== $step = $this->advance($state)) {
            $steps[] = $step;
            $state = $step->state;
        }

        return new Settled($steps, $state);
    }

    public function answer(GameState $state, int $seat, string $actionId): Answer
    {
        $offer = $this->offer($state);
        if (null === $offer) {
            return new Answer(ActionVerdict::refuse(0 === $state->turn ? '7.4' : '8.1', sprintf(
                'No seat is asked anything: "%s" from seat %d answers nothing.',
                $actionId,
                $seat,
            )), null, $state);
        }
        $verdict = $offer->judge($seat, $actionId);
        if (null === $verdict->action) {
            return new Answer($verdict, null, $state);
        }
        $kind = $offer->request->kind;
        $fact = new Fact($seat, $kind, $verdict->action);
        if ($kind->isSetup()) {
            return new Answer($verdict, $fact, SetupAnswers::consequence($state, $fact));
        }
        if ($kind->isEffect()) {
            $effects = $this->effects ?? throw new \LogicException('An effect request is answered by the executor.');

            return new Answer($verdict, $fact, self::kept($effects->answer($state, $fact, $offer->ask)));
        }
        $played = $this->answers->consequence($state, $fact);

        return new Answer($verdict, $fact, self::kept($played->state), $played->paid, $played->skipped);
    }

    /**
     * What every step and every answer leaves behind, this loop being the one place every move crosses: an attack
     * whose attacker or defending Unit has left the field ends at once (9.13,
     * [`AttackReading::left()`](../Turn/AttackReading.php#la-fin-anticipee), E11/2.2.2), then the effects with a
     * duration are kept (E8/2.15).
     */
    private static function kept(GameState $state): GameState
    {
        return Lasting::kept(AttackReading::left($state));
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $answer = $this->answer($this->settle($state)->state, $fact->seat, $fact->action->id);
        if (null === $answer->fact || $answer->fact->kind !== $fact->kind) {
            throw new \LogicException(sprintf(
                'The fact "%s" of seat %d does not replay here: %s',
                $fact->action->id,
                $fact->seat,
                $answer->verdict->reason ?? sprintf('it answers `%s`.', $fact->kind->value),
            ));
        }

        return $this->settle($answer->state)->state;
    }
}

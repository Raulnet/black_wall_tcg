<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Hearing;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectAsk;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\Turn\Triggering;

/**
 * <a id="le-moteur-des-effets"></a>
 * The effects of the engine — cyberpunk E8/2.12, composed by `Engine\Referee` when it has both readers (the cards and
 * the CardAst): what a gesture asks when a trigger is met (`pend()`), the imposed steps while an effect is pending or
 * resolving (`next()`), and the consequence of an answer to an effect request (`answer()`).
 *
 * `next()` comes BEFORE the steps of the phase (10.11.1): [the queue](EffectQueue.php#la-file) with nothing resolving,
 * [the executor](Executor.php#l-executeur) with an effect resolving, and `resume_main_phase` once nothing is left in
 * a Main Phase with no attack — the request the gesture closed open again —, or `resume_react_step` once nothing is
 * left in a React Step (9.11: a reaction's effects resolved, the defending player may react again, E8/2.13).
 */
final readonly class EffectEngine
{
    private Triggered $triggered;
    private EffectQueue $queue;
    private Executor $executor;
    private EffectAnswers $answers;
    private ProgramCost $costs;
    private Hearing $hearing;

    public function __construct(
        CharacteristicsReader $cards,
        Abilities $abilities,
        ?Handlers $handlers = null,
        ?Chance $chance = null,
    ) {
        $handlers ??= Handlers::standard();
        $this->triggered = new Triggered($abilities, $cards, $handlers);
        $this->queue = new EffectQueue($abilities, $cards, $handlers);
        $this->executor = new Executor($abilities, $cards, $handlers, $chance, new Triggering($cards, $this));
        $this->answers = new EffectAnswers($this->queue, $abilities);
        $this->costs = new ProgramCost($abilities, $handlers);
        $this->hearing = new Hearing($abilities, $cards, $this->triggered);
    }

    /** {@see Triggered::pend()}: `$controller` and `$power` what the piece was, when it has just left its area. */
    public function pend(
        GameState $state,
        string $keyword,
        string $cardId,
        ?int $controller = null,
        ?int $power = null,
    ): Pended {
        return $this->triggered->pend($state, $keyword, $cardId, $controller, $power);
    }

    /**
     * [Who hears](Event/Hearing.php#qui-entend) an event (E8/2.18): the lines whose trigger written in words it meets,
     * pending, read on `$before` when the event moved a piece (10.10.1).
     *
     * @return array{0: GameState, 1: int, 2: list<array{0: string, 1: string}>}
     */
    public function heard(GameState $after, Occurrence $event, ?GameState $before = null): array
    {
        return $this->hearing->heard($after, $event, $before);
    }

    /**
     * A moment of `$seat`'s turn (8.6.2.2, 8.16.1), the lines waiting for it pending (E8/2.18).
     *
     * @return array{0: GameState, 1: int, 2: list<array{0: string, 1: string}>}
     */
    public function moment(GameState $state, string $timing, int $seat): array
    {
        return $this->hearing->moment($state, $timing, $seat);
    }

    /** {@see Triggered::played()}: the text of a Program just paid (4.14, E8/2.17). */
    public function program(GameState $state, CardInstance $card, int $seat): Pended
    {
        return $this->triggered->played($state, $card, $seat);
    }

    /** What a Program asks to be paid ([its cost changes](ProgramCost.php#le-cout-d-un-program), E8/2.17). */
    public function costs(): ProgramCost
    {
        return $this->costs;
    }

    /** `null` when no effect is pending nor resolving and no Main Phase waits to resume. */
    public function next(GameState $state): ?StepTaken
    {
        if (null !== $state->effects->resolving) {
            return $this->executor->next($state);
        }
        if ([] !== $state->effects->pending) {
            return $this->queue->next($state);
        }
        if (Phase::Main !== $state->phase || null === $state->activeSeat) {
            return null;
        }
        $seat = $state->activeSeat;
        if (null !== $state->attack) {
            return AttackStep::React === $state->attack->step ? new StepTaken(
                EffectStep::ResumeReactStep,
                1 - $seat,
                $state->withRequest(new PendingRequest(1 - $seat, RequestKind::React)),
            ) : null; // 9.6, 9.17: the attack goes on, or ends, by its own steps
        }

        return new StepTaken(
            EffectStep::ResumeMainPhase,
            $seat,
            $state->withRequest(new PendingRequest($seat, RequestKind::MainPhase)),
        );
    }

    public function answer(GameState $state, Fact $fact, ?EffectAsk $ask): GameState
    {
        return $this->answers->consequence($state, $fact, $ask);
    }
}

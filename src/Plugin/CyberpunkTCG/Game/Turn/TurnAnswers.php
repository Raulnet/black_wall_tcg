<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What an accepted answer of the turn does to the state — cyberpunk E8/2.6, the twin of `Setup\SetupAnswers`: the
 * consequence of the gesture, and nothing more; the imposed steps that follow are `TurnSteps`'.
 *
 * <a id="ce-qui-se-joue"></a>
 * **Every answer of the turn is played** since E8/2.10: `roll_gig` (8.6.5, [`RollIn`](RollIn.php)), and in the Main
 * Phase `sell_for_turn` (8.11, [`SellForTurn`](SellForTurn.php)), `call_legend` (11.14, [`CallALegend`](
 * CallALegend.php)) — E8/2.7 —, the four plays of a card, `play_unit`, `play_gear`, `play_program`, `play_legend`
 * (8.13, 11.7, [`PlayACard`](PlayACard.php#jouer-une-carte)) — E8/2.8 —, the Main Phase request staying open after
 * each; `attack`, and every answer of the React Step and the Steal Step — `react_call_legend`, `end_react_step`,
 * `steal_gig` ([`AttackAnswers`](AttackAnswers.php#les-reponses)) — E8/2.9; and `pass_turn` (8.9,
 * [`EndOfTurnSteps::pass()`](EndOfTurnSteps.php#passer)) — E8/2.10; `activate` (8.14, 10.20,
 * [`ActivateAnEffect`](ActivateAnEffect.php#activer-un-effet)) — E8/2.19; the keywords' — `go_solo`
 * ([`PlayACard`](PlayACard.php#go-solo)), `block` ([`Block`](Block.php#bloquer)), `react_play_program` and
 * `react_activate` (played and activated as in the Main Phase, 11.30.3) — E8/2.22. A CPU seat is therefore asked
 * every request
 * of the turn, and no legal action is refused for being « not played yet » any more.
 */
final readonly class TurnAnswers
{
    private RollIn $rollIn;

    private ?CallALegend $call;

    private ?PlayACard $play;

    private ?AttackAnswers $attack;

    private ?ActivateAnEffect $activate;

    private ?Block $block;

    public function __construct(
        Chance $chance,
        ?CharacteristicsReader $cards = null,
        ?EffectEngine $effects = null,
        ?Abilities $abilities = null,
    ) {
        $this->rollIn = new RollIn($chance, null === $cards ? null : new Triggering($cards, $effects));
        if (null === $cards) {
            $this->call = null;
            $this->play = null;
            $this->attack = null;
            $this->activate = null;
            $this->block = null;

            return;
        }
        $pay = new Pay(new Payment($cards));
        $this->call = new CallALegend($pay, $cards, $effects);
        $this->play = new PlayACard($pay, $cards, $effects, $abilities);
        $this->attack = new AttackAnswers(new AttackReading($cards), new Triggering($cards, $effects));
        $this->activate = null === $effects ? null : new ActivateAnEffect($pay, $cards, $effects);
        $this->block = new Block(new Triggering($cards, $effects));
    }

    /** The fact is a legal answer of a request of the turn ([every one is played](#ce-qui-se-joue)). */
    public function consequence(GameState $state, Fact $fact): Played
    {
        $designated = $fact->action->designates[0] ?? '';

        return match ($fact->action->kind) {
            ActionKind::RollGig => $this->rollIn->consequence($state, $fact->seat, $designated),
            ActionKind::SellForTurn => SellForTurn::consequence($state, $fact->seat, $designated),
            ActionKind::CallLegend, ActionKind::ReactCallLegend => ($this->call ?? throw new \LogicException(
                'A call of a Legend pays and reads its card: this referee has no reader of the cards.',
            ))->consequence($state, $fact->seat, $designated),
            ActionKind::EndReactStep => AttackAnswers::endReactStep($state),
            ActionKind::Attack, ActionKind::StealGig => $this->attack($state, $fact),
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::PlayLegend,
            ActionKind::GoSolo, ActionKind::ReactPlayProgram => (
                $this->play ?? throw new \LogicException(
                    'A card played pays and reads its card: this referee has no reader of the cards.',
                )
            )->consequence($state, $fact->seat, self::played($fact->action)),
            ActionKind::Activate, ActionKind::ReactActivate => ($this->activate ?? throw new \LogicException(
                'An activation resolves an effect: this referee has no reader of the CardAst (E8/2.19).',
            ))->consequence($state, $fact->seat, $fact->action),
            ActionKind::Block => ($this->block ?? throw new \LogicException(
                'A block reads its card: this referee has no reader of the cards.',
            ))->consequence($state, $fact->seat, $designated),
            ActionKind::PassTurn => EndOfTurnSteps::pass($state),
            default => throw new \LogicException(sprintf(
                '"%s" answers a request of the pre-game setup: its consequence is `Setup\\SetupAnswers`\'.',
                $fact->action->id,
            )),
        };
    }

    /** E8/2.22, 9.10.1: a {Quick} Program played as a reaction is played as in the Main Phase (11.30.3). */
    private static function played(LegalAction $action): LegalAction
    {
        return ActionKind::ReactPlayProgram === $action->kind
            ? new LegalAction(ActionKind::PlayProgram, $action->designates)
            : $action;
    }

    private function attack(GameState $state, Fact $fact): Played
    {
        $attack = $this->attack ?? throw new \LogicException(
            'An attack reads power: this referee has no reader of the cards.',
        );
        $designates = $fact->action->designates;

        return ActionKind::Attack === $fact->action->kind
            ? $attack->declare($state, $fact->seat, $designates[0], $designates[1])
            : $attack->steal($state, $fact->seat, $designates[0]);
    }
}

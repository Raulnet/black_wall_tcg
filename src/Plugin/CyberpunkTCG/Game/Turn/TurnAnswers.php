<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What an accepted answer of the turn does to the state — cyberpunk E8/2.6, the twin of `Setup\SetupAnswers`: the
 * consequence of the gesture, and nothing more; the imposed steps that follow are `TurnSteps`'.
 *
 * <a id="ce-qui-se-joue"></a>
 * **The actions the engine plays** (`playsAction()`): `roll_gig` (8.6.5, [`RollIn`](RollIn.php)), and in the Main
 * Phase `sell_for_turn` (8.11, [`SellForTurn`](SellForTurn.php)), `call_legend` (11.14, [`CallALegend`](
 * CallALegend.php)) — E8/2.7 — and the four plays of a card, `play_unit`, `play_gear`, `play_program`, `play_legend`
 * (8.13, 11.7, [`PlayACard`](PlayACard.php#jouer-une-carte)) — E8/2.8 —, the Main Phase request staying open after
 * each; `attack`, and every answer of the React Step and the Steal Step — `react_call_legend`, `end_react_step`,
 * `steal_gig` ([`AttackAnswers`](AttackAnswers.php#les-reponses)) — E8/2.9. `pass_turn` has its offer (fiche 1.5)
 * but no consequence yet: fiche 2.10 writes it. Until then `Engine\Referee::answer()` refuses it (`notPlayedYet()`), its offer
 * intact.
 *
 * Two questions, kept apart: `plays()` — the engine plays EVERY answer of the request, so a CPU can be asked it (its
 * policy may pick any); `playsAny()` — it plays SOME, so a seat that names its answer (a human, a declared game) can
 * be asked it. `main_phase` is the second and not the first since E8/2.7; `react` and `steal` are both since E8/2.9.
 */
final readonly class TurnAnswers
{
    /** The actions of the turn the engine plays, by [`ce qui se joue`](#ce-qui-se-joue). */
    private const array PLAYED = [
        ActionKind::RollGig,
        ActionKind::SellForTurn,
        ActionKind::CallLegend,
        ActionKind::PlayUnit,
        ActionKind::PlayGear,
        ActionKind::PlayProgram,
        ActionKind::PlayLegend,
        ActionKind::Attack,
        ActionKind::ReactCallLegend,
        ActionKind::EndReactStep,
        ActionKind::StealGig,
    ];

    private RollIn $rollIn;

    private ?CallALegend $call;

    private ?PlayACard $play;

    private ?AttackAnswers $attack;

    public function __construct(Chance $chance, ?CharacteristicsReader $cards = null)
    {
        $this->rollIn = new RollIn($chance);
        if (null === $cards) {
            $this->call = null;
            $this->play = null;
            $this->attack = null;

            return;
        }
        $pay = new Pay(new Payment($cards));
        $this->call = new CallALegend($pay, $cards);
        $this->play = new PlayACard($pay, $cards);
        $this->attack = new AttackAnswers(new AttackReading($cards));
    }

    public static function plays(RequestKind $kind): bool
    {
        return $kind->isSetup() || in_array($kind, [RequestKind::RollIn, RequestKind::React, RequestKind::Steal], true);
    }

    public static function playsAny(RequestKind $kind): bool
    {
        return self::plays($kind) || RequestKind::MainPhase === $kind;
    }

    public static function playsAction(ActionKind $kind): bool
    {
        return $kind->request()->isSetup() || in_array($kind, self::PLAYED, true);
    }

    /** The fact is legal and its action one the engine [plays](#ce-qui-se-joue). */
    public function consequence(GameState $state, Fact $fact): Played
    {
        $designated = $fact->action->designates[0] ?? '';

        return match ($fact->action->kind) {
            ActionKind::RollGig => new Played($this->rollIn->consequence($state, $fact->seat, $designated)),
            ActionKind::SellForTurn => SellForTurn::consequence($state, $fact->seat, $designated),
            ActionKind::CallLegend, ActionKind::ReactCallLegend => ($this->call ?? throw new \LogicException(
                'A call of a Legend pays and reads its card: this referee has no reader of the cards.',
            ))->consequence($state, $fact->seat, $designated),
            ActionKind::EndReactStep => AttackAnswers::endReactStep($state),
            ActionKind::Attack, ActionKind::StealGig => $this->attack($state, $fact),
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::PlayLegend => (
                $this->play ?? throw new \LogicException(
                    'A card played pays and reads its card: this referee has no reader of the cards.',
                )
            )->consequence($state, $fact->seat, $fact->action),
            default => throw new \LogicException(self::notPlayedYet($fact->action->id)),
        };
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

    /** Why a legal action the engine does not play yet is refused. */
    public static function notPlayedYet(string $actionId): string
    {
        return sprintf(
            '"%s" is legal here, but the engine does not play it yet: of the Main Phase it plays « Sell for Turn », '
            . '« Call a Legend », playing a card and attacking, not passing the turn (cyberpunk E8/2.10).',
            $actionId,
        );
    }
}

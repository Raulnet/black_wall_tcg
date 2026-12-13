<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\AttackPermits;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The offer of a request of the turn — cyberpunk E8/1.5: the candidates of its rules that no rule refuses, and those
 * rules to say why the rest is refused ([une seule définition](ActionRules.php#une-seule-definition)).
 *
 * | Request | Its rules |
 * |---|---|
 * | `roll_in` (8.6.5.1) | `roll_gig` |
 * | `main_phase` (8.10) | `sell_for_turn`, `call_legend`, four plays, `go_solo`, `activate`, `attack`, `pass_turn` |
 * | `react` (9.7) | `react_call_legend`, `block`, `react_play_program`, `react_activate`, `end_react_step` |
 * | `steal` (11.5.1.4) | `steal_gig` |
 *
 * It reads the request open and trusts the moment it is asked at (`State\RequestInvariants` checks it): who answers,
 * in which phase, during which step of an attack.
 *
 * <a id="activer"></a>
 * **`activate` (E8/1.8) reads the CardAst** (`Ability\Abilities`): composed without that reader, the offer leaves it
 * out. Since E8/2.19 the engine executes activated lines, and a game without the CardAst is the palier B's — its
 * referee composes no `Effect\EffectEngine`, so no effect of any genre resolves and none can be activated; the throw
 * the fiche 1.8 wrote for that case would have stopped every such game (a declaration judged, the tests of the turn)
 * for an action it could not play anyway.
 *
 * <a id="les-mots-clefs"></a>
 * **The keywords' actions (E8/2.22) read the CardAst too**: `go_solo` ([`GoSoloRules`](GoSoloRules.php#go-solo)),
 * `block` ([`BlockRules`](BlockRules.php#bloquer)), `react_play_program` and `react_activate`
 * ([`QuickRules`](QuickRules.php#quick)) — left out without it, as at the palier B (ADR 0692).
 */
final readonly class TurnOffer
{
    public function __construct(private ?CharacteristicsReader $cards, private ?Abilities $abilities = null)
    {
    }

    public function offer(GameState $state, PendingRequest $request): Offer
    {
        $rules = $this->rules($request->kind);
        $seat = $request->seat;
        $legal = [];
        foreach ($rules as $rule) {
            foreach ($rule->candidates($state, $seat) as $action) {
                if (null === $rule->refusal($state, $seat, $action)) {
                    $legal[] = $action;
                }
            }
        }

        return new Offer(
            $request,
            $legal,
            static function (LegalAction $action) use ($rules, $state, $seat): ?ActionVerdict {
                foreach ($rules as $rule) {
                    if (in_array($action->kind, $rule->kinds(), true)) {
                        return $rule->refusal($state, $seat, $action);
                    }
                }

                return null;
            },
        );
    }

    /** @return list<ActionRules> */
    private function rules(RequestKind $kind): array
    {
        return match ($kind) {
            RequestKind::RollIn => [new RollInRules()],
            RequestKind::Steal => [new StealRules()],
            default => $this->readingCards($kind, $this->cards ?? throw new \LogicException(sprintf(
                'The offer of the `%s` request reads the cards: give it a CharacteristicsReader (fiche E8/1.5).',
                $kind->value,
            ))),
        };
    }

    /** @return list<ActionRules> */
    private function readingCards(RequestKind $kind, CharacteristicsReader $cards): array
    {
        $payment = new Payment($cards);

        return match ($kind) {
            RequestKind::MainPhase => [
                new SellRules($cards),
                new CallRules($payment, ActionKind::CallLegend, $this->gestures($cards)),
                new PlayRules($cards, $payment, $this->costs($cards)),
                ...$this->goSolo($cards, $payment),
                ...$this->activation($cards, $payment),
                ...$this->attackAndPass($cards),
            ],
            RequestKind::React => [
                new CallRules($payment, ActionKind::ReactCallLegend, $this->gestures($cards)),
                ...$this->reactions($cards, $payment),
                new GestureRules(ActionKind::EndReactStep),
            ],
            default => throw new \LogicException(sprintf(
                'The `%s` request belongs to the setup: its answers do not read the state.',
                $kind->value,
            )),
        };
    }

    /** @return list<ActionRules> [`activate`](#activer), when the offer reads the CardAst */
    private function activation(CharacteristicsReader $cards, Payment $payment): array
    {
        return null === $this->abilities ? [] : [new ActivateRules($this->abilities, $cards, $payment)];
    }

    /** @return list<ActionRules> [`go_solo`](#les-mots-clefs), when the offer reads the CardAst */
    private function goSolo(CharacteristicsReader $cards, Payment $payment): array
    {
        return null === $this->abilities
            ? []
            : [new GoSoloRules($this->abilities, $cards, $payment, new Persistents($this->abilities, $cards))];
    }

    /** @return list<ActionRules> [`block`, the {Quick} reactions](#les-mots-clefs), when the offer reads the CardAst */
    private function reactions(CharacteristicsReader $cards, Payment $payment): array
    {
        if (null === $this->abilities) {
            return [];
        }
        $plays = new PlayRules($cards, $payment, $this->costs($cards));

        return [
            new BlockRules(new Persistents($this->abilities, $cards), $this->gestures($cards)),
            new QuickRules($this->abilities, $plays, new ActivateRules($this->abilities, $cards, $payment), $cards),
        ];
    }

    /**
     * `attack` and `pass_turn` — E8/2.23.2: when the offer reads the CardAst, the turn does not pass while a Unit
     * that must attack can ([`PassRules`](PassRules.php#passer)).
     *
     * @return list<ActionRules>
     */
    private function attackAndPass(CharacteristicsReader $cards): array
    {
        $permits = $this->permits($cards);
        $attacks = new AttackRules($permits);

        return [
            $attacks,
            null === $permits ? new GestureRules(ActionKind::PassTurn) : new PassRules($attacks, $permits),
        ];
    }

    /** E8/2.23.4: what the persistent effects change of a gesture, when the offer reads the CardAst. */
    private function gestures(CharacteristicsReader $cards): ?Gestures
    {
        return null === $this->abilities
            ? null
            : new Gestures($this->abilities, $cards, new Persistents($this->abilities, $cards));
    }

    /** E8/2.20: what the persistent effects change of an attack, when the offer reads the CardAst. */
    private function permits(CharacteristicsReader $cards): ?AttackPermits
    {
        return null === $this->abilities ? null : new AttackPermits(new Persistents($this->abilities, $cards));
    }

    /** E8/2.17, E8/2.20: the cost changes of a card of the hand, when the offer reads the CardAst. */
    private function costs(CharacteristicsReader $cards): ?ProgramCost
    {
        return null === $this->abilities ? null : new ProgramCost($this->abilities, null, $cards);
    }
}

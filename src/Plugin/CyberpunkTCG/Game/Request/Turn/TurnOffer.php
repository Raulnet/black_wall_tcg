<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\Dimension;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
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
 * | `main_phase` (8.10) | `sell_for_turn`, `call_legend`, the four plays, `activate`, `attack`, `pass_turn` |
 * | `react` (9.7) | `react_call_legend`, `end_react_step` |
 * | `steal` (11.5.1.4) | `steal_gig` |
 *
 * It reads the request open and trusts the moment it is asked at (`State\RequestInvariants` checks it): who answers,
 * in which phase, during which step of an attack.
 *
 * <a id="activer"></a>
 * **`activate` (E8/1.8) reads the CardAst** (`Ability\Abilities`): composed without that reader, the offer leaves it
 * out while the engine executes no activated line (`EngineCapabilities` declares no `genre:activated`) — today's
 * games read no CardAst for it — and throws once it does, rather than hiding an action in silence.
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
                new CallRules($payment, ActionKind::CallLegend),
                new PlayRules($cards, $payment, null === $this->abilities ? null : new ProgramCost($this->abilities)),
                ...$this->activation($cards, $payment),
                new AttackRules(),
                new GestureRules(ActionKind::PassTurn),
            ],
            RequestKind::React => [
                new CallRules($payment, ActionKind::ReactCallLegend),
                new GestureRules(ActionKind::EndReactStep),
            ],
            default => throw new \LogicException(sprintf(
                'The `%s` request belongs to the setup: its answers do not read the state.',
                $kind->value,
            )),
        };
    }

    /** @return list<ActionRules> [`activate`](#activer), when it reads the CardAst or no activated line executes */
    private function activation(CharacteristicsReader $cards, Payment $payment): array
    {
        if (null !== $this->abilities) {
            return [new ActivateRules($this->abilities, $cards, $payment)];
        }
        if (EngineCapabilities::declared()->executes(Capability::of(Dimension::Genre->value . ':activated'))) {
            throw new \LogicException(
                'The offer of the Main Phase reads the CardAst for `activate`: give it an Abilities.',
            );
        }

        return [];
    }
}

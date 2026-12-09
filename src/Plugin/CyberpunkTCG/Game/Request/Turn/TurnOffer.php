<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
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
 * | `main_phase` (8.10) | `sell_for_turn`, `call_legend`, the four plays, `attack`, `pass_turn` |
 * | `react` (9.7) | `react_call_legend`, `end_react_step` |
 * | `steal` (11.5.1.4) | `steal_gig` |
 *
 * It reads the request open and trusts the moment it is asked at (`State\RequestInvariants` checks it): who answers,
 * in which phase, during which step of an attack.
 */
final readonly class TurnOffer
{
    public function __construct(private ?CharacteristicsReader $cards)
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
                new PlayRules($cards, $payment),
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
}

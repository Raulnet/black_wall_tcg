<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionFact;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;

/**
 * 8.3.1, ADR 0224 — what an accepted answer does to the COST of an effect when it is not yet a fact.
 *
 * <a id="du-choix-au-fait"></a>
 * - **`activate_effect`** (6.5.4.1), **`counter_event`** (7.1.3.1.2), a **`play_card`** of an Event owing its
 *   `[Principale]`'s cost (ADR 0255, `Play/PaymentGestures`), and **`apply_effect`** answering a cost that
 *   awaits (`CostStage::awaiting()`,
 *   8.3.1.4) — the decision to pay. The fact it means is built (`ActionFact`) with the identities the cost already
 *   fixes (« this card »); a cost that chooses nothing and pays no DON!! is recorded at once, ONE fact. Otherwise the
 *   buffer opens for that fact: the cards to choose first — a `target` request (8.4.4), unless one choice only is
 *   possible —, then the DON!! to rest and to return — the `pay` request. Nothing is recorded before the cost is
 *   paid in full: the one fact is written by `pay_cost` (or by the last card chosen when no DON!! is owed).
 * - **`choose_target`** while the buffer chooses cards — the cards written into its fact (`PaymentBuffer::choosing()`);
 *   **`choose_nothing`** there is not paying: the buffer is emptied, no fact, the request of the state is back.
 * - **`return_don`** engages a DON!! to return (8.3.1.6); **`decline_cost`** « Ne pas payer ce coût » empties the
 *   buffer, no fact: the activation did not happen, or the cost's `choice` is asked again.
 *
 * Any other answer: null.
 */
#[Draft]
final readonly class CostGestures
{
    public function __construct(
        private CostStage $stage,
        private CostPlan $plan,
    ) {
    }

    public function answer(LiveGame $game, int $seat, LegalAction $action, FactApplier $rules): ?LiveGame
    {
        $open = !$game->buffer->isEmpty();

        return match (true) {
            ActionKind::ActivateEffect === $action->kind, ActionKind::CounterEvent === $action->kind
                => $this->opened($game, ActionFact::of($seat, $action), $rules),
            ActionKind::ApplyEffect === $action->kind && null !== $this->stage->awaiting($game->state)
                => $this->opened($game, ActionFact::of($seat, $action), $rules),
            ActionKind::ChooseTarget === $action->kind && $open => $this->chosen($game, $action->designates, $rules),
            ActionKind::ChooseNothing === $action->kind && $open, ActionKind::DeclineCost === $action->kind
                => $game->abandonPayment(),
            ActionKind::ReturnDon === $action->kind => $game->engage(
                $action->designates[0] ?? throw new \LogicException('return_don designates its DON!!.'),
                PaymentMode::Return,
            ),
            default => null,
        };
    }

    /**
     * The payment of `$fact` opened — or recorded at once when it chooses nothing and pays no DON!!. Also the way a
     * `play_card` of an Event whose `[Principale]` owes its cost is paid (`Play/PaymentGestures`, ADR 0255).
     */
    public function opened(LiveGame $game, Fact $fact, FactApplier $rules): LiveGame
    {
        $subject = $this->stage->subject($game->state, $fact);
        [$card, $parts] = [$subject['card'], $subject['parts']];
        $choices = $this->plan->choices($subject['state'], $fact->seat, $parts);
        $chosen = null === $choices ? [] : (1 === count($choices) ? $choices[0] : null);
        [$rest, $return] = CostPlan::dues($parts);
        $fact = $fact->withPayment(new Payment(0, [], null === $chosen ? [] : CostPlan::cards($parts, $card, $chosen)));
        if (null !== $chosen && 0 === $rest + $return) {
            return $game->record($fact, $rules);
        }
        $cardsDue = null === $chosen ? count($choices[0] ?? []) : 0;

        return $game->openPayment($fact, $rest, $return, $cardsDue, [$card]);
    }

    /** @param list<string> $ids */
    private function chosen(LiveGame $game, array $ids, FactApplier $rules): LiveGame
    {
        $buffer = $game->buffer;
        $for = $buffer->for ?? throw new \LogicException('No payment is in progress.');
        $subject = $this->stage->subject($game->state, $for);
        $buffer = $buffer->choosing(CostPlan::cards($subject['parts'], $subject['card'], $ids));
        $game = $game->withBuffer($buffer);

        return 0 === $buffer->dueRest + $buffer->dueReturn ? $game->pay($rules) : $game;
    }
}

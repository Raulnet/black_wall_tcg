<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Cost\CostGestures;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionFact;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.7.2 → 2.7.4, ADR 0224 — what an ACCEPTED answer does when it is not a fact: the play that opens the payment
 * buffer, and the gestures of the buffer. `Referee::answer()` asks here first; null means « record its fact ».
 *
 * <a id="du-geste-au-fait"></a>
 * - **`play_card`** with a cost of one or more OPENS the buffer (`LiveGame::openPayment()`) for the fact the answer
 *   means (`ActionFact`), its current cost due (`CurrentCost`): no fact yet, the recorded state unchanged, and the
 *   `pay` request served while the buffer is open (`PaymentBuffer::request()`). A cost of zero has nothing to pay:
 *   null, and its fact is recorded at once, `payment.rest = 0`. An Event whose `[Principale]` owes its cost with the
 *   card's (`EventMainCost`, ADR 0255) opens it as an activation does (`Cost/CostGestures::opened()`): the cards a
 *   cost chooses, then the DON!! to rest and to return — ONE `play_card` fact.
 * - **`engage_don`**, **`disengage_don`** change the buffer only; **`decline_play`** empties it (no fact, `main`
 *   again).
 * - **`pay_cost`** engages the DON!! it designates to return (a distribution of a `DON!! −X`, `Cost/ReturnChoices`),
 *   then the DON!! still owed to rest (the first active ones in identity order, `PaySource::free()`), and makes the
 *   payment (`LiveGame::pay()`): the buffer empties and its ONE fact is recorded, with `payment.rest = n` and the
 *   origin of each DON!! returned.
 * - the answers about an effect's COST (`activate_effect`, `apply_effect` to a cost, the buffer's `target`,
 *   `return_don`, `decline_cost`) are `Cost/CostGestures`'.
 *
 * Every other answer is a fact: null.
 */
#[Draft]
final readonly class PaymentGestures
{
    public function __construct(
        private CurrentCost $cost,
        private CostGestures $costs,
        private EventMainCost $mains,
    ) {
    }

    public function answer(LiveGame $game, int $seat, LegalAction $action, FactApplier $rules): ?LiveGame
    {
        return match ($action->kind) {
            ActionKind::PlayCard => $this->open($game, $seat, $action, $rules),
            ActionKind::EngageDon => $game->engage(self::only($action), PaymentMode::Rest),
            ActionKind::DisengageDon => $game->disengage(self::only($action)),
            ActionKind::DeclinePlay => $game->abandonPayment(),
            ActionKind::PayCost => self::pay($game, $action, $rules),
            default => $this->costs->answer($game, $seat, $action, $rules),
        };
    }

    private function open(LiveGame $game, int $seat, LegalAction $action, FactApplier $rules): ?LiveGame
    {
        $cardId = self::only($action);
        $cards = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards;
        $card = array_values(array_filter($cards, static fn (CardInstance $card): bool => $card->id === $cardId))[0]
            ?? throw new \LogicException(sprintf('Card %s is not in seat %d\'s hand (6.5.3.1).', $cardId, $seat));
        if ($this->mains->owes($game->state, $seat, $card)) {
            return $this->costs->opened($game, ActionFact::of($seat, $action), $rules);
        }
        $cost = $this->cost->of($game->state, $card);

        return 0 === $cost ? null : $game->openPayment(ActionFact::of($seat, $action), $cost);
    }

    private static function pay(LiveGame $game, LegalAction $action, FactApplier $rules): LiveGame
    {
        foreach ($action->designates as $donId) {
            $game = $game->engage($donId, PaymentMode::Return);
        }
        $owed = $game->buffer->dueRest - count($game->buffer->resting);
        foreach (array_slice(PaySource::free($game, $game->buffer), 0, $owed) as $donId) {
            $game = $game->engage($donId, PaymentMode::Rest);
        }

        return $game->pay($rules);
    }

    private static function only(LegalAction $action): string
    {
        return $action->designates[0] ?? throw new \LogicException(sprintf('"%s" designates nothing.', $action->id));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Cost\ReturnChoices;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;

/**
 * 2.7.2 → 2.7.4, 8.3.1.5 — the source of `pay`: the gestures of the payment buffer while it is open (ADR 0224). It
 * reads the BUFFER, which the recorded state does not hold.
 *
 * <a id="les-gestes"></a>
 * - **`engage_don:{don}`** « Épuiser cette DON!! » — each active DON!! of the paying seat's cost area not yet engaged,
 *   while fewer than the cost are (8.3.1.5: a number « égal », never more);
 * - **`disengage_don:{don}`** « Reprendre cette DON!! » — each DON!! engaged (3.9.2: the player chooses freely which
 *   DON!! pays, until the payment is made);
 * - **`pay_cost`** « Payer ce coût » — offered while the active DON!! cover what is still owed: it engages the
 *   missing ones, the first active in identity order, and makes the payment. With the cost engaged it only pays;
 *   with nothing engaged it is the whole payment at once — the gesture-free path a CPU seat or a test takes. Which
 *   DON!! complete it changes nothing: the fact records a NUMBER (3.9.2);
 * - **`decline_play:{card}`** « Ne pas jouer cette carte » — the buffer is emptied, no fact, the `main` request is
 *   back;
 * - **`return_don:{don}`** « Renvoyer cette DON!! » (8.3.1.6, 10.2.10.1) — each DON!! of the paying seat's field not
 *   yet engaged — cost area, active or rested, or given —, while fewer than the `DON!! −X` are;
 * - **`pay_cost:{dons}`** — when DON!! are still owed to return, one `pay_cost` per DISTRIBUTION of them over their
 *   origins (`Cost/ReturnChoices`): the one-answer path of a `DON!! −X`, which a CPU seat takes, the choice its own;
 * - **`decline_cost`** « Ne pas payer ce coût » (8.3.1.4) — the payment of an effect's cost abandoned: the buffer is
 *   emptied, no fact.
 *
 * None of them is a fact: they change only what `LiveGame::served()` gives both seats (`PaymentGestures`).
 */
#[Draft]
final readonly class PaySource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Pay;
    }

    public function actions(LiveGame $game): array
    {
        $buffer = $game->buffer;
        $for = $buffer->for;
        if (null === $for) {
            return [];
        }
        $free = self::free($game, $buffer);
        $actions = [];
        if (count($buffer->resting) < $buffer->dueRest) {
            foreach ($free as $donId) {
                $actions[] = new LegalAction(ActionKind::EngageDon, [$donId]);
            }
        }
        if (count($buffer->returning) < $buffer->dueReturn) {
            foreach (ReturnChoices::returnable($game) as $don) {
                $actions[] = new LegalAction(ActionKind::ReturnDon, [$don->id]);
            }
        }
        foreach ([...$buffer->resting, ...$buffer->returning] as $donId) {
            $actions[] = new LegalAction(ActionKind::DisengageDon, [$donId]);
        }
        array_push($actions, ...self::payments($game, $free));
        $actions[] = FactKind::PlayCard === $for->kind
            ? new LegalAction(ActionKind::DeclinePlay, $for->cards)
            : new LegalAction(ActionKind::DeclineCost);

        return $actions;
    }

    /**
     * `pay_cost` once when no DON!! is still owed to return, else once per distribution of them (`ReturnChoices`).
     *
     * @param list<string> $free
     *
     * @return list<LegalAction>
     */
    private static function payments(LiveGame $game, array $free): array
    {
        $buffer = $game->buffer;
        if (count($buffer->returning) === $buffer->dueReturn) {
            $covered = count($free) >= $buffer->dueRest - count($buffer->resting);

            return $covered ? [new LegalAction(ActionKind::PayCost)] : [];
        }

        return array_map(
            static fn (array $ids): LegalAction => new LegalAction(ActionKind::PayCost, $ids),
            ReturnChoices::of($game),
        );
    }

    /**
     * The active DON!! of the paying seat's cost area that no gesture has engaged yet, in identity order.
     *
     * @return list<string>
     */
    public static function free(LiveGame $game, PaymentBuffer $buffer): array
    {
        $seat = ($buffer->for ?? throw new \LogicException('No payment is in progress.'))->seat;
        $engaged = [...$buffer->resting, ...$buffer->returning];
        $active = $game->state->seat($seat)->donsIn(DonState::Active);

        return array_values(array_filter(
            array_map(static fn (DonCard $don): string => $don->id, $active),
            static fn (string $id): bool => !in_array($id, $engaged, true),
        ));
    }
}

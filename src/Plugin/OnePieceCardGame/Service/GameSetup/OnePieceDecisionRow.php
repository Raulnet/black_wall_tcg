<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The journal line of a fact (`session_decisions`, one-piece E5/4.4) — what a seat chose, among what.
 *
 * <a id="la-ligne"></a>
 * - `kind`: the kind of the FACT (`choose_turn_order`, `mulligan`, `play_card`…), `rule`: the rule its kind cites;
 * - `action_id`: the identifier the seat answered — for a CPU that played and paid, the play, its payment being in
 *   `detail.answers`;
 * - `detail`: the fact as it was recorded (`fact`: its cards by identity, its option, its count, its payment), the card
 *   number of every identity it names (`numbers`, read in the state the fact was answered on) — what a template of the
 *   light journal fills its holes with (ADR 0371) —, and what the caller adds (a CPU's answers; its chance is in the
 *   state, `policyPicks`);
 * - `alternatives`: the offer the seat was served, its enumerated actions then its verified ones.
 *
 * A refused gesture is a line too (`refused()`): the kind of the request pending, never a fact, since none was made.
 */
final class OnePieceDecisionRow
{
    /** @param array<string, mixed> $extra */
    public static function of(
        GameState $before,
        Fact $fact,
        string $actionId,
        SeatController $controller,
        ?string $decidedBy,
        ?Offer $offer,
        array $extra = [],
    ): RecordedDecision {
        return new RecordedDecision(
            seatIndex: $fact->seat,
            controller: $controller,
            kind: $fact->kind->value,
            rule: $fact->kind->rule(),
            actionId: $actionId,
            decidedBy: $decidedBy,
            alternatives: self::alternatives($offer),
            detail: ['fact' => $fact->toArray(), 'numbers' => self::numbers($before, $fact), ...$extra],
        );
    }

    public static function refused(
        int $seat,
        string $kind,
        string $rule,
        string $actionId,
        ?Offer $offer,
    ): RecordedDecision {
        return new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Human,
            kind: $kind,
            rule: $rule,
            actionId: $actionId,
            alternatives: self::alternatives($offer),
        );
    }

    /** @return list<array<string, mixed>> */
    public static function alternatives(?Offer $offer): array
    {
        if (null === $offer) {
            return [];
        }

        return [
            ...array_map(static fn (LegalAction $action): array => $action->toArray(), $offer->actions),
            ...array_map(static fn (Arrangement $one): array => $one->toArray(), $offer->arrangements),
        ];
    }

    /** @return array<string, string> identity => card number, for the cards the fact names (a DON!! is no card) */
    private static function numbers(GameState $state, Fact $fact): array
    {
        $cards = [...$state->seats[0]->cardsById(), ...$state->seats[1]->cardsById()];
        foreach ($state->resolution->outside as $card) {
            $cards[$card->id] = $card;
        }
        $numbers = [];
        foreach ([...$fact->cards, ...$fact->payment->cards] as $id) {
            if (isset($cards[$id])) {
                $numbers[$id] = $cards[$id]->cardNumber;
            }
        }

        return $numbers;
    }
}

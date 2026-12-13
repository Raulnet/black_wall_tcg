<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * The `session_decisions` line of a seat's answer — cyberpunk E8/4.2.
 *
 * <a id="forme"></a>
 * `kind` is the request answered (`first_or_second`, `mulligan`), `rule` its rule (7.5.2, 7.9.2), `action_id` the
 * identifier of the action, `alternatives` the whole offer (`LegalAction::toArray()`), `decided_by` the policy of a
 * CPU seat (`go_first`, `keep_hand`, `only_legal_action`, `declared`) and `null` for a human, `detail.fact` the
 * accepted fact itself (`Fact::toArray()`) — what `CyberpunkFacts` reads back —, and for an answer to an effect request
 * `detail.effect`, what it was about (`EffectAsk::toArray()`: the effect, its source, its line, the place asked, the
 * printed text and the rule; `null` for `order_effects`), cyberpunk E8/4.8. A refused line names the request open,
 * or `none` when nothing was asked, the rule of the refusal, and no fact. A concession has [its own line](#concession).
 *
 * <a id="concession"></a>
 * **The line of a concession**, accepted or refused, has the `kind` `concede`, the rule `1.16` (or the rule of its
 * refusal), the action `concede`, no `decided_by` (only a human seat concedes, through the Core's route), no
 * alternatives and, accepted, `detail.conceded` — never `detail.fact`: a concession is not a fact (E8/2.10).
 */
final class CyberpunkDecisionRow
{
    /** The request kind a refused line names when no request was open (7.4, 8.1). */
    public const string NO_REQUEST = 'none';

    /**
     * The `kind` of the line of a concession (1.16, E8/4.6): no request, no offer, no fact — `alternatives` empty,
     * `detail.conceded` the seat that conceded, `action_id` `concede`. `CyberpunkFacts` leaves it out of the facts.
     */
    public const string CONCESSION = 'concede';

    public static function of(
        Fact $fact,
        Offer $offer,
        SeatController $controller,
        ?string $decidedBy,
    ): RecordedDecision {
        return new RecordedDecision(
            seatIndex: $fact->seat,
            controller: $controller,
            kind: $fact->kind->value,
            rule: $fact->rule(),
            actionId: $fact->action->id,
            decidedBy: $decidedBy,
            alternatives: self::alternatives($offer),
            detail: $offer->served
                ? ['fact' => $fact->toArray(), 'effect' => $offer->ask?->toArray()]
                : ['fact' => $fact->toArray()],
        );
    }

    public static function refused(
        int $seat,
        SeatController $controller,
        ?Offer $offer,
        string $actionId,
        string $rule,
        ?string $decidedBy = null,
    ): RecordedDecision {
        return new RecordedDecision(
            seatIndex: $seat,
            controller: $controller,
            kind: $offer?->request->kind->value ?? self::NO_REQUEST,
            rule: $rule,
            actionId: $actionId,
            decidedBy: $decidedBy,
            alternatives: null === $offer ? [] : self::alternatives($offer),
            detail: ['asked' => $offer?->request->seat],
        );
    }

    /** The line of a seat's concession, accepted (its snapshot written) or refused (`$rule` the rule refusing). */
    public static function concession(int $seat, SeatController $controller, ?string $rule = null): RecordedDecision
    {
        return new RecordedDecision(
            seatIndex: $seat,
            controller: $controller,
            kind: self::CONCESSION,
            rule: $rule ?? '1.16',
            actionId: CyberpunkStepView::CONCEDE,
            detail: null === $rule ? ['conceded' => $seat] : [],
        );
    }

    /** @return list<array<string, mixed>> */
    private static function alternatives(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): array => $action->toArray(), $offer->actions);
    }
}

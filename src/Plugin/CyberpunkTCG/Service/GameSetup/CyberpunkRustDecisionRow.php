<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;

/**
 * The `session_decisions` line of a seat's answer — cyberpunk E8/4.2, E12/4.1, written from the offer and the fact the
 * service returned.
 *
 * <a id="forme"></a>
 * `kind` is the request answered (`first_or_second`, `mulligan`), `rule` its rule (7.5.2, 7.9.2), `action_id` the
 * identifier of the action, `alternatives` the whole offer, `decided_by` the policy of a CPU seat (`go_first`,
 * `keep_hand`, `only_legal_action`, `declared`; `mcts:50`, a search and its budget) and `null` for a human, `detail.fact` the accepted fact itself, and for
 * an answer to an effect request `detail.effect`, what it was about (the effect, its source, its line, the place asked,
 * the printed text and the rule; `null` for `order_effects`), cyberpunk E8/4.8. `detail.scores` is there only when the seat
 * searched: one entry per action offered, its `score` the number of playouts that tried it, `decisive` null. A refused line names the request open,
 * or `none` when nothing was asked, the rule of the refusal, and no fact. A concession has [its own line](#concession).
 *
 * <a id="concession"></a>
 * **The line of a concession**, accepted or refused, has the `kind` `concede`, the rule `1.16` (or the rule of its
 * refusal), the action `concede`, no `decided_by` (only a human seat concedes, through the Core's route), no
 * alternatives and, accepted, `detail.conceded` — never `detail.fact`: a concession is not a fact (E8/2.10).
 *
 * @phpstan-type RustOffer array{request: array<string, mixed>, legalActions: list<array<string, mixed>>}
 */
final class CyberpunkRustDecisionRow
{
    /** The `kind` and the action of [the line of a concession](#concession). */
    public const string CONCESSION = 'concede';

    /** The `kind` of a refused line when nothing was asked. */
    private const string NO_REQUEST = 'none';

    /**
     * @param RustOffer            $offer
     * @param array<string, mixed> $fact
     * @param array<string, array<string, int|null>>|null $scores by action offered, `null` when nothing was scored
     */
    public static function accepted(
        array $offer,
        array $fact,
        SeatController $controller,
        ?string $decidedBy,
        ?array $scores = null,
    ): RecordedDecision {
        $request = $offer['request'];

        return new RecordedDecision(
            seatIndex: (int) $fact['seat'],
            controller: $controller,
            kind: (string) $fact['kind'],
            rule: (string) $request['rule'],
            actionId: (string) $fact['actionId'],
            decidedBy: $decidedBy,
            alternatives: $offer['legalActions'],
            detail: [
                'fact' => $fact,
                ...(\array_key_exists('effect', $request) ? ['effect' => $request['effect']] : []),
                ...(null === $scores ? [] : ['scores' => $scores]),
            ],
        );
    }

    /** @param RustOffer|null $offer */
    public static function refused(
        int $seat,
        SeatController $controller,
        ?array $offer,
        string $actionId,
        string $rule,
        ?string $decidedBy = null,
    ): RecordedDecision {
        return new RecordedDecision(
            seatIndex: $seat,
            controller: $controller,
            kind: $offer['request']['kind'] ?? self::NO_REQUEST,
            rule: $rule,
            actionId: $actionId,
            decidedBy: $decidedBy,
            alternatives: $offer['legalActions'] ?? [],
            detail: ['asked' => $offer['request']['seat'] ?? null],
        );
    }

    /** The line of a seat's concession, accepted or refused (`$rule` the rule refusing) — cyberpunk E12/4.2. */
    public static function concession(int $seat, SeatController $controller, ?string $rule = null): RecordedDecision
    {
        return new RecordedDecision(
            seatIndex: $seat,
            controller: $controller,
            kind: self::CONCESSION,
            rule: $rule ?? '1.16',
            actionId: self::CONCESSION,
            detail: null === $rule ? ['conceded' => $seat] : [],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;

/**
 * The `session_decisions` line of an answer the Rust engine judged — cyberpunk E12/4.1:
 * [the line of the PHP engine](CyberpunkDecisionRow.php#forme), written from the offer and the fact the service returned.
 *
 * @phpstan-type RustOffer array{request: array<string, mixed>, legalActions: list<array<string, mixed>>}
 */
final class CyberpunkRustDecisionRow
{
    /** The `kind` and the action of [the line of a concession](CyberpunkDecisionRow.php#concession). */
    public const string CONCESSION = 'concede';

    /**
     * @param RustOffer            $offer
     * @param array<string, mixed> $fact
     */
    public static function accepted(
        array $offer,
        array $fact,
        SeatController $controller,
        ?string $decidedBy,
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
            detail: \array_key_exists('effect', $request)
                ? ['fact' => $fact, 'effect' => $request['effect']]
                : ['fact' => $fact],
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
            kind: $offer['request']['kind'] ?? CyberpunkDecisionRow::NO_REQUEST,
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

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;

/**
 * What each seat of a declared game answers — cyberpunk E8/2.4, ADR 0665: the CPU's seat as well as a human's, so
 * that no position depends on a policy.
 *
 * <a id="a-cote-de-l-arbitre"></a>
 * **It sits BESIDE the loop, never inside it**: the caller asks it for the identifier a seat gives, then hands that
 * identifier to `Referee::answer()`, which judges it against the offer exactly as a human's — an answer out of the
 * offer is refused by the rule. `Game/Policy/` does not know it exists: for a declared game the caller asks this class
 * where it would ask `CpuBehaviour::profile()->answer()`, and writes `DECIDED_BY` in `decided_by`.
 *
 * <a id="le-rang"></a>
 * **The rank of a seat's next answer is the number of its facts** in the game's `FactLog` — the accepted answers,
 * which is what the replay, and the session (its accepted `session_decisions` rows up to the point), already carry.
 * A game resumed from a point therefore gives the same next answer without a counter of its own.
 */
final readonly class DeclaredAnswers
{
    public const string DECIDED_BY = 'declared';

    public function __construct(private Declaration $declaration)
    {
    }

    /** The identifier this seat gives at this rank of its answers; `null` past what is declared. */
    public function at(int $seat, int $rank): ?string
    {
        return $this->declaration->answers[$seat][$rank] ?? null;
    }

    /** The identifier this seat gives next, after the facts of the log; `null` past what is declared. */
    public function next(FactLog $log, int $seat): ?string
    {
        return $this->at($seat, self::rank($log, $seat));
    }

    /** How many answers this seat has given: its facts in the log. */
    public static function rank(FactLog $log, int $seat): int
    {
        return count(array_filter($log->facts, static fn (Fact $fact): bool => $fact->seat === $seat));
    }
}

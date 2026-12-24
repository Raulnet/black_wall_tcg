<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * One whole game measured on the native engine: two lists, a seed, `baseline` on both seats, and what playing it to its
 * end did (cyberpunk E12/4.5) — every field of [`GameRun`](../../Game/Measure/GameRun.php#les-mesures), in its order.
 *
 * <a id="les-mesures"></a>
 * - the issue: `winner` (the seat, `null` for a tie), `cause` (`seven_gigs`…), `turn` the turn it ended on, and
 *   `firstPlayer` the seat that went first (7.5.2);
 * - `steps` the imposed steps by name (`check_seven_gigs`, `fight`, `steal`, `begin_overtime`…), `actions` the answers
 *   accepted by kind — the setup's included —, `facts` their total, `stolen` the Gigs moved by the steals of
 *   an attack; `touched` the dice an effect's instruction touched, by verb (`steal`, `swap`, `adjust`…, E8/2.16 — the
 *   `revealed.gigs` of each `resolve_instruction`);
 * - `skipped` the effects not resolved (ADR 0692), by printed card then by genre (`play`, `call`…): the backlog of the
 *   palier C, read from every answer and every step (their `skipped`); `executed` the
 *   effects resolved to their end (E8/2.12, the step `finish_effect`), by printed card; `replaced` the replacements
 *   applied (E8/2.21, a `finish_effect` whose `revealed.replacement.applied` is true); `lagged` the attacks declared
 *   by a lagging piece, {Adrenaline} or {Go Solo} applied (E8/2.22, 11.27.2, 11.29.1) — what no action counts;
 * - `endBytes` and `factsBytes` the sizes, in bytes of `json_encode()`, of the state at the end and of the facts;
 * - `fingerprint` the SHA-256 of the whole trace (every state, every step with what it showed, every fact);
 * - `failure` names what did not replay to the byte, `null` when everything did.
 */
final readonly class NativeGameRun
{
    /**
     * @param array<string, int>                $steps
     * @param array<string, int>                $actions
     * @param array<string, array<string, int>> $skipped
     * @param array<string, int>                $executed
     * @param array<string, int>                $touched
     */
    public function __construct(
        public string $first,
        public string $second,
        public int $seed,
        public ?int $winner,
        public string $cause,
        public int $turn,
        public ?int $firstPlayer,
        public array $steps,
        public array $actions,
        public int $facts,
        public int $stolen,
        public array $skipped,
        public array $executed,
        public int $endBytes,
        public int $factsBytes,
        public string $fingerprint,
        public ?string $failure,
        public array $touched = [],
        public int $replaced = 0,
        public int $lagged = 0,
    ) {
    }

    /** The effects skipped in this game, all genres and cards together. */
    public function skippedCount(): int
    {
        return array_sum(array_map(static fn (array $genres): int => array_sum($genres), $this->skipped));
    }

    /** The effects resolved to their end in this game (`finish_effect`), all cards together. */
    public function executedCount(): int
    {
        return array_sum($this->executed);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}

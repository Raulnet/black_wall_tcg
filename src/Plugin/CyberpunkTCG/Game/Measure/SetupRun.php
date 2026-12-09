<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Measure;

/**
 * One setup measured — cyberpunk E8/5.1: two lists, a seed, a plan, and what playing it cost.
 *
 * <a id="les-mesures"></a>
 * - `steps` the imposed steps, `throws` those that threw the two d20 (one more per tie), `requests` the requests
 *   served, `facts` the answers accepted, `draws` the draws taken from the seed (`GameState::$randomDraws`);
 * - `states` the states a game played through the routes writes, one snapshot each: the origin, one per step, one per
 *   answer — `1 + steps + facts`;
 * - the sizes, in bytes of `json_encode()`: the origin, the arrival, the facts in their order, every state summed;
 * - `fingerprint` the SHA-256 of the whole trace (every state, every step with what it showed, every fact): two runs
 *   with the same fingerprint played the same setup, to the byte;
 * - `failure` names what did not replay to the byte, `null` when everything did.
 */
final readonly class SetupRun
{
    public function __construct(
        public string $first,
        public string $second,
        public int $seed,
        public string $plan,
        public int $steps,
        public int $throws,
        public int $requests,
        public int $facts,
        public int $draws,
        public int $states,
        public int $originBytes,
        public int $arrivalBytes,
        public int $factsBytes,
        public int $statesBytes,
        public string $fingerprint,
        public ?string $failure,
    ) {
    }

    /** @return array<string, int|string|null> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}

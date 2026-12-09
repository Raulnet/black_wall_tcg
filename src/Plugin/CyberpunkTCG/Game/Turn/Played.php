<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What the consequence of an answer of the turn leaves — cyberpunk E8/2.7: the state, and what the state does not
 * keep but the screen animates and the measure counts — the cards that paid, in the order they were spent
 * ([`Pay`](Pay.php)), and the effects skipped ([`SkippedEffect`](SkippedEffect.php#effet-saute)). `Engine\Answer`
 * carries both beside its state.
 */
final readonly class Played
{
    /**
     * @param list<string>        $paid    the identities spent to pay, in order
     * @param list<SkippedEffect> $skipped
     */
    public function __construct(
        public GameState $state,
        public array $paid = [],
        public array $skipped = [],
    ) {
    }
}

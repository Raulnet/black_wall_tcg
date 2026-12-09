<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What playing a declared game returns — cyberpunk E8/2.4: the state it stopped on, the facts since the origin, the
 * imposed steps taken on the way (each with what it showed and the ranks it drew), why it stopped, and — refused —
 * the answer the rule refused, its rule and its reason.
 */
final readonly class DeclaredPlay
{
    /** @param list<StepTaken> $steps */
    public function __construct(
        public GameState $state,
        public FactLog $log,
        public array $steps,
        public DeclaredStop $stop,
        public ?Answer $refused = null,
    ) {
    }
}

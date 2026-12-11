<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;

/**
 * What a verb handler leaves — cyberpunk E8/2.12: the state, the binding the instruction writes at its own place
 * (`null` when it did nothing: 10.6.1, and `if_you_do` reads that absence), and what it showed that the state does not
 * keep (`StepTaken::$revealed`) — never a hidden card's identity: the view of the step reads those from the state.
 */
final readonly class Resolved
{
    /**
     * @param array<string, mixed> $revealed
     * @param list<SkippedEffect>  $skipped  the effects a gesture of the instruction triggered and left skipped
     *                                       (a {DEFEATED} not executed, E8/2.15)
     * @param bool                 $replacing a replacement opened before the action (E8/2.21, 10.25): `$state`
     *                                        has it resolving, this instruction suspended and done again after it
     */
    public function __construct(
        public GameState $state,
        public ?Binding $binding,
        public array $revealed = [],
        public array $skipped = [],
        public bool $replacing = false,
    ) {
    }
}

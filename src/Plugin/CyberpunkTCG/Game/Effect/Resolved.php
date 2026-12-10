<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What a verb handler leaves — cyberpunk E8/2.12: the state, the binding the instruction writes at its own place
 * (`null` when it did nothing: 10.6.1, and `if_you_do` reads that absence), and what it showed that the state does not
 * keep (`StepTaken::$revealed`) — never a hidden card's identity: the view of the step reads those from the state.
 */
final readonly class Resolved
{
    /** @param array<string, mixed> $revealed */
    public function __construct(public GameState $state, public ?Binding $binding, public array $revealed = [])
    {
    }
}

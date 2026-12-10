<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * What an ability carries (CardAst `Ability`) — cyberpunk E8/1.6: its triggers (one or more, 10.17.1), `{Quick}` in
 * head (11.30), its activation cost (10.19: `eddies`, `spend`, `spends` for a Gear's inherited `{Spend}`, the CardAst
 * node as is), its cost changes (paid, never resolved: 10.19.1, 11.1.2.1), its head condition (checked at resolution,
 * 10.3.3; the node as is) and its effects in order (10.2).
 */
final readonly class Ability
{
    /**
     * @param list<AbilityTrigger>      $triggers
     * @param array<string, mixed>|null $cost
     * @param list<Effect>              $costChanges
     * @param array<string, mixed>|null $condition
     * @param list<Effect>              $effects
     */
    public function __construct(
        public array $triggers = [],
        public bool $quick = false,
        public ?array $cost = null,
        public array $costChanges = [],
        public ?array $condition = null,
        public array $effects = [],
    ) {
    }

    /** Whether one of its triggers is this keyword (`play`, `attack`, `call`, `defeated`). */
    public function triggersOn(string $keyword): bool
    {
        foreach ($this->triggers as $trigger) {
            if ($keyword === $trigger->keyword) {
                return true;
            }
        }

        return false;
    }
}

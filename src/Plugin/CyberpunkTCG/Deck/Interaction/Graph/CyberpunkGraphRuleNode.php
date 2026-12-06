<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

/**
 * A rule of the rulebook that feeds a key of the graph — cyberpunk E5/2.10, ADR 0597: its number written on it, one
 * node per number whatever the keys it feeds (11.4.2.3 feeds `event:defeated` and `zone:trash`).
 */
final readonly class CyberpunkGraphRuleNode
{
    public function __construct(public string $rule, public string $label)
    {
    }

    public function id(): string
    {
        return 'rule:'.$this->rule;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return ['id' => $this->id(), 'kind' => 'rule', 'rule' => $this->rule, 'label' => $this->label];
    }
}

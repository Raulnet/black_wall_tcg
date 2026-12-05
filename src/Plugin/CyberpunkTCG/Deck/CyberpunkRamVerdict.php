<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One card checked against its color's RAM Limit — cyberpunk E4/2.2: what was compared (the card's RAM, `null` when
 * it prints none, and the limit of its color), the result, and the rule that decides it.
 */
final readonly class CyberpunkRamVerdict
{
    public function __construct(
        public CyberpunkRamFit $fit,
        public CyberpunkColor $color,
        public ?int $ram,
        public int $limit,
        public string $rule = CyberpunkRamLimits::RULE_FIT,
    ) {
    }

    public function admitted(): bool
    {
        return $this->fit->admitted();
    }
}

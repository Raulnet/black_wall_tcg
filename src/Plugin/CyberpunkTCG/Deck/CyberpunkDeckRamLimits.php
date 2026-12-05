<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * A deck's RAM Limits, one per color — cyberpunk E4/2.2, computed by {@see CyberpunkRamLimits::limits()}.
 *
 * Rule 3.20.5.1: « *A deck's RAM Limit in a color is the sum of its Legends' RAM in that color.* » — and 0 in a
 * color no Legend brings (3.20.4). `$rule` is the rule the numbers come from.
 */
final readonly class CyberpunkDeckRamLimits
{
    /**
     * @param array<value-of<CyberpunkColor>, int> $limits the four colors, always all four
     */
    public function __construct(private array $limits, public string $rule = CyberpunkRamLimits::RULE_SUM)
    {
    }

    public function of(CyberpunkColor $color): int
    {
        return $this->limits[$color->value] ?? 0;
    }

    /**
     * @return array<value-of<CyberpunkColor>, int> the four colors in the order rule 3.20.4 lists them
     */
    public function toArray(): array
    {
        $limits = [];
        foreach (CyberpunkColor::cases() as $color) {
            $limits[$color->value] = $this->of($color);
        }

        return $limits;
    }
}

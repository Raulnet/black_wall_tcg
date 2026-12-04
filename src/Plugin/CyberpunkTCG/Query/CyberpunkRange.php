<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

/**
 * A numeric criterion of `/cards` for Cyberpunk TCG (cyberpunk E2/5.1): two bounds, both inclusive, swapped when
 * written backwards — and **`$none`, asked explicitly**: a range never takes a card without that value (a Legend has
 * no cost, a Program no power), the reader adds them by `{prefix}_none=1`. With bounds and `none`, the criterion is
 * their union (« 1 to 3, or without a cost »).
 */
final readonly class CyberpunkRange
{
    public ?int $min;

    public ?int $max;

    public function __construct(?int $min = null, ?int $max = null, public bool $none = false)
    {
        $inverted = $min !== null && $max !== null && $min > $max;
        $this->min = $inverted ? $max : $min;
        $this->max = $inverted ? $min : $max;
    }

    public function isSet(): bool
    {
        return $this->min !== null || $this->max !== null || $this->none;
    }

    /** @return array<string, int> the bounds and the explicit `none`, defaults omitted */
    public function toQuery(string $prefix): array
    {
        return array_filter(
            [$prefix.'_min' => $this->min, $prefix.'_max' => $this->max, $prefix.'_none' => $this->none ? 1 : null],
            static fn (?int $value): bool => $value !== null,
        );
    }
}

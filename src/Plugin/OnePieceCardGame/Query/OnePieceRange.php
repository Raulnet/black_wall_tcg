<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

/**
 * A closed range of a printed integer (cost 2.7, power 2.6), either bound left open — one-piece E1/2.4.
 *
 * **An inverted range is put back in order, never discarded**: `cost_min=7&cost_max=3` reads 3 → 7. Both bounds
 * were well-formed values, the reader only typed them in the wrong boxes, and an empty result would explain nothing.
 * `toQuery()` then writes them in order, so the url says what the filter applies. The swap happens in the
 * constructor: no instance holds an inverted range.
 */
final readonly class OnePieceRange
{
    public ?int $min;

    public ?int $max;

    public function __construct(?int $min = null, ?int $max = null)
    {
        $inverted = $min !== null && $max !== null && $min > $max;
        $this->min = $inverted ? $max : $min;
        $this->max = $inverted ? $min : $max;
    }

    public function isSet(): bool
    {
        return $this->min !== null || $this->max !== null;
    }

    /**
     * `{prefix}_min` then `{prefix}_max`, an open bound omitted.
     *
     * @return array<string, int>
     */
    public function toQuery(string $prefix): array
    {
        return array_filter(
            [$prefix . '_min' => $this->min, $prefix . '_max' => $this->max],
            static fn (?int $bound): bool => $bound !== null,
        );
    }
}

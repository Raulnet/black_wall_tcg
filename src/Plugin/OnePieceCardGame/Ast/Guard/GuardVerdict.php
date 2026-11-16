<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Guard;

/**
 * **What one guard of a tracked file answered** (one-piece E4/4.3.2): passed or not, a headline, and one line per
 * difference — the same whether it read the artifacts on disk or a recompiled corpus.
 */
final class GuardVerdict
{
    /** @param list<string> $lines every difference named, empty when it passed */
    public function __construct(
        public readonly bool $passed,
        public readonly string $headline,
        public readonly array $lines = [],
    ) {
    }

    /** @return list<string> the headline (marked as an error when it failed), then the differences, indented */
    public function render(): array
    {
        return [
            $this->passed ? $this->headline : "<error>{$this->headline}</error>",
            ...array_map(static fn (string $line): string => "  {$line}", $this->lines),
        ];
    }
}

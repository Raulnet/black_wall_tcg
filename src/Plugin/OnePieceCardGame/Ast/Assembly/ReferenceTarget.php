<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **The proof that a name or a type exists in the corpus** (one-piece E4/3.1, ⚖️ E4-6): how many card NUMBERS carry
 * it — a number once, whatever its printings (ADR 0206) — and one of them, the first in number order. It is the
 * `target` of a `Reference` (`CardAst.schema.json`, `$defs/Reference`).
 */
final readonly class ReferenceTarget
{
    public function __construct(
        public int $cards,
        public string $example,
    ) {
        if ($cards < 1) {
            throw new \InvalidArgumentException('A reference target names at least one card.');
        }
    }

    /** @return array{cards: int, example: string} */
    public function toArray(): array
    {
        return ['cards' => $this->cards, 'example' => $this->example];
    }
}

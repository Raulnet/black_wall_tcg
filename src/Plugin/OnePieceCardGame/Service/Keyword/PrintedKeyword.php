<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * One keyword of the closed dictionary that a card text prints (one-piece E1/2.2).
 *
 * `$id` is the dictionary's identifier (`keywords.json`), never a label. `$value` is the integer a parameterised
 * keyword is printed with — the X of 10.2.9 and 10.2.10 — and `null` for every keyword without a parameter. A
 * keyword is named, never compiled (⚖️ E1-5): nothing here says what it does.
 */
final readonly class PrintedKeyword
{
    public function __construct(
        public string $id,
        public ?int $value = null,
    ) {
    }
}

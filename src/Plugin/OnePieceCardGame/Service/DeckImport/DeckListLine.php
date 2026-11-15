<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * A card of a parsed deck list: its card number, its quantity (summed over every line naming it) and the line of the
 * file where it first appears — one-piece E2/2.1. The number designates the CARD, never a printing (ADR 0191); it is
 * not resolved here (E2/3.2). In the JSON-array form (E2/2.1.1) `line` is the position of its first element.
 */
final readonly class DeckListLine
{
    public function __construct(
        public string $cardNumber,
        public int $quantity,
        public int $line,
    ) {
    }

    public function plus(int $quantity): self
    {
        return new self($this->cardNumber, $this->quantity + $quantity, $this->line);
    }
}

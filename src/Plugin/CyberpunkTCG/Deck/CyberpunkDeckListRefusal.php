<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One refused line of a deck list: its number (1-based), its text as printed (trimmed) and why — cyberpunk E4/2.1.
 */
final readonly class CyberpunkDeckListRefusal
{
    public function __construct(
        public int $lineNumber,
        public string $text,
        public CyberpunkDeckListRefusalReason $reason,
    ) {
    }

    public function message(): string
    {
        return sprintf('line %d (« %s »): %s', $this->lineNumber, $this->text, $this->reason->message());
    }
}

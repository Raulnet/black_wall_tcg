<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A card the normalizer did not put in the corpus, and why (one-piece E1/2.1): its number, the raw field that
 * stopped it, that field's value AS PRINTED, and the reason. Never guessed, never dropped in silence.
 */
final readonly class CardRefusal
{
    public function __construct(
        public string $number,
        public string $field,
        public ?string $value,
        public string $reason,
    ) {
    }
}

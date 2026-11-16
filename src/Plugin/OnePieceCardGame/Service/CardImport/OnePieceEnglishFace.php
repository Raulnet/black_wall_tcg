<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The English face of a card as the importer reads it from the normalized corpus (`Cards.schema.json` 1.6, `english`;
 * one-piece E4/1.1, ADR 0208): what `card_one_piece` stores in its four `english_*` columns, the same on every
 * printing of the number.
 */
final readonly class OnePieceEnglishFace
{
    /**
     * @param list<string> $types
     */
    public function __construct(
        public string $name,
        public array $types,
        public ?string $text,
        public ?string $triggerText,
    ) {
    }
}

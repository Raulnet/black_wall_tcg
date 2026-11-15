<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;

/**
 * A card of a reviewed deck list that the game resolves — one-piece E2/3.6: its card number, the name of its base
 * printing, its quantity, the section it would be written in (`leader` for a card of category Leader, Règles
 * complètes 5.1.2, `main` otherwise) and its position in the text, as {@see OnePieceImportDiagnostic} numbers it.
 */
final readonly class OnePieceImportReviewLine
{
    public function __construct(
        public string $cardNumber,
        public string $name,
        public int $quantity,
        public OnePieceDeckSection $section,
        public int $position,
    ) {
    }

    /**
     * @return array{card_number: string, name: string, quantity: int, section: string, position: int}
     */
    public function toArray(): array
    {
        return [
            'card_number' => $this->cardNumber,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'section' => $this->section->value,
            'position' => $this->position,
        ];
    }
}

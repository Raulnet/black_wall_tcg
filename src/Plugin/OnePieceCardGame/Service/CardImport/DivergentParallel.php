<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A parallel printing that prints a characteristic DIFFERENT from its base printing (one-piece E1/2.1).
 *
 * The card keeps its base's characteristics (⚖️ E1-9); the parallel stays attached, and this says where it differs.
 * Compared: every raw field a card takes from its base — category, name, cost label and value, attribute, power,
 * Counter, colour, block, types, text, trigger. Not compared: the id, the rarity (`OP16-064` `R`, `OP16-064_p1` `TR`
 * — it lives on the printing), the image, the extension (a product label, 2.1.3).
 */
final readonly class DivergentParallel
{
    /**
     * @param list<string> $fields the raw fields that differ, in raw order
     */
    public function __construct(
        public string $printingId,
        public array $fields,
    ) {
    }
}

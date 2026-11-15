<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * A printing that prints a characteristic DIFFERENT from its base printing (one-piece E1/2.1, 2.1.4) — a parallel
 * (`_pN`, nature `p`) or a reprint (`_rN`, nature `r`).
 *
 * The card keeps its base's characteristics (⚖️ E1-9, E1-17); the printing stays attached, and this says where it
 * differs, with BOTH values as printed — the list a human rereads to say which text holds. Compared: every raw field
 * a card takes from its base — category, name, cost label and value, attribute, power, Counter, colour, block, types,
 * text, trigger. Not compared: the id, the rarity (`OP16-064` `R`, `OP16-064_p1` `TR` — it lives on the printing),
 * the image, the extension (a product label, 2.1.3).
 */
final readonly class DivergentPrinting
{
    public const PARALLEL = 'p';
    public const REPRINT = 'r';

    /** @var list<string> the raw fields that differ, in raw order */
    public array $fields;

    /**
     * @param string                                                     $nature      {@see self::PARALLEL} or
     *                                                                                {@see self::REPRINT}
     * @param array<string, array{base: string|null, printing: string|null}> $differences field => both values, in
     *                                                                                raw order
     */
    public function __construct(
        public string $number,
        public string $printingId,
        public string $nature,
        public array $differences,
    ) {
        $this->fields = array_keys($differences);
    }

    /**
     * The nature of a printing id of that number: the letter of its suffix (`OP09-004_r1` → `r`).
     */
    public static function natureOf(string $number, string $printingId): string
    {
        return substr($printingId, strlen($number) + 1, 1);
    }
}

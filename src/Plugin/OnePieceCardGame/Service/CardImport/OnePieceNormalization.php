<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The answer of {@see OnePieceCardNormalizer}: the normalized corpus (`Resources/Schema/Cards.schema.json` 1.1) and
 * the report of what it left out (one-piece E1/2.1).
 */
final readonly class OnePieceNormalization
{
    /**
     * @param array<string, mixed> $document
     */
    public function __construct(
        public array $document,
        public OnePieceNormalizationReport $report,
    ) {
    }

    /**
     * The corpus as `cards.normalized.json`: pretty-printed, unescaped Unicode and slashes, one final line break —
     * the same input always gives the same bytes.
     */
    public function toJson(): string
    {
        $flags = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

        return json_encode($this->document, $flags) . "\n";
    }
}

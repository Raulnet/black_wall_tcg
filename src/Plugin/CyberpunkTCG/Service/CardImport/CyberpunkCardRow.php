<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * One printing of the corpus, read as the row it becomes (ADR 0502: one `card` row per printing).
 *
 * The NAME of the row is the printing's `localized_name` when it has one (a French printing), the card's
 * `display_name` otherwise; its text is the one printed on it, falling back to the card's English text when the
 * printing prints none. A value of the wrong type refuses the printing — it is never coerced.
 *
 * **`$originId` is the printing's Set and COLLECTION NUMBER** (ADR 0509, ADR 0510): the source's code of THIS
 * printing's Set, `-`, then the card's `print_number` on its default printing or the printing's `collector_number` on
 * a variant — equal on the default printing of the 154 cards, which the corpus builder checks. A number alone is
 * unique only within a Set (1.2's survey); the pair is unique in the game, and since no collection number carries a
 * `-`, the string splits back on its LAST `-` (a Set code may carry one: `…retail-fr`). The number alone stays in
 * `collectorNumber`; the row's key stays `$printing`, the printing's id.
 */
final readonly class CyberpunkCardRow
{
    /** Between the Set's code and the collection number in `$originId` (ADR 0510). */
    public const ORIGIN_SEPARATOR = '-';

    /** @param array<string, mixed> $characteristics */
    private function __construct(
        public string $printing,
        public string $originId,
        public string $name,
        public string $setCode,
        public string $setName,
        public string $image,
        public array $characteristics,
    ) {
    }

    /**
     * @param array<mixed> $card
     * @param array<mixed> $printing
     */
    public static function from(array $card, array $printing): self
    {
        $set = \is_array($printing['set'] ?? null) ? $printing['set'] : [];
        $english = self::nullableString($card, 'official_rules_text_en');
        $default = ($printing['is_default'] ?? null) === true;

        return new self(
            self::string($printing, 'id'),
            self::string($set, 'code') . self::ORIGIN_SEPARATOR
                . ($default ? self::string($card, 'print_number') : self::string($printing, 'collector_number')),
            self::nullableString($printing, 'localized_name') ?? self::string($card, 'display_name'),
            self::string($set, 'code'),
            self::string($set, 'name'),
            self::string($printing, 'image'),
            [
                'printingId' => self::string($printing, 'id'),
                'defaultPrinting' => $default,
                'sourceCardId' => self::string($card, 'id'),
                'externalId' => self::string($card, 'external_id'),
                'collectorNumber' => self::string($printing, 'collector_number'),
                'language' => self::string($printing, 'language'),
                'color' => self::string($card, 'color'),
                'cardType' => self::string($card, 'card_type'),
                'printedClassifications' => self::strings($card, 'classifications'),
                'keywords' => self::strings($card, 'text_keywords'),
                'cost' => self::nullableInt($card, 'cost'),
                'power' => self::nullableInt($card, 'power'),
                'ram' => self::nullableInt($card, 'ram'),
                'eddiable' => ($card['is_eddiable'] ?? null) === true,
                'rarity' => self::string($printing, 'rarity'),
                'artist' => self::nullableString($printing, 'artist'),
                'finish' => self::nullableString($printing, 'finish'),
                'rulesText' => self::nullableString($printing, 'printed_rules_text') ?? $english,
                'referenceRulesText' => $english,
                'legalities' => self::legalities($card),
            ],
        );
    }

    /**
     * The same row with the AST facets of its card (cyberpunk E2/5.1, `CyberpunkCardFacets`): every printing of a card
     * carries its card's facets.
     *
     * @param array{astKeywords: list<string>, astGenres: list<string>, astVerbs: list<string>} $facets
     */
    public function withFacets(array $facets): self
    {
        return new self(
            $this->printing,
            $this->originId,
            $this->name,
            $this->setCode,
            $this->setName,
            $this->image,
            [...$this->characteristics, ...$facets],
        );
    }

    /** @param array<mixed> $from */
    private static function string(array $from, string $field): string
    {
        $value = $from[$field] ?? null;
        if (!\is_string($value) || $value === '') {
            throw new \InvalidArgumentException(\sprintf('`%s` attendu en texte non vide.', $field));
        }

        return $value;
    }

    /** @param array<mixed> $from */
    private static function nullableString(array $from, string $field): ?string
    {
        $value = $from[$field] ?? null;

        return $value === null || $value === '' ? null : self::string($from, $field);
    }

    /** @param array<mixed> $from */
    private static function nullableInt(array $from, string $field): ?int
    {
        $value = $from[$field] ?? null;
        if ($value !== null && !\is_int($value)) {
            throw new \InvalidArgumentException(\sprintf('`%s` attendu en entier ou null.', $field));
        }

        return $value;
    }

    /**
     * The card's `legalities` (format => value), kept as the source writes them, sorted by format; absent is `null`.
     *
     * @param array<mixed> $card
     * @return array<string, string>|null
     */
    private static function legalities(array $card): ?array
    {
        $value = $card['legalities'] ?? null;
        if ($value === null) {
            return null;
        }
        if (!\is_array($value) || array_filter($value, 'is_string') !== $value
            || array_filter(array_keys($value), 'is_string') !== array_keys($value)) {
            throw new \InvalidArgumentException('`legalities` attendu en table format => texte.');
        }
        ksort($value);

        /** @var array<string, string> $value */
        return $value;
    }

    /**
     * @param array<mixed> $from
     * @return list<string>
     */
    private static function strings(array $from, string $field): array
    {
        $value = $from[$field] ?? [];
        if (!\is_array($value) || !array_is_list($value) || array_filter($value, 'is_string') !== $value) {
            throw new \InvalidArgumentException(\sprintf('`%s` attendu en liste de textes.', $field));
        }

        /** @var list<string> $value */
        return $value;
    }
}

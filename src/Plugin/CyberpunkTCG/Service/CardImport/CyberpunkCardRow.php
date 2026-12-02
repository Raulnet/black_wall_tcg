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
 * **`$originId` is the printing's COLLECTION NUMBER** (ADR 0509): the card's `print_number` on its default printing,
 * the printing's `collector_number` on a variant — equal on the default printing of the 154 cards, which the corpus
 * builder checks. It is unique only within a Set (1.2's survey): the row's key stays `$printing`, the printing's id.
 */
final readonly class CyberpunkCardRow
{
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
            $default ? self::string($card, 'print_number') : self::string($printing, 'collector_number'),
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
            ],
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

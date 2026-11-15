<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;

/**
 * **The printings of one number, by the language of the list that served them** (one-piece E1/2.1.6, ADR 0203). Pure.
 *
 * - **The reference** — the printing a card takes its name, text, types and characteristics from — is its French
 *   base, else its first French printing in natural order, else its base: **the French wins** (ADR 0199). A card
 *   whose French printings are only parallels or reprints, and whose base the English list brings, keeps the French
 *   text and takes that English base as its base printing ({@see self::gainsBase()}).
 * - **Each language is compared within itself**: a printing is divergent against the reference of its own language
 *   (the base of that language, else its first printing) — a French name is not a divergence of an English one.
 * - **Across the two languages**, only what a language does not print differently is compared
 *   ({@see self::NEUTRAL}: category, colours, attributes, power, cost, Life, Counter, block), on the values read in
 *   each language; a difference is published, the French kept. An English reference that does not read never
 *   refuses the French card: the raw field it stops on is published instead, both raw values.
 */
final readonly class PrintingLanguages
{
    /** The characteristics both lists print the same way once read (`Cards.schema.json`). */
    public const NEUTRAL = ['category', 'colors', 'attributes', 'power', 'cost', 'life', 'counter', 'block'];

    /**
     * @param array<string, list<array<string, string|null>>> $groups language => printings, in natural order
     * @param array<string, string|null>                        $base   the base printing, whatever its language
     */
    private function __construct(private array $groups, private array $base)
    {
    }

    /**
     * @param list<array<string, string|null>> $printings in natural order of their id
     * @param array<string, string|null>       $base
     */
    public static function of(array $printings, array $base): self
    {
        $groups = [];
        foreach ($printings as $printing) {
            $groups[(string) ($printing['language'] ?? OnePieceEnglishSupplement::FRENCH)][] = $printing;
        }

        return new self($groups, $base);
    }

    /** @return array<string, string|null> the printing the card is read from */
    public function reference(): array
    {
        return $this->referenceOf(OnePieceEnglishSupplement::FRENCH) ?? $this->base;
    }

    /** The card is French, and its base printing is English: the English list brought it its base. */
    public function gainsBase(): bool
    {
        return isset($this->groups[OnePieceEnglishSupplement::FRENCH])
            && ($this->base['language'] ?? null) === OnePieceEnglishSupplement::ENGLISH;
    }

    /**
     * Each language's printings with the reference they are compared against.
     *
     * @return list<array{0: array<string, string|null>, 1: list<array<string, string|null>>}>
     */
    public function comparisons(): array
    {
        $comparisons = [];
        foreach (array_keys($this->groups) as $language) {
            $comparisons[] = [(array) $this->referenceOf((string) $language), $this->groups[$language]];
        }

        return $comparisons;
    }

    /**
     * The neutral characteristics where the English reference reads otherwise than the card, `[]` when the card has
     * no English printing or is English itself.
     *
     * @param array<string, mixed> $card the characteristics of the card, read from {@see self::reference()}
     *
     * @return array<string, array{fr: mixed, en: mixed}>
     */
    public function crossLanguage(array $card): array
    {
        $english = $this->referenceOf(OnePieceEnglishSupplement::ENGLISH);
        if ($english === null || !isset($this->groups[OnePieceEnglishSupplement::FRENCH])) {
            return [];
        }
        try {
            $read = PrintedCharacteristics::of($english, OnePieceCardLanguage::English);
        } catch (UnclassifiedValue $value) {
            // The French card stands; the English printing that does not read is published, raw against raw.
            return [$value->field => ['fr' => $this->reference()[$value->field] ?? null, 'en' => $value->value]];
        }
        $differences = [];
        foreach (self::NEUTRAL as $field) {
            if ($read[$field] !== $card[$field]) {
                $differences[$field] = ['fr' => $card[$field], 'en' => $read[$field]];
            }
        }

        return $differences;
    }

    /** @return array<string, string|null>|null the base of that language, else its first printing */
    private function referenceOf(string $language): ?array
    {
        $printings = $this->groups[$language] ?? [];
        foreach ($printings as $printing) {
            if ($printing['id'] === $this->base['id']) {
                return $printing;
            }
        }

        return $printings[0] ?? null;
    }
}

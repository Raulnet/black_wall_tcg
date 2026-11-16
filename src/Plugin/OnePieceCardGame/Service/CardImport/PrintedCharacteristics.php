<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;

/**
 * **A base printing of the raw list → the characteristics of its card** (one-piece E1/2.1), each conversion founded
 * on the rule it reads. Pure, static; a value it cannot read is an {@see UnclassifiedValue} on its raw field.
 *
 * - **a `-` is `null`** wherever the card prints no value: power (2.6 — every Event and Stage, and six Characters
 *   of OP-16), Counter (2.10), cost (2.7 — `OP16-020`, an Event, prints `-`: 2.7.5 says which categories HAVE a
 *   cost, not that each prints a number, and a `-` is not read as 0), text (2.8 — 2.8.5 names « une carte sans
 *   texte de carte »), trigger, block; otherwise a number is digits only, and anything else is refused — a FULL-WIDTH
 *   digit (`１`, U+FF11, the cost of `OP13-058`) is first brought to its ASCII form (2.1.3): it is the same digit
 *   printed by another font, and the raw corpus keeps it as printed;
 * - **the raw `cost` is a cost or a Life by its label, in the language of its list** (0.1, 2.1.5): `Coût` / `Cost`
 *   → `cost`, `Vie` / `Life` → `life` (2.9.3: only a Leader has one), any other label is refused — a French label on
 *   an English printing too; the other of the two is `null`; a Life printed `-` is refused, never `null` — the
 *   game starts by drawing that many cards (2.9.2; `ST13-001_p1`, whose French block prints its values shifted,
 *   2.1.6);
 * - **the trigger is kept as printed, its heading included** (2.11), which the schema requires — `[Déclenchement]`
 *   (`[Trigger]` on the English list, ADR 0202) at its head, whatever follows it (`OP09-062` prints a no-break
 *   space and a colon, 2.1.3); the heading is NOT checked here — it is a keyword, and this class knows none (the
 *   schema's pattern holds it, and the extractor names it);
 * - category, colours, attributes and types: {@see PrintedVocabulary}, in the language of the list.
 */
final class PrintedCharacteristics
{
    private const NONE = '-';
    private const COST = 'cost';
    private const LIFE = 'life';
    /** The label of `.cost` each list prints (0.1 ; 2.1.5, measured on the 25 English pages) => what it says. */
    private const COST_LABELS = [
        'fr' => ['Coût' => self::COST, 'Vie' => self::LIFE],
        'en' => ['Cost' => self::COST, 'Life' => self::LIFE],
    ];

    /**
     * @param array<string, string|null> $printing a raw printing (`CardsRaw.schema.json`)
     * @param OnePieceCardLanguage       $language the language of the list that printing was read from
     *
     * @return array<string, mixed> name, category, colors, types, attributes, power, cost, life, counter, text,
     *                              triggerText, block — the order of `Cards.schema.json`
     */
    public static function of(array $printing, OnePieceCardLanguage $language = OnePieceCardLanguage::French): array
    {
        $printed = self::number('cost', (string) $printing['cost']);
        $label = (string) $printing['costLabel'];
        $kind = self::COST_LABELS[$language->value][$label]
            ?? throw new UnclassifiedValue('costLabel', $label, "ni un coût ni une Vie ({$language->value})");
        if ($kind === self::LIFE && $printed === null) {
            $reason = 'une Vie « - » : un Leader en a une (2.9.2)';

            throw new UnclassifiedValue('cost', (string) $printing['cost'], $reason);
        }

        return [
            'name' => (string) $printing['name'],
            'category' => PrintedVocabulary::category((string) $printing['category'], $language)->value,
            'colors' => array_map(static fn (\BackedEnum $c) => $c->value, PrintedVocabulary::colors(
                (string) $printing['color'],
                $language,
            )),
            'types' => PrintedVocabulary::types((string) $printing['types']),
            'attributes' => array_map(static fn (\BackedEnum $a) => $a->value, PrintedVocabulary::attributes(
                (string) $printing['attribute'],
                $language,
            )),
            'power' => self::number('power', (string) $printing['power']),
            'cost' => $kind === self::COST ? $printed : null,
            'life' => $kind === self::LIFE ? $printed : null,
            'counter' => self::number('counter', (string) $printing['counter']),
            'text' => self::text('text', (string) $printing['text']),
            'triggerText' => $printing['trigger'] === null ? null : self::text('trigger', $printing['trigger']),
            'block' => self::text('block', (string) $printing['block']),
        ];
    }

    /**
     * **The face of a printing** (E4/1.1, ADR 0208): what a language prints differently — name, types, text, trigger
     * —, each read by the same rule as in {@see self::of()}, and nothing else read, so a characteristic of another
     * kind never stops a face.
     *
     * @param array<string, string|null> $printing a raw printing (`CardsRaw.schema.json`)
     *
     * @return array{name: string, types: list<string>, text: string|null, triggerText: string|null}
     */
    public static function face(array $printing): array
    {
        return [
            'name' => (string) $printing['name'],
            'types' => PrintedVocabulary::types((string) $printing['types']),
            'text' => self::text('text', (string) $printing['text']),
            'triggerText' => $printing['trigger'] === null ? null : self::text('trigger', $printing['trigger']),
        ];
    }

    private static function number(string $field, string $printed): ?int
    {
        if ($printed === self::NONE) {
            return null;
        }
        // `n`: full-width digits to their ASCII form, and nothing else.
        $digits = mb_convert_kana($printed, 'n', 'UTF-8');
        if (preg_match('/^[0-9]+$/', $digits) !== 1) {
            throw new UnclassifiedValue($field, $printed, 'ni un nombre ni « - »');
        }

        return (int) $digits;
    }

    private static function text(string $field, string $printed): ?string
    {
        if ($printed === '') {
            throw new UnclassifiedValue($field, $printed, 'vide, ni un texte ni « - »');
        }

        return $printed === self::NONE ? null : $printed;
    }
}

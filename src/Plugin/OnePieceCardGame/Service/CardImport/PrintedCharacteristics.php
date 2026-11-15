<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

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
 * - **the raw `cost` is a cost or a Life by its label** (0.1): `Coût` → `cost`, `Vie` → `life` (2.9.3: only a
 *   Leader has one), any other label is refused; the other of the two is `null`;
 * - **the trigger is kept as printed, its heading included** (2.11), which the schema requires — `[Déclenchement]`
 *   at its head, whatever follows it (`OP09-062` prints a no-break space and a colon, 2.1.3); the heading is NOT
 *   checked here — it is a keyword, and this class knows none (the schema's pattern holds it, and the extractor
 *   names it);
 * - category, colours, attributes and types: {@see PrintedVocabulary}.
 */
final class PrintedCharacteristics
{
    private const NONE = '-';
    private const COST_LABEL = 'Coût';
    private const LIFE_LABEL = 'Vie';

    /**
     * @param array<string, string|null> $printing a raw printing (`CardsRaw.schema.json`)
     *
     * @return array<string, mixed> name, category, colors, types, attributes, power, cost, life, counter, text,
     *                              triggerText, block — the order of `Cards.schema.json`
     */
    public static function of(array $printing): array
    {
        $printed = self::number('cost', (string) $printing['cost']);
        $label = (string) $printing['costLabel'];
        if ($label !== self::COST_LABEL && $label !== self::LIFE_LABEL) {
            throw new UnclassifiedValue('costLabel', $label, 'ni un coût ni une Vie');
        }

        return [
            'name' => (string) $printing['name'],
            'category' => PrintedVocabulary::category((string) $printing['category'])->value,
            'colors' => array_map(static fn (\BackedEnum $c) => $c->value, PrintedVocabulary::colors(
                (string) $printing['color'],
            )),
            'types' => PrintedVocabulary::types((string) $printing['types']),
            'attributes' => array_map(static fn (\BackedEnum $a) => $a->value, PrintedVocabulary::attributes(
                (string) $printing['attribute'],
            )),
            'power' => self::number('power', (string) $printing['power']),
            'cost' => $label === self::COST_LABEL ? $printed : null,
            'life' => $label === self::LIFE_LABEL ? $printed : null,
            'counter' => self::number('counter', (string) $printing['counter']),
            'text' => self::text('text', (string) $printing['text']),
            'triggerText' => $printing['trigger'] === null ? null : self::text('trigger', $printing['trigger']),
            'block' => self::text('block', (string) $printing['block']),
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

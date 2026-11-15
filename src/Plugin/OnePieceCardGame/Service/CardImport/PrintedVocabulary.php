<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * **What the official list PRINTS → the closed vocabularies of the plugin** (one-piece E1/2.1). Pure, static.
 *
 * No enum value is written here: a printed form is turned into an enum by a rule, or — where no rule holds — by a
 * table of PRINTED forms naming enum CASES. Anything else is an {@see UnclassifiedValue}, never a guess.
 *
 * - **Category (2.2.2)** — a table, because the list prints a plural (`ÉVÉNEMENTS`) no rule turns into the enum:
 *   the four forms measured on OP-16 (0.1). The list's form of a DON!! card has never been seen: it is NOT written
 *   here, and the day it appears it is a refusal naming it — then a line of this table, with its source;
 * - **Colour (2.3.3)** — folded: lowercase, diacritics removed (`Vert` → the case whose value it is), several
 *   separated by `/` (`Vert/Bleu`, 2.3.4);
 * - **Attribute (2.5.2)** — folded the same way (`Spécial`), several separated by `/` (`Tranche/Sagesse`, 2.5.3),
 *   `-` for none; the sixth attribute is a bare `?` (2.5.2) that no fold turns into an identifier, so it is the only
 *   entry of a table — read from the rulebook, never yet seen on the list.
 *
 * **By language** (E1/2.1.5, ADR 0199): the English list prints the same vocabulary in its words, which give THE SAME
 * cases — `CHARACTER` and `PERSONNAGE`, `Red` and `Rouge`, `Slash` and `Tranche`. No fold reaches an English word
 * from a French value, so the English forms are tables of the forms MEASURED on the 25 English pages (2 120 blocks,
 * `#mesures-e1-2-1-5`): categories `LEADER`, `CHARACTER`, `EVENT`, `STAGE`; colours `Red`, `Green`, `Blue`, `Purple`,
 * `Black`, `Yellow`; attributes `Slash`, `Strike`, `Ranged`, `Special`, `Wisdom`. The separator `/` and the `-` of no
 * attribute are the same in both. Neither list has printed a DON!! card nor the `?` attribute: the first is not
 * written, the second is a symbol, the same in both. A French form on an English printing — or the reverse — is
 * unclassified: a form is read in the language of the list that served it, never in the other.
 */
final class PrintedVocabulary
{
    /** What each list prints as a category (0.1, OP-16 ; 2.1.5, the English pages) => the case of 2.2.2. */
    private const CATEGORIES = [
        'fr' => [
            'LEADER' => OnePieceCardCategory::Leader,
            'PERSONNAGE' => OnePieceCardCategory::Character,
            'ÉVÉNEMENTS' => OnePieceCardCategory::Event,
            'LIEU' => OnePieceCardCategory::Stage,
        ],
        'en' => [
            'LEADER' => OnePieceCardCategory::Leader,
            'CHARACTER' => OnePieceCardCategory::Character,
            'EVENT' => OnePieceCardCategory::Event,
            'STAGE' => OnePieceCardCategory::Stage,
        ],
    ];

    /** What the English list prints as a colour (2.3.3) => its case; the French form is folded. */
    private const ENGLISH_COLORS = [
        'Red' => OnePieceColor::Red, 'Green' => OnePieceColor::Green, 'Blue' => OnePieceColor::Blue,
        'Purple' => OnePieceColor::Purple, 'Black' => OnePieceColor::Black, 'Yellow' => OnePieceColor::Yellow,
    ];

    /** What the English list prints as an attribute (2.5.2) => its case; the French form is folded. */
    private const ENGLISH_ATTRIBUTES = [
        'Slash' => OnePieceAttribute::Slash, 'Strike' => OnePieceAttribute::Strike,
        'Ranged' => OnePieceAttribute::Ranged, 'Special' => OnePieceAttribute::Special,
        'Wisdom' => OnePieceAttribute::Wisdom,
    ];

    /** The printed attributes no fold reaches (2.5.2) => their case. */
    private const ATTRIBUTE_SYMBOLS = ['?' => OnePieceAttribute::QuestionMark];

    private const SEPARATOR = '/';
    private const NONE = '-';

    public static function category(
        string $printed,
        OnePieceCardLanguage $language = OnePieceCardLanguage::French,
    ): OnePieceCardCategory {
        return self::CATEGORIES[$language->value][$printed]
            ?? throw new UnclassifiedValue('category', $printed, "catégorie hors vocabulaire ({$language->value})");
    }

    /**
     * @return list<OnePieceColor>
     */
    public static function colors(
        string $printed,
        OnePieceCardLanguage $language = OnePieceCardLanguage::French,
    ): array {
        $colors = [];
        foreach (self::split($printed, 'color') as $part) {
            $color = $language === OnePieceCardLanguage::French
                ? OnePieceColor::tryFrom(self::fold($part))
                : self::ENGLISH_COLORS[$part] ?? null;
            $colors[] = $color ?? throw new UnclassifiedValue(
                'color',
                $printed,
                "couleur « {$part} » hors vocabulaire ({$language->value})",
            );
        }

        return $colors;
    }

    /**
     * @return list<OnePieceAttribute>
     */
    public static function attributes(
        string $printed,
        OnePieceCardLanguage $language = OnePieceCardLanguage::French,
    ): array {
        if ($printed === self::NONE) {
            return [];
        }
        $attributes = [];
        foreach (self::split($printed, 'attribute') as $part) {
            $attribute = self::ATTRIBUTE_SYMBOLS[$part] ?? ($language === OnePieceCardLanguage::French
                ? OnePieceAttribute::tryFrom(self::fold($part))
                : self::ENGLISH_ATTRIBUTES[$part] ?? null);
            $attributes[] = $attribute ?? throw new UnclassifiedValue(
                'attribute',
                $printed,
                "attribut « {$part} » hors vocabulaire ({$language->value})",
            );
        }

        return $attributes;
    }

    /**
     * The types (2.4), split on `/` (2.4.2) and kept as printed; `-` is none.
     *
     * A type name that would itself contain a `/` cannot be told from two types — the list gives no other mark —
     * and none is measured: no type cited between braces in OP-16's texts contains one.
     *
     * @return list<string>
     */
    public static function types(string $printed): array
    {
        return $printed === self::NONE ? [] : self::split($printed, 'types');
    }

    /**
     * The parts of a `/`-separated value, each non-empty and met once — else the whole value is refused.
     *
     * @return list<string>
     */
    private static function split(string $printed, string $field): array
    {
        $parts = explode(self::SEPARATOR, $printed);
        if (in_array('', $parts, true) || count(array_unique($parts)) !== count($parts)) {
            throw new UnclassifiedValue($field, $printed, 'valeur vide ou répétée entre les « / »');
        }

        return $parts;
    }

    private static function fold(string $printed): string
    {
        $decomposed = \Normalizer::normalize(mb_strtolower($printed), \Normalizer::FORM_D);

        return (string) preg_replace('/\p{Mn}+/u', '', $decomposed === false ? $printed : $decomposed);
    }
}

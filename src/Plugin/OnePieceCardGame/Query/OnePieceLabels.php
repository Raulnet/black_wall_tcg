<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * The French words the card browser prints for the plugin's closed vocabularies — one-piece E1/3.2.
 *
 * **Here and not as `label()` on the enums**: the enums are the stored vocabulary of `card_one_piece` (1.1) and say
 * nothing of a screen; a label is what the browser shows, so it lives with the browser's queries. They are written as
 * the cards print them (2.2.2 for the categories, 2.3.3 for the colours, 2.5.2 for the attributes — `?` included);
 * matched on the cases, never on their stored values, so a test that greps this directory for a stored value finds
 * none. Nothing of this is in the Core.
 */
final class OnePieceLabels
{
    public const SEARCH = 'Texte';
    public const CATEGORY = 'Catégorie';
    public const COLOR = 'Couleur';
    public const ATTRIBUTE = 'Attribut';
    public const COST = 'Coût';
    public const POWER = 'Puissance';
    public const COUNTER_VALUE = 'Contre';
    public const KEYWORD = 'Mot-clef';
    public const HAS_TRIGGER = 'Déclenchement';
    public const SET = 'Set';
    public const BLOCK = 'Bloc';
    public const RARITY = 'Rareté';
    public const LANGUAGE = 'Langue';
    public const YES = 'Oui';
    public const NO = 'Non';

    public static function category(OnePieceCardCategory $category): string
    {
        return match ($category) {
            OnePieceCardCategory::Leader => 'Leader',
            OnePieceCardCategory::Character => 'Personnage',
            OnePieceCardCategory::Event => 'Événement',
            OnePieceCardCategory::Stage => 'Lieu',
            OnePieceCardCategory::Don => 'DON!!',
        };
    }

    public static function color(OnePieceColor $color): string
    {
        return match ($color) {
            OnePieceColor::Red => 'Rouge',
            OnePieceColor::Green => 'Vert',
            OnePieceColor::Blue => 'Bleu',
            OnePieceColor::Purple => 'Violet',
            OnePieceColor::Black => 'Noir',
            OnePieceColor::Yellow => 'Jaune',
        };
    }

    public static function attribute(OnePieceAttribute $attribute): string
    {
        return match ($attribute) {
            OnePieceAttribute::Slash => 'Tranche',
            OnePieceAttribute::Strike => 'Frappe',
            OnePieceAttribute::Ranged => 'Distance',
            OnePieceAttribute::Special => 'Spécial',
            OnePieceAttribute::Wisdom => 'Sagesse',
            OnePieceAttribute::QuestionMark => '?',
        };
    }

    /** The language a card is printed in, in the corpus (5.1.3): the name of the language, not its code. */
    public static function language(OnePieceCardLanguage $language): string
    {
        return match ($language) {
            OnePieceCardLanguage::French => 'Français',
            OnePieceCardLanguage::English => 'Anglais',
        };
    }

    /** A Counter value as the card prints it next to its icon: `+1000`. */
    public static function counterValue(int $value): string
    {
        return '+' . $value;
    }

    /** `3–5`, `≥ 3`, `≤ 5` — the chip of a range; `null` when the range is open on both ends. */
    public static function range(OnePieceRange $range): ?string
    {
        return match (true) {
            $range->min !== null && $range->max !== null => $range->min === $range->max
                ? (string) $range->min
                : $range->min . '–' . $range->max,
            $range->min !== null => '≥ ' . $range->min,
            $range->max !== null => '≤ ' . $range->max,
            default => null,
        };
    }
}

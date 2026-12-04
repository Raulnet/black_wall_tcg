<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

/**
 * The names of the criteria of `/cards` for Cyberpunk TCG (cyberpunk E2/5.1), in the language of the page around them
 * — one list, read by the chips, the bar and the « ignored » line, so a criterion has one name. The VALUES are never
 * here: a color or a type is printed as the corpus prints it, a keyword, a genre or a verb as the plugin's
 * dictionaries write it ({@see CyberpunkFacetDictionary}).
 */
final class CyberpunkLabels
{
    /** parameter => the criterion's name */
    public const CRITERIA = [
        'q' => 'Name',
        'color' => 'Color',
        'type' => 'Type',
        'tag' => 'Classification',
        'rarity' => 'Rarity',
        'language' => 'Language',
        'cost' => 'Cost',
        'power' => 'Power',
        'ram' => 'RAM',
        'sellable' => 'Sellable',
        'number' => 'Number',
        'set' => 'Set',
        'printing' => 'Printings',
        'keyword' => 'Keyword',
        'genre' => 'Ability',
        'group' => 'Effects',
        'verb' => 'Does',
        'shown_group' => 'Effects (shown)',
    ];

    public const YES = 'Yes';

    public const NO = 'No';

    public const EVERY_PRINTING = 'Every printing';

    /** « 2–5 », « ≥ 2 », « ≤ 5 », each with « or none » when the range asks for the cards without a value. */
    public static function range(CyberpunkRange $range): ?string
    {
        $bounds = match (true) {
            $range->min !== null && $range->max !== null => $range->min === $range->max
                ? (string) $range->min
                : $range->min.'–'.$range->max,
            $range->min !== null => '≥ '.$range->min,
            $range->max !== null => '≤ '.$range->max,
            default => null,
        };
        if (!$range->none) {
            return $bounds;
        }

        return $bounds === null ? 'none' : $bounds.' or none';
    }

    /** The name of a parameter as the « ignored » line shows it (`cost_min` → « Cost min. »). */
    public static function parameter(string $parameter): string
    {
        if (preg_match('/^(cost|power|ram)_(min|max|none)$/', $parameter, $m) === 1) {
            return self::CRITERIA[$m[1]].' '.['min' => 'min.', 'max' => 'max.', 'none' => 'none'][$m[2]];
        }

        return self::CRITERIA[$parameter] ?? $parameter;
    }
}

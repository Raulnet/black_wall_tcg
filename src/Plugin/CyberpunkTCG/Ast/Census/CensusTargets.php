<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * **What an instruction acts on, and what it costs**: three families of the census (cyberpunk E2/0.1).
 *
 * - `targets` — a noun group: determiners, then the words that qualify it (`ready`, `spent`, `friendly`, `rival`,
 *   `equipped`, `face-down`, `min`, an upper-case tag…), then the noun (`Unit`, `Gig`, `Gear`, `Legend`, `d20`…),
 *   possibly joined to a second one (`this Unit or Legend`); and the pronouns that stand for one (`it`, `them`).
 * - `filters` — the `with …` that narrows a target (`with power 4 or less`, `with an even value`, `with {Blocker}`).
 * - `costs` — the symbols and the numbers: `€$`, `☆`, `+N power`, `N+`, `for free`, the colon after a term between
 *   braces, and an activation cost printed at the head of a line (`1 €$, {Spend} …`).
 */
final class CensusTargets
{
    private const TAGS = '[A-Z]{2,}(?:(?:,| or|, or| and) [A-Z]{2,})*';
    private const MODIFIER = '(?:(?i:ready|spent|friendly|rival|equipped|unequipped|other|another|face-up|face-down'
        .'|min|max|blue|red|lowest-power|first|next|opposing|chosen|called)|'.self::TAGS.')';
    private const NOUN = '(?i:units?|gigs?|gears?|legends?|programs?|cards?|eddies|eddie|rivals?|players?'
        .'|d(?:4|6|8|10|12|20)|value-pairs?|card types?)(?:[\'’]s)?';
    private const DETERMINER = '(?i:a rival[\'’]s|another player[\'’]s|a player[\'’]s|one of their|each of|up to \d+'
        .'|\d+(?: or more)?|an|a|all|another|each|any|this|that|these|its|their|your|both|the)';

    public static function targets(): CensusFamily
    {
        $group = '(?:'.self::MODIFIER.' )*'.self::NOUN;

        return new CensusFamily('targets', 'Cibles : groupes nominaux et pronoms', [
            CensusPattern::text('/\b(?:'.self::DETERMINER.' )*'.$group.'(?: (?i:or|and\/or|and) '.$group.')?\b/u'),
            new CensusPattern(
                '/\b(?:it|them|they|you)\b/iu',
                static fn (array $groups): string => 'pronom : '.mb_strtolower($groups[0]),
            ),
            new CensusPattern(
                '/\b(?:its|their|your)\b/iu',
                static fn (array $groups): string => 'possessif : '.mb_strtolower($groups[0]),
            ),
        ]);
    }

    public static function filters(): CensusFamily
    {
        return new CensusFamily('filters', 'Filtres d\'une cible (`with …`)', [
            new CensusPattern('/\bwith \{[^{}]+\}/u', static fn (array $groups): string => $groups[0], true),
            CensusPattern::text('/\bwith (?:an? )?(?:less|more|even|odd|different|power|cost|values?|\d+\+|\d+\b)'
                .'(?: (?:power|cost|values?|equal|to|or|less|more|than|higher|lower|not|shared|by|\d+)\b| \d+\+)*/iu'),
        ]);
    }

    public static function costs(): CensusFamily
    {
        return new CensusFamily('costs', 'Coûts, symboles et nombres', [
            CensusPattern::labelled(
                '/^(?:\{[^{}]+\} )?\d+ €\$, *(?=\{)/u',
                'N €$, {…} (coût d\'activation en tête de ligne)',
                true,
            ),
            CensusPattern::labelled('/(?<=\}):/u', '{…}: (deux-points après les accolades)', true),
            CensusPattern::text('/[+-]?\d+ €\$|€\$/u'),
            CensusPattern::text('/☆/u'),
            CensusPattern::text('/[+-]\d+ power\b|\bpower equal to\b/iu'),
            CensusPattern::text('/\b\d+\+/u'),
            CensusPattern::text('/\bfor free\b/iu'),
            CensusPattern::text('/\b(?:power|cost|values?|this effect)\b/iu'),
            CensusPattern::text('/\b\d+\b/u'),
        ]);
    }
}

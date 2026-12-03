<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * **The families the census counts**, in the order a report prints them (cyberpunk E2/0.1). They are the LENS of the
 * measure, not a dictionary: a shape listed here is something the census looks for, and whatever none of them reads
 * is published as residue, word for word. Nothing here says what a form MEANS — no rule, no schema.
 *
 * The verbs, the targets and the costs are long enough to live in their own classes ({@see CensusVerbs},
 * {@see CensusTargets}); the others are short lists of printed shapes.
 */
final class CensusFamilies
{
    /** @return list<CensusFamily> */
    public static function all(): array
    {
        return [
            self::braces(),
            self::triggers(),
            CensusVerbs::family(),
            CensusTargets::targets(),
            CensusTargets::filters(),
            self::durations(),
            self::connectors(),
            CensusTargets::costs(),
            self::choices(),
            self::zones(),
            self::parentheses(),
            self::flavour(),
            self::glue(),
        ];
    }

    /** @return list<string> */
    public static function names(): array
    {
        return array_map(static fn (CensusFamily $family): string => $family->name, self::all());
    }

    /**
     * A term between braces and its PLACE: `tête` when only braces and costs precede it on the line (the trigger or
     * activation of the line, `{Quick} 1 €$, {Spend} …`), `texte` when it sits inside a sentence (`has {Adrenaline}`).
     */
    private static function braces(): CensusFamily
    {
        $form = static function (array $groups, string $raw, int $offset): string {
            $head = preg_match('/^(?:\s*(?:\{[^{}]*\}:?|[+-]?\d+ €\$,?))*\s*$/u', substr($raw, 0, $offset)) === 1;

            return '{'.trim($groups[1]).'} · '.($head ? 'tête' : 'texte');
        };

        return new CensusFamily('braces', 'Termes entre accolades, et leur place', [
            new CensusPattern('/\{([^{}]+)\}/u', $form, true),
        ]);
    }

    private static function triggers(): CensusFamily
    {
        return new CensusFamily('triggers', 'Déclencheurs écrits en clair', [
            CensusPattern::text('/\b(?:at the (?:end|start) of your turn|the (?:next|first) time|whenever|when)\b/iu'),
        ]);
    }

    private static function durations(): CensusFamily
    {
        return new CensusFamily('durations', 'Durées et fréquences', [
            CensusPattern::text('/\b(?:at the end of this turn|until your next turn|the turn (?:it|they)[\'’](?:s|re)'
                .' played|during your turn|once per turn|while (?:attacking|fighting)|this turn|next turn|each turn'
                .'|once)\b/iu'),
        ]);
    }

    private static function connectors(): CensusFamily
    {
        return new CensusFamily('connectors', 'Conditions, connecteurs et comparaisons', [
            CensusPattern::text('/\b(?:if you do|if|then|otherwise|you may|may|can[\'’]t|cannot|can|must|would'
                .'|don[\'’]t|doesn[\'’]t|isn[\'’]t|unless|instead|for each|for every|also|only|and\/or|and|or|not'
                .'|to a minimum of|at least|or more|or less|more|less|fewer|higher|lower|than|equal to|the same'
                .'|different|even|odd|extra|whether|any number of|both|still)\b/iu'),
        ]);
    }

    private static function choices(): CensusFamily
    {
        return new CensusFamily('choices', 'Choix', [
            CensusPattern::text('/\b(?:choose one effect|choose both|chooses? whether|choose a card type'
                .'|the chosen type|these effects|one effect)\b/iu'),
            CensusPattern::labelled('/\/\//u', '// (séparateur d\'options)'),
        ]);
    }

    private static function zones(): CensusFamily
    {
        $area = '(?:hand|trash|deck|fixer area|gig area|legends area|eddies area|field)';

        return new CensusFamily('zones', 'Zones et positions', [
            CensusPattern::text('/\b(?:(?:from|to|into|in|on) )?(?:the (?:top|bottom) (?:\d+ )?cards? of |the top'
                .' of )?(?:your|their|its owner[\'’]s|a rival[\'’]s) '.$area.'(?: or '.$area.')?\b/iu'),
            CensusPattern::text('/\b(?:the (?:top|bottom) (?:\d+ )?cards?|from among them|the rest|from the game'
                .'|in a random order|in any order)\b/iu'),
        ]);
    }

    /**
     * A parenthesis, word for word, and its PLACE: after a term between braces (`rappel de {Blocker}`), after `☆`
     * (`glose de ☆`), alone on its line, or at the end of a sentence. Its place says nothing of what it means.
     */
    private static function parentheses(): CensusFamily
    {
        $form = static function (array $groups, string $raw, int $offset): string {
            $before = rtrim(substr($raw, 0, $offset));
            $after = trim(substr($raw, $offset + \strlen($groups[0])));
            $place = match (true) {
                preg_match('/\{([^{}]+)\}$/u', $before, $brace) === 1 => 'rappel de {'.$brace[1].'}',
                str_ends_with($before, '☆') => 'glose de ☆',
                $before === '' && $after === '' => 'ligne entière',
                default => 'dans une ligne',
            };

            return $place.' — '.str_replace('’', "'", $groups[0]);
        };

        return new CensusFamily('parentheses', 'Parenthèses, et leur place', [
            new CensusPattern('/\([^()]*\)/u', $form, true),
        ]);
    }

    private static function flavour(): CensusFamily
    {
        return new CensusFamily('flavour', 'Texte d\'ambiance et noms entre guillemets', [
            new CensusPattern(
                '/^(\[Flavou?r[^\]]*\]).*$/u',
                static fn (array $groups): string => $groups[1].' … (ligne d\'ambiance)',
                true,
            ),
            CensusPattern::labelled('/^\s*["“].*["”]\s*$/u', 'ligne entière entre guillemets', true),
            new CensusPattern(
                '/["“]([^"”]+)["”]/u',
                static fn (array $groups): string => 'nom entre guillemets : "'.$groups[1].'"',
                true,
            ),
        ]);
    }

    /** The function words, read only where no other family did: what is left after them is the residue. */
    private static function glue(): CensusFamily
    {
        return new CensusFamily('glue', 'Mots-outils (lus en dernier, sur ce qui reste)', [
            CensusPattern::text('/\b(?:a|an|the|of|to|from|in|into|on|by|at|as|for|up|among|with)\b/iu'),
        ], true);
    }
}

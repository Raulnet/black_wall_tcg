<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * **The verbs the census looks for**, each by its lemma and the printed words that inflect it, and the MODE of each
 * occurrence, read from the words just before it — never from a meaning:
 *
 * - `impératif` — the bare form opening an instruction (`Draw 1.`, `, ready it`) ;
 * - `conjugué` — a subject before it (`you control`, `a Rival discards`, `this Unit steals`) ;
 * - `après modal` — after `can`, `may`, `must`, `would`, `to`… (`can't attack`, `may defeat`) ;
 * - `passif` — a participle after `is`, `be`, `isn't`… (`is spent`, `would be defeated`) ;
 * - `participe` — a participle with no auxiliary (`the discarded card`).
 *
 * A word that is ALSO an adjective or a zone is excluded where it is one: `spent` after an article (`a spent Unit`),
 * `ready` after `a` or `attack` (`attack ready Units`), `trash` not followed by what is trashed (`your trash`), and
 * `attack` / `fight` after an article. The list is closed on the corpus as printed; a verb it does not carry stays in
 * the residue, which is how a missing one is seen.
 */
final class CensusVerbs
{
    /** lemma → the regular expression of its printed words (multi-word lemmas first: they win the overlap). */
    public const LEMMAS = [
        'win a fight' => '(?:wins|win) (?:a fight|all fights)',
        'lose a fight' => '(?:loses|lose) a fight',
        'lose power' => '(?:loses|lose) power',
        'look at' => '(?:looks|look) at',
        'add' => 'adds|add',
        'adjust' => 'adjusts|adjust',
        'attack' => '(?<![\'’]s )(?<!the )(?:attacks|attack)',
        'be' => 'isn[\'’]t|is|are|be|it[\'’]s|they[\'’]re',
        'become' => 'becomes|become',
        'bottom-deck' => 'bottom-decks|bottom-deck',
        'call' => 'calls|call',
        'control' => 'controls|control',
        'cost' => 'costs',
        'decrease' => 'decreases|decrease',
        'defeat' => 'defeats|defeated|defeat',
        'differ' => 'differs|differ',
        'discard' => 'discards|discarded|discard',
        'draw' => 'draws|draw',
        'equal' => 'equals',
        'equip' => 'equip',
        'fight' => '(?<!a )(?<!all )(?:fights|fight)',
        'gain' => 'gains|gain',
        'give' => 'gives|give',
        'have' => 'has|have',
        'ignore' => 'ignores|ignore',
        'increase' => 'increases|increase',
        'move' => 'moves|move',
        'name' => 'named',
        'pay' => 'pays|pay',
        'play' => 'plays|played|play',
        'ready' => '(?<!a )(?<!as a )(?<!attack )ready',
        'reroll' => 'rerolls|reroll',
        'return' => 'returns|return',
        'reveal' => 'reveals|reveal',
        'roll' => 'rolls|roll',
        'search' => 'searches|search',
        'sell' => 'sells|sell',
        'set' => 'sets|set',
        'share' => 'shared',
        'spend' => 'spends|spend|(?<!a )(?<!an )(?<!attack )spent',
        'steal' => 'steals|steal|stole|stolen',
        'swap' => 'swaps|swap',
        'trash' => '(?:trashes|trash)(?= (?:\d|them\b|it\b|the top))',
        'use' => 'uses|use',
    ];

    private const PARTICIPLES = ['defeated', 'discarded', 'played', 'named', 'shared', 'spent', 'stolen'];
    private const AUXILIARIES = ['is', 'are', 'be', 'been', 'was', 'were', 'isn\'t', 'it\'s', 'they\'re'];
    private const MODALS = ['can', 'can\'t', 'cannot', 'may', 'must', 'would', 'will', 'don\'t', 'doesn\'t', 'to'];
    private const SUBJECTS = ['you', 'they', 'it', 'unit', 'units', 'rival', 'rivals', 'player', 'legend', 'gig'];

    public static function family(): CensusFamily
    {
        $patterns = [];
        foreach (self::LEMMAS as $lemma => $words) {
            $patterns[] = new CensusPattern(
                '/\b(?:'.$words.')\b/iu',
                static fn (array $groups, string $raw, int $offset): string => $lemma.' · '.self::mode(
                    mb_strtolower(str_replace('’', "'", $groups[0])),
                    CensusLineMasker::mask($raw),
                    $offset,
                ),
            );
        }

        return new CensusFamily('verbs', 'Verbes, et leur mode', $patterns);
    }

    /**
     * The mode of one occurrence, from the word itself and the (non-adverb) word before it: a bare form at the head of
     * the line or right after a punctuation mark (`Gig, draw 1`, `Then, defeat`) opens an instruction.
     */
    public static function mode(string $word, string $masked, int $offset): string
    {
        $before = preg_split('/\s+/u', mb_strtolower(str_replace('’', "'", trim(substr($masked, 0, $offset))))) ?: [];
        $before = array_values(array_filter($before, static fn (string $w): bool => !\in_array(
            $w,
            ['also', 'only', 'still', 'not', 'instead'],
            true,
        )));
        $last = (string) end($before);
        $previous = rtrim($last, ',.:');
        $first = explode(' ', $word)[0];

        return match (true) {
            \in_array($first, self::PARTICIPLES, true) => \in_array($previous, self::AUXILIARIES, true)
                ? 'passif'
                : 'participe',
            ($last === '' || $previous !== $last) && !self::inflected($first) => 'impératif',
            \in_array($previous, self::MODALS, true) => 'après modal',
            \in_array($previous, self::SUBJECTS, true), self::inflected($first) => 'conjugué',
            default => 'impératif',
        };
    }

    private static function inflected(string $word): bool
    {
        return \in_array($word, ['are', 'isn\'t', 'it\'s', 'they\'re', 'stole'], true) || str_ends_with($word, 's');
    }
}

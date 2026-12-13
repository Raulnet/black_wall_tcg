<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

use App\Plugin\CyberpunkTCG\Ast\Census\CensusCard;

/**
 * **The entry guard of the keyword dictionary** (cyberpunk E2/1.1, E2/1.2, E2/1.3): every term the corpus prints
 * between braces, the colon that may follow it included (`{Spend}:`), every run of symbols (Unicode category `S`)
 * it prints outside braces (`☆`, `€$`, `+`), and every capitalised term it prints between square brackets
 * (`[BREACH]`, `[CHROME 2]` read as `[CHROME X]`, cyberpunk E1/1.7), set against the forms the dictionary declares.
 *
 * A printed form the dictionary neither declares, nor holds as UNDECIDED, nor lists as a value NOTATION is UNKNOWN —
 * the guard's reason to exist. An undecided symbol is reported without failing: its question waits on Raulnet
 * (cyberpunk E2/1.2). A notation (`+`, ADR 0541) is reported as such, without failing. A declared form no card prints
 * is reported too, without failing: the tracked dictionary's own test holds that every entry has a card. A declared
 * form the rulebook does not define (`defined: false`, ADR 0805) is known, and named UNDEFINED.
 */
final class CyberpunkKeywordDiscovery
{
    private const BRACED = '/\{[^{}]+\}:?/u';
    private const SYMBOLS = '/\p{S}+/u';
    /** A capitalised term between square brackets, its value last (`[CHROME 2]`); `[Flavor]` is no term. */
    private const BRACKETED = '/\[([A-Z]+(?: [A-Z]+)*?)(?: ([0-9]+|X))?\]/u';

    /**
     * @param list<CensusCard> $cards
     *
     * @return array{
     *     cards: int,
     *     terms: list<array{printed: string, keyword: ?string, occurrences: int, cards: list<string>}>,
     *     unknown: list<string>,
     *     undecided: list<string>,
     *     notations: list<string>,
     *     undefined: list<string>,
     *     unprinted: list<string>,
     * }
     */
    public function discover(array $cards, CyberpunkKeywordDictionary $dictionary): array
    {
        $occurrences = [];
        $cardsOf = [];
        foreach ($cards as $card) {
            foreach (self::forms($card->text ?? '') as $printed) {
                $occurrences[$printed] = ($occurrences[$printed] ?? 0) + 1;
                $cardsOf[$printed][$card->slug] = $card->label();
            }
        }
        $terms = [];
        foreach ($occurrences as $printed => $count) {
            $terms[] = [
                'printed' => (string) $printed,
                'keyword' => $dictionary->keywordFor((string) $printed),
                'occurrences' => $count,
                'cards' => array_values($cardsOf[$printed]),
            ];
        }
        usort($terms, static fn (array $a, array $b): int => [$b['occurrences'], $a['printed']]
            <=> [$a['occurrences'], $b['printed']]);
        $undeclared = array_values(array_map(
            static fn (array $term): string => $term['printed'],
            array_filter($terms, static fn (array $term): bool => $term['keyword'] === null),
        ));
        $open = static fn (string $printed): bool => $dictionary->questionFor($printed) !== null;
        $notation = static fn (string $printed): bool => $dictionary->isNotation($printed);
        $known = static fn (string $printed): bool => $open($printed) || $notation($printed);

        return [
            'cards' => \count($cards),
            'terms' => $terms,
            'unknown' => array_values(array_filter($undeclared, static fn (string $p): bool => !$known($p))),
            'undecided' => array_values(array_filter($undeclared, $open)),
            'notations' => array_values(array_filter($undeclared, $notation)),
            'undefined' => array_values(array_intersect($dictionary->undefined(), array_keys($occurrences))),
            'unprinted' => array_values(array_map('strval', array_diff(
                array_keys($dictionary->forms()),
                array_keys($occurrences),
            ))),
        ];
    }

    /**
     * The capitalised terms a text prints between square brackets, a value read as `X` (`[CHROME 2]` → `[CHROME X]`):
     * the form a valued term is declared under, whatever number a card prints.
     *
     * @return list<string>
     */
    public static function bracketed(string $text): array
    {
        preg_match_all(self::BRACKETED, $text, $matches, \PREG_SET_ORDER);

        return array_map(
            static fn (array $m): string => '['.$m[1].(($m[2] ?? '') === '' ? '' : ' X').']',
            $matches,
        );
    }

    /** @return list<string> the braced terms of a text, the symbols outside its braces, its bracketed terms */
    private static function forms(string $text): array
    {
        preg_match_all(self::BRACED, $text, $braced);
        preg_match_all(self::SYMBOLS, (string) preg_replace(self::BRACED, ' ', $text), $symbols);

        return [...$braced[0], ...$symbols[0], ...self::bracketed($text)];
    }
}

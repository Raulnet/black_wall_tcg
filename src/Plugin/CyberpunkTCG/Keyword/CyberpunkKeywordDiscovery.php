<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

use App\Plugin\CyberpunkTCG\Ast\Census\CensusCard;

/**
 * **The entry guard of the keyword dictionary** (cyberpunk E2/1.1, E2/1.2, E2/1.3): every term the corpus prints
 * between braces, the colon that may follow it included (`{Spend}:`), and every run of symbols (Unicode category `S`)
 * it prints outside braces (`☆`, `€$`, `+`), set against the forms the dictionary declares.
 *
 * A printed form the dictionary neither declares, nor holds as UNDECIDED, nor lists as a value NOTATION is UNKNOWN —
 * the guard's reason to exist. An undecided symbol is reported without failing: its question waits on Raulnet
 * (cyberpunk E2/1.2). A notation (`+`, ADR 0541) is reported as such, without failing. A declared form no card prints
 * is reported too, without failing: the tracked dictionary's own test holds that every entry has a card.
 */
final class CyberpunkKeywordDiscovery
{
    private const BRACED = '/\{[^{}]+\}:?/u';
    private const SYMBOLS = '/\p{S}+/u';

    /**
     * @param list<CensusCard> $cards
     *
     * @return array{
     *     cards: int,
     *     terms: list<array{printed: string, keyword: ?string, occurrences: int, cards: list<string>}>,
     *     unknown: list<string>,
     *     undecided: list<string>,
     *     notations: list<string>,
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
            'unprinted' => array_values(array_map('strval', array_diff(
                array_keys($dictionary->forms()),
                array_keys($occurrences),
            ))),
        ];
    }

    /** @return list<string> the braced terms of a text, then the symbol runs printed outside its braces */
    private static function forms(string $text): array
    {
        preg_match_all(self::BRACED, $text, $braced);
        preg_match_all(self::SYMBOLS, (string) preg_replace(self::BRACED, ' ', $text), $symbols);

        return [...$braced[0], ...$symbols[0]];
    }
}

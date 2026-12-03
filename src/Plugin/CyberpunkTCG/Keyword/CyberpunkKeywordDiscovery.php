<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Keyword;

use App\Plugin\CyberpunkTCG\Ast\Census\CensusCard;

/**
 * **The entry guard of the keyword dictionary** (cyberpunk E2/1.1): every term the corpus prints between braces,
 * the colon that may follow it included (`{Spend}:`), set against the forms the dictionary declares.
 *
 * A printed form the dictionary does not declare is UNKNOWN — the guard's reason to exist. A declared form no card
 * prints is reported too, without failing: the tracked dictionary's own test holds that every entry has a card.
 */
final class CyberpunkKeywordDiscovery
{
    private const BRACED = '/\{[^{}]+\}:?/u';

    /**
     * @param list<CensusCard> $cards
     *
     * @return array{
     *     cards: int,
     *     terms: list<array{printed: string, keyword: ?string, occurrences: int, cards: list<string>}>,
     *     unknown: list<string>,
     *     unprinted: list<string>,
     * }
     */
    public function discover(array $cards, CyberpunkKeywordDictionary $dictionary): array
    {
        $occurrences = [];
        $cardsOf = [];
        foreach ($cards as $card) {
            preg_match_all(self::BRACED, $card->text ?? '', $matches);
            foreach ($matches[0] as $printed) {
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

        return [
            'cards' => \count($cards),
            'terms' => $terms,
            'unknown' => array_values(array_map(
                static fn (array $term): string => $term['printed'],
                array_filter($terms, static fn (array $term): bool => $term['keyword'] === null),
            )),
            'unprinted' => array_values(array_map('strval', array_diff(
                array_keys($dictionary->forms()),
                array_keys($occurrences),
            ))),
        ];
    }
}

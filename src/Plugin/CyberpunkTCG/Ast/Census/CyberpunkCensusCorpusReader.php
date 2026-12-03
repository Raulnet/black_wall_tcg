<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

/**
 * The tracked corpus `Cards/cards.json` → the cards the census reads (cyberpunk E2/0.1): one {@see CensusCard} per
 * entry of `cards`, with its `official_rules_text_en`, in the order of the file. No database, no network: the file
 * is the corpus `cyberpunk:cards:fetch` wrote, and a file that is not that corpus fails rather than giving an empty
 * census.
 */
final class CyberpunkCensusCorpusReader
{
    /** @return list<CensusCard> */
    public function read(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException(\sprintf('Corpus introuvable : %s', $path));
        }
        $corpus = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($corpus) || !\is_array($corpus['cards'] ?? null)) {
            throw new \RuntimeException(\sprintf('%s ne porte pas de liste `cards`.', $path));
        }
        $cards = [];
        foreach ($corpus['cards'] as $card) {
            if (!\is_array($card) || !\is_string($card['slug'] ?? null)) {
                throw new \RuntimeException(\sprintf('%s : une carte sans `slug`.', $path));
            }
            $text = $card['official_rules_text_en'] ?? null;
            $cards[] = new CensusCard(
                $card['slug'],
                \is_string($card['print_number'] ?? null) ? $card['print_number'] : '?',
                \is_string($card['name'] ?? null) ? $card['name'] : $card['slug'],
                \is_string($text) ? $text : null,
            );
        }

        return $cards;
    }
}

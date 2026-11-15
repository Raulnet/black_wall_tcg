<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The two files a fetch produces (one-piece E1/4.1): the raw `cards.json` (`CardsRaw.schema.json` 1.1) as an array
 * and as its bytes, and the normalization of it — `cards.normalized.json` and its report.
 */
final readonly class OnePieceFetchedCorpus
{
    /**
     * @param array{version?: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *              printings: list<array<string, mixed>>} $raw
     */
    public function __construct(
        public array $raw,
        public string $rawJson,
        public OnePieceNormalization $normalization,
    ) {
    }

    /**
     * Cards and attached printings per Set of a normalized corpus, keyed by series id (sorted) — what the fetch
     * compares before → after. A corpus that is not one (a missing file) counts nothing. A series id is made of
     * digits, so PHP keys it as an integer.
     *
     * @param array<string, mixed> $normalized
     *
     * @return array<array-key, array{cards: int, printings: int}>
     */
    public static function countsBySet(array $normalized): array
    {
        $counts = [];
        $cards = \is_array($normalized['cards'] ?? null) ? $normalized['cards'] : [];
        foreach ($cards as $card) {
            $counts[(string) $card['set']]['cards'] = ($counts[(string) $card['set']]['cards'] ?? 0) + 1;
            foreach ($card['printings'] as $printing) {
                $set = (string) $printing['set'];
                $counts[$set]['printings'] = ($counts[$set]['printings'] ?? 0) + 1;
            }
        }
        ksort($counts, \SORT_STRING);

        return array_map(
            static fn (array $count): array => [
                'cards' => $count['cards'] ?? 0,
                'printings' => $count['printings'] ?? 0,
            ],
            $counts,
        );
    }
}

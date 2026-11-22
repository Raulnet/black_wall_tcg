<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **What the Asian English list adds to the two others: the numbers neither serves, and nothing else** (one-piece
 * E1/4.1.2, ADR 0314). Pure.
 *
 * The Asian English list (`asia-en.onepiece-cardgame.com`) prints English text on the images of the Japanese
 * printings. The order of preference of a card is French, then English, then Asian English: a number one printing of
 * the French or the English list carries — a base, a parallel or a reprint, in any Set — is served, and the Asian
 * list adds nothing to it, not even a printing. Only the numbers no printing of the two others carries enter from it
 * (« uniquement les manquantes », Raulnet, 2026-11-22):
 *
 * - its printings are read in English (`language: en`), its Sets keep their list (`source: asia-en`), so the corpus
 *   says which list served a card without confusing that list with the card's language;
 * - {@see self::missingOnly()} is what the raw corpus keeps of an Asian harvest — those printings, and the Asian Sets
 *   they cite; the rest of the list stays in its gitignored cache;
 * - {@see self::fold()} is the normalizer's first step: the English rule ({@see OnePieceEnglishSupplement::fold()})
 *   on the two others, then the Asian printings of the numbers they do not serve, each in the Asian Set that served it
 *   — the Set of a printing is the series that served it (⚖️ E1-15), and an Asian Set enters only by such a printing.
 */
final class OnePieceAsiaSupplement
{
    /**
     * The raw document with, of its Asian part, only the printings of the numbers no other printing carries and the
     * Asian Sets they cite; its `supplements` entry is kept, the list having been read.
     *
     * @param array<string, mixed> $raw
     *
     * @return array<string, mixed>
     */
    public static function missingOnly(array $raw): array
    {
        /** @var list<array<string, string>> $allSets */
        $allSets = array_values(array_filter((array) ($raw['sets'] ?? []), 'is_array'));
        [$sets, $asianSets] = self::sets($allSets);
        [$others, $asian] = self::printings((array) ($raw['printings'] ?? []), $asianSets);
        $kept = self::unserved($others, $asian);
        $cited = array_flip(array_map(static fn (array $printing): string => (string) $printing['seriesId'], $kept));
        $raw['sets'] = [...$sets, ...array_values(array_filter(
            $asianSets,
            static fn (array $set): bool => isset($cited[$set['seriesId']]),
        ))];
        $raw['printings'] = [...$others, ...$kept];

        return $raw;
    }

    /**
     * The rule applied to a raw document: the two other lists folded by the English rule, then the Asian printings of
     * the numbers they do not serve, in their Asian Sets. `left` says what was left out — the English counts, and
     * `asiaNumber` for an Asian printing whose number the two others serve.
     *
     * @param array{sets: list<array<string, string>>, printings: list<array<string, mixed>>} $raw
     *
     * @return array{sets: list<array<string, string>>, printings: list<array<string, mixed>>,
     *               left: array<string, int>}
     */
    public static function fold(array $raw): array
    {
        [$sets, $asianSets] = self::sets($raw['sets']);
        [$others, $asian] = self::printings($raw['printings'], $asianSets);
        $folded = OnePieceEnglishSupplement::fold(['sets' => $sets, 'printings' => $others]);
        if ($asian === []) {
            return $folded;
        }
        $kept = self::unserved($others, $asian);
        $cited = array_flip(array_map(static fn (array $printing): string => (string) $printing['seriesId'], $kept));
        foreach ($asianSets as $set) {
            if (isset($cited[$set['seriesId']])) {
                $folded['sets'][] = $set;
            }
        }
        array_push($folded['printings'], ...$kept);
        $folded['left']['asiaNumber'] = \count($asian) - \count($kept);

        return $folded;
    }

    /**
     * The Asian printings whose number no other printing carries.
     *
     * @param list<array<string, mixed>> $others
     * @param list<array<string, mixed>> $asian
     *
     * @return list<array<string, mixed>>
     */
    private static function unserved(array $others, array $asian): array
    {
        $served = array_flip(array_map(static fn (array $printing): string => (string) $printing['number'], $others));

        return array_values(array_filter(
            $asian,
            static fn (array $printing): bool => !isset($served[(string) $printing['number']]),
        ));
    }

    /**
     * The Sets of the other lists, then the Asian ones, each in its order.
     *
     * @param list<array<string, string>> $sets
     *
     * @return array{0: list<array<string, string>>, 1: list<array<string, string>>}
     */
    private static function sets(array $sets): array
    {
        $asian = static fn (array $set): bool => ($set['source'] ?? null) === OnePieceCardListPage::ASIA_ENGLISH;

        return [
            array_values(array_filter($sets, static fn (array $set): bool => !$asian($set))),
            array_values(array_filter($sets, $asian)),
        ];
    }

    /**
     * The printings of the other lists, then those an Asian Set served, each in its order.
     *
     * @param array<mixed>                $printings
     * @param list<array<string, string>> $asianSets
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private static function printings(array $printings, array $asianSets): array
    {
        $series = array_flip(array_column($asianSets, 'seriesId'));
        $others = [];
        $asian = [];
        foreach ($printings as $printing) {
            if (!\is_array($printing)) {
                continue;
            }
            if (isset($series[(string) ($printing['seriesId'] ?? '')])) {
                $asian[] = $printing;
            } else {
                $others[] = $printing;
            }
        }

        return [$others, $asian];
    }
}

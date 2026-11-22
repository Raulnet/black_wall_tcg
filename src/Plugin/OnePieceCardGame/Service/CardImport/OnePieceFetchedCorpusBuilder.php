<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **A fetch where every Set was had → the raw corpus and its normalization** (one-piece E1/4.1). Pure: the date
 * comes in. A block the extraction REPORTED is not in the raw corpus — the command never tracks such a corpus, it
 * only writes it under `var/` with the reports named.
 *
 * - **Whole** (no existing raw): the raw document is {@see OnePieceCardsRaw} over the readings, in selector order.
 * - **Merged** into an existing raw document: the printings of the Sets just read REPLACE that document's printings
 *   of the same Sets — a printing belongs to the series that served it, its `seriesId` (raw 1.1, ⚖️ E1-15) —,
 *   every other printing is kept. Printings go Set by Set in selector order; an existing printing whose series is
 *   not in the new selector is kept, at the end, in its order — the normalizer will refuse its card by name, never
 *   drop it here.
 *
 * The `sets` written are always the new selector, followed by those of the other lists: the English one, then the
 * Asian English one (4.1.2), of which only the numbers neither of the two others serves are kept
 * ({@see OnePieceAsiaSupplement::missingOnly()}).
 */
final readonly class OnePieceFetchedCorpusBuilder
{
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(private OnePieceCardNormalizer $normalizer)
    {
    }

    /**
     * @param array{version?: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *              printings: list<array<string, mixed>>}|null $existing
     * @param array<string, mixed>|null $tracked the tracked raw document, whose supplement of a language is carried
     *                                           when no harvest of that language is given
     * @param CardListHarvest|null      $asia     the Asian English list (4.1.2), of which the raw document keeps only
     *                                            the numbers the French and the English do not serve
     */
    public function build(
        CardListHarvest $harvest,
        string $retrievedOn,
        ?array $existing = null,
        ?CardListHarvest $english = null,
        ?string $englishRetrievedOn = null,
        ?array $tracked = null,
        ?CardListHarvest $asia = null,
        ?string $asiaRetrievedOn = null,
    ): OnePieceFetchedCorpus {
        if (!$harvest->isFetched() || $english?->isFetched() === false || $asia?->isFetched() === false) {
            throw new \LogicException('Un relevé où un Set manque ne fait pas de corpus.');
        }
        $raw = OnePieceCardsRaw::toArray(
            OnePieceCardListPage::PAGE_URL,
            $retrievedOn,
            $harvest->sets,
            ...$harvest->readings(),
        );
        if ($existing !== null) {
            $fr = OnePieceEnglishSupplement::FRENCH;
            $french = array_values(array_filter(
                $existing['printings'],
                static fn (array $printing): bool => ($printing['language'] ?? $fr) === $fr,
            ));
            $raw['printings'] = self::merged($harvest, $raw['sets'], $french);
        }
        $from = $tracked ?? $existing;
        $raw = self::part($raw, OnePieceEnglishSupplement::ENGLISH, $english, $englishRetrievedOn, $from);
        $raw = self::part($raw, OnePieceCardListPage::ASIA_ENGLISH, $asia, $asiaRetrievedOn, $from);
        $raw = OnePieceAsiaSupplement::missingOnly($raw);
        /** @var array{version: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
         *             printings: list<array<string, mixed>>, supplements?: list<array<string, string|null>>} $raw */

        return new OnePieceFetchedCorpus(
            $raw,
            json_encode($raw, self::FLAGS) . "\n",
            $this->normalizer->normalize($raw),
        );
    }

    /**
     * The part of one other list: its harvest appended, else the tracked document's part of that list carried.
     *
     * @param array<string, mixed>      $raw
     * @param array<string, mixed>|null $tracked
     *
     * @return array<string, mixed>
     */
    private static function part(
        array $raw,
        string $list,
        ?CardListHarvest $harvest,
        ?string $retrievedOn,
        ?array $tracked,
    ): array {
        if ($harvest === null) {
            return OnePieceCardsRaw::carrySupplements($raw, $tracked, $list);
        }

        return OnePieceCardsRaw::supplement(
            $raw,
            OnePieceCardListPage::languageOf($list),
            OnePieceCardListPage::PAGE_URLS[$list],
            $retrievedOn,
            array_map(static fn (CardListSetHarvest $result): CardListSet => $result->set, $harvest->results),
            ...$harvest->readings(),
        );
    }

    /**
     * @param list<array<string, string>>      $sets
     * @param list<array<string, mixed>> $existing
     *
     * @return list<array<string, mixed>>
     */
    private static function merged(CardListHarvest $harvest, array $sets, array $existing): array
    {
        $index = PrintedSetIndex::fromRaw($sets);
        $bySet = [];
        $unplaced = [];
        foreach ($existing as $printing) {
            $seriesId = \is_string($printing['seriesId'] ?? null) ? $printing['seriesId'] : '';
            if ($index->has($seriesId)) {
                $bySet[$seriesId][] = $printing;
            } else {
                $unplaced[] = $printing;
            }
        }
        foreach ($harvest->results as $result) {
            $bySet[$result->set->seriesId] = array_map(
                static fn (CardListPrinting $printing): array => $printing->toArray(
                    $result->set->seriesId,
                    $result->set->source,
                ),
                $result->reading->printings ?? [],
            );
        }
        $printings = [];
        foreach ($sets as $set) {
            array_push($printings, ...($bySet[$set['seriesId']] ?? []));
        }

        return [...$printings, ...$unplaced];
    }
}

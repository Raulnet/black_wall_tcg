<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **The raw corpus `cards.json`, the tracked copy of the official list** (one-piece E1/2.1.1) — what the fetch
 * command (4.1) writes and the normalizer (2.1) reads, closed by `Resources/Schema/CardsRaw.schema.json` (1.3,
 * ADR 0200, ADR 0203). Since 1.3 it may carry `supplements`, the other lists whose Sets and printings follow the
 * French ones ({@see self::supplement()}, 2.1.6):
 *
 * ```json
 * {
 *   "version": "1.3",
 *   "source": "https://fr.onepiece-cardgame.com/cardlist/",
 *   "retrievedOn": "2026-11-15",
 *   "sets": [{"seriesId": "622116", "label": "BOOSTER\n-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]",
 *             "source": "fr"}],
 *   "printings": [{"seriesId": "622116", "language": "fr", "id": "OP16-001_p1", "number": "OP16-001", "rarity": "L",
 *                  "category": "LEADER", "name": "…", "costLabel": "Vie", "cost": "5", "attribute": "Spécial",
 *                  "power": "5000", "counter": "-", "color": "Rouge", "block": "5", "types": "…", "text": "…",
 *                  "trigger": null,
 *                  "extension": "-L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]", "note": null,
 *                  "image": "https://…/OP16-001_p1.webp?261016"}]
 * }
 * ```
 *
 * Every value is a string AS PRINTED ({@see CardListPrinting}); `trigger` may be `null`, and `note` is `null` or
 * `{text, url}`, with `otherUrls` when the note prints more than one link ({@see CardListNote}, ADR 0202).
 * `seriesId` is the series whose page SERVED the printing — the fetch knows it, the HTML does not say it: the same printing served by two series is two entries, one per series. `language` is the
 * language of the list that page belongs to, and `source` that of the list whose selector names the Set (1.2,
 * ADR 0200) — `fr` for every page the French list serves. The keys are in a
 * stable order — the one above — so two fetches of an unchanged list give the same bytes.
 *
 * A reading that does not name its series and its language ({@see CardListReading::forSeries()}) is refused too: it
 * could not say where its printings come from.
 *
 * A reading that REPORTS a block is refused: the raw corpus has no place for a block it could not read, and writing
 * the others would drop that one in silence. The command shows the reports and writes nothing.
 */
final class OnePieceCardsRaw
{
    public const VERSION = '1.5';

    /**
     * @param list<CardListSet> $sets
     *
     * @return array{version: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *               printings: list<array<string, string|array{text: string, url: string,
     *               otherUrls?: list<string>}|null>>}
     */
    public static function toArray(
        string $source,
        string $retrievedOn,
        array $sets,
        CardListReading ...$readings,
    ): array {
        $printings = [];
        foreach ($readings as $reading) {
            if ($reading->reports !== []) {
                throw new \InvalidArgumentException(\sprintf(
                    'Lecture refusée : %d bloc(s) rapporté(s) (%s).',
                    count($reading->reports),
                    implode(', ', array_map(static fn (CardListBlockReport $report): string => \sprintf(
                        '%s#%d : %s',
                        $report->id,
                        $report->position,
                        implode(' ; ', $report->reasons),
                    ), $reading->reports)),
                ));
            }
            $seriesId = $reading->seriesId
                ?? throw new \InvalidArgumentException('Lecture refusée : elle ne nomme pas la série de sa page.');
            $language = $reading->language
                ?? throw new \InvalidArgumentException('Lecture refusée : elle ne nomme pas la langue de sa liste.');
            foreach ($reading->printings as $printing) {
                $printings[] = $printing->toArray($seriesId, $language);
            }
        }

        return [
            'version' => self::VERSION,
            'source' => $source,
            'retrievedOn' => $retrievedOn,
            'sets' => array_map(static fn (CardListSet $set): array => $set->toArray(), $sets),
            'printings' => $printings,
        ];
    }

    /**
     * **A raw document completed by the harvest of another list** (1.3, 2.1.6, ADR 0203): its Sets and printings are
     * appended, and `supplements` says where they were read and when (`retrievedOn` `null` when the cache they were
     * replayed from does not say). Which of them the corpus takes is the normalizer's
     * ({@see OnePieceEnglishSupplement}).
     *
     * @param array<string, mixed> $raw a document of {@see self::toArray()}
     * @param list<CardListSet>    $sets the Sets read of that list
     *
     * @return array<string, mixed>
     */
    public static function supplement(
        array $raw,
        string $language,
        string $source,
        ?string $retrievedOn,
        array $sets,
        CardListReading ...$readings,
    ): array {
        $added = self::toArray($source, $retrievedOn ?? '0000-00-00', $sets, ...$readings);
        /** @var list<array<string, mixed>> $supplements */
        $supplements = \is_array($raw['supplements'] ?? null) ? $raw['supplements'] : [];
        $supplements[] = ['language' => $language, 'source' => $source, 'retrievedOn' => $retrievedOn];

        return self::withPart($raw, $added['sets'], $added['printings'], $supplements);
    }

    /**
     * The supplements of `$from` carried into `$raw` as they are — the Sets whose `source` and the printings whose
     * `language` is not French, and the `supplements` entries: what a French fetch keeps of the tracked English harvest
     * when it reads no English page (the site is slow, ADR 0199). With `$list` (4.1.2), only the part of that list —
     * its Sets, the printings they served, its `supplements` entry, named by its address —: a fetch that reads the
     * English pages and not the Asian English ones carries the tracked Asian part alone.
     *
     * @param array<string, mixed>      $raw
     * @param array<string, mixed>|null $from
     *
     * @return array<string, mixed>
     */
    public static function carrySupplements(array $raw, ?array $from, ?string $list = null): array
    {
        $french = OnePieceEnglishSupplement::FRENCH;
        $sets = array_values(array_filter((array) ($from['sets'] ?? []), static fn (mixed $set): bool => \is_array($set)
            && ($set['source'] ?? $french) !== $french && ($list === null || $set['source'] === $list)));
        $series = array_flip(array_column($sets, 'seriesId'));
        $url = $list === null ? null : OnePieceCardListPage::PAGE_URLS[$list] ?? null;
        $supplements = array_values(array_filter(
            (array) ($from['supplements'] ?? []),
            static fn (mixed $entry): bool => \is_array($entry)
                && ($url === null || ($entry['source'] ?? null) === $url),
        ));
        if ($supplements === []) {
            return $raw;
        }
        $printings = array_values(array_filter(
            (array) ($from['printings'] ?? []),
            static fn (mixed $printing): bool => \is_array($printing)
                && ($printing['language'] ?? $french) !== $french
                && ($list === null || isset($series[(string) ($printing['seriesId'] ?? '')])),
        ));
        /** @var list<array<string, mixed>> $kept */
        $kept = \is_array($raw['supplements'] ?? null) ? $raw['supplements'] : [];

        return self::withPart($raw, $sets, $printings, [...$kept, ...$supplements]);
    }

    /**
     * @param array<string, mixed> $raw
     * @param array<mixed>         $sets
     * @param array<mixed>         $printings
     * @param array<mixed>         $supplements
     *
     * @return array<string, mixed>
     */
    private static function withPart(array $raw, array $sets, array $printings, array $supplements): array
    {
        $raw['sets'] = [...(array) ($raw['sets'] ?? []), ...$sets];
        $raw['printings'] = [...(array) ($raw['printings'] ?? []), ...$printings];
        $raw['supplements'] = array_values($supplements);

        return $raw;
    }

    /**
     * The same document as JSON, pretty-printed, unescaped Unicode and slashes, one final line break.
     *
     * @param list<CardListSet> $sets
     */
    public static function toJson(
        string $source,
        string $retrievedOn,
        array $sets,
        CardListReading ...$readings,
    ): string {
        $flags = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

        return json_encode(self::toArray($source, $retrievedOn, $sets, ...$readings), $flags) . "\n";
    }
}

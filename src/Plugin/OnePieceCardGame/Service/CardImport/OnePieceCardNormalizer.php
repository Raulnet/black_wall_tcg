<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\PrintedKeyword;

/**
 * **The raw list (`CardsRaw.schema.json`) → the normalized corpus (`Cards.schema.json` 1.1)** (one-piece E1/2.1).
 * Pure and deterministic: no network, no database, no clock; the same raw document always gives the same bytes.
 *
 * - **Merged before grouped.** The raw document holds every Set read, and a printing may be listed in another Set
 *   than its card's (`ST15-005_p3` in OP-16): printings are grouped by their printed `number` over the whole
 *   document, never Set by Set.
 * - **One card per number, from its BASE printing** — the id without `_pN` (⚖️ E1-9). Its Set is the Set of that
 *   printing, found by {@see PrintedSetIndex}. Each printing keeps its own Set, rarity and image.
 * - **A number with no base printing is an {@see AbsentBase}** and stays out of the corpus (⚖️ E1-10, counted).
 * - **A parallel printing a different characteristic is a {@see DivergentParallel}**, and stays attached.
 * - **A value it cannot classify stops THAT card** ({@see CardRefusal}: number, field, value); the rest is produced.
 * - **Keywords come from {@see OnePieceKeywordExtractor}**, on the text and the trigger: this class knows none; the
 *   bracketed spans it does not declare go to the report, never to the corpus.
 *
 * Order: cards by number, printings base first then in natural order of their id, Sets by series id, keys in the
 * order of the schema. What the schema alone checks — a number's pattern, what a category may carry — is not
 * re-checked here: the output is validated by the tests against the schema and the corpus invariants.
 */
final readonly class OnePieceCardNormalizer
{
    public const VERSION = '1.1';
    public const SOURCE_NAME = 'Liste officielle des cartes One Piece Card Game, site français';

    /** The raw fields a card takes from its base printing, compared on each parallel. */
    private const CHARACTERISTICS = [
        'category', 'name', 'costLabel', 'cost', 'attribute', 'power', 'counter', 'color', 'block', 'types', 'text',
        'trigger',
    ];

    public function __construct(private OnePieceKeywordExtractor $keywords)
    {
    }

    /**
     * @param array{version?: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *              printings: list<array<string, mixed>>} $raw
     */
    public function normalize(array $raw): OnePieceNormalization
    {
        $sets = PrintedSetIndex::fromRaw($raw['sets']);
        $cards = [];
        $refusals = [];
        $absent = [];
        $divergent = [];
        $undeclared = [];
        foreach (self::groups(array_map(self::printed(...), $raw['printings'])) as $number => $printings) {
            try {
                $card = $this->card((string) $number, $printings, $sets);
            } catch (UnclassifiedValue $value) {
                $refusals[] = new CardRefusal((string) $number, $value->field, $value->value, $value->reason);
                continue;
            }
            if ($card instanceof AbsentBase) {
                $absent[] = $card;
                continue;
            }
            [$cards[], $parallels, $spans] = $card;
            array_push($divergent, ...$parallels);
            foreach ($spans as $span) {
                $undeclared[$span][] = (string) $number;
            }
        }
        ksort($undeclared, \SORT_STRING);
        $report = new OnePieceNormalizationReport(
            count($cards),
            array_sum(array_map(static fn (array $card): int => count($card['printings']), $cards)),
            $refusals,
            $absent,
            $divergent,
            $undeclared,
        );

        return new OnePieceNormalization($this->document($raw, $sets, $cards), $report);
    }

    /**
     * @param list<array<string, string|null>> $printings
     *
     * @return AbsentBase|array{0: array<string, mixed>, 1: list<DivergentParallel>, 2: list<string>}
     */
    private function card(string $number, array $printings, PrintedSetIndex $sets): AbsentBase|array
    {
        $base = null;
        $ids = array_map(static fn (array $p): string => (string) $p['id'], $printings);
        $twice = array_values(array_diff_assoc($ids, array_unique($ids)));
        if ($twice !== []) {
            throw new UnclassifiedValue('id', $twice[0], 'deux impressions différentes sous cet identifiant');
        }
        foreach ($printings as $printing) {
            if ($printing['id'] === $number) {
                $base = $printing;
            } elseif (preg_match('/^' . preg_quote($number, '/') . '_p[0-9]+$/', (string) $printing['id']) !== 1) {
                throw new UnclassifiedValue('id', $printing['id'], "ni le numéro {$number} ni une parallèle de lui");
            }
        }
        if ($base === null) {
            return new AbsentBase($number, $ids);
        }
        $characteristics = PrintedCharacteristics::of($base);
        $extraction = $this->keywords->extract(
            (string) $characteristics['text'],
            (string) $characteristics['triggerText'],
        );
        $card = ['number' => $number, 'set' => $sets->seriesIdOf((string) $base['extension'])] + $characteristics
            + ['keywords' => array_map(self::keyword(...), $extraction->keywords), 'printings' => []];
        foreach ($printings as $printing) {
            $card['printings'][] = [
                'id' => $printing['id'],
                'base' => $printing['id'] === $number,
                'set' => $sets->seriesIdOf((string) $printing['extension']),
                'rarity' => $printing['rarity'],
                'image' => $printing['image'],
            ];
        }

        return [$card, self::divergences($base, $printings), $extraction->undeclared];
    }

    /**
     * @param array<string, string|null>       $base
     * @param list<array<string, string|null>> $printings
     *
     * @return list<DivergentParallel>
     */
    private static function divergences(array $base, array $printings): array
    {
        $divergent = [];
        foreach ($printings as $printing) {
            $fields = array_values(array_filter(
                self::CHARACTERISTICS,
                static fn (string $field): bool => $printing[$field] !== $base[$field],
            ));
            if ($fields !== []) {
                $divergent[] = new DivergentParallel((string) $printing['id'], $fields);
            }
        }

        return $divergent;
    }

    /**
     * The printings grouped by number — numbers sorted, each group's printings base first then in natural order of
     * their id; the same printing listed twice (in two Sets read) is kept once, and two DIFFERENT printings under
     * one id make the card a refusal.
     *
     * @param list<array<string, string|null>> $printings
     *
     * @return array<string, list<array<string, string|null>>>
     */
    private static function groups(array $printings): array
    {
        $groups = [];
        foreach ($printings as $printing) {
            $groups[(string) $printing['number']][] = $printing;
        }
        ksort($groups, \SORT_STRING);
        foreach ($groups as $number => $group) {
            $unique = [];
            foreach ($group as $printing) {
                $unique[serialize($printing)] = $printing;
            }
            ksort($unique, \SORT_STRING);
            $group = array_values($unique);
            usort($group, static fn (array $a, array $b): int => strnatcmp((string) $a['id'], (string) $b['id']));
            $groups[$number] = $group;
        }

        return $groups;
    }

    /**
     * A raw printing (`CardsRaw.schema.json` 1.1) as this normalizer reads it: every field a printed string or
     * `null`. The two fields of the 1.1 — `seriesId` and `note` (2.1.2, ADR 0187) — are not read here yet: the
     * series that served a printing replaces the `extension` match in the 2.1.3.
     *
     * @param array<string, mixed> $printing
     *
     * @return array<string, string|null>
     */
    private static function printed(array $printing): array
    {
        unset($printing['seriesId'], $printing['note']);

        return array_map(static fn (mixed $value): ?string => $value === null ? null : (string) $value, $printing);
    }

    /**
     * @param array{source: string, retrievedOn: string} $raw
     * @param list<array<string, mixed>>                 $cards
     *
     * @return array<string, mixed>
     */
    private function document(array $raw, PrintedSetIndex $sets, array $cards): array
    {
        $cited = [];
        foreach ($cards as $card) {
            foreach ($card['printings'] as $printing) {
                $cited[$printing['set']] = true;
            }
        }
        ksort($cited, \SORT_STRING);

        return [
            'version' => self::VERSION,
            'source' => ['name' => self::SOURCE_NAME, 'url' => $raw['source'], 'retrievedOn' => $raw['retrievedOn']],
            'sets' => array_map($sets->describe(...), array_map('strval', array_keys($cited))),
            'cards' => $cards,
        ];
    }

    /**
     * @return array{id: string, value?: int}
     */
    private static function keyword(PrintedKeyword $keyword): array
    {
        return $keyword->value === null ? ['id' => $keyword->id] : ['id' => $keyword->id, 'value' => $keyword->value];
    }
}

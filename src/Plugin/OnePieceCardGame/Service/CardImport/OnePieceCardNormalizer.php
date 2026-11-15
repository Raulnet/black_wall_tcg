<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\PrintedKeyword;

/**
 * **The raw list (`CardsRaw.schema.json` 1.2) → the normalized corpus (`Cards.schema.json` 1.4)** (one-piece E1/2.1,
 * 2.1.3, 3.1.1, 1.2.1). Pure and deterministic: no network, no database, no clock;
 * the same raw document always gives the same bytes.
 *
 * - **Merged before grouped.** The raw document holds every Set read, and a printing may be served by another Set
 *   than its card's (`ST15-005_p3` in OP-16): printings are grouped by their printed `number` over the whole
 *   document, never Set by Set.
 * - **The Set of a printing is the series that served it** (`seriesId`, ⚖️ E1-15) — the same printing served twice
 *   is one printing in ONE series, {@see PrintedSetIndex::seriesOf()}; its printed `extension` is kept on it as a
 *   product label and matches nothing.
 * - **One card per number, from its BASE printing** — the id without suffix (⚖️ E1-9). Its Set is the Set of that
 *   printing, its `language` the language of the list that printing was read from (1.2.1, ADR 0200) — the language
 *   its characteristics and keywords are read in (2.1.5): an English block is read in English words. Each printing
 *   keeps its own Set, extension, rarity and image.
 * - **The other printings are `_pN` (parallel) and `_rN` (reprint)**, both attached to their number (2.1.3). One
 *   that prints a characteristic different from its base is attached all the same and reported as a
 *   {@see DivergentPrinting}, with both values: the card is its BASE printing, whatever a reprint corrects
 *   (⚖️ E1-17, 2.1.4) — the divergence is published data, never a correction nor a refusal.
 * - **A number with no base printing is an {@see AbsentBase}** and stays out of the corpus (⚖️ E1-10, counted) — a
 *   reprint is never promoted to a base.
 * - **A value it cannot classify stops THAT card** ({@see CardRefusal}: number, field, value); the rest is produced.
 * - **Keywords come from {@see OnePieceKeywordExtractor}**, on the text and the trigger: this class knows none; the
 *   bracketed spans it does not declare go to the report, never to the corpus.
 *
 * Order: cards by number, printings base first then in natural order of their id, Sets by family then number
 * ({@see OnePieceSetOrder}, 3.1.1), keys in the order of the schema. What the schema alone checks — a number's pattern, what a category may carry — is not
 * re-checked here: the output is validated by the tests against the schema and the corpus invariants.
 */
final readonly class OnePieceCardNormalizer
{
    public const VERSION = '1.4';
    public const SOURCE_NAME = 'Liste officielle des cartes One Piece Card Game, site français';

    /** The raw fields a card takes from its base printing, compared on each other printing. */
    private const CHARACTERISTICS = [
        'category', 'name', 'costLabel', 'cost', 'attribute', 'power', 'counter', 'color', 'block', 'types', 'text',
        'trigger',
    ];
    private const SUFFIX = '_[pr][0-9]+';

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
        foreach (self::groups(array_map(self::printed(...), $raw['printings']), $sets) as $number => $printings) {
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
     * @return AbsentBase|array{0: array<string, mixed>, 1: list<DivergentPrinting>, 2: list<string>}
     */
    private function card(string $number, array $printings, PrintedSetIndex $sets): AbsentBase|array
    {
        $base = self::base($number, $printings, $sets);
        if ($base === null) {
            return new AbsentBase($number, array_map(static fn (array $p): string => (string) $p['id'], $printings));
        }
        $divergent = self::divergences($number, $base, $printings);
        $language = self::language($base);
        $characteristics = PrintedCharacteristics::of($base, $language);
        $extraction = $this->keywords->extract(
            (string) $characteristics['text'],
            (string) $characteristics['triggerText'],
            $language->value,
        );
        $card = ['number' => $number, 'set' => $base['seriesId'], 'language' => $language->value]
            + $characteristics
            + ['keywords' => array_map(self::keyword(...), $extraction->keywords), 'printings' => []];
        foreach ($printings as $printing) {
            $card['printings'][] = [
                'id' => $printing['id'],
                'base' => $printing['id'] === $number,
                'set' => $printing['seriesId'],
                'extension' => $printing['extension'],
                'rarity' => $printing['rarity'],
                'image' => $printing['image'],
            ];
        }

        return [$card, $divergent, $extraction->undeclared];
    }

    /**
     * The base printing of the number, `null` when it has none — after checking that every printing is the number
     * or a `_pN` / `_rN` of it, listed once, in a Set of the selector.
     *
     * @param list<array<string, string|null>> $printings
     *
     * @return array<string, string|null>|null
     */
    private static function base(string $number, array $printings, PrintedSetIndex $sets): ?array
    {
        $ids = array_map(static fn (array $p): string => (string) $p['id'], $printings);
        $twice = array_values(array_diff_assoc($ids, array_unique($ids)));
        if ($twice !== []) {
            throw new UnclassifiedValue('id', $twice[0], 'deux impressions différentes sous cet identifiant');
        }
        $base = null;
        foreach ($printings as $printing) {
            if (!$sets->has((string) $printing['seriesId'])) {
                throw new UnclassifiedValue('seriesId', $printing['seriesId'], 'aucun Set du sélecteur ne la porte');
            }
            if ($printing['id'] === $number) {
                $base = $printing;
            } elseif (preg_match(self::otherPrintings($number), (string) $printing['id']) !== 1) {
                throw new UnclassifiedValue('id', $printing['id'], "ni le numéro {$number} ni une impression de lui");
            }
        }

        return $base;
    }

    /** The pattern of the ids of a number's other printings: `OP16-001_p1`, `OP09-004_r2`. */
    private static function otherPrintings(string $number): string
    {
        return '/^' . preg_quote($number, '/') . self::SUFFIX . '$/';
    }

    /**
     * @param array<string, string|null>       $base
     * @param list<array<string, string|null>> $printings
     *
     * @return list<DivergentPrinting>
     */
    private static function divergences(string $number, array $base, array $printings): array
    {
        $divergent = [];
        foreach ($printings as $printing) {
            $differences = [];
            foreach (self::CHARACTERISTICS as $field) {
                if ($printing[$field] !== $base[$field]) {
                    $differences[$field] = ['base' => $base[$field], 'printing' => $printing[$field]];
                }
            }
            if ($differences !== []) {
                $id = (string) $printing['id'];
                $nature = DivergentPrinting::natureOf($number, $id);
                $divergent[] = new DivergentPrinting($number, $id, $nature, $differences);
            }
        }

        return $divergent;
    }

    /**
     * The printings grouped by number — numbers sorted, each group's printings base first then in natural order of
     * their id. The same printing served several times (by one series or by several) is kept ONCE, in the series
     * {@see PrintedSetIndex::seriesOf()} retains; two DIFFERENT printings under one id make the card a refusal.
     *
     * @param list<array<string, string|null>> $printings
     *
     * @return array<string, list<array<string, string|null>>>
     */
    private static function groups(array $printings, PrintedSetIndex $sets): array
    {
        $served = [];
        foreach ($printings as $printing) {
            $series = $printing['seriesId'];
            unset($printing['seriesId']);
            $served[(string) $printing['number']][serialize($printing)][] = (string) $series;
        }
        ksort($served, \SORT_STRING);
        $groups = [];
        foreach ($served as $number => $copies) {
            ksort($copies, \SORT_STRING);
            $group = [];
            foreach ($copies as $printing => $series) {
                /** @var array<string, string|null> $read */
                $read = unserialize($printing);
                $listed = array_values(array_filter($series, $sets->has(...)));
                $group[] = ['seriesId' => $listed === [] ? $series[0] : $sets->seriesOf((string) $number, $listed)]
                    + $read;
            }
            usort($group, static fn (array $a, array $b): int => strnatcmp((string) $a['id'], (string) $b['id']));
            $groups[(string) $number] = $group;
        }

        return $groups;
    }

    /**
     * A raw printing (`CardsRaw.schema.json` 1.2) as this normalizer reads it: every field a printed string or
     * `null`. Its `note` (2.1.2) is not read: it does not enter the normalized corpus.
     *
     * @param array<string, mixed> $printing
     *
     * @return array<string, string|null>
     */
    private static function printed(array $printing): array
    {
        unset($printing['note']);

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

        return [
            'version' => self::VERSION,
            'source' => ['name' => self::SOURCE_NAME, 'url' => $raw['source'], 'retrievedOn' => $raw['retrievedOn']],
            'sets' => $sets->ordered(array_map('strval', array_keys($cited))),
            'cards' => $cards,
        ];
    }

    /**
     * The language of the list a printing was read from, closed by {@see OnePieceCardLanguage} (1.2.1): the raw
     * corpus keeps it as the fetch posed it.
     *
     * @param array<string, string|null> $printing
     */
    private static function language(array $printing): OnePieceCardLanguage
    {
        return OnePieceCardLanguage::tryFrom((string) $printing['language'])
            ?? throw new UnclassifiedValue('language', $printing['language'], 'ni fr ni en (OnePieceCardLanguage)');
    }

    /**
     * @return array{id: string, value?: int}
     */
    private static function keyword(PrintedKeyword $keyword): array
    {
        return $keyword->value === null ? ['id' => $keyword->id] : ['id' => $keyword->id, 'value' => $keyword->value];
    }
}

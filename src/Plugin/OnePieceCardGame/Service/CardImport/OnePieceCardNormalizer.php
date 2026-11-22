<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Plugin\OnePieceCardGame\Service\Keyword\PrintedKeyword;

/**
 * **The raw list (`CardsRaw.schema.json` 1.5) → the normalized corpus (`Cards.schema.json` 1.7)** (one-piece E1/2.1,
 * 2.1.3, 3.1.1, 1.2.1, 2.1.6, E4/1.1, E1/4.1.2, E1/4.1.3). Pure and deterministic: no network, no database, no clock;
 * the same raw document always gives the same bytes.
 *
 * - **Two lists, and the French wins** (2.1.6, ADR 0199, ADR 0203): the English printings the raw document carries
 *   are first folded by {@see OnePieceEnglishSupplement} — only the Sets and the numbers the French list does not
 *   serve enter —, then a card reads its name, text and characteristics from its French printings when it has any
 *   ({@see PrintingLanguages}). A French card whose base only the English list prints takes that base as its base
 *   printing and keeps its French text; the neutral characteristics the two lists read differently are reported.
 * - **Then the Asian English list, for what neither serves** (4.1.2, ADR 0314, {@see OnePieceAsiaSupplement}): a
 *   number no French nor English printing carries enters from its Asian printings — an `en` card, read and compiled
 *   in English, in its Asian Set (`source: asia-en`), with the image of the Japanese printing. The order of
 *   preference is French, English, Asian English. The `【…】` such a printing prints around a keyword are read `[…]`
 *   ({@see AsiaEnglishBrackets}, 4.1.3), counted in the report; the raw corpus keeps them as printed.
 * - **A card whose only French printings do not read enters by its English base** (4.1.3, ADR 0315, amending
 *   ADR 0203): when its French printings are only parallels or reprints, the first of them stops on a value, and the
 *   English list serves its base, the card is that base — `en`, without its French printings, neither corrected nor
 *   guessed — and the French refusal is published in the report (`readInEnglish`), not dropped.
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
 * - **Every card carries its English face** (E4/1.1, ADR 0208): `english`, read by {@see OnePieceEnglishFaces} from
 *   EVERY English printing of the raw document — the whole English list, before the fold —, the card's own fields
 *   for an `en` card, `null` when the English list does not serve the number; the display still reads the card's
 *   own fields (« le français gagne », ADR 0203).
 * - **Keywords come from {@see OnePieceKeywordExtractor}**, on the text and the trigger: this class knows none; the
 *   bracketed spans it does not declare go to the report, never to the corpus.
 *
 * Order: cards by number, printings base first then in natural order of their id, Sets by family then number
 * ({@see OnePieceSetOrder}, 3.1.1), keys in the order of the schema. What the schema alone checks — a number's pattern, what a category may carry — is not
 * re-checked here: the output is validated by the tests against the schema and the corpus invariants.
 */
final readonly class OnePieceCardNormalizer
{
    public const VERSION = '1.7';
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
     *              printings: list<array<string, mixed>>, supplements?: list<array<string, string|null>>} $raw
     */
    public function normalize(array $raw): OnePieceNormalization
    {
        $faces = OnePieceEnglishFaces::of(array_map(self::printed(...), $raw['printings']));
        $folded = OnePieceAsiaSupplement::fold($raw);
        [$folded['printings'], $asiaBrackets] = (new AsiaEnglishBrackets($this->keywords))
            ->read($folded['sets'], $folded['printings']);
        $sets = PrintedSetIndex::fromRaw($folded['sets']);
        $cards = [];
        $refusals = [];
        $absent = [];
        $divergent = [];
        $undeclared = [];
        $gained = [];
        $crossLanguage = [];
        $faceless = [];
        $readInEnglish = [];
        [$groups, $servedTwice] = self::groups(array_map(self::printed(...), $folded['printings']), $sets);
        foreach ($groups as $number => $printings) {
            try {
                $card = $this->card((string) $number, $printings, $sets, $faces);
            } catch (UnclassifiedValue $value) {
                $refusals[] = new CardRefusal((string) $number, $value->field, $value->value, $value->reason);
                continue;
            }
            if ($card instanceof AbsentBase) {
                $absent[] = $card;
                continue;
            }
            [$cards[], $parallels, $spans, $gainsBase, $across, $refusedFrench] = $card;
            if ($refusedFrench !== null) {
                $readInEnglish[] = $refusedFrench;
            }
            if (end($cards)['english'] === null) {
                $faceless[] = (string) $number;
            }
            array_push($divergent, ...$parallels);
            if ($gainsBase) {
                $gained[] = (string) $number;
            }
            if ($across !== []) {
                $crossLanguage[(string) $number] = $across;
            }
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
            $gained,
            $crossLanguage,
            $servedTwice,
            $folded['left'],
            new OnePieceEnglishFaceReport($faceless, $faces->divergent, $faces->refusals),
            $readInEnglish,
            $asiaBrackets,
        );

        return new OnePieceNormalization($this->document($raw, $sets, $cards), $report);
    }

    /**
     * @param list<array<string, string|null>> $printings
     *
     * @return AbsentBase|array{0: array<string, mixed>, 1: list<DivergentPrinting>, 2: list<string>, 3: bool,
     *                    4: array<string, array{fr: mixed, en: mixed}>, 5: CardRefusal|null}
     */
    private function card(
        string $number,
        array $printings,
        PrintedSetIndex $sets,
        OnePieceEnglishFaces $faces,
    ): AbsentBase|array {
        $base = self::base($number, $printings, $sets);
        if ($base === null) {
            return new AbsentBase($number, array_map(static fn (array $p): string => (string) $p['id'], $printings));
        }
        [$languages, $printings, $language, $characteristics, $refusedFrench] = self::read($number, $printings, $base);
        $divergent = [];
        foreach ($languages->comparisons() as [$compared, $group]) {
            array_push($divergent, ...self::divergences($number, $compared, $group));
        }
        $extraction = $this->keywords->extract(
            (string) $characteristics['text'],
            (string) $characteristics['triggerText'],
            $language->value,
        );
        $card = ['number' => $number, 'set' => $base['seriesId'], 'language' => $language->value]
            + $characteristics
            + ['english' => self::english($number, $language, $characteristics, $faces)]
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

        return [
            $card,
            $divergent,
            $extraction->undeclared,
            $languages->gainsBase(),
            $languages->crossLanguage($characteristics),
            $refusedFrench,
        ];
    }

    /**
     * **The card read from its reference printing — and, when its only French printings do not read, from its
     * English base** (E1/4.1.3, ADR 0315). A card whose French printings are only parallels or reprints, whose
     * French reference stops on a value this class cannot read, and whose base the English list serves, enters by
     * that base: an `en` card, read from it, carrying only the printings of the other lists. Its French printings
     * stay out, neither corrected nor guessed, and the refusal of its French reference is returned for the report.
     * Any other refusal stops the card, as before.
     *
     * @param list<array<string, string|null>> $printings
     * @param array<string, string|null>       $base
     *
     * @return array{0: PrintingLanguages, 1: list<array<string, string|null>>, 2: OnePieceCardLanguage,
     *               3: array<string, mixed>, 4: CardRefusal|null}
     */
    private static function read(string $number, array $printings, array $base): array
    {
        $languages = PrintingLanguages::of($printings, $base);
        $reference = $languages->reference();
        try {
            $language = self::language($reference);

            return [$languages, $printings, $language, PrintedCharacteristics::of($reference, $language), null];
        } catch (UnclassifiedValue $value) {
            if (!$languages->gainsBase()) {
                throw $value;
            }
            $refused = new CardRefusal($number, $value->field, $value->value, $value->reason);
        }
        $french = OnePieceEnglishSupplement::FRENCH;
        $others = array_values(array_filter(
            $printings,
            static fn (array $p): bool => ($p['language'] ?? $french) !== $french,
        ));
        $language = self::language($base);
        $characteristics = PrintedCharacteristics::of($base, $language);

        return [PrintingLanguages::of($others, $base), $others, $language, $characteristics, $refused];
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
     * {@see PrintedSetIndex::seriesOf()} retains, with the product label (`extension`) THAT series printed: the label
     * is not part of what a printing is (2.1.6 — `OP07-091_p1`, one image under two product labels, ADR 0203). Those
     * served under several labels are also returned, every series and label, for the report. Two DIFFERENT printings
     * under one id make the card a refusal.
     *
     * @param list<array<string, string|null>> $printings
     *
     * @return array{0: array<string, list<array<string, string|null>>>,
     *               1: array<string, list<array{seriesId: string, extension: string}>>}
     */
    private static function groups(array $printings, PrintedSetIndex $sets): array
    {
        $served = [];
        foreach ($printings as $printing) {
            $copy = ['seriesId' => (string) $printing['seriesId'], 'extension' => (string) $printing['extension']];
            unset($printing['seriesId'], $printing['extension']);
            $served[(string) $printing['number']][serialize($printing)][] = $copy;
        }
        ksort($served, \SORT_STRING);
        $groups = [];
        $twice = [];
        foreach ($served as $number => $copies) {
            ksort($copies, \SORT_STRING);
            $group = [];
            foreach ($copies as $printing => $copied) {
                /** @var array<string, string|null> $read */
                $read = unserialize($printing);
                $kept = self::kept((string) $number, $copied, $sets);
                $group[] = ['seriesId' => $kept['seriesId']] + $read + ['extension' => $kept['extension']];
                if (\count(array_unique(array_column($copied, 'extension'))) > 1) {
                    $twice[(string) $read['id']] = $copied;
                }
            }
            usort($group, static fn (array $a, array $b): int => strnatcmp((string) $a['id'], (string) $b['id']));
            $groups[(string) $number] = $group;
        }

        return [$groups, $twice];
    }

    /**
     * The copy of a printing that is kept: the one of the series {@see PrintedSetIndex::seriesOf()} retains among
     * the listed ones, else the first.
     *
     * @param non-empty-list<array{seriesId: string, extension: string}> $copies
     *
     * @return array{seriesId: string, extension: string}
     */
    private static function kept(string $number, array $copies, PrintedSetIndex $sets): array
    {
        $listed = array_values(array_filter(array_column($copies, 'seriesId'), $sets->has(...)));
        if ($listed === []) {
            return $copies[0];
        }
        $series = $sets->seriesOf($number, $listed);
        foreach ($copies as $copy) {
            if ($copy['seriesId'] === $series) {
                return $copy;
            }
        }

        return $copies[0];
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
     * @param array{source: string, retrievedOn: string, supplements?: list<array<string, string|null>>} $raw
     * @param list<array<string, mixed>>                                                               $cards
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

        $source = ['name' => self::SOURCE_NAME, 'url' => $raw['source'], 'retrievedOn' => $raw['retrievedOn']];
        if (($raw['supplements'] ?? []) !== []) {
            $source['supplements'] = $raw['supplements'];
        }

        return [
            'version' => self::VERSION,
            'source' => $source,
            'sets' => $sets->ordered(array_map('strval', array_keys($cited))),
            'cards' => $cards,
        ];
    }

    /**
     * **The English face of the card** (E4/1.1, ADR 0208), one form for every card: an `en` card IS its English face
     * — its own name, types, text and trigger, never read a second time —, a `fr` card has the face
     * {@see OnePieceEnglishFaces} read from the whole English list, `null` when that list does not serve its number.
     *
     * @param array<string, mixed> $characteristics
     *
     * @return array{name: string, types: list<string>, text: string|null, triggerText: string|null}|null
     */
    private static function english(
        string $number,
        OnePieceCardLanguage $language,
        array $characteristics,
        OnePieceEnglishFaces $faces,
    ): ?array {
        if ($language === OnePieceCardLanguage::English) {
            /** @var array{name: string, types: list<string>, text: string|null, triggerText: string|null} $own */
            $own = [
                'name' => $characteristics['name'],
                'types' => $characteristics['types'],
                'text' => $characteristics['text'],
                'triggerText' => $characteristics['triggerText'],
            ];

            return $own;
        }

        return $faces->face($number);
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

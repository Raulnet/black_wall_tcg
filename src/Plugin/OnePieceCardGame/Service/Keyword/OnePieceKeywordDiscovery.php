<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The entry guard of the keyword vocabulary (one-piece E1/4.3): every card of the tracked corpus read by
 * {@see OnePieceKeywordExtractor} (its text and its `[Déclenchement]` text), and every bracketed form no dictionary
 * entry declares, classified by {@see BracketClass} — a card name of the corpus, a tracked exclusion, or unknown. A
 * card is read in its own language (2.1.6), and a card name is one the corpus or any printing of the raw corpus
 * prints: an English text names a French card by its English name.
 *
 * Reads tracked files only: no database, no network. Pure on {@see self::discoverIn()}: the same corpus always gives
 * the same report. A form is keyed by its normalised spelling (the extractor's rules), shown as first printed.
 */
final readonly class OnePieceKeywordDiscovery
{
    private const EXAMPLES = 3;
    private const RAW = 'cards.json';

    public function __construct(
        private OnePieceKeywordExtractor $extractor,
        private BracketExclusions $exclusions,
        private OnePieceKeywordDictionary $dictionary,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Cards/cards.normalized.json')]
        private string $corpusPath,
    ) {
    }

    public function discover(): KeywordDiscoveryReport
    {
        return $this->discoverIn($this->corpus(), $this->printedNames());
    }

    /**
     * The names every printing of the tracked raw corpus prints (`cards.json`, next to the normalized one), whatever
     * its language; none when there is no raw file.
     *
     * @return list<string>
     */
    public function printedNames(): array
    {
        $raw = @file_get_contents(\dirname($this->corpusPath) . '/' . self::RAW);
        $document = $raw === false ? null : json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        $printings = \is_array($document) && \is_array($document['printings'] ?? null) ? $document['printings'] : [];

        return array_values(array_unique(array_map('strval', array_column($printings, 'name'))));
    }

    /**
     * The tracked corpus, decoded — what {@see OnePieceVerbFormCensus::measure()} reads too.
     *
     * @return array<mixed>
     */
    public function corpus(): array
    {
        $raw = @file_get_contents($this->corpusPath);
        if ($raw === false) {
            throw new \RuntimeException("Could not read the corpus at {$this->corpusPath}");
        }
        $corpus = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($corpus)) {
            throw new \RuntimeException("No corpus in {$this->corpusPath}");
        }

        return $corpus;
    }

    /**
     * @param array<mixed> $corpus a normalized corpus: `cards` (`number`, `set`, `name`, `text`, `triggerText`),
     *                             and optionally `sets` (`seriesId`, `code`) and `source.retrievedOn`
     * @param list<string> $printedNames the names the raw printings print, in either language (2.1.6): a French
     *                                   card keeps its French name, and an English text cites it by its English one
     */
    public function discoverIn(array $corpus, array $printedNames = []): KeywordDiscoveryReport
    {
        $cards = \is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [];
        $names = [];
        foreach ([...array_column($cards, 'name'), ...$printedNames] as $name) {
            $names[OnePieceKeywordExtractor::normalize((string) $name)] = true;
        }
        $keywords = array_fill_keys($this->dictionary->ids(), 0);
        $sets = self::emptySets($corpus, $cards);
        $printed = [];
        $seen = [];
        foreach ($cards as $card) {
            $extraction = $this->extractor->extract(
                (string) ($card['text'] ?? ''),
                (string) ($card['triggerText'] ?? ''),
                (string) ($card['language'] ?? OnePieceKeywordExtractor::DEFAULT_LANGUAGE),
            );
            foreach ($extraction->undeclared as $form) {
                $key = OnePieceKeywordExtractor::normalize($form);
                $printed[$key] ??= $form;
                $seen[$key][] = (string) $card['number'];
            }
            $ids = array_values(array_unique(array_map(
                static fn (PrintedKeyword $k): string => $k->id,
                $extraction->keywords,
            )));
            self::count($keywords, $sets, (string) $card['set'], $ids);
        }
        foreach ($sets as $id => $set) {
            $sets[$id]['keywords'] = \count($set['keywords']);
        }

        /** @var array<string, array{code: string, cards: int, withKeyword: int, keywords: int}> $sets */
        return new KeywordDiscoveryReport(
            \count($cards),
            isset($corpus['source']['retrievedOn']) ? (string) $corpus['source']['retrievedOn'] : null,
            $this->classify($printed, $seen, $names),
            $keywords,
            $sets,
        );
    }

    /**
     * @param array<string, string>       $printed normalised form => as first printed
     * @param array<string, list<string>> $seen    normalised form => card numbers
     * @param array<string, true>         $names   normalised card names
     *
     * @return list<UndeclaredBracket>
     */
    private function classify(array $printed, array $seen, array $names): array
    {
        $brackets = [];
        foreach ($printed as $key => $form) {
            $examples = \array_slice($seen[$key], 0, self::EXAMPLES);
            $cards = \count($seen[$key]);
            $exclusion = $this->exclusions->of($form);
            $brackets[] = match (true) {
                isset($names[mb_substr($key, 1, -1)]) => new UndeclaredBracket(
                    $form,
                    BracketClass::CardName,
                    $cards,
                    $examples,
                ),
                $exclusion !== null => new UndeclaredBracket(
                    $form,
                    BracketClass::Excluded,
                    $cards,
                    $examples,
                    $exclusion['reason'],
                    $exclusion['rule'],
                ),
                default => new UndeclaredBracket($form, BracketClass::Unknown, $cards, $examples),
            };
        }
        usort(
            $brackets,
            static fn (UndeclaredBracket $a, UndeclaredBracket $b): int
                => [$b->cards, $a->form] <=> [$a->cards, $b->form],
        );

        return $brackets;
    }

    /**
     * @param array<string, int>                                                                          $keywords
     * @param array<string, array{code: string, cards: int, withKeyword: int, keywords: array<string, true>}> $sets
     * @param list<string>                                                                                $ids
     */
    private static function count(array &$keywords, array &$sets, string $set, array $ids): void
    {
        $sets[$set] ??= self::emptySet('');
        ++$sets[$set]['cards'];
        if ($ids !== []) {
            ++$sets[$set]['withKeyword'];
        }
        foreach ($ids as $id) {
            $keywords[$id] = ($keywords[$id] ?? 0) + 1;
            $sets[$set]['keywords'][$id] = true;
        }
    }

    /**
     * The Sets of the corpus, in its order, before any card is counted.
     *
     * @param array<mixed> $corpus
     * @param array<mixed> $cards
     *
     * @return array<string, array{code: string, cards: int, withKeyword: int, keywords: array<string, true>}>
     */
    private static function emptySets(array $corpus, array $cards): array
    {
        $sets = [];
        foreach (\is_array($corpus['sets'] ?? null) ? $corpus['sets'] : [] as $set) {
            $sets[(string) $set['seriesId']] = self::emptySet((string) ($set['code'] ?? ''));
        }
        foreach ($cards as $card) {
            $sets[(string) $card['set']] ??= self::emptySet('');
        }

        return $sets;
    }

    /**
     * @return array{code: string, cards: int, withKeyword: int, keywords: array<string, true>}
     */
    private static function emptySet(string $code): array
    {
        return ['code' => $code, 'cards' => 0, 'withKeyword' => 0, 'keywords' => []];
    }
}

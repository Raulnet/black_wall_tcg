<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;

/**
 * ⚖️ E1-12 — the printed forms of the unbracketed keywords, MEASURED on the corpus (one-piece E1/4.3). Nothing
 * here is a dictionary entry and nothing is written: the table is what Raulnet decides on.
 *
 * **Which keywords.** Every dictionary entry printed without brackets that the extractor recognises in its own
 * printed form — so a parameterised one (`printed` carries the symbol, not a value) is left out. No form is written
 * here: they are all read from the dictionary.
 *
 * **What a form is**, read outside every bracketed span, on the text normalised by the extractor:
 *
 * - an entry whose printed form is one word ending in `er` (a French infinitive) is measured by its stem — the
 *   printed form less `er`, case-insensitive, at the start of a word: every word that begins with it is a form, as
 *   printed (the infinitive, the imperative, the participles… and the noun of the same family);
 * - any other entry is measured as the extractor reads it (exact, case-sensitive, whole word), and its form is the
 *   word printed before it and the keyword (`mis` + it).
 *
 * **Verb or noun — the rule, and what it cannot tell.** A word of the stem is read
 *
 * - `noun` when it is capitalised and NOT at the start of a sentence (start of the text, or after `.`, `!`, `?`,
 *   `:`, `]`, `(`, or a list bullet `•`): the rulebook writes its zones capitalised mid-sentence (3.5);
 * - `ambiguous` when it is capitalised at the start of a sentence AND the same word is printed somewhere as a noun
 *   (case alone cannot tell), or when it is lowercase right after a determiner (a noun written lowercase);
 * - `verb` otherwise — lowercase, or capitalised at the start of a sentence with a spelling the corpus never prints
 *   as a noun.
 */
final readonly class OnePieceVerbFormCensus
{
    private const EXAMPLES = 3;
    private const SENTENCE_LENGTH = 200;
    private const BRACKET = '/\[[^\[\]\n]*\]/u';
    private const SENTENCE_END = '/[.!?:\])\n•]$/u';
    /** A word that makes the next one a noun, written lowercase. French grammar, no keyword form. */
    private const DETERMINERS = ['la', 'sa', 'ma', 'ta', 'votre', 'notre', 'leur', 'une', 'cette', 'propre'];

    public function __construct(
        private OnePieceKeywordExtractor $extractor,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /**
     * @param array<mixed> $corpus a normalized corpus (`cards`: `number`, `text`, `triggerText`)
     *
     * @return list<VerbForm> per keyword in the dictionary's order, most cards first
     */
    public function measure(array $corpus): array
    {
        $cards = \is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [];
        $forms = [];
        foreach ($this->measured() as $id => $printed) {
            $hits = [];
            foreach ($cards as $card) {
                $source = OnePieceKeywordExtractor::normalize(
                    (string) ($card['text'] ?? '') . "\n" . (string) ($card['triggerText'] ?? ''),
                );
                array_push($hits, ...self::occurrences($printed, $source, (string) $card['number']));
            }
            array_push($forms, ...self::group($id, self::read($hits)));
        }

        return $forms;
    }

    /**
     * Id => printed form of each unbracketed, parameterless entry.
     *
     * @return array<string, string>
     */
    private function measured(): array
    {
        $measured = [];
        foreach ($this->dictionary->entries() as $id => $entry) {
            $printed = $entry['printed'];
            if (str_starts_with($printed, '[')) {
                continue;
            }
            foreach ($this->extractor->extract($printed)->keywords as $keyword) {
                if ($keyword->id === $id) {
                    $measured[$id] = $printed;
                }
            }
        }

        return $measured;
    }

    /**
     * @return list<array{number: string, form: string, start: bool, determiner: bool, sentence: string,
     *                    infinitive: bool}>
     */
    private static function occurrences(string $printed, string $source, string $number): array
    {
        $masked = (string) preg_replace_callback(
            self::BRACKET,
            static fn (array $m): string => str_repeat(' ', \strlen($m[0])),
            $source,
        );
        $infinitive = preg_match('/^\p{L}+er$/u', $printed) === 1;
        $pattern = $infinitive
            ? '/(?<![\p{L}\p{N}])' . preg_quote(mb_substr($printed, 0, -2), '/') . '\p{L}*/iu'
            : '/(?:(\S+)\s+)?(?<![\p{L}\p{N}])' . preg_quote($printed, '/') . '(?![\p{L}\p{N}])/u';
        preg_match_all($pattern, $masked, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);

        $hits = [];
        foreach ($matches as $match) {
            $offset = $infinitive ? $match[0][1] : $match[0][1] + (isset($match[1]) ? \strlen($match[1][0]) : 0);
            $before = rtrim(substr($source, 0, $offset));
            $previous = preg_match('/(\p{L}+)$/u', $before, $word) === 1 ? mb_strtolower($word[1]) : '';
            $hits[] = [
                'number' => $number,
                'form' => $infinitive ? $match[0][0] : trim(($match[1][0] ?? '') . ' ' . $printed),
                'start' => $before === '' || preg_match(self::SENTENCE_END, $before) === 1,
                'determiner' => \in_array($previous, self::DETERMINERS, true),
                'sentence' => self::sentence($source, $offset),
                'infinitive' => $infinitive,
            ];
        }

        return $hits;
    }

    /**
     * Each occurrence and its reading, by the rule of the class docblock.
     *
     * @param list<array{number: string, form: string, start: bool, determiner: bool, sentence: string,
     *                   infinitive: bool}> $hits
     *
     * @return list<array{number: string, form: string, reading: string, sentence: string}>
     */
    private static function read(array $hits): array
    {
        $nouns = [];
        foreach ($hits as $hit) {
            if ($hit['infinitive'] && !$hit['start'] && self::capitalised($hit['form'])) {
                $nouns[$hit['form']] = true;
            }
        }
        $read = [];
        foreach ($hits as $hit) {
            $reading = match (true) {
                !$hit['infinitive'] => VerbForm::PRINTED,
                !self::capitalised($hit['form']) => $hit['determiner'] ? VerbForm::AMBIGUOUS : VerbForm::VERB,
                !$hit['start'] => VerbForm::NOUN,
                default => isset($nouns[$hit['form']]) ? VerbForm::AMBIGUOUS : VerbForm::VERB,
            };
            $read[] = ['number' => $hit['number'], 'form' => $hit['form'], 'reading' => $reading,
                'sentence' => $hit['sentence']];
        }

        return $read;
    }

    /**
     * @param list<array{number: string, form: string, reading: string, sentence: string}> $read
     *
     * @return list<VerbForm>
     */
    private static function group(string $id, array $read): array
    {
        $groups = [];
        foreach ($read as $hit) {
            $key = $hit['form'] . "\0" . $hit['reading'];
            $groups[$key] ??= ['form' => $hit['form'], 'reading' => $hit['reading'], 'cards' => []];
            $groups[$key]['cards'][$hit['number']] ??= $hit['sentence'];
        }
        $forms = [];
        foreach ($groups as $group) {
            $examples = [];
            foreach (\array_slice($group['cards'], 0, self::EXAMPLES, true) as $number => $sentence) {
                $examples[] = ['number' => (string) $number, 'sentence' => $sentence];
            }
            $forms[] = new VerbForm($id, $group['form'], $group['reading'], \count($group['cards']), $examples);
        }
        usort($forms, static fn (VerbForm $a, VerbForm $b): int => [$b->cards, $a->form, $a->reading]
            <=> [$a->cards, $b->form, $b->reading]);

        return $forms;
    }

    private static function capitalised(string $word): bool
    {
        $first = mb_substr($word, 0, 1);

        return $first !== mb_strtolower($first);
    }

    /** The sentence of the text that holds the byte offset, on its line, cut to a readable length. */
    private static function sentence(string $source, int $offset): string
    {
        $lineStart = strrpos(substr($source, 0, $offset), "\n");
        $start = $lineStart === false ? 0 : $lineStart + 1;
        $stop = strpos($source, "\n", $offset);
        $line = substr($source, $start, ($stop === false ? \strlen($source) : $stop) - $start);
        $at = $offset - $start;
        $dot = strrpos(substr($line, 0, $at), '. ');
        $from = $dot === false ? 0 : $dot + 2;
        $end = strpos($line, '. ', $at);
        $sentence = trim(substr($line, $from, ($end === false ? \strlen($line) : $end + 1) - $from));

        return mb_strlen($sentence) > self::SENTENCE_LENGTH ? self::window($sentence, $at - $from) : $sentence;
    }

    /** A long sentence cut around the form (byte offset `$byte`), so the example still shows it. */
    private static function window(string $sentence, int $byte): string
    {
        $length = mb_strlen($sentence);
        $at = mb_strlen(substr($sentence, 0, max(0, $byte)));
        $start = max(0, min($at - intdiv(self::SENTENCE_LENGTH, 2), $length - self::SENTENCE_LENGTH));

        return ($start > 0 ? '…' : '') . mb_substr($sentence, $start, self::SENTENCE_LENGTH)
            . ($start + self::SENTENCE_LENGTH < $length ? '…' : '');
    }
}

<?php

declare(strict_types=1);

/*
 * The TILING of a text by the lexicon of one language (one-piece E4/1.4) — a measurement helper of
 * `lexicon-coverage.php`, never the lexer (E4/2.1).
 *
 * Left to right, at each position: every form that can start there is tried (anchored), the longest match wins, then
 * the one with more printed characters (a literal `[Blocker]` beats the variable `{name}`), then the file order. A
 * form with a `{selector}` gap tiles its gap again. When nothing matches, the position moves one character on. A word
 * (a run of non-space) is COVERED when every letter and digit of it lies in a matched span.
 */

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;

final class LexiconTiler
{
    /** @var array<string, list<array{pattern: string, form: string, entries: list<string>, weight: int, order: int}>> first character => candidates */
    private array $index = [];

    public function __construct(LexiconTable $table)
    {
        $order = 0;
        $byForm = [];
        foreach ($table->entries() as $entry) {
            foreach ($table->forms($entry) as $form) {
                $byForm[$form->text][0] ??= LexiconFormPattern::compile($form, $table, $entry);
                $byForm[$form->text][1][] = $entry->key();
            }
        }
        foreach ($byForm as $text => [$pattern, $entries]) {
            $anchored = '/\G' . substr($pattern, 1);
            $weight = mb_strlen((string) preg_replace('/\{[a-z]+\}/', '', $text));
            $candidate = ['pattern' => $anchored, 'form' => $text, 'entries' => $entries, 'weight' => $weight, 'order' => $order++];
            foreach (self::firstCharacters($text, $table) as $character) {
                $this->index[$character][] = $candidate;
            }
        }
    }

    /**
     * @return array{spans: list<array{int, int, string}>, words: list<array{word: string, covered: bool}>}
     */
    public function tile(string $text): array
    {
        $covered = array_fill(0, strlen($text), false);
        $spans = [];
        $this->walk($text, 0, strlen($text), $covered, $spans);
        $words = [];
        preg_match_all('/\S+/u', $text, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$word, $offset]) {
            $isCovered = true;
            $hasContent = false;
            foreach (mb_str_split($word) as $character) {
                $length = strlen($character);
                if (preg_match('/[\p{L}\p{N}]/u', $character) === 1) {
                    $hasContent = true;
                    if (!$covered[$offset]) {
                        $isCovered = false;
                    }
                }
                $offset += $length;
            }
            if ($hasContent) {
                $words[] = ['word' => $word, 'covered' => $isCovered];
            }
        }

        return ['spans' => $spans, 'words' => $words];
    }

    /**
     * @param list<bool>                    $covered
     * @param list<array{int, int, string}> $spans
     */
    private function walk(string $text, int $from, int $to, array &$covered, array &$spans): void
    {
        $position = $from;
        while ($position < $to) {
            $character = mb_substr(substr($text, $position, 4), 0, 1);
            $best = null;
            foreach ($this->index[$character] ?? [] as $candidate) {
                if (preg_match($candidate['pattern'], $text, $match, PREG_OFFSET_CAPTURE, $position) !== 1) {
                    continue;
                }
                $end = $match[0][1] + strlen($match[0][0]);
                if ($end > $to) {
                    continue;
                }
                $key = [$end, $candidate['weight'], -$candidate['order']];
                if ($best === null || $key > $best['key']) {
                    $best = ['key' => $key, 'end' => $end, 'candidate' => $candidate, 'gap' => $match[1] ?? null];
                }
            }
            if ($best === null) {
                $position += max(1, strlen($character));
                continue;
            }
            $gap = $best['gap'];
            for ($i = $position; $i < $best['end']; ++$i) {
                if ($gap === null || $i < $gap[1] || $i >= $gap[1] + strlen($gap[0])) {
                    $covered[$i] = true;
                }
            }
            $spans[] = [$position, $best['end'], $best['candidate']['form']];
            if ($gap !== null) {
                $this->walk($text, $gap[1], $gap[1] + strlen($gap[0]), $covered, $spans);
            }
            $position = $best['end'];
        }
    }

    /** @return list<string> the characters a match of the form can start with */
    private static function firstCharacters(string $text, LexiconTable $table): array
    {
        if (preg_match('/^\{([a-z]+)\}/', $text, $m) === 1) {
            $variable = $table->variables[$m[1]];
            return match ($variable->kind) {
                'integer' => str_split('0123456789'),
                'words' => array_values(array_unique(array_map(static fn (string $w): string => mb_substr($w, 0, 1), $variable->words))),
                default => $variable->open,
            };
        }
        $first = mb_substr($text, 0, 1);
        $characters = [$first, mb_strtoupper($first)];
        foreach ($table->folds as $fold) {
            foreach ($fold->equivalents as $group) {
                if ($group[0] === $first) {
                    array_push($characters, ...$group);
                }
            }
            foreach ($fold->markers as $marker) {
                $characters[] = mb_substr($marker, 0, 1);
                $characters[] = mb_strtoupper(mb_substr($marker, 0, 1));
            }
        }

        return array_values(array_unique($characters));
    }
}

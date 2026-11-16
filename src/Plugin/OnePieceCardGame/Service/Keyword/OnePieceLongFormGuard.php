<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The long-form guard** (one-piece E4/2.4.3, ADR 0221): which cards print a keyword's long form, and which print a
 * NEIGHBOUR — the stem of a declared long form followed by another end.
 *
 * A long form is the words that say exactly what a keyword says (« can attack Characters on the turn in which it is
 * played » is `[Rush: Character]`, 10.1.6.1), declared in `keywords.json` (`english.longForms`) with a card that prints
 * it and its stem (`can attack`). The compiler reads a declared form as the keyword; nothing else is. This guard reads
 * the English face of the tracked corpus, every parenthesis set aside — a keyword's reminder is its definition, never
 * a long form (`document/ast/README.md#discipline`) — and reports; it rewrites nothing.
 *
 * **No word of a language is written here**: the forms and the stems are `keywords.json`'s. A form matches as the
 * lexicon's notation reads it: one space for any run of white space, word-bounded, a lowercase first letter read
 * capitalised too (the `sentence_case` fold).
 */
final readonly class OnePieceLongFormGuard
{
    /** A parenthesis and what it holds: a keyword's reminder, set aside. */
    private const PARENTHESIS = '/\([^()]*\)/u';

    /** What ends the text a neighbour prints: the end of a sentence, a line, or a parenthesis. */
    private const END = '[^.\n()]*';

    private const SECTIONS = ['text' => 'text', 'trigger' => 'triggerText'];

    public function __construct(
        private TrackedCardCorpus $corpus,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json')]
        private string $keywordsFile,
    ) {
    }

    public function scan(): LongFormReport
    {
        $forms = $this->forms();
        $declared = [];
        $neighbours = [];
        $numbers = $this->corpus->numbers();
        foreach ($numbers as $number) {
            $face = $this->corpus->face($number);
            foreach (self::SECTIONS as $section => $field) {
                $text = $face?->{$field};
                if (!\is_string($text) || $text === '') {
                    continue;
                }
                $outside = (string) preg_replace(self::PARENTHESIS, ' ', $text);
                [$found, $near] = self::read($number, $section, $outside, $forms);
                array_push($declared, ...$found);
                array_push($neighbours, ...$near);
            }
        }

        return new LongFormReport(\count($numbers), $forms, $declared, $neighbours);
    }

    /**
     * The declared forms a text prints, and the neighbours: a stem that no declared form of it continues.
     *
     * @param list<array{keyword: string, form: string, stem: string}> $forms
     *
     * @return array{list<array{card: string, section: string, keyword: string, form: string}>,
     *               list<array{card: string, section: string, keyword: string, stem: string, text: string}>}
     */
    private static function read(string $number, string $section, string $text, array $forms): array
    {
        $declared = [];
        $neighbours = [];
        foreach ($forms as $form) {
            $count = preg_match_all(self::pattern($form['form']), $text);
            for ($i = 0; $i < (int) $count; ++$i) {
                $declared[] = ['card' => $number, 'section' => $section, 'keyword' => $form['keyword'],
                    'form' => $form['form']];
            }
        }
        foreach (self::stems($forms) as $stem => $keyword) {
            preg_match_all(self::pattern($stem, self::END), $text, $matches);
            foreach ($matches[0] as $printed) {
                if (!self::continues(trim($printed), $stem, $forms)) {
                    $neighbours[] = ['card' => $number, 'section' => $section, 'keyword' => $keyword, 'stem' => $stem,
                        'text' => trim($printed)];
                }
            }
        }

        return [$declared, $neighbours];
    }

    /**
     * @param list<array{keyword: string, form: string, stem: string}> $forms
     *
     * @return array<string, string> stem => the keyword whose long form opens on it
     */
    private static function stems(array $forms): array
    {
        $stems = [];
        foreach ($forms as $form) {
            $stems[$form['stem']] ??= $form['keyword'];
        }

        return $stems;
    }

    /** @param list<array{keyword: string, form: string, stem: string}> $forms */
    private static function continues(string $printed, string $stem, array $forms): bool
    {
        foreach ($forms as $form) {
            if ($form['stem'] === $stem && preg_match(self::pattern($form['form']), $printed) === 1) {
                return true;
            }
        }

        return false;
    }

    /** A form of the notation as a pattern: word-bounded, any white space for a space, the first letter either case. */
    private static function pattern(string $form, string $tail = ''): string
    {
        $first = mb_substr($form, 0, 1);
        $head = mb_strtolower($first) === $first && mb_strtoupper($first) !== $first
            ? '[' . preg_quote($first, '/') . preg_quote(mb_strtoupper($first), '/') . ']' : preg_quote($first, '/');
        $rest = implode('\s+', array_map(
            static fn (string $word): string => preg_quote($word, '/'),
            explode(' ', mb_substr($form, 1)),
        ));

        return '/(?<![\p{L}\p{N}])' . $head . $rest . '(?![\p{L}\p{N}])' . $tail . '/u';
    }

    /** @return list<array{keyword: string, form: string, stem: string}> the long forms `keywords.json` declares */
    private function forms(): array
    {
        $document = json_decode((string) file_get_contents($this->keywordsFile), true, 512, \JSON_THROW_ON_ERROR);
        $forms = [];
        foreach ((array) ($document['keywords'] ?? []) as $keyword) {
            foreach ((array) ($keyword['english']['longForms'] ?? []) as $long) {
                $forms[] = ['keyword' => (string) $keyword['id'], 'form' => (string) $long['form'],
                    'stem' => (string) $long['stem']];
            }
        }

        return $forms;
    }
}

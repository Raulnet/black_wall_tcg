<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The columns of a FAQ table, read off its own words** (one-piece E4/5.4). The first page prints a header —
 * `Card No. / Card Name / Question / Answer` for the cards, `Category / Question / Answer` for the rules — whose
 * titles are CENTRED over their column, while the cells' text is LEFT-aligned: every line of a question starts at the
 * same `xMin`, every line of an answer at another. The left edge of each column is therefore the most frequent `xMin`
 * between two titles — the question's between the last label title and `Question`, the answer's between `Question`
 * and `Answer` —, a value each text line repeats, where a word inside a line almost never falls twice on the same
 * hundredth of a point.
 *
 * A word is in the answer when it starts at or right of the answer's edge, in the question when it starts at or right
 * of the question's, in the label (number and name, or category) otherwise: a wrapped cell never starts a word past
 * the next column's edge.
 */
final readonly class FaqLayout
{
    public const CARDS = 'cards';
    public const RULES = 'rules';
    public const QUESTION = 'question';
    public const ANSWER = 'answer';
    public const LABEL = 'label';

    /** How far left of an edge a word may start and still be in that column, in points. */
    private const TOLERANCE = 0.5;

    private function __construct(
        public string $kind,
        public float $questionEdge,
        public float $answerEdge,
        private FaqWord $questionTitle,
    ) {
    }

    /**
     * @param list<list<FaqWord>> $pages
     */
    public static function of(array $pages, string $pdf): self
    {
        $header = self::header($pages[0] ?? [], $pdf);
        [$question, $answer, $labels] = $header;
        $texts = array_map(static fn (FaqWord $word): string => $word->text, $labels);
        $kind = match (true) {
            \in_array('Category', $texts, true) => self::RULES,
            \in_array('Card', $texts, true) && \in_array('No.', $texts, true) => self::CARDS,
            default => throw new FaqTableUnreadable($pdf, 1, 'en-tête inconnu : ' . implode(' ', $texts)),
        };
        $labelEnd = max(array_map(static fn (FaqWord $word): float => $word->xMax, $labels));
        $all = array_merge(...$pages);

        return new self(
            $kind,
            self::edge($all, $labelEnd, $question->x, $pdf, self::QUESTION),
            self::edge($all, $question->xMax, $answer->x, $pdf, self::ANSWER),
            $question,
        );
    }

    public function column(FaqWord $word): string
    {
        return match (true) {
            $word->x >= $this->answerEdge - self::TOLERANCE => self::ANSWER,
            $word->x >= $this->questionEdge - self::TOLERANCE => self::QUESTION,
            default => self::LABEL,
        };
    }

    /** Whether the word belongs to the header line, on whichever page it is printed again. */
    public function isHeader(FaqWord $word, FaqWord ...$page): bool
    {
        foreach ($page as $other) {
            if ($other->text === 'Question' && abs($other->x - $this->questionTitle->x) < 1.0
                && abs($other->y - $word->y) < 3.0) {
                return true;
            }
        }

        return false;
    }

    /**
     * The `Question` and `Answer` titles of the first page and the label titles left of `Question` on their line.
     *
     * @param list<FaqWord> $page
     *
     * @return array{0: FaqWord, 1: FaqWord, 2: non-empty-list<FaqWord>}
     */
    private static function header(array $page, string $pdf): array
    {
        $question = self::first($page, 'Question');
        $answer = self::first($page, 'Answer');
        if ($question === null || $answer === null || $answer->x <= $question->x) {
            throw new FaqTableUnreadable($pdf, 1, 'aucun en-tête « Question / Answer »');
        }
        $labels = array_values(array_filter(
            $page,
            static fn (FaqWord $word): bool => $word->x < $question->x && abs($word->y - $question->y) < 3.0,
        ));
        if ($labels === []) {
            throw new FaqTableUnreadable($pdf, 1, 'aucun titre de colonne à gauche de « Question »');
        }

        return [$question, $answer, $labels];
    }

    /** @param list<FaqWord> $page */
    private static function first(array $page, string $text): ?FaqWord
    {
        $found = null;
        foreach ($page as $word) {
            if ($word->text === $text && ($found === null || $word->y < $found->y)) {
                $found = $word;
            }
        }

        return $found;
    }

    /**
     * The most frequent `xMin`, to the hundredth, among the words starting in `]$from, $to]`.
     *
     * @param list<FaqWord> $words
     */
    private static function edge(array $words, float $from, float $to, string $pdf, string $column): float
    {
        $counts = [];
        foreach ($words as $word) {
            if ($word->x > $from && $word->x <= $to) {
                $key = \sprintf('%.2f', $word->x);
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }
        if ($counts === []) {
            throw new FaqTableUnreadable($pdf, 1, \sprintf('aucun bord de colonne « %s »', $column));
        }
        arsort($counts);

        return (float) array_key_first($counts);
    }
}

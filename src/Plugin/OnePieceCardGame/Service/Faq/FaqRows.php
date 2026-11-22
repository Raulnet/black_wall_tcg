<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The rows of a FAQ table, out of the vertical positions of its words** (one-piece E4/5.4). The PDF draws no line
 * `pdftotext` reports, so a row is found by its text: a question and its answer are TOP-aligned in their cells and
 * their lines follow one another at the line pitch, while the label (number and name, category) is CENTRED in the
 * row — sometimes on the height of a question line, sometimes below the last one.
 *
 * 1. **Blocks.** A block starts at the first question or answer line of a page, and at every such line further below
 *    the previous one than one and a half pitches. Label words fall between the start of their block and the next.
 * 2. **Full rows.** When a cell fills its row, nothing but the cell padding separates it from the next row, and two
 *    rows make one block — with two labels. The block is cut by the geometry of a row: its label is at its middle, so
 *    the next row starts at `2 × label − top`, plus the padding above the first line and below the label line, a
 *    constant of the document measured on the blocks that hold one label ({@see FaqRowGeometry}). The cut must fall on
 *    a line, or the PDF is unreadable.
 * 3. **Page breaks.** When the last row of a page or the first of the next has no label, the two are one row.
 *
 * Whether each row then has exactly one label, a question and an answer is the reader's question
 * ({@see OnePieceFaqTableReader}), not this class's.
 *
 * @phpstan-import-type Block from FaqRowGeometry
 */
final class FaqRows
{
    /** A gap wider than this many line pitches starts a block. */
    private const ROW_GAP = 1.5;

    /** The widest space between two words of one label line, in points: a word space is about 2.4. */
    private const WORD_SPACE = 4.0;

    /**
     * @param list<list<FaqWord>> $pages
     *
     * @return list<array{page: int, question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>}>
     */
    public static function of(array $pages, FaqLayout $layout, string $pdf): array
    {
        $columns = [];
        foreach ($pages as $index => $words) {
            $columns[$index] = self::columns($words, $layout);
        }
        $pitch = FaqRowGeometry::pitch($columns);
        $blocks = [];
        foreach ($columns as $index => $page) {
            $blocks[$index] = self::blocksOfPage($page, $index + 1, self::ROW_GAP * $pitch);
        }
        $padding = FaqRowGeometry::padding($blocks, $pitch);
        $rows = [];
        foreach ($blocks as $page) {
            $cut = [];
            foreach ($page as $block) {
                array_push($cut, ...FaqRowGeometry::cut($block, $pitch, $padding, $pdf));
            }
            $rows = self::joined($rows, $cut);
        }

        return array_map(static function (array $row): array {
            unset($row['top']);

            return $row;
        }, $rows);
    }

    /**
     * The words of a page sorted by column, header excluded.
     *
     * @param list<FaqWord> $words
     *
     * @return array{question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>}
     */
    private static function columns(array $words, FaqLayout $layout): array
    {
        $columns = [FaqLayout::QUESTION => [], FaqLayout::ANSWER => [], FaqLayout::LABEL => []];
        $lines = [];
        foreach ($words as $word) {
            if (!$layout->isHeader($word, ...$words)) {
                $lines[\sprintf('%.1f', $word->y)][] = $word;
            }
        }
        foreach ($lines as $line) {
            usort($line, static fn (FaqWord $a, FaqWord $b): int => $a->x <=> $b->x);
            $previous = null;
            foreach ($line as $word) {
                $column = $layout->column($word);
                if ($previous !== null && self::overflows($word, $previous, $layout)) {
                    $column = FaqLayout::LABEL;
                }
                $columns[$column][] = $word;
                $previous = $column === FaqLayout::LABEL ? $word : null;
            }
        }

        return [
            FaqLayout::QUESTION => $columns[FaqLayout::QUESTION],
            FaqLayout::ANSWER => $columns[FaqLayout::ANSWER],
            FaqLayout::LABEL => $columns[FaqLayout::LABEL],
        ];
    }

    /**
     * Whether a word right of the question's edge is the end of a label too long for its column: a long card name
     * runs on past the edge (`Gum-Gum Fire-Fist Pistol Red Hawk`), on the same baseline, one word space after the
     * label word before it — where a question line starts on the edge itself.
     */
    private static function overflows(FaqWord $word, FaqWord $label, FaqLayout $layout): bool
    {
        return $word->x - $label->xMax < self::WORD_SPACE && abs($word->x - $layout->questionEdge) > 1.0;
    }

    /**
     * @param array{question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>} $page
     *
     * @return list<Block>
     */
    private static function blocksOfPage(array $page, int $number, float $gap): array
    {
        $tops = FaqRowGeometry::lineTops([...$page[FaqLayout::QUESTION], ...$page[FaqLayout::ANSWER]]);
        $starts = [];
        foreach ($tops as $i => $top) {
            if ($i === 0 || $top - $tops[$i - 1] > $gap) {
                $starts[] = $top;
            }
        }
        $labels = array_map(static fn (FaqWord $word): float => $word->y, $page[FaqLayout::LABEL]);
        if ($starts === [] || ($labels !== [] && min($labels) < $starts[0] - FaqRowGeometry::SAME_LINE)) {
            array_unshift($starts, -\INF);
        }
        $blocks = [];
        foreach ($starts as $i => $start) {
            $blocks[] = ['page' => $number, 'top' => $start]
                + FaqRowGeometry::between($page, $start, $starts[$i + 1] ?? \INF);
        }

        return $blocks;
    }

    /**
     * The rows so far followed by a page's, its first row joined to the last one when either has no label.
     *
     * @param list<Block> $rows
     * @param list<Block> $page
     *
     * @return list<Block>
     */
    private static function joined(array $rows, array $page): array
    {
        $last = array_key_last($rows);
        if ($last !== null && $page !== [] && ($rows[$last]['label'] === [] || $page[0]['label'] === [])) {
            $first = array_shift($page);
            foreach ([FaqLayout::QUESTION, FaqLayout::ANSWER, FaqLayout::LABEL] as $column) {
                $rows[$last][$column] = [...$rows[$last][$column], ...$first[$column]];
            }
        }

        return [...$rows, ...$page];
    }
}

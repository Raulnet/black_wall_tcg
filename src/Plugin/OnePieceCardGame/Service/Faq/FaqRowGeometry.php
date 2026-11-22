<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **The vertical measures of a FAQ table, and the cut of a block that holds two rows** (one-piece E4/5.4,
 * {@see FaqRows}): the line pitch of the cells, the label groups of a block, and the padding constant that places
 * the top of the next row from the top and the label of a row — `next top = 2 × label − top + padding`, the label
 * being centred in its row and the first line of a cell being one padding below the row's top.
 *
 * @phpstan-type Block array{page: int, top: float, question: list<FaqWord>, answer: list<FaqWord>,
 *                            label: list<FaqWord>}
 * @phpstan-type Columns array{question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>}
 */
final class FaqRowGeometry
{
    /** How far apart, in points, two words may start and still be on the same line. */
    public const SAME_LINE = 2.0;

    /**
     * The median distance between two consecutive lines of one cell column, over the whole document.
     *
     * @param array<int, Columns> $columns
     */
    public static function pitch(array $columns): float
    {
        $steps = [];
        foreach ($columns as $page) {
            foreach ([FaqLayout::QUESTION, FaqLayout::ANSWER] as $column) {
                $tops = self::lineTops($page[$column]);
                for ($i = 1, $n = \count($tops); $i < $n; ++$i) {
                    $steps[] = $tops[$i] - $tops[$i - 1];
                }
            }
        }
        if ($steps === []) {
            return 12.0;
        }
        sort($steps);

        return $steps[intdiv(\count($steps), 2)];
    }

    /**
     * The padding constant, the median over every block that holds one label and is followed by another block on its
     * page; `null` when no block measures it.
     *
     * @param array<int, list<Block>> $blocks
     */
    public static function padding(array $blocks, float $pitch): ?float
    {
        $values = [];
        foreach ($blocks as $page) {
            foreach ($page as $i => $block) {
                $next = $page[$i + 1] ?? null;
                $groups = self::labelGroups($block['label'], $pitch);
                if ($next !== null && \count($groups) === 1 && is_finite($block['top'])) {
                    $values[] = $next['top'] - 2 * $groups[0] + $block['top'];
                }
            }
        }
        if ($values === []) {
            return null;
        }
        sort($values);

        return $values[intdiv(\count($values), 2)];
    }

    /**
     * The block itself when it holds at most one label, else one block per label, each cut on the line where the
     * geometry puts the next row's top. A row the geometry puts below the block's last line is cut EMPTY — the PDF
     * printed a label without question nor answer, and the reader refuses it by name.
     *
     * @param Block $block
     *
     * @return list<Block>
     */
    public static function cut(array $block, float $pitch, ?float $padding, string $pdf): array
    {
        $groups = self::labelGroups($block['label'], $pitch);
        if (\count($groups) < 2) {
            return [$block];
        }
        if ($padding === null || !is_finite($block['top'])) {
            throw new FaqTableUnreadable($pdf, $block['page'], 'deux libellés dans un bloc, et rien pour le couper');
        }
        $tops = self::lineTops([...$block[FaqLayout::QUESTION], ...$block[FaqLayout::ANSWER]]);
        $starts = [$block['top']];
        foreach (\array_slice($groups, 0, -1) as $center) {
            $expected = 2 * $center - $starts[\count($starts) - 1] + $padding;
            $past = $tops === [] || $expected > $tops[\count($tops) - 1] + $pitch;
            $starts[] = self::lineNear($tops, $expected, $pitch / 3) ?? ($past ? $expected : null)
                ?? throw new FaqTableUnreadable($pdf, $block['page'], \sprintf(
                    'deux libellés dans un bloc, et aucune ligne à %.1f pt où le couper',
                    $expected,
                ));
        }
        $cut = [];
        foreach ($starts as $i => $start) {
            $cut[] = ['page' => $block['page'], 'top' => $start]
                + self::between($block, $start, $starts[$i + 1] ?? \INF);
        }

        return $cut;
    }

    /**
     * The words of each column that start between these two heights.
     *
     * @param array{question: list<FaqWord>, answer: list<FaqWord>, label: list<FaqWord>} $words
     *
     * @return Columns
     */
    public static function between(array $words, float $from, float $to): array
    {
        $in = static fn (array $column): array => array_values(array_filter(
            $column,
            static fn (FaqWord $word): bool => $word->y >= $from - self::SAME_LINE && $word->y < $to - self::SAME_LINE,
        ));

        return [
            FaqLayout::QUESTION => $in($words[FaqLayout::QUESTION]),
            FaqLayout::ANSWER => $in($words[FaqLayout::ANSWER]),
            FaqLayout::LABEL => $in($words[FaqLayout::LABEL]),
        ];
    }

    /**
     * The distinct line heights of these words, top to bottom.
     *
     * @param list<FaqWord> $words
     *
     * @return list<float>
     */
    public static function lineTops(array $words): array
    {
        $ys = array_map(static fn (FaqWord $word): float => $word->y, $words);
        sort($ys);
        $tops = [];
        foreach ($ys as $y) {
            if ($tops === [] || $y - $tops[\count($tops) - 1] > self::SAME_LINE) {
                $tops[] = $y;
            }
        }

        return $tops;
    }

    /**
     * The middle of each group of label lines — lines closer than one and a half pitches are one label (a name or a
     * category on two lines) — top to bottom.
     *
     * @param list<FaqWord> $label
     *
     * @return list<float>
     */
    private static function labelGroups(array $label, float $pitch): array
    {
        $groups = [];
        foreach (self::lineTops($label) as $top) {
            $last = \count($groups) - 1;
            if ($last >= 0 && $top - $groups[$last][1] <= 1.5 * $pitch) {
                $groups[$last][1] = $top;
            } else {
                $groups[] = [$top, $top];
            }
        }

        return array_map(static fn (array $group): float => ($group[0] + $group[1]) / 2, $groups);
    }

    /** @param list<float> $tops */
    private static function lineNear(array $tops, float $expected, float $tolerance): ?float
    {
        foreach ($tops as $top) {
            if (abs($top - $expected) <= $tolerance) {
                return $top;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service;

/**
 * Does a glyph of `Cards/symbol-manifest.json` already DRAW a colon (cyberpunk E1/1.5, ADR 0519)? The manifest has no
 * field that says so; its SVG draws it. A colon is two filled squares of the same size, traced by `H`/`V` only, one
 * above the other on the same column, against the right edge of the `viewBox` less the one unit of margin every glyph
 * of the manifest leaves — the Spend icon and its outline, never a label nor the star.
 *
 * Read from the geometry and not from a list of term names, so that a glyph the manifest gains or loses carries its
 * answer with it. A subpath this reader cannot follow (a curve, a line, a relative move after one) is no square: an
 * unknown shape answers « no colon », and the text's colon then stays shown.
 *
 * Pure and static: the manifest is read once by {@see CyberpunkKeywordMarkup}, which asks this once per symbol.
 */
final class CyberpunkGlyphColon
{
    /** The margin, in `viewBox` units, every glyph of the manifest leaves around its drawing. */
    private const MARGIN = 1.0;

    private const EPSILON = 0.01;

    /** True when the SVG draws a colon at its right edge. */
    public static function draws(string $svg): bool
    {
        if (preg_match('/viewBox="[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)/', $svg, $box) !== 1) {
            return false;
        }
        $edge = (float) $box[1] - self::MARGIN;
        $squares = [];
        preg_match_all('/\sd="([^"]*)"/', $svg, $paths);
        foreach ($paths[1] as $path) {
            $squares = [...$squares, ...self::squares($path)];
        }
        foreach ($squares as $upper) {
            foreach ($squares as $lower) {
                if (self::colon($upper, $lower, $edge)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array{float, float, float} $upper x, y, side
     * @param array{float, float, float} $lower
     */
    private static function colon(array $upper, array $lower, float $edge): bool
    {
        return abs($upper[0] - $lower[0]) <= self::EPSILON
            && abs($upper[2] - $lower[2]) <= self::EPSILON
            && $lower[1] >= $upper[1] + $upper[2] - self::EPSILON
            && abs($upper[0] + $upper[2] - $edge) <= self::EPSILON;
    }

    /**
     * The axis-aligned squares one `d` attribute traces, each as its top-left corner and its side: a subpath closed by
     * `z` whose every segment is an `H` or a `V`.
     *
     * @return list<array{float, float, float}>
     */
    private static function squares(string $path): array
    {
        preg_match_all('/([A-Za-z])([^A-Za-z]*)/', $path, $commands, \PREG_SET_ORDER);
        $squares = [];
        $point = null;
        $corners = null;
        foreach ($commands as [, $command, $arguments]) {
            preg_match_all('/[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?/', $arguments, $numbers);
            [$point, $corners] = self::step($command, array_map('floatval', $numbers[0]), $point, $corners);
            if (strtolower($command) === 'z' && $corners !== null) {
                $squares = [...$squares, ...self::square($corners)];
                $corners = [$corners[0]];
            }
        }

        return $squares;
    }

    /**
     * One command followed: the new current point and the subpath's corners so far, its start first — `null` corners
     * when the subpath is not axis-aligned, a `null` point when this reader has lost the position.
     *
     * @param list<float>                             $values
     * @param array{float, float}|null                $point
     * @param non-empty-list<array{float, float}>|null $corners
     *
     * @return array{array{float, float}|null, non-empty-list<array{float, float}>|null}
     */
    private static function step(string $command, array $values, ?array $point, ?array $corners): array
    {
        $lower = strtolower($command);
        $relative = $command === $lower;
        if ($lower === 'm') {
            if (\count($values) !== 2) {
                return [null, null];
            }
            if ($relative) {
                if ($point === null) {
                    return [null, null];
                }
                $point = [$point[0] + $values[0], $point[1] + $values[1]];
            } else {
                $point = [$values[0], $values[1]];
            }

            return [$point, [$point]];
        }
        if ($lower === 'z') {
            return [$corners[0] ?? null, $corners];
        }
        if (($lower !== 'h' && $lower !== 'v') || $point === null || $corners === null) {
            return [null, null];
        }
        $axis = $lower === 'h' ? 0 : 1;
        foreach ($values as $value) {
            $point[$axis] = $relative ? $point[$axis] + $value : $value;
            $corners[] = $point;
        }

        return [$point, $corners];
    }

    /**
     * The square the corners of a closed subpath trace, or nothing.
     *
     * @param non-empty-list<array{float, float}> $corners
     *
     * @return list<array{float, float, float}>
     */
    private static function square(array $corners): array
    {
        $xs = array_map(static fn (array $corner): float => $corner[0], $corners);
        $ys = array_map(static fn (array $corner): float => $corner[1], $corners);
        $width = max($xs) - min($xs);
        $height = max($ys) - min($ys);
        if ($width <= self::EPSILON || abs($width - $height) > self::EPSILON) {
            return [];
        }

        return [[min($xs), min($ys), $width]];
    }
}

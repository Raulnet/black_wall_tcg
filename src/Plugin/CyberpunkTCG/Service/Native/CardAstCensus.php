<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

/**
 * <a id="le-recensement"></a>
 * What the CardAst artifacts carry, counted by a BLIND walk of their JSON — cyberpunk E11/1.4, the PHP side of the
 * comparison the Rust engine must equal (`native/cyberpunk/src/cards/census.rs`).
 *
 * Blind on purpose: it reads no schema and no class of the engine, only keys, so that the Rust count — which walks its
 * own typed reading of the same artifacts — proves it visited every node. A field the Rust types would skip shows as a
 * difference here.
 *
 * - `cardStatus`, `lineGenre`, `lineStatus` — the `status` of each artifact, the `genre` and `status` of each line;
 * - `nodeKinds` — every object, at any depth, carrying a `kind` (an instruction, a choice, a trigger, an event, a
 *   condition, an unparsed node…), counted by its value;
 * - `verbs` — every verb named: a `verb` that is a string, each entry of a `verbs` list;
 * - `keywords` — every keyword named: a `keyword` that is a string, each entry of a line's `keywords` list (the
 *   `computedFrom.keywords` version is a string, not a list, and is not counted).
 */
final class CardAstCensus
{
    /**
     * @param list<array<mixed>> $artifacts
     *
     * @return array<string, array<string, int>|int> every count, its keys sorted
     */
    public static function count(array $artifacts): array
    {
        $census = ['artifacts' => \count($artifacts), 'lines' => 0, 'cardStatus' => [], 'lineGenre' => [],
            'lineStatus' => [], 'nodeKinds' => [], 'verbs' => [], 'keywords' => []];
        foreach ($artifacts as $artifact) {
            self::add($census['cardStatus'], $artifact['status'] ?? null);
            foreach ((array) ($artifact['lines'] ?? []) as $line) {
                ++$census['lines'];
                self::add($census['lineGenre'], \is_array($line) ? ($line['genre'] ?? null) : null);
                self::add($census['lineStatus'], \is_array($line) ? ($line['status'] ?? null) : null);
            }
            self::walk($artifact, $census);
        }
        foreach ($census as &$counts) {
            \is_array($counts) && ksort($counts, \SORT_STRING);
        }

        return $census;
    }

    /** @param array<string, mixed> $census */
    private static function walk(mixed $value, array &$census): void
    {
        if (!\is_array($value)) {
            return;
        }
        foreach ($value as $key => $child) {
            match (true) {
                'kind' === $key => self::add($census['nodeKinds'], $child),
                'verb' === $key => self::add($census['verbs'], $child),
                'keyword' === $key => self::add($census['keywords'], $child),
                'verbs' === $key && \is_array($child) => array_map(
                    static function (mixed $verb) use (&$census): void {
                        self::add($census['verbs'], $verb);
                    },
                    $child,
                ),
                'keywords' === $key && \is_array($child) => array_map(
                    static function (mixed $keyword) use (&$census): void {
                        self::add($census['keywords'], $keyword);
                    },
                    $child,
                ),
                default => null,
            };
            self::walk($child, $census);
        }
    }

    /** @param array<string, int> $counts */
    private static function add(array &$counts, mixed $name): void
    {
        if (\is_string($name)) {
            $counts[$name] = ($counts[$name] ?? 0) + 1;
        }
    }
}

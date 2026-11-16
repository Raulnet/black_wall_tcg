<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

/**
 * **The three checks of an artifact that a JSON Schema cannot hold** (one-piece E4/3.2), named, and read off the
 * artifact as it is — a node of the wrong shape is skipped here, the schema pass has already reported it.
 *
 * - {@see self::SOURCE_FRAGMENT}: every `source` (each `_unparsed` fragment, each diagnostic's `source`) is the text
 *   found at its positions in its section — characters, `end` excluded (`CardAst.schema.json`, `$defs/Source`);
 * - {@see self::UNIQUE_ID}: a node identifier appears once in the whole artifact;
 * - {@see self::EARLIER_REFERENT}: a selector's non-null `refersTo` names a selector met BEFORE it in the same
 *   section, depth first in the order the nodes are written — the order of the text.
 *
 * The checks `CardAstFixtures` holds on the hand-written fixtures, owned here for the generated artifacts.
 */
final class OnePieceAstIntegrity
{
    public const SOURCE_FRAGMENT = 'source_fragment';
    public const UNIQUE_ID = 'unique_id';
    public const EARLIER_REFERENT = 'earlier_referent';

    private const SECTIONS = ['text', 'trigger'];

    /**
     * @param array<mixed>          $artifact
     * @param array<string, string> $sections the text of each section, `text` and `trigger`
     *
     * @return list<OnePieceAstViolation>
     */
    public static function misplacedSources(array $artifact, array $sections): array
    {
        $violations = [];
        foreach (self::SECTIONS as $section) {
            self::walkSources($artifact[$section] ?? null, $sections[$section] ?? '', "$.{$section}", $violations);
        }
        $diagnostics = is_array($artifact['diagnostics'] ?? null) ? $artifact['diagnostics'] : [];
        foreach ($diagnostics as $index => $diagnostic) {
            $section = is_array($diagnostic) ? ($diagnostic['section'] ?? null) : null;
            if (is_string($section) && isset($sections[$section]) && is_array($diagnostic['source'] ?? null)) {
                $path = "$.diagnostics[{$index}].source";
                self::checkSource($diagnostic['source'], $sections[$section], $path, $violations);
            }
        }

        return $violations;
    }

    /**
     * @param array<mixed> $artifact
     *
     * @return list<OnePieceAstViolation>
     */
    public static function brokenIdentifiers(array $artifact): array
    {
        $violations = [];
        $seen = [];
        foreach (self::SECTIONS as $section) {
            $selectors = [];
            self::walkNodes($artifact[$section] ?? null, "$.{$section}", $seen, $selectors, $violations);
        }

        return $violations;
    }

    /**
     * @param list<OnePieceAstViolation> $violations
     */
    private static function walkSources(mixed $node, string $text, string $path, array &$violations): void
    {
        if (!is_array($node)) {
            return;
        }
        foreach ($node as $key => $value) {
            $child = self::child($node, $key, $path);
            if ($key === 'source' && is_array($value)) {
                self::checkSource($value, $text, $child, $violations);
            } elseif ($key === '_unparsed' && is_array($value)) {
                foreach ($value as $index => $fragment) {
                    if (is_array($fragment)) {
                        self::checkSource($fragment, $text, "{$child}[{$index}]", $violations);
                    }
                }
            } else {
                self::walkSources($value, $text, $child, $violations);
            }
        }
    }

    /**
     * @param array<mixed>               $source
     * @param list<OnePieceAstViolation> $violations
     */
    private static function checkSource(array $source, string $text, string $path, array &$violations): void
    {
        [$start, $end, $expected] = [$source['start'] ?? null, $source['end'] ?? null, $source['text'] ?? null];
        if (!is_int($start) || !is_int($end) || !is_string($expected)) {
            return;
        }
        $found = mb_substr($text, $start, max(0, $end - $start));
        if ($found !== $expected) {
            $violations[] = new OnePieceAstViolation(
                $path,
                self::SOURCE_FRAGMENT,
                "«{$expected}» is «{$found}» at {$start}–{$end}",
            );
        }
    }

    /**
     * @param array<string, true>        $seen
     * @param array<string, true>        $selectors
     * @param list<OnePieceAstViolation> $violations
     */
    private static function walkNodes(
        mixed $node,
        string $path,
        array &$seen,
        array &$selectors,
        array &$violations,
    ): void {
        if (!is_array($node)) {
            return;
        }
        $id = $node['id'] ?? null;
        if (is_string($id)) {
            if (isset($seen[$id])) {
                $violations[] = new OnePieceAstViolation("{$path}.id", self::UNIQUE_ID, "{$id} defined twice");
            }
            $seen[$id] = true;
            if (array_key_exists('refersTo', $node)) {
                $referent = $node['refersTo'];
                if (is_string($referent) && !isset($selectors[$referent])) {
                    $violations[] = new OnePieceAstViolation(
                        "{$path}.refersTo",
                        self::EARLIER_REFERENT,
                        "{$id} refers to {$referent}, no earlier selector",
                    );
                }
                $selectors[$id] = true;
            }
        }
        foreach ($node as $key => $value) {
            self::walkNodes($value, self::child($node, $key, $path), $seen, $selectors, $violations);
        }
    }

    /**
     * The path of a child, in the form the schema pass writes: `.key` in an object, `[index]` in a list.
     *
     * @param array<mixed> $node
     */
    private static function child(array $node, int|string $key, string $path): string
    {
        return array_is_list($node) ? "{$path}[{$key}]" : "{$path}.{$key}";
    }
}

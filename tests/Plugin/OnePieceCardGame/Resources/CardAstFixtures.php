<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

/**
 * **What `CardAst.schema.json` cannot hold alone, read off a hand-written artifact** (one-piece E4/1.2).
 *
 * A JSON Schema checks the shape of one node at a time; it cannot say that a `source` is the fragment of the section
 * at its positions, that an identifier is unique, that an anaphora names an EARLIER selector, or that no string
 * outside `source`, `_unparsed` and a reference's `text` is a word. The fixtures are held to these here; the
 * production validator (E4/3.2) owns them for generated artifacts.
 */
final class CardAstFixtures
{
    /** An identifier of a dictionary, a node, a card number or the schema version: nothing else may be a string. */
    private const IDENTIFIER = '~^([a-z][a-z0-9]*(_[a-z0-9]+)*|[tg][0-9]+(\.[a-z0-9]+)*|[A-Z]+[0-9]*-[0-9]+|1\.[0-9]+)$~';

    /**
     * Every `source` (and `_unparsed` fragment) that is not the text found at its positions in its section.
     *
     * @param array<string, mixed>       $artifact
     * @param array<string, string|null> $english  `text` and `triggerText` of the card's English face
     *
     * @return list<string>
     */
    public static function misplacedSources(array $artifact, array $english): array
    {
        $errors = [];
        $sections = ['text' => (string) $english['text'], 'trigger' => (string) $english['triggerText']];
        foreach ($sections as $section => $text) {
            self::checkSources($artifact[$section], $text, $section, $errors);
        }
        foreach ($artifact['diagnostics'] as $index => $diagnostic) {
            if ($diagnostic['source'] !== null) {
                $text = $sections[$diagnostic['section']];
                self::checkSource($diagnostic['source'], $text, "diagnostics[{$index}]", $errors);
            }
        }

        return $errors;
    }

    /**
     * Node identifiers seen twice, and anaphoras whose `refersTo` names no selector met before them in the section.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<string>
     */
    public static function brokenIdentifiers(array $artifact): array
    {
        $errors = [];
        $seen = [];
        foreach (['text', 'trigger'] as $section) {
            $selectors = [];
            self::walkNodes($artifact[$section], $seen, $selectors, $errors);
        }

        return $errors;
    }

    /**
     * The path of every string leaf that is not an identifier, outside `source`, `_unparsed` and `Reference.text`.
     *
     * @return list<string>
     */
    public static function words(mixed $node, string $path = '$'): array
    {
        if (is_string($node)) {
            return preg_match(self::IDENTIFIER, $node) === 1 ? [] : [$path];
        }
        if (!is_array($node)) {
            return [];
        }
        $words = [];
        $isReference = isset($node['reference']) && array_key_exists('target', $node);
        foreach ($node as $key => $value) {
            if ($key === 'source' || $key === '_unparsed' || ($isReference && $key === 'text')) {
                continue;
            }
            array_push($words, ...self::words($value, "{$path}.{$key}"));
        }

        return $words;
    }

    /**
     * @param list<string> $errors
     */
    private static function checkSources(mixed $node, string $text, string $path, array &$errors): void
    {
        if (!is_array($node)) {
            return;
        }
        foreach ($node as $key => $value) {
            if ($key === 'source' && is_array($value)) {
                self::checkSource($value, $text, "{$path}.source", $errors);
            } elseif ($key === '_unparsed' && is_array($value)) {
                foreach ($value as $index => $fragment) {
                    self::checkSource($fragment, $text, "{$path}._unparsed[{$index}]", $errors);
                }
            } else {
                self::checkSources($value, $text, "{$path}.{$key}", $errors);
            }
        }
    }

    /**
     * @param array<mixed> $source
     * @param list<string> $errors
     */
    private static function checkSource(array $source, string $text, string $path, array &$errors): void
    {
        [$start, $end, $expected] = [(int) $source['start'], (int) $source['end'], (string) $source['text']];
        $found = mb_substr($text, $start, $end - $start);
        if ($found !== $expected) {
            $errors[] = "{$path}: «{$expected}» is «{$found}» at {$start}–{$end}";
        }
    }

    /**
     * Depth first, in the order the nodes are written — the order of the text.
     *
     * @param array<string, true> $seen
     * @param array<string, true> $selectors
     * @param list<string>        $errors
     */
    private static function walkNodes(mixed $node, array &$seen, array &$selectors, array &$errors): void
    {
        if (!is_array($node)) {
            return;
        }
        if (isset($node['id']) && is_string($node['id'])) {
            if (isset($seen[$node['id']])) {
                $errors[] = "{$node['id']}: defined twice";
            }
            $seen[$node['id']] = true;
            if (array_key_exists('refersTo', $node)) {
                if ($node['refersTo'] !== null && !isset($selectors[$node['refersTo']])) {
                    $errors[] = "{$node['id']}: refers to {$node['refersTo']}, no earlier selector";
                }
                $selectors[$node['id']] = true;
            }
        }
        foreach ($node as $value) {
            self::walkNodes($value, $seen, $selectors, $errors);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

/**
 * **The five checks of an artifact that a JSON Schema cannot hold** (one-piece E4/3.2, E4/3.1), named, and read off
 * the artifact as it is — a node of the wrong shape is skipped here, the schema pass has already reported it.
 *
 * - {@see self::SOURCE_FRAGMENT}: every `source` (each `_unparsed` fragment, each diagnostic's `source`) is the text
 *   found at its positions in its section — characters, `end` excluded (`CardAst.schema.json`, `$defs/Source`);
 * - {@see self::UNIQUE_ID}: a node identifier appears once in the whole artifact;
 * - {@see self::EARLIER_REFERENT}: a selector's non-null `refersTo` names a selector met BEFORE it in the same
 *   section, depth first in the order the nodes are written — the order of the text —, or (schema 1.5) an
 *   ALTERNATIVE written before it: an instruction with no verb and no predicate whose options all have a selector
 *   for target, registered once its options are walked, so that no anaphora inside it names it; and (schema 1.10)
 *   the `battle.event` of a card of a battle names a node met before it — the window event it reprises;
 * - {@see self::NO_WORD}: no string outside `source`, `_unparsed` and a reference's `text` is a word of a language;
 * - {@see self::MODIFIER_SIGN}: a modifier's value has the sign `modifiers.json` gives its identifier.
 *
 * The checks `CardAstFixtures` holds on the hand-written fixtures, owned here for the generated artifacts.
 */
final class OnePieceAstIntegrity
{
    public const SOURCE_FRAGMENT = 'source_fragment';
    public const UNIQUE_ID = 'unique_id';
    public const EARLIER_REFERENT = 'earlier_referent';
    public const NO_WORD = 'no_word';
    public const MODIFIER_SIGN = 'modifier_sign';

    private const SECTIONS = ['text', 'trigger'];

    /** An identifier of a dictionary, a node, a card number or the schema version: nothing else may be a string. */
    private const IDENTIFIER = '~^([a-z][a-z0-9]*(_[a-z0-9]+)*|[tg][0-9]+(\.[a-z0-9]+)*|[A-Z]+[0-9]*-[0-9]+'
        . '|[0-9]+\.[0-9]+)$~';

    /**
     * {@see self::NO_WORD}: every string of the artifact outside `source`, `_unparsed` and a reference's `text` is an
     * identifier — no word of a language (ADR 0206: the structure is the same whatever the language).
     *
     * @return list<OnePieceAstViolation>
     */
    public static function words(mixed $node, string $path = '$'): array
    {
        if (\is_string($node)) {
            return preg_match(self::IDENTIFIER, $node) === 1 ? []
                : [new OnePieceAstViolation($path, self::NO_WORD, "«{$node}» is not an identifier")];
        }
        if (!\is_array($node)) {
            return [];
        }
        $violations = [];
        $isReference = isset($node['reference']) && \array_key_exists('target', $node);
        foreach ($node as $key => $value) {
            if ($key === 'source' || $key === '_unparsed' || ($isReference && $key === 'text')) {
                continue;
            }
            array_push($violations, ...self::words($value, self::child($node, $key, $path)));
        }

        return $violations;
    }

    /**
     * {@see self::MODIFIER_SIGN}: the value of a `Modifier` has the sign `modifiers.json` gives its identifier (2.6.3,
     * 2.7.6) — `power_decrease` is negative, `power_increase` positive. A value COMPUTED by a `Count` (schema 1.2,
     * « +1000 power for every 2 Events ») carries its sign on `multiplier`, read at `value.multiplier`. An identifier
     * the table does not carry is the schema's to refuse.
     *
     * @param array<string, string> $signs modifier id => `+` or `-`
     *
     * @return list<OnePieceAstViolation>
     */
    public static function modifierSigns(mixed $node, array $signs, string $path = '$'): array
    {
        if (!\is_array($node)) {
            return [];
        }
        $violations = [];
        $modifier = $node['modifier'] ?? null;
        $value = $node['value'] ?? null;
        $at = "{$path}.value";
        if (\is_array($value) && \is_int($value['multiplier'] ?? null)) {
            [$value, $at] = [$value['multiplier'], "{$path}.value.multiplier"];
        }
        if (\is_string($modifier) && \is_int($value) && isset($signs[$modifier])
            && ($signs[$modifier] === '-' ? $value >= 0 : $value <= 0)) {
            $violations[] = new OnePieceAstViolation(
                $at,
                self::MODIFIER_SIGN,
                "{$modifier} is {$signs[$modifier]}, its value is {$value}",
            );
        }
        foreach ($node as $key => $child) {
            if ($key !== 'source' && $key !== '_unparsed') {
                array_push($violations, ...self::modifierSigns($child, $signs, self::child($node, $key, $path)));
            }
        }

        return $violations;
    }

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
                foreach ((array) ($node['refersToAll'] ?? []) as $rank => $each) {
                    if (is_string($each) && !isset($selectors[$each])) {
                        $violations[] = new OnePieceAstViolation(
                            "{$path}.refersToAll[{$rank}]",
                            self::EARLIER_REFERENT,
                            "{$id} refers to {$each}, no earlier selector",
                        );
                    }
                }
                $selectors[$id] = true;
            }
            $event = $node['battle']['event'] ?? null;
            if (is_string($event) && !isset($seen[$event])) {
                // Schema 1.10: the window event a card of a battle reprises is written before it (`Window.event`).
                $violations[] = new OnePieceAstViolation(
                    "{$path}.battle.event",
                    self::EARLIER_REFERENT,
                    "{$id} reprises the event {$event}, no earlier node",
                );
            }
        }
        foreach ($node as $key => $value) {
            self::walkNodes($value, self::child($node, $key, $path), $seen, $selectors, $violations);
        }
        if (is_string($id) && self::isAlternative($node)) {
            $selectors[$id] = true;
        }
    }

    /**
     * An alternative a `refersTo` may name (schema 1.5): no verb, no predicate, and at least two options, each
     * opening on an instruction whose target is a selector.
     *
     * @param array<mixed> $node
     */
    public static function isAlternative(array $node): bool
    {
        if (!array_key_exists('choices', $node) || ($node['verb'] ?? null) !== null
            || ($node['predicate'] ?? null) !== null || !is_array($node['choices']) || count($node['choices']) < 2) {
            return false;
        }
        foreach ($node['choices'] as $option) {
            $target = is_array($option) ? ($option[0]['target'] ?? null) : null;
            if (!is_array($target) || !array_key_exists('refersTo', $target)) {
                return false;
            }
        }

        return true;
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

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * The three **facets** of a compiled CardAst that `/cards` filters on (cyberpunk E2/5.1): a pure function of the
 * artifact, so the same card text and the same dictionaries give the same facets — the import writes them on every
 * printing of the card, and rewrites them when the artifact changes.
 *
 * - **keywords**: the braced terms of the keyword dictionary (`KeywordId` of the schema) the artifact names, wherever
 *   it names them — a `keyword` or `keywords` field (a trigger, a keyword line, an instruction, a condition, an event,
 *   a filter), `cost.spend` for `{Spend}`, `ability.quick` for `{Quick}`. Every braced term of the text, the reading
 *   of ADR 0503: a card that targets « Units with {Blocker} » has `blocker`;
 * - **genres**: the `genre` of every line whose `status` is not `not_ability` — an equip reminder, a rules reminder
 *   and a flavour line are not abilities, the schema says so;
 * - **verbs**: the `verb` of every `instruction` node, wherever it sits (effects, cost changes, options, delayed).
 *
 * Each list is sorted and without duplicates: an artifact gives one set of facets, never an order.
 */
final class CyberpunkAstFacets
{
    public const KEYWORDS = 'astKeywords';

    public const GENRES = 'astGenres';

    public const VERBS = 'astVerbs';

    private const NOT_ABILITY = 'not_ability';

    /**
     * @param array<string, mixed> $artifact a CardAst as `CyberpunkCardAstCompiler::compile()` returns it
     * @return array{astKeywords: list<string>, astGenres: list<string>, astVerbs: list<string>}
     */
    public static function of(array $artifact): array
    {
        $lines = \is_array($artifact['lines'] ?? null) ? $artifact['lines'] : [];
        $found = ['keywords' => [], 'verbs' => []];
        self::walk($lines, $found);
        $genres = [];
        foreach ($lines as $line) {
            $ability = \is_array($line) && ($line['status'] ?? null) !== self::NOT_ABILITY;
            if ($ability && \is_string($line['genre'] ?? null)) {
                $genres[] = $line['genre'];
            }
        }

        return [
            self::KEYWORDS => self::sorted($found['keywords']),
            self::GENRES => self::sorted($genres),
            self::VERBS => self::sorted($found['verbs']),
        ];
    }

    /** @param array{keywords: list<string>, verbs: list<string>} $found */
    private static function walk(mixed $node, array &$found): void
    {
        if (!\is_array($node)) {
            return;
        }
        if (\is_string($node['keyword'] ?? null)) {
            $found['keywords'][] = $node['keyword'];
        }
        foreach (\is_array($node['keywords'] ?? null) ? $node['keywords'] : [] as $keyword) {
            if (\is_string($keyword)) {
                $found['keywords'][] = $keyword;
            }
        }
        if (\is_array($node['cost'] ?? null) && ($node['cost']['spend'] ?? null) === true) {
            $found['keywords'][] = 'spend';
        }
        if (($node['quick'] ?? null) === true) {
            $found['keywords'][] = 'quick';
        }
        if (($node['kind'] ?? null) === 'instruction' && \is_string($node['verb'] ?? null)) {
            $found['verbs'][] = $node['verb'];
        }
        foreach ($node as $child) {
            self::walk($child, $found);
        }
    }

    /**
     * @param list<string> $values
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        $unique = array_values(array_unique($values));
        sort($unique);

        return $unique;
    }
}

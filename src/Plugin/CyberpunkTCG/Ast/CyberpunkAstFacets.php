<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * The three **facets** of a compiled CardAst that `/cards` filters on (cyberpunk E2/5.1, E2/5.3): a pure function of
 * the artifact, so the same card text and the same dictionaries give the same facets — the import writes them on every
 * printing of the card, and rewrites them when the artifact changes.
 *
 * - **keywords**: the braced terms of the keyword dictionary (`KeywordId` of the schema) the card **carries**
 *   (ADR 0549) — a keyword at the head of one of its lines: a trigger keyword (`{Play}`, a node `kind: keyword`), an
 *   activation cost (`cost.spend` for `{Spend}`), `{Quick}` (`ability.quick`), a lone effect keyword (a `keyword`
 *   line's `keywords`); or a keyword the card **gives itself** — an instruction `have` whose actor, or `give` whose
 *   target, is `this` (« this Unit has {Adrenaline} »), under a condition or not;
 * - **genres**: the `genre` of every line whose `status` is not `not_ability` — an equip reminder, a rules reminder
 *   and a flavour line are not abilities, the schema says so;
 * - **verbs** — « what the card does »: the `verb` of every `instruction` node, wherever it sits (effects, cost
 *   changes, options, delayed), and **one effect on a keyword per keyword the card names without carrying it**
 *   (ADR 0549), `on_{keyword}`: it gives it to another (« Give a friendly Unit … {Blocker} »), targets or tests it
 *   (« ready Units with {Blocker} », « has {Go Solo} »), changes what it costs (« pay +2 €$ to use {Go Solo} ») or
 *   reacts to its use (« When this Unit uses {Blocker} »). A card that carries a keyword and also names it otherwise
 *   (« {Blocker} » then « When this Unit uses {Blocker} ») is in both filters.
 *
 * Each list is sorted and without duplicates: an artifact gives one set of facets, never an order.
 */
final class CyberpunkAstFacets
{
    public const KEYWORDS = 'astKeywords';

    public const GENRES = 'astGenres';

    public const VERBS = 'astVerbs';

    /** The prefix of an effect on a keyword among the verbs: `on_blocker`. */
    public const ON_KEYWORD = 'on_';

    private const NOT_ABILITY = 'not_ability';

    /** The instructions by which a card gives ITSELF a keyword, and the field that names who receives it. */
    private const SELF_GIVEN = ['have' => 'actor', 'give' => 'target'];

    /**
     * @param array<string, mixed> $artifact a CardAst as `CyberpunkCardAstCompiler::compile()` returns it
     * @return array{astKeywords: list<string>, astGenres: list<string>, astVerbs: list<string>}
     */
    public static function of(array $artifact): array
    {
        $lines = \is_array($artifact['lines'] ?? null) ? $artifact['lines'] : [];
        $found = ['keywords' => [], 'named' => [], 'verbs' => []];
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
            self::VERBS => self::sorted([...$found['verbs'], ...array_map(
                static fn (string $keyword): string => self::ON_KEYWORD.$keyword,
                $found['named'],
            )]),
        ];
    }

    /**
     * The keyword an effect on a keyword is about (`on_go_solo` → `go_solo`), or null for a verb.
     */
    public static function keywordOf(string $does): ?string
    {
        return str_starts_with($does, self::ON_KEYWORD) ? substr($does, \strlen(self::ON_KEYWORD)) : null;
    }

    /** @param array{keywords: list<string>, named: list<string>, verbs: list<string>} $found */
    private static function walk(mixed $node, array &$found): void
    {
        if (!\is_array($node)) {
            return;
        }
        if (\is_string($node['keyword'] ?? null)) {
            $found[self::carries($node) ? 'keywords' : 'named'][] = $node['keyword'];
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
     * Does this node, which names a keyword, make the card CARRY it (ADR 0549)? A trigger keyword at the head of a
     * line (`kind: keyword`), or an instruction by which the card gives the keyword to itself.
     *
     * @param array<mixed> $node
     */
    private static function carries(array $node): bool
    {
        if (($node['kind'] ?? null) === 'keyword') {
            return true;
        }
        $verb = $node['verb'] ?? null;
        $receiver = \is_string($verb) ? (self::SELF_GIVEN[$verb] ?? null) : null;

        return ($node['kind'] ?? null) === 'instruction' && $receiver !== null
            && \is_array($node[$receiver] ?? null) && ($node[$receiver]['ref'] ?? null) === 'this';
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

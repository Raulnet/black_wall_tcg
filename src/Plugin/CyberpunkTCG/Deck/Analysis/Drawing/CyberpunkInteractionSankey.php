<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Build\Interaction\CyberpunkBuildInteractions;

/**
 * The nodes and the links of the Sankey of a Cyberpunk deck's interactions — cyberpunk E7/2.2 (ADR 0651, ADR 0652,
 * ADR 0653, ADR 0655, ADR 0656). Pure: it receives what {@see CyberpunkBuildInteractions} serves (the deck's
 * interaction graph, `document/deck-analyse/interactions.md#graphe`) and returns what `d3-sankey` 0.12.3
 * (`public/lib/d3-sankey/`) places, so that the browser derives nothing from the graph.
 *
 * - **Three imposed columns**: 0, what provides (the cards, then the rules); 1, every key of the graph, in the
 *   served order, a key nothing provides and a key against the opponent included, marked by their sign and their
 *   word; 2, the cards that demand. The browser aligns a node by its `column` (`nodeAlign`) and keeps the served
 *   order (`nodeSort(null)`): without it, a key without a provider would be pushed to the first column.
 * - **A card that provides and demands is two nodes**, one on each side: the graph never links a card to a card, so
 *   no link loops back and the library's « circular link » never throws.
 * - **Every link has the same value** (ADR 0651): a card is as high as the keys it touches; its copies are written
 *   in its label (« ×3 »), never in a width.
 * - **A link says how it was read**: `text` (a card's text, every demand), `printed` (a provision by a printed
 *   characteristic only, drawn dashed — the line and the word, never the colour alone, ADR 0652), `rule`.
 * - **No number of its own** (ADR 0656): the accessible label says what it shows, and a sentence points to the table
 *   of supply and demand and to the matrix, which carry the same links in text.
 */
final readonly class CyberpunkInteractionSankey
{
    public const int PROVIDES = 0;

    public const int KEYS = 1;

    public const int DEMANDS = 2;

    public const string TEXT = 'text';

    public const string PRINTED = 'printed';

    public const string RULE = 'rule';

    /**
     * @param array<string, mixed> $served what `CyberpunkBuildInteractions::of()` returns
     *
     * @return array{nodes: list<array<string, mixed>>, links: list<array<string, mixed>>, label: string, see: string}
     */
    public function sankey(array $served): array
    {
        $edges = array_values(array_filter($served['edges'] ?? [], 'is_array'));
        $keys = array_values(array_filter($served['keys'] ?? [], 'is_array'));
        $rules = array_values(array_filter($served['rules'] ?? [], 'is_array'));
        $cards = array_values(array_filter($served['cards'] ?? [], 'is_array'));
        $providing = self::ends($edges, 'provides', 'from');
        $demanding = self::ends($edges, 'demands', 'to');
        $left = array_values(array_filter($cards, static fn (array $card): bool => isset($providing[$card['id']])));
        $right = array_values(array_filter($cards, static fn (array $card): bool => isset($demanding[$card['id']])));
        $nodes = [
            ...array_map(static fn (array $card): array => self::card($card, self::PROVIDES), $left),
            ...array_map(self::rule(...), $rules),
            ...array_map(self::key(...), $keys),
            ...array_map(static fn (array $card): array => self::card($card, self::DEMANDS), $right),
        ];
        $known = array_flip(array_column($nodes, 'id'));
        $links = array_values(array_filter(
            array_map(self::link(...), $edges),
            static fn (array $link): bool => isset($known[$link['source']], $known[$link['target']]),
        ));

        return [
            'nodes' => $nodes,
            'links' => $links,
            'label' => self::label(\count($left), \count($rules), \count($keys), \count($right), \count($links)),
            'see' => 'The same links are written in the table of what the deck demands and provides, and in the '
                . 'matrix of cards and keys.',
        ];
    }

    /**
     * The id of a card node on one side: the served `card:{id}`, prefixed by its side, so that a card that provides
     * and demands is two nodes.
     */
    public static function cardId(string $served, int $column): string
    {
        return (self::PROVIDES === $column ? 'provides:' : 'demands:') . $served;
    }

    /**
     * @param array<string, mixed> $card a served card node
     *
     * @return array<string, mixed>
     */
    private static function card(array $card, int $column): array
    {
        $copies = (int) ($card['copies'] ?? 0);

        return [
            'id' => self::cardId((string) $card['id'], $column),
            'kind' => 'card',
            'column' => $column,
            'card' => (string) $card['id'],
            'name' => (string) ($card['name'] ?? ''),
            'copies' => $copies,
            'label' => ($card['name'] ?? '') . ' ×' . $copies,
            'legend' => 'legends' === ($card['section'] ?? null),
            'path' => $card['path'] ?? null,
            'preview' => $card['preview'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $rule a served rule node
     *
     * @return array<string, mixed>
     */
    private static function rule(array $rule): array
    {
        return [
            'id' => (string) $rule['id'],
            'kind' => 'rule',
            'column' => self::PROVIDES,
            'rule' => (string) $rule['rule'],
            'label' => 'rule ' . $rule['rule'],
            'title' => (string) ($rule['label'] ?? ''),
            'path' => isset($rule['path']) ? (string) $rule['path'] : null,
        ];
    }

    /**
     * A key with its mark: a key against the opponent has its word, a key nothing provides its sign « ∅ » and its
     * word — the same words as the table of supply and demand and the graph's legend.
     *
     * @param array<string, mixed> $key a served key node
     *
     * @return array<string, mixed>
     */
    private static function key(array $key): array
    {
        $flag = match (true) {
            true === ($key['rival'] ?? false) => CyberpunkSupplyDemandTable::RIVAL,
            true === ($key['unfed'] ?? false) => CyberpunkSupplyDemandTable::UNFED,
            default => null,
        };

        return [
            'id' => (string) $key['id'],
            'kind' => 'key',
            'column' => self::KEYS,
            'key' => (string) $key['key'],
            'label' => (string) $key['label'],
            'flag' => $flag,
            'sign' => CyberpunkSupplyDemandTable::UNFED === $flag ? '∅' : null,
            'word' => match ($flag) {
                CyberpunkSupplyDemandTable::RIVAL => 'against the opponent',
                CyberpunkSupplyDemandTable::UNFED => 'nothing in the deck provides it',
                default => null,
            },
        ];
    }

    /**
     * A served edge as a link: a provision leaves its card's left node or its rule, a demand reaches its card's
     * right node.
     *
     * @param array<string, mixed> $edge
     *
     * @return array{source: string, target: string, value: int, kind: string}
     */
    private static function link(array $edge): array
    {
        $from = (string) ($edge['from'] ?? '');
        $to = (string) ($edge['to'] ?? '');
        $origins = (array) ($edge['origins'] ?? []);
        if ('demands' === ($edge['role'] ?? null)) {
            $to = self::cardId($to, self::DEMANDS);

            return ['source' => $from, 'target' => $to, 'value' => 1, 'kind' => self::TEXT];
        }
        if (str_starts_with($from, 'rule:')) {
            return ['source' => $from, 'target' => $to, 'value' => 1, 'kind' => self::RULE];
        }

        return [
            'source' => self::cardId($from, self::PROVIDES),
            'target' => $to,
            'value' => 1,
            'kind' => \in_array('text', $origins, true) ? self::TEXT : self::PRINTED,
        ];
    }

    /**
     * The served node ids at one end of the edges of one role.
     *
     * @param list<array<mixed>> $edges
     *
     * @return array<string, true>
     */
    private static function ends(array $edges, string $role, string $end): array
    {
        $ends = [];
        foreach ($edges as $edge) {
            if ($role === ($edge['role'] ?? null)) {
                $ends[(string) ($edge[$end] ?? '')] = true;
            }
        }

        return $ends;
    }

    private static function label(int $left, int $rules, int $keys, int $right, int $links): string
    {
        return 'Sankey of the deck\'s interactions: on the left, ' . self::count($left, 'card') . ' and '
            . self::count($rules, 'rule') . ' that provide; in the middle, ' . self::count($keys, 'key')
            . '; on the right, ' . self::count($right, 'card') . ' that demand; ' . self::count($links, 'link')
            . ' of the same width.';
    }

    private static function count(int $n, string $word): string
    {
        return $n . ' ' . $word . (1 === $n ? '' : 's');
    }
}

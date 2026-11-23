<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **The nodes and the fragments of one artifact, read from the artifact itself** (one-piece E4/4.2): every object
 * that carries `resolved` is a node, every entry of an `_unparsed` is a fragment. Read from the tree and not from the
 * diagnostics, because the first report is read on `resolved` (`4.2`): a node `resolved: false` does not always have
 * an `unresolved` diagnostic of its own — the assembler reports the CAUSE, not every ancestor it makes unresolved
 * (`document/ast/assembler.md#diagnostics`).
 *
 * A node's kind is the key that holds it in the schema: an effect sits in `text` or `trigger`, an instruction in
 * `instructions` (or a cost action's `instruction`, or a `choices` branch — an alternative's options), a selector in
 * `target`, `recipient`, `actor`, `subject`, `object`, a cause's `agent`, a count's `counted` or `plus` (1.9), a
 * selector's `any` branch (1.9), or the `of` of a
 * `CardValue` or a `CardEffect`, a filter in `filters` or a `FilterAny`'s `any`, a cost in `cost`, a condition in
 * `condition`, `event` or `operands`, the replaced event of a replacement in `replaces`; the effect of a card
 * (`CardEffect`) is `card_effect` wherever it sits. Every key of `CardAst.schema.json` that holds a node is here —
 * a test holds it on the schema —, so no node is ever reported under a raw key.
 */
final class ArtifactNodes
{
    public const SECTIONS = ['text', 'trigger'];

    public const KINDS = [
        'instructions' => 'instruction', 'instruction' => 'instruction', 'choices' => 'instruction',
        'target' => 'selector', 'recipient' => 'selector', 'subject' => 'selector', 'object' => 'selector',
        'actor' => 'selector', 'agent' => 'selector', 'counted' => 'selector', 'plus' => 'selector',
        'oneOf' => 'selector', 'givenTo' => 'selector',
        'of' => 'selector', 'filters' => 'filter', 'any' => 'filter', 'cost' => 'cost', 'condition' => 'condition',
        'event' => 'condition', 'operands' => 'condition', 'unless' => 'condition', 'until' => 'condition',
        'replaces' => 'replaced_event', 'unlessCost' => 'cost', 'granted' => 'granted_effect',
    ];
    public const CARD_EFFECT = 'card_effect';
    private const SKIPPED = ['source', '_unparsed'];

    /** @var list<ReportNode> in post-order: a node comes after the nodes it holds */
    public array $nodes = [];

    /** @var list<ReportNode> one per `_unparsed` fragment, its node being the object that holds it */
    public array $fragments = [];

    /** @param array<string, mixed> $artifact */
    public function __construct(array $artifact)
    {
        foreach (self::SECTIONS as $section) {
            foreach ((array) ($artifact[$section] ?? []) as $effect) {
                if (\is_array($effect)) {
                    $this->walk($effect, $section, 'effect', null);
                }
            }
        }
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<string> the ids of the subtree, its own included
     */
    private function walk(array $node, string $section, string $kind, ?string $holder): array
    {
        $id = \is_string($node['id'] ?? null) ? $node['id'] : null;
        $here = $id ?? $holder;
        $kind = \array_key_exists('window', $node) && \array_key_exists('of', $node) ? self::CARD_EFFECT : $kind;
        // `any` holds the filters of a `FilterAny`, or (schema 1.9) the branches of a selector, with their categories.
        $kind = $kind === 'filter' && \array_key_exists('categories', $node) ? 'selector' : $kind;
        foreach ((array) ($node['_unparsed'] ?? []) as $fragment) {
            $this->fragments[] = new ReportNode($section, $here, $kind, false, (array) $fragment, []);
        }
        $below = [];
        foreach ($node as $key => $value) {
            if (\is_array($value) && !\in_array($key, self::SKIPPED, true)) {
                array_push($below, ...$this->children($value, $section, self::KINDS[$key] ?? (string) $key, $here));
            }
        }
        if (\array_key_exists('resolved', $node)) {
            $category = \array_key_exists('category', $node) && $node['category'] === null;
            $this->nodes[] = new ReportNode(
                $section,
                $id ?? $holder,
                $kind,
                $node['resolved'] !== false,
                \is_array($node['source'] ?? null) ? $node['source'] : null,
                $below,
                $id === null,
                $category,
            );
        }

        return $id === null ? $below : [$id, ...$below];
    }

    /**
     * A list (of nodes, or of `choices` branches that are lists themselves) is walked through; an object is a child.
     *
     * @param array<mixed> $value
     *
     * @return list<string>
     */
    private function children(array $value, string $section, string $kind, ?string $holder): array
    {
        if (!array_is_list($value)) {
            return $this->walk($value, $section, $kind, $holder);
        }
        $ids = [];
        foreach ($value as $item) {
            if (\is_array($item)) {
                array_push($ids, ...$this->children($item, $section, $kind, $holder));
            }
        }

        return $ids;
    }
}

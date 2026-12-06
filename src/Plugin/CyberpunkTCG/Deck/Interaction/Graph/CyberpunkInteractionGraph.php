<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

/**
 * The interaction graph of one deck — cyberpunk E5/2.10, `document/deck-analyse/interactions.md#graphe`.
 *
 * Three kinds of nodes — keys, cards, rules — and edges provider → key → demander, never card → card. Every list is
 * in a deterministic order: keys by the vocabulary's family order then by key, cards Legends first then by name,
 * rules by number, edges by their ends. Two lists stay outside the drawing and are named: `selfContained`, the
 * demands a card feeds by itself and no rule feeds (the discard read by the card that discards, ADR 0600), and
 * `unread`, what the CardAst does not let the index read.
 */
final readonly class CyberpunkInteractionGraph
{
    /**
     * @param list<CyberpunkGraphKeyNode>               $keys
     * @param list<CyberpunkGraphCardNode>              $cards
     * @param list<CyberpunkGraphRuleNode>              $rules
     * @param list<CyberpunkGraphEdge>                  $edges
     * @param list<array{card: string, key: string, printed: string}>                 $selfContained
     * @param list<array{card: string, reason: string, key: string, printed: string, need: string}> $unread
     */
    public function __construct(
        public array $keys,
        public array $cards,
        public array $rules,
        public array $edges,
        public array $selfContained,
        public array $unread,
    ) {
    }

    /** @return array<string, int> nodes by kind, keys by state, edges by role */
    public function counts(): array
    {
        $rival = \count(array_filter($this->keys, static fn (CyberpunkGraphKeyNode $key): bool => $key->rival));
        $unfed = \count(array_filter($this->keys, static fn (CyberpunkGraphKeyNode $key): bool => $key->unfed()));
        $provides = \count(array_filter(
            $this->edges,
            static fn (CyberpunkGraphEdge $edge): bool => CyberpunkGraphEdge::PROVIDES === $edge->role,
        ));

        return [
            'nodes' => \count($this->keys) + \count($this->cards) + \count($this->rules),
            'keys' => \count($this->keys),
            'fed_keys' => \count($this->keys) - $rival - $unfed,
            'unfed_keys' => $unfed,
            'rival_keys' => $rival,
            'cards' => \count($this->cards),
            'rules' => \count($this->rules),
            'edges' => \count($this->edges),
            'provides' => $provides,
            'demands' => \count($this->edges) - $provides,
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'keys' => array_map(static fn (CyberpunkGraphKeyNode $node): array => $node->toArray(), $this->keys),
            'cards' => array_map(static fn (CyberpunkGraphCardNode $node): array => $node->toArray(), $this->cards),
            'rules' => array_map(static fn (CyberpunkGraphRuleNode $node): array => $node->toArray(), $this->rules),
            'edges' => array_map(static fn (CyberpunkGraphEdge $edge): array => $edge->toArray(), $this->edges),
            'self_contained' => $this->selfContained,
            'unread' => $this->unread,
            'counts' => $this->counts(),
        ];
    }
}

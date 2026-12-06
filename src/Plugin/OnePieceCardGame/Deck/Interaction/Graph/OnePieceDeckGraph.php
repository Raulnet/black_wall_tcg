<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

/**
 * The interaction graph of ONE deck — one-piece E8/2.3, built by
 * {@see \App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceDeckInteractions}, documented in
 * `document/deck-analyse/interactions.md#graphe`.
 *
 * Three kinds of nodes — the keys, the cards a key touches, the rules that feed a key (ADR 0610) — and one edge per
 * end of a key in a role: provider → key, key → demander. `$cards` holds every card of the deck, the Leader first,
 * each with its copies, touched or not; `$aside` what the deck asks for that is not an edge, with its reason;
 * `$outside` the numbers the compiler does not read whole (`partial`, `unread`, `no_artifact`), in no key.
 * Not measured (`$reason` says why) when the artifacts or the effect index are not on disk.
 */
final readonly class OnePieceDeckGraph
{
    /**
     * @param list<OnePieceGraphCard>  $cards
     * @param list<OnePieceGraphKey>   $keys
     * @param array<string, string>    $rules   rule number => its screen label, sorted
     * @param list<OnePieceGraphAside> $aside
     * @param array<string, string>    $outside number => its state in the compiler's ledger
     */
    public function __construct(
        public ?string $reason,
        public string $leader,
        public array $cards = [],
        public array $keys = [],
        public array $rules = [],
        public array $aside = [],
        public array $outside = [],
    ) {
    }

    public function isMeasured(): bool
    {
        return null === $this->reason;
    }

    /**
     * The nodes: keys, cards a key touches, rules.
     *
     * @return array{keys: int, cards: int, rules: int}
     */
    public function nodes(): array
    {
        $cards = [];
        foreach ($this->keys as $key) {
            foreach ([...$key->providers, ...$key->demanders] as $edge) {
                if (OnePieceGraphEdge::RULE !== $edge->by) {
                    $cards[$edge->node] = true;
                }
            }
        }

        return ['keys' => \count($this->keys), 'cards' => \count($cards), 'rules' => \count($this->rules)];
    }

    /** The edges: one per end of a key in a role. */
    public function edges(): int
    {
        return array_sum(array_map(
            static fn (OnePieceGraphKey $k): int => \count($k->providers) + \count($k->demanders),
            $this->keys,
        ));
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'status' => $this->isMeasured() ? 'measured' : 'not_measured',
            'reason' => $this->reason,
            'leader' => $this->leader,
            'nodes' => $this->nodes(),
            'edges' => $this->edges(),
            'cards' => array_map(static fn (OnePieceGraphCard $c): array => $c->payload(), $this->cards),
            'keys' => array_map(static fn (OnePieceGraphKey $k): array => $k->payload(), $this->keys),
            'rules' => $this->rules,
            'aside' => array_map(static fn (OnePieceGraphAside $a): array => $a->payload(), $this->aside),
            'outside' => $this->outside,
        ];
    }
}

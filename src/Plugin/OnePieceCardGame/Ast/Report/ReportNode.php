<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * One node of an artifact as {@see ArtifactNodes} reads it (one-piece E4/4.2) — or one `_unparsed` fragment, then
 * `source` is the fragment and `node` the object that holds it.
 *
 * `node` is the node's id; a node without one (a filter, the object of some conditions) carries the id of the
 * nearest node that holds it, and `anonymous` says so — the assembler reports it there too.
 */
final readonly class ReportNode
{
    /**
     * @param array<mixed>|null $source
     * @param list<string>      $below  the ids of the nodes it holds
     */
    public function __construct(
        public string $section,
        public ?string $node,
        public string $kind,
        public bool $resolved,
        public ?array $source,
        public array $below,
        public bool $anonymous = false,
        public bool $withoutCategory = false,
    ) {
    }

    public function text(): string
    {
        return \is_string($this->source['text'] ?? null) ? $this->source['text'] : '';
    }

    public function start(): int
    {
        return \is_int($this->source['start'] ?? null) ? $this->source['start'] : \PHP_INT_MAX;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **What the imperative reader read at the head of a span** (one-piece E4/2.5): the `Instruction` node in the exact
 * shape of `CardAst.schema.json` 1.1 (every field present, keys in the schema's order), the index after its last read
 * token, and the anaphoras among its selectors — `refersTo` left `null`, which only a reader that knows the earlier
 * selectors can fill.
 */
final readonly class ReadImperative
{
    /**
     * @param array<string, mixed>        $node
     * @param array<string, AnaphoraKind> $anaphora selector id => its kind
     */
    public function __construct(
        public array $node,
        public int $end,
        public array $anaphora = [],
    ) {
    }

    /**
     * The same reading with text left after it: the source extended over it, the fragment in `_unparsed`, the node
     * unresolved.
     *
     * @param array{text: string, start: int, end: int} $remainder
     * @param array{text: string, start: int, end: int} $source    the instruction's whole source, remainder included
     */
    public function withRemainder(array $remainder, array $source, int $end): self
    {
        $node = $this->node;
        $node['source'] = $source;
        $node['resolved'] = false;
        $node['_unparsed'] = [...($node['_unparsed'] ?? []), $remainder];

        return new self(InstructionNode::ordered($node), $end, $this->anaphora);
    }

    /** Whether a verb was read (resolved or not, with or without text left). */
    public function hasVerb(): bool
    {
        return $this->node['verb'] !== null;
    }
}

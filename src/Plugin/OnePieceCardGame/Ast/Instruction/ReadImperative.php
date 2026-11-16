<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **What a reader read at the head of a span** (one-piece E4/2.5, extended by E4/2.4): the `Instruction` node in the
 * exact shape of `CardAst.schema.json` 1.1 (every field present, keys in the schema's order), the index after its last
 * read token, and the anaphoras among its selectors — `refersTo` left `null`, which only a reader that knows the
 * earlier selectors can fill. `$node['resolved']` is false while an anaphora is open; `$read` says whether everything
 * BUT the anaphoras was read, so that the instruction parser can resolve the node once it has found the referents.
 */
final readonly class ReadImperative
{
    /**
     * @param array<string, mixed>        $node
     * @param array<string, AnaphoraKind> $anaphora selector id => its kind
     * @param list<ReadImperative>        $options  for an ALTERNATIVE (E4/2.4.2), each option as read, in order
     */
    public function __construct(
        public array $node,
        public int $end,
        public array $anaphora = [],
        public bool $read = false,
        public array $options = [],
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

        return new self(InstructionNode::ordered($node), $end, $this->anaphora, false, $this->options);
    }

    /**
     * The same node, changed by the caller (a condition set, a source extended, the anaphoras resolved), with the
     * flag it computed.
     *
     * @param array<string, mixed>        $node
     * @param array<string, AnaphoraKind> $anaphora the anaphoras still open
     */
    public function with(array $node, array $anaphora, bool $read): self
    {
        return new self(InstructionNode::ordered($node), $this->end, $anaphora, $read, $this->options);
    }

    /** Whether a verb was read (resolved or not, with or without text left). */
    public function hasVerb(): bool
    {
        return $this->node['verb'] !== null;
    }
}

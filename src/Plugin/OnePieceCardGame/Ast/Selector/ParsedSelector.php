<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **What the selector parser read at the head of a span** (one-piece E4/2.3, `document/ast/selector.md`).
 *
 * - `$reading` — what the span opens ({@see SelectorReading});
 * - `$consumed` — how many tokens of the span were read, ZONE INCLUDED: the caller resumes at that index;
 * - `$node` — the `Selector` node, in the exact shape of `CardAst.schema.json` 1.1 (every field present), for a
 *   `Selection` or a `Count`; null otherwise. Its `refersTo` is always null: see `$anaphora`;
 * - `$zone`, `$direction` — the `ZoneRef` read in the group or as the group, and the `zones.json` direction it was
 *   printed with (`source`, `destination`, `location`, or null when no preposition was printed). The direction is
 *   not a value of the artifact but the FIELD that holds the zone: a `location` zone is already in `$node['zone']`; a
 *   `source` or `destination` zone is NOT, and the caller sets it as `Instruction.from` or `Instruction.to`;
 * - `$owner` — for a `Determiner`, the owner it reads;
 * - `$anaphora` — set when the node is an anaphora (`it`, `the rest`, `that card`): the schema then requires
 *   `refersTo`, which only the caller can fill ({@see self::withReferent()});
 * - `$possessive` — the group ended on the possessive `'s` (`your Leader's`): what it owns follows;
 * - `$candidates` — for a form the lexicon declares ambiguous and the position could not decide, every candidate;
 * - `$filters` — for a `Filter` reading (`the {Navy} type` after `has`), the `Filter` nodes read;
 * - `$effect` — the EFFECT the group possesses (`this card's [Main] effect`, E4/2.4.2): the window keyword printed
 *   before it, whether nothing else is printed (`plain`), the group's resolution without it, the possessor's source
 *   and the whole source. The node keeps the effect in `_unparsed`, unresolved: only a verb's reader, which knows the
 *   effect is its object, makes it a `CardEffect`;
 * - `$possessor` — for a possessive group, its source without the suffix (`this card`): the card itself, which a
 *   verb that reads what follows (`treat this card's name as`) takes as its target.
 */
final readonly class ParsedSelector
{
    /**
     * The key a node carries while its participle anaphora waits for the assembler (`the revealed card`, E4/2.3.2):
     * the verb and the participle's source. Never in an artifact — `ParticipleAnaphora` sets `refersTo` and removes
     * it.
     */
    public const PARTICIPLE = '_participle';

    /**
     * The key a node carries when it is a bare plural (`blue Events`, E4/2.3.2): whether it means every card is the
     * clause's to say. Never in an artifact — `BarePlural` writes `all` implicit or nothing, and removes it.
     */
    public const BARE_PLURAL = '_barePlural';

    /**
     * @param array<string, mixed>|null $node
     * @param array<string, mixed>|null $zone
     * @param list<LexiconEntry>        $candidates
     * @param list<array<string, mixed>> $filters    for a `Filter` reading, the filters read
     * @param array<string, mixed>|null  $effect     the effect the group possesses
     * @param array{text: string, start: int, end: int}|null $possessor a possessive group's source without its suffix
     */
    public function __construct(
        public SelectorReading $reading,
        public int $consumed,
        public string $section,
        public ?array $node = null,
        public ?array $zone = null,
        public ?string $direction = null,
        public ?string $owner = null,
        public ?AnaphoraKind $anaphora = null,
        public bool $possessive = false,
        public array $candidates = [],
        public array $filters = [],
        public ?array $effect = null,
        public ?array $possessor = null,
    ) {
    }

    /** @param list<LexiconEntry> $candidates */
    public static function none(string $section, array $candidates = []): self
    {
        return new self(SelectorReading::None, 0, $section, candidates: $candidates);
    }

    /** Whether a node was read, resolved, with no text left. */
    public function isFullyResolved(): bool
    {
        return $this->node !== null && $this->node['resolved'] === true && !isset($this->node['_unparsed']);
    }

    /**
     * The node with its anaphora resolved: `refersTo` set to the identifier of the earlier selector the caller found.
     *
     * @return array<string, mixed>
     */
    public function withReferent(string $referent): array
    {
        if ($this->node === null) {
            throw new \LogicException('No selector node to resolve.');
        }

        return [...$this->node, 'refersTo' => $referent];
    }

    /**
     * The same reading, its node extended over tokens the CALLER knows belong to the group (a participle the
     * instruction parser places: `1 DON!! card placed during your DON!! Phase`), kept as `_unparsed`. The tokens are
     * the ones that follow the consumed span, in order; leading white space is kept in the source, not in the
     * fragment. Resolution is unchanged: the caller says the text is the group's, not that it was read. With a
     * `$filter`, the caller READ those tokens (one-piece E4/5.1.25: `placed during your DON!! Phase`, the filter
     * `past_event` and its phase): the filter is added to the node's instead of the fragment.
     *
     * @param list<Token>               $tokens
     * @param array<string, mixed>|null $filter
     */
    public function withRemainder(array $tokens, ?array $filter = null): self
    {
        if ($this->node === null || $tokens === []) {
            return $this;
        }
        $stream = new TokenStream($tokens);
        $first = $stream->nextWord(0);
        $last = \count($tokens) - 1;
        while ($last >= 0 && $tokens[$last]->kind === TokenKind::Space) {
            --$last;
        }
        if ($first === null || $last < $first) {
            return $this;
        }
        $node = $this->node;
        $remainder = $stream->source($first, $last);
        $node['source'] = [
            'text' => $node['source']['text'] . $stream->source(0, $last)['text'],
            'start' => $node['source']['start'],
            'end' => $remainder['end'],
        ];
        if ($filter === null) {
            $node['_unparsed'] = [...($node['_unparsed'] ?? []), $remainder];
        } else {
            $node['filters'] = [...(array) $node['filters'], $filter];
        }

        return new self(
            $this->reading,
            $this->consumed + $last + 1,
            $this->section,
            self::ordered($node),
            $this->zone,
            $this->direction,
            $this->owner,
            $this->anaphora,
            $this->possessive,
            $this->candidates,
            $this->filters,
            $this->effect,
            $this->possessor,
        );
    }

    /**
     * The node's keys in the schema's order.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    public static function ordered(array $node): array
    {
        $order = ['id', 'source', 'resolved', '_unparsed', 'quantity', 'owner', 'categories', 'filters', 'total',
            'distinct', 'any', 'oneOf', 'givenTo', 'battle', 'zone', 'refersTo', self::PARTICIPLE, self::BARE_PLURAL];
        $ordered = [];
        foreach ($order as $key) {
            if (\array_key_exists($key, $node)) {
                $ordered[$key] = $node[$key];
            }
        }

        return $ordered;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A condition → a `Condition` node** (one-piece E4/2.4, `document/ast/instruction.md#condition`): `If you have 2 or
 * less Life cards`, `If your Leader has the {Animal Kingdom Pirates} type`, two of them joined by `and` / `or`.
 *
 * A LEAF is a subject (a noun group, a player included), a predicate of `predicates.json`, and what the predicate
 * reads of the subject: a noun group or a count (`2 or less Life cards`), or ONE filter (`the {X} type`). The
 * `predicate_negation` fold's marker before the predicate (`don't have`, `do not have`, `do not` alone for `did`)
 * makes the leaf `negated` (E4/1.4.2). A predicate printed before its subject (`there is …`) is read the inverted
 * way. Two leaves joined by a connector `and` or `or` make a COMPOUND. The span is read whole: what no leaf reads goes to the `_unparsed` of the node, which is then
 * unresolved. The `if` that opens the span is in the node's source, not a part of it.
 *
 * Identifiers: the node is the id given (`t0.i1.c`), a leaf's subject `{id}.subject` and object `{id}.object`; the
 * operands of a compound are `{id}.c0`, `{id}.c1`… No word of a language is written here.
 */
final readonly class ConditionReader
{
    private const DID = 'did';
    /**
     * The predicate of a possessive subject followed by a filter form that prints the verb itself
     * (`your Leader's type includes "X"`, 2.4.3.1): the filter form consumes the printed `includes`.
     */
    private const INCLUDES = 'includes';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private string $language,
    ) {
    }

    /**
     * Reads the whole span as one condition.
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    public function read(TokenSpan $stream, string $id, string $section): array
    {
        $from = $stream->skipSpace(0);
        $end = $stream->trimEnd($from, $stream->count());
        $if = $this->vocabulary->match('if', $stream, $from);
        $at = $if === null ? $from : $stream->skipSpace($if[0]);
        $leaves = [];
        $operator = null;
        $anaphora = [];
        $leaf = $this->leaf($stream, $at, "{$id}.c0", $section, true);
        while ($leaf !== null) {
            $leaves[] = $leaf[0];
            $anaphora += $leaf[2];
            $at = $stream->skipSpace($leaf[1]);
            $joined = $this->vocabulary->match('and', $stream, $at) ?? $this->vocabulary->match('or', $stream, $at);
            $leaf = $joined === null || ($operator !== null && $operator !== $joined[1]) ? null
                : $this->leaf($stream, $stream->skipSpace($joined[0]), "{$id}.c" . \count($leaves), $section, false);
            $leaf = $leaf !== null && $leaf[0]['predicate'] !== null ? $leaf : null;
            $operator = $leaf === null ? $operator : $joined[1] ?? null;
        }
        if ($operator === null && $leaves !== []) {
            [$leaves[0], $anaphora] = self::renamed($leaves[0], $anaphora, "{$id}.c0", $id);
        }

        return [$this->node($stream, $leaves, $operator, $id, $from, $at, $end), $anaphora];
    }

    /**
     * The leaves as the condition node: one leaf, or a compound; what is left up to the end in `_unparsed`.
     *
     * @param list<array<string, mixed>> $leaves
     *
     * @return array<string, mixed>
     */
    private function node(
        TokenSpan $stream,
        array $leaves,
        ?string $operator,
        string $id,
        int $from,
        int $at,
        int $end,
    ): array {
        $source = $stream->source($from, max($end, $from + 1));
        $left = $at < $end ? [$stream->source($at, $end)] : [];
        if ($leaves === []) {
            return ['id' => $id, 'source' => $source, 'resolved' => false, '_unparsed' => [$source], 'subject' => null,
                'predicate' => null, 'verb' => null, 'negated' => false, 'object' => null, 'cause' => null];
        }
        if ($operator === null) {
            $node = [...$leaves[0], 'source' => $source];
        } else {
            $resolved = array_filter($leaves, static fn (array $leaf): bool => $leaf['resolved'] !== true) === [];
            $node = ['id' => $id, 'source' => $source, 'resolved' => $resolved, 'operator' => $operator,
                'operands' => $leaves];
        }
        if ($left !== [] && $operator !== null) {
            $last = \count($leaves) - 1;
            $node['operands'][$last] = self::ordered([...$leaves[$last], 'resolved' => false,
                '_unparsed' => [...($leaves[$last]['_unparsed'] ?? []), ...$left]]);
            $node['resolved'] = false;
        } elseif ($left !== []) {
            $node['_unparsed'] = [...($node['_unparsed'] ?? []), ...$left];
            $node['resolved'] = false;
        }

        return self::ordered($node);
    }

    /**
     * A leaf at `$at`: the node, the index after it, its anaphoras; `null` when no subject opens there. Only the
     * FIRST leaf may be inverted: after `and`, a predicate with no subject before it has the first leaf's subject
     * elided (`has the {Dressrosa} type and is active`), which the schema 1.1 does not represent.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function leaf(TokenSpan $stream, int $at, string $id, string $section, bool $first): ?array
    {
        $subject = $this->selector($stream, $at, $id, 'subject', $section);
        if (!self::isGroup($subject)) {
            return $first ? $this->inverted($stream, $at, $id, $section) : null;
        }
        $anaphora = $subject->anaphora === null ? [] : [(string) $subject->node['id'] => $subject->anaphora];
        $last = $at + $subject->consumed;
        $resolved = $subject->isFullyResolved();
        $left = [];
        $predicate = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($last));
        $negated = $predicate !== null
            && $this->vocabulary->match('negation', $stream, $stream->skipSpace($last)) !== null;
        $second = $predicate === null ? null
            : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($predicate[0]));
        if ($predicate !== null && $predicate[1] === self::DID && $second !== null) {
            $left[] = $stream->source($stream->skipSpace($last), $predicate[0]);
            $predicate = $second;
        }
        $object = null;
        if ($predicate === null && $subject->possessive) {
            [$object, $end, $read] = $this->object($stream, $stream->skipSpace($last), $last, $id, $section);
            if ($object !== null && !isset($object['id'])) {
                [$last, $resolved, $predicate] = [$end, $resolved && $read, [$end, self::INCLUDES]];
            } else {
                $object = null;
            }
        } elseif ($predicate !== null) {
            $last = $predicate[0];
            [$object, $last, $read, $found] = $this->object($stream, $stream->skipSpace($last), $last, $id, $section);
            $resolved = $resolved && $read;
            $anaphora += $found;
        }
        $node = ['id' => $id, 'source' => $stream->source($at, $last), 'resolved' => $resolved && $predicate !== null
            && $left === [], 'subject' => $subject->node, 'predicate' => $predicate[1] ?? null, 'verb' => null,
            'negated' => $negated, 'object' => $object, 'cause' => null];
        if ($left !== []) {
            $node['_unparsed'] = $left;
        }

        return [self::ordered($node), $last, $anaphora];
    }

    /**
     * A leaf whose predicate is printed BEFORE its subject (`If there is a Character with a cost of 8 or more`, a form
     * of `is` that opens the leaf — the condition of existence): the predicate, then the subject; no object.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function inverted(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $predicate = $this->vocabulary->match('predicate', $stream, $at);
        if ($predicate === null) {
            return null;
        }
        $start = $stream->skipSpace($predicate[0]);
        $subject = $this->selector($stream, $start, $id, 'subject', $section);
        if (!self::isGroup($subject)) {
            return null;
        }
        $last = $start + $subject->consumed;
        $anaphora = $subject->anaphora === null ? [] : [(string) $subject->node['id'] => $subject->anaphora];
        $resolved = $subject->isFullyResolved() && ($subject->zone === null || $subject->direction === 'location');
        $node = ['id' => $id, 'source' => $stream->source($at, $last), 'resolved' => $resolved,
            'subject' => $subject->node, 'predicate' => $predicate[1], 'verb' => null,
            'negated' => $this->vocabulary->match('negation', $stream, $at) !== null, 'object' => null, 'cause' => null];

        return [self::ordered($node), $last, $anaphora];
    }

    /**
     * Whether a selector reading is a noun group a leaf can stand on: a selection or a count.
     *
     * @phpstan-assert-if-true !null $parsed->node
     */
    private static function isGroup(ParsedSelector $parsed): bool
    {
        return $parsed->node !== null
            && \in_array($parsed->reading, [SelectorReading::Selection, SelectorReading::Count], true);
    }

    /**
     * What the predicate reads: a noun group, a count, or one filter; nothing when none opens there.
     *
     * @return array{array<string, mixed>|null, int, bool, array<string, AnaphoraKind>}
     */
    private function object(TokenSpan $stream, int $at, int $last, string $id, string $section): array
    {
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $state = self::stateOnly($parsed);
        if ($state !== null) {
            return [$state, $at + $parsed->consumed, true, []];
        }
        if ($parsed->node !== null && \in_array($parsed->reading, [SelectorReading::Selection,
            SelectorReading::Count], true)) {
            $anaphora = $parsed->anaphora === null ? [] : [(string) $parsed->node['id'] => $parsed->anaphora];
            $zoneKept = $parsed->zone === null || $parsed->direction === 'location';
            [$node, $end] = $this->state($stream, $parsed->node, $at + $parsed->consumed);

            return [$node, $end, $parsed->isFullyResolved() && $zoneKept, $anaphora];
        }
        if ($parsed->reading === SelectorReading::Filter && \count($parsed->filters) === 1) {
            $filter = $parsed->filters[0];

            return [$filter, $at + $parsed->consumed, $filter['resolved'] === true, []];
        }

        return [null, $last, true, []];
    }

    /**
     * A card STATE alone after the predicate (`If this Character is rested`, 4.4.1): the selector parser reads it as
     * an epithet that opens a group, and no category follows; what the predicate reads is the `state` filter itself —
     * one filter, the object's other form (`ConditionLeaf.object`). `null` when the group holds anything else.
     *
     * @return array<string, mixed>|null
     */
    private static function stateOnly(ParsedSelector $parsed): ?array
    {
        $node = $parsed->node;
        if ($node === null || $parsed->reading !== SelectorReading::Selection || $parsed->zone !== null
            || $parsed->anaphora !== null || isset($node['_unparsed']) || $node['quantity'] !== null
            || $node['owner'] !== null || $node['categories'] !== [] || \count($node['filters']) !== 1) {
            return null;
        }
        $filter = $node['filters'][0];

        return $filter['filter'] === 'state' && $filter['resolved'] === true ? $filter : null;
    }

    /**
     * A card state printed after the object (`any DON!! cards given`): a `state` filter of the object, whose source
     * extends over it.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, int}
     */
    private function state(TokenSpan $stream, array $node, int $end): array
    {
        $at = $stream->skipSpace($end);
        $state = $this->vocabulary->match('state', $stream, $at);
        if ($state === null) {
            return [$node, $end];
        }
        $node['filters'][] = ['filter' => 'state', 'comparator' => null, 'value' => ['state' => $state[1]],
            'valueMax' => null, 'negated' => false, 'resolved' => true, 'source' => $stream->source($at, $state[0])];
        $node['source'] = $stream->between((int) $node['source']['start'], $stream->tokens[$state[0] - 1]->end);

        return [$node, $state[0]];
    }

    private function selector(TokenSpan $stream, int $at, string $id, string $role, string $section): ParsedSelector
    {
        return $this->selectors->parse($stream->slice($at, $stream->count()), $id, $role, $section, $this->language);
    }

    /**
     * A leaf read as the first operand, renamed (its subject, its object and their anaphoras with it) when no second
     * leaf follows: the condition is then the leaf itself.
     *
     * @param array<string, mixed>        $leaf
     * @param array<string, AnaphoraKind> $anaphora
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    private static function renamed(array $leaf, array $anaphora, string $from, string $to): array
    {
        $rename = static fn (string $id): string => str_starts_with($id, $from) ? $to . substr($id, \strlen($from)) : $id;
        $leaf['id'] = $to;
        foreach (['subject', 'object'] as $field) {
            if (\is_array($leaf[$field]) && isset($leaf[$field]['id'])) {
                $leaf[$field]['id'] = $rename((string) $leaf[$field]['id']);
            }
        }
        $renamed = [];
        foreach ($anaphora as $id => $kind) {
            $renamed[$rename((string) $id)] = $kind;
        }

        return [$leaf, $renamed];
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function ordered(array $node): array
    {
        $ordered = [];
        foreach (['id', 'source', 'resolved', '_unparsed', 'subject', 'predicate', 'verb', 'negated', 'object', 'cause',
            'operator', 'operands'] as $key) {
            if (\array_key_exists($key, $node)) {
                $ordered[$key] = $node[$key];
            }
        }

        return $ordered;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **The `Instruction` node of `CardAst.schema.json` 1.2, as an array** (one-piece E4/2.5 ; 1.2 : E4/1.2.1): every field present, at
 * `null` or `[]`, in the schema's order; `_unparsed` only when text was left, and the two fields of the schema 1.7
 * (`replacedPredicate`, `value`), the two of the 1.8 (`window`, `until`) and the nine of the 1.9 (`each`, `swapped`,
 * `chosen`, `amount`, `attribute`, `limit`, `insteadOf`, `actorOptional`, `optionalScope`) only when the text prints
 * them.
 */
final class InstructionNode
{
    private const ORDER = ['id', 'source', 'resolved', '_unparsed', 'link', 'optional', 'also', 'condition', 'actor',
        'verb',
        'predicate', 'replacedPredicate', 'target', 'recipient', 'from', 'to', 'zone', 'modifier', 'value', 'grants',
        'state', 'duration', 'circumstance', 'unless', 'unlessCost', 'until', 'phase', 'cause', 'name', 'window', 'each',
        'swapped', 'chosen', 'amount', 'attribute', 'limit', 'insteadOf', 'actorOptional', 'eachActor', 'optionalScope', 'granted', 'choices',
        '_additional', '_reorganized', '_insteadOf'];

    /**
     * An instruction with nothing read yet.
     *
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    public static function blank(string $id, array $source, ?string $link, bool $optional): array
    {
        return [
            'id' => $id, 'source' => $source, 'resolved' => false, 'link' => $link, 'optional' => $optional,
            'also' => false, 'condition' => null, 'actor' => null, 'verb' => null, 'predicate' => null, 'target' => null,
            'recipient' => null, 'from' => null, 'to' => null, 'zone' => null, 'modifier' => null, 'grants' => [],
            'state' => null, 'duration' => null, 'circumstance' => null, 'unless' => null, 'phase' => null,
            'cause' => null, 'name' => null, 'choices' => [],
        ];
    }

    /**
     * An instruction nothing of which could be read: its whole text in `_unparsed`.
     *
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    public static function unreadable(string $id, array $source, ?string $link, bool $optional): array
    {
        return self::ordered([...self::blank($id, $source, $link, $optional), '_unparsed' => [$source]]);
    }

    /**
     * A node moved under another identifier: every `id` equal to `$from` or under it renamed under `$to` (a subject
     * read as `t0.i0.target` that is the actor, `t0.i0.actor`).
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    public static function rehomed(array $node, string $from, string $to): array
    {
        foreach ($node as $key => $value) {
            if ($key === 'id' && \is_string($value) && ($value === $from || str_starts_with($value, "{$from}."))) {
                $node[$key] = $to . substr($value, \strlen($from));
            } elseif (\is_array($value)) {
                $node[$key] = self::rehomed($value, $from, $to);
            }
        }

        return $node;
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    public static function ordered(array $node): array
    {
        $ordered = [];
        foreach (self::ORDER as $key) {
            if (\array_key_exists($key, $node)) {
                $ordered[$key] = $node[$key];
            }
        }

        return $ordered;
    }
}

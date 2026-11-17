<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * ONE node of a CardAst artefact, read as the compiler wrote it — the narrowest typed reading the executor needs.
 *
 * <a id="un-noeud"></a>
 * The schema is NOT copied into one PHP class per node (`document/ast/schema.md` is the source): an `Effect`, an
 * `Instruction`, a `Selector`, a `Condition` are all this one wrapper, read by key. A getter answers `null` (or an
 * empty list) when the key is absent, null or of another type — the executor treats « not what I can read » as a gap,
 * it never guesses a default.
 *
 * `filled()` lists the keys that SAY something (neither null, nor `false`, nor an empty list): the executor's checks
 * compare them with the keys a verb may carry, so a field it does not read is named, never ignored.
 */
#[Draft]
final readonly class Node
{
    /** @param array<mixed> $data */
    public function __construct(public array $data)
    {
    }

    public function id(): ?string
    {
        return $this->string('id');
    }

    public function string(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    public function int(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        return is_int($value) ? $value : null;
    }

    public function node(string $key): ?self
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) && !array_is_list($value) ? new self($value) : null;
    }

    /** @return list<self> the objects of a list key, in order; anything else in the list is left out */
    public function nodes(string $key): array
    {
        $value = $this->data[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }
        $nodes = [];
        foreach ($value as $item) {
            if (is_array($item)) {
                $nodes[] = new self($item);
            }
        }

        return $nodes;
    }

    /** @return list<string> the strings of a list key, in order */
    public function strings(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /** @return list<string> the keys that say something, in the artefact's order */
    public function filled(): array
    {
        $keys = [];
        foreach ($this->data as $key => $value) {
            if (null !== $value && false !== $value && [] !== $value) {
                $keys[] = (string) $key;
            }
        }

        return $keys;
    }

    /**
     * The first node, at any depth, that the compiler did not resolve (`resolved` other than `true`) or that keeps
     * text it did not read (`_unparsed`): its id, or the id of its nearest parent that has one. Null when everything
     * under this node is read.
     */
    public function firstUnread(?string $parent = null): ?string
    {
        $here = $this->id() ?? $parent;
        $unread = (array_key_exists('resolved', $this->data) && true !== $this->data['resolved'])
            || [] !== ($this->data['_unparsed'] ?? []);
        if ($unread) {
            return $here ?? '?';
        }
        foreach ($this->data as $key => $value) {
            if ('source' === $key || !is_array($value)) {
                continue;
            }
            $found = array_is_list($value)
                ? self::firstInList($value, $here)
                : (new self($value))->firstUnread($here);
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }

    /** @param list<mixed> $items */
    private static function firstInList(array $items, ?string $parent): ?string
    {
        foreach ($items as $item) {
            $found = is_array($item) ? (new self($item))->firstUnread($parent) : null;
            if (null !== $found) {
                return $found;
            }
        }

        return null;
    }
}

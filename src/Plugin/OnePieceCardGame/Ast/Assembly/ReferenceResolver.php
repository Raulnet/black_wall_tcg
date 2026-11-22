<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **Every `Reference` of a node, given its target** (one-piece E4/3.1, ⚖️ E4-6): a name between brackets is resolved
 * against the card names of the corpus, a type between braces against its types, and the quoted text of a filter
 * `type_including` (« a type including "Whitebeard Pirates" », 2.4.3.1) against the types that include it — through
 * the {@see ReferenceCorpus} port. What the corpus does not carry keeps `target: null`: a DANGLING reference, which
 * {@see Diagnostics} reports. A reference's resolution changes no `resolved` flag: the reading is whole, it is the
 * corpus that lacks the name.
 */
final class ReferenceResolver
{
    private const NAME = 'name';
    /** The filters whose quoted text is INCLUDED in a type or a name (2.4.3.1, 2.1.2.1 — schema 1.9). */
    private const INCLUDING = ['type_including', 'name_including'];

    public function __construct(private readonly ReferenceCorpus $corpus)
    {
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    public function resolve(array $node): array
    {
        if (\array_key_exists('filter', $node) && \is_array($node['value'] ?? null)) {
            $including = \in_array($node['filter'] ?? null, self::INCLUDING, true);
            $node['value'] = $this->value($node['value'], $including);
            if (\is_array($node['value']['of'] ?? null)) {
                $node['value']['of'] = $this->resolve($node['value']['of']);
            }
        }
        if (\array_key_exists('verb', $node) && \is_array($node['name'] ?? null)) {
            // The name `treat_name_as` gives (E4/2.4.2): a reference of an instruction, not of a filter.
            $node['name'] = $this->value($node['name'], false);
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed'
                && ($key !== 'value' || \is_array($value['counted'] ?? null))) {
                // A `Count` under `value` (a quantity's, a modifier's — E4/5.1.17) holds a selector of its own.
                $node[$key] = $this->resolve($value);
            }
        }

        return $node;
    }

    /**
     * The references of a filter value: the value itself, or each of an `{any: […]}`.
     *
     * @return list<array<string, mixed>>
     */
    public static function references(mixed $value): array
    {
        if (!\is_array($value)) {
            return [];
        }
        if (isset($value['reference']) && \array_key_exists('target', $value)) {
            return [$value];
        }

        return array_values(array_filter(
            (array) ($value['any'] ?? []),
            static fn (mixed $one): bool => \is_array($one) && isset($one['reference']),
        ));
    }

    /**
     * @param array<mixed> $value
     *
     * @return array<mixed>
     */
    private function value(array $value, bool $including): array
    {
        if (isset($value['reference']) && \array_key_exists('target', $value)) {
            $text = (string) $value['text'];
            $target = match (true) {
                $value['reference'] === self::NAME => $including ? $this->corpus->namedIncluding($text)
                    : $this->corpus->named($text),
                $including => $this->corpus->typedIncluding($text),
                default => $this->corpus->typed($text),
            };
            $value['target'] = $target?->toArray();

            return $value;
        }
        if (\is_array($value['any'] ?? null)) {
            $value['any'] = array_map(fn (mixed $one): mixed => \is_array($one) ? $this->value($one, $including)
                : $one, $value['any']);
        }

        return $value;
    }
}

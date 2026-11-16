<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactNodes;

/**
 * **What one artifact gives the effect index** (one-piece E4/5.2): per family, one entry per effect that holds a
 * matching node — the card, the effect, its windows and its cost (both without their `source`, the printed text),
 * and the matching nodes with the owner of their target —, and the effects that are not resolved.
 *
 * **An effect is not resolved** when a node of it is `resolved: false` or holds an `_unparsed` fragment, read by
 * {@see ArtifactNodes} — the reports' own reading. The nodes ranged are the effect's instructions, the options of a
 * `choices` one by one, and the event a replacement replaces; never a cost action, never a condition: a cost is what
 * the entry carries, not what it ranges.
 */
final readonly class CardFamilies
{
    /**
     * @param array<string, list<array<string, mixed>>> $entries    family id => entries, in effect order
     * @param list<string>                              $unresolved the ids of the effects not resolved
     * @param int                                       $effects    the effects of the artifact
     */
    private function __construct(public array $entries, public array $unresolved, public int $effects)
    {
    }

    /**
     * @param array<string, mixed> $artifact
     * @param list<EffectFamily>   $families
     */
    public static function read(array $artifact, array $families): self
    {
        $entries = [];
        $effects = 0;
        foreach (ArtifactNodes::SECTIONS as $section) {
            foreach ((array) ($artifact[$section] ?? []) as $effect) {
                if (!\is_array($effect)) {
                    continue;
                }
                ++$effects;
                $nodes = self::nodes($effect);
                foreach ($families as $family) {
                    $matched = array_values(array_filter($nodes, static fn (array $n): bool => $family->matches(
                        $n[1],
                        $n[0],
                    )));
                    if ($matched !== []) {
                        $entries[$family->id][] = self::entry((string) ($artifact['card'] ?? ''), $effect, $matched);
                    }
                }
            }
        }

        return new self($entries, self::unresolved($artifact), $effects);
    }

    /**
     * @param array<string, mixed> $effect
     *
     * @return list<array{string, array<string, mixed>}> [kind, node]
     */
    private static function nodes(array $effect): array
    {
        $nodes = self::instructions((array) ($effect['instructions'] ?? []));
        if (\is_array($effect['replaces'] ?? null)) {
            $nodes[] = [FamilyMatcher::REPLACED_EVENT, $effect['replaces']];
        }

        return $nodes;
    }

    /**
     * @param array<mixed> $instructions
     *
     * @return list<array{string, array<string, mixed>}>
     */
    private static function instructions(array $instructions): array
    {
        $nodes = [];
        foreach ($instructions as $instruction) {
            if (!\is_array($instruction)) {
                continue;
            }
            $nodes[] = [FamilyMatcher::INSTRUCTION, $instruction];
            foreach ((array) ($instruction['choices'] ?? []) as $option) {
                array_push($nodes, ...self::instructions((array) $option));
            }
        }

        return $nodes;
    }

    /**
     * @param array<string, mixed>                      $effect
     * @param list<array{string, array<string, mixed>}> $matched
     *
     * @return array<string, mixed>
     */
    private static function entry(string $card, array $effect, array $matched): array
    {
        return [
            'card' => $card,
            'effect' => (string) ($effect['id'] ?? ''),
            'windows' => self::withoutSource((array) ($effect['windows'] ?? [])),
            'cost' => \is_array($effect['cost'] ?? null) ? self::withoutSource($effect['cost']) : null,
            'nodes' => array_map(static fn (array $n): array => [
                'id' => $n[1]['id'] ?? null,
                'owner' => \is_array($n[1]['target'] ?? null) ? ($n[1]['target']['owner'] ?? null) : null,
            ], $matched),
        ];
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function withoutSource(array $node): array
    {
        unset($node['source']);
        foreach ($node as $key => $value) {
            if (\is_array($value)) {
                $node[$key] = self::withoutSource($value);
            }
        }

        return $node;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<string>
     */
    private static function unresolved(array $artifact): array
    {
        $nodes = new ArtifactNodes($artifact);
        $ids = [];
        foreach ($nodes->nodes as $node) {
            if (!$node->resolved) {
                $ids[] = $node->node ?? $node->section;
            }
        }
        foreach ($nodes->fragments as $fragment) {
            $ids[] = $fragment->node ?? $fragment->section;
        }
        $effects = array_values(array_unique(array_map(static fn (string $id): string => explode('.', $id)[0], $ids)));
        sort($effects, \SORT_STRING);

        return $effects;
    }
}

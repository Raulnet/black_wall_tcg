<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * Every node of the artifacts a deck carries — one-piece E3/2.9: the KPI of the second lot that read beyond an index
 * family (a `[Déclenchement]`, a keyword granted, a card played, a cost that trashes) walk the effects with this.
 *
 * A node is an instruction of an effect, an option of a choice (depth first), or an instruction of the effect's
 * COST (8.3.1, flagged `cost`). The cards walked are those {@see OnePieceCompiledKnowledge} read whole — the
 * `partial` and `unread` ones never reach `$artifacts` and are listed apart by every payload.
 */
final class OnePieceEffectNodes
{
    /**
     * @param array<string, array<string, mixed>> $artifacts number => artifact
     *
     * @return \Generator<int, array{card: string, section: string, effect: array<string, mixed>,
     *     node: array<string, mixed>, cost: bool}>
     */
    public static function all(array $artifacts): \Generator
    {
        foreach ($artifacts as $number => $artifact) {
            foreach (self::effects($artifact) as [$section, $effect]) {
                foreach (self::costs($effect) as $node) {
                    yield ['card' => (string) $number, 'section' => $section, 'effect' => $effect, 'node' => $node,
                        'cost' => true];
                }
                foreach (self::flatten((array) ($effect['instructions'] ?? [])) as $node) {
                    yield ['card' => (string) $number, 'section' => $section, 'effect' => $effect, 'node' => $node,
                        'cost' => false];
                }
            }
        }
    }

    /**
     * The effects of one artifact with their section, text first.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<array{string, array<string, mixed>}>
     */
    public static function effects(array $artifact): array
    {
        $effects = [];
        foreach (['text', 'trigger'] as $section) {
            foreach (array_filter((array) ($artifact[$section] ?? []), 'is_array') as $effect) {
                $effects[] = [$section, $effect];
            }
        }

        return $effects;
    }

    /**
     * The instructions of an effect in order, the options of a choice after their choice node.
     *
     * @param array<mixed> $instructions
     *
     * @return list<array<string, mixed>>
     */
    public static function flatten(array $instructions): array
    {
        $all = [];
        foreach (array_filter($instructions, 'is_array') as $instruction) {
            $all[] = $instruction;
            foreach ((array) ($instruction['choices'] ?? []) as $option) {
                array_push($all, ...self::flatten((array) $option));
            }
        }

        return $all;
    }

    /**
     * The instructions of an effect's cost (`trash 1 card from your hand:`), never a keyword cost (`DON!! −X`).
     *
     * @param array<string, mixed> $effect
     *
     * @return list<array<string, mixed>>
     */
    public static function costs(array $effect): array
    {
        $cost = \is_array($effect['cost'] ?? null) ? $effect['cost'] : [];
        $nodes = [];
        foreach (array_filter((array) ($cost['actions'] ?? []), 'is_array') as $action) {
            if (\is_array($action['instruction'] ?? null)) {
                $nodes[] = $action['instruction'];
            }
        }

        return $nodes;
    }

    /**
     * A zone of a node (`from`, `to`) as `zone` alone, or null.
     *
     * @param array<string, mixed> $node
     */
    public static function zone(array $node, string $key): ?string
    {
        $zone = \is_array($node[$key] ?? null) ? $node[$key] : [];

        return \is_string($zone['zone'] ?? null) ? $zone['zone'] : null;
    }

    /**
     * The window keywords of an effect (`counter`, `on_play`, `when`…) and its restrictions (`opponents_turn`…).
     *
     * @param array<string, mixed> $effect
     *
     * @return array{windows: list<string>, restrictions: list<string>}
     */
    public static function timing(array $effect): array
    {
        $keywords = static fn (string $key): array => array_values(array_filter(array_map(
            static fn (mixed $w): ?string => \is_array($w) && \is_string($w['keyword'] ?? $w['window'] ?? null)
                ? (string) ($w['keyword'] ?? $w['window']) : null,
            (array) ($effect[$key] ?? []),
        )));

        return ['windows' => $keywords('windows'), 'restrictions' => $keywords('restrictions')];
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectNodes;

/**
 * Every place of one artifact the index reads, in order — one-piece E8/2.1.
 *
 * The effects come from {@see OnePieceEffectNodes} (text first, then `[Trigger]`), their instructions flattened with
 * the options of a choice, their cost instructions apart; a condition tree is split into its leaves. An `until`
 * (« until you have 1 Life card ») is the stop of an instruction, not a condition, and is not read.
 */
final class OnePieceAstSpots
{
    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<OnePieceAstSpot>
     */
    public static function of(array $artifact): array
    {
        $spots = [];
        foreach (OnePieceEffectNodes::effects($artifact) as [$section, $effect]) {
            $costs = OnePieceEffectNodes::costs($effect);
            $instructions = OnePieceEffectNodes::flatten((array) ($effect['instructions'] ?? []));
            $references = self::references([...$costs, ...$instructions]);
            $spot = static fn (string $kind, array $node, ?array $instruction = null): OnePieceAstSpot =>
                new OnePieceAstSpot($section, $kind, $node, $effect, $references, $instruction);
            $spots[] = $spot(OnePieceAstSpot::EFFECT, $effect);
            foreach (array_filter((array) ($effect['windows'] ?? []), 'is_array') as $window) {
                if (\is_array($window['event'] ?? null)) {
                    $spots[] = $spot(OnePieceAstSpot::EVENT, $window['event']);
                }
            }
            foreach (self::leaves($effect['condition'] ?? null) as $leaf) {
                $spots[] = $spot(OnePieceAstSpot::CONDITION, $leaf, $instructions[0] ?? null);
            }
            if (\is_array($effect['replaces'] ?? null) && isset($effect['replaces']['verb'])) {
                $spots[] = $spot(OnePieceAstSpot::REPLACED, $effect['replaces']);
            }
            foreach ($costs as $node) {
                $spots[] = $spot(OnePieceAstSpot::COST, $node);
            }
            foreach ($instructions as $node) {
                $spots[] = $spot(OnePieceAstSpot::INSTRUCTION, $node);
                foreach (self::leaves($node['condition'] ?? null) as $leaf) {
                    $spots[] = $spot(OnePieceAstSpot::CONDITION, $leaf, $node);
                }
            }
        }

        return $spots;
    }

    /**
     * @param list<array<string, mixed>> $instructions
     *
     * @return array<string, array<string, mixed>>
     */
    private static function references(array $instructions): array
    {
        $references = [];
        foreach ($instructions as $instruction) {
            $target = $instruction['target'] ?? null;
            if (\is_array($target) && \is_string($target['id'] ?? null)) {
                $references[$target['id']] = $instruction;
            }
        }

        return $references;
    }

    /** @return list<array<string, mixed>> */
    private static function leaves(mixed $tree): array
    {
        if (!\is_array($tree)) {
            return [];
        }
        if (!isset($tree['operator'])) {
            return [$tree];
        }
        $leaves = [];
        foreach ((array) ($tree['operands'] ?? []) as $operand) {
            array_push($leaves, ...self::leaves($operand));
        }

        return $leaves;
    }
}

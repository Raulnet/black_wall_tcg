<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;

/**
 * **« … instead (of X) » in an instruction is a VARIANT, not a replacement effect** (one-piece E4/5.1.26, schema 1.9,
 * `document/ast/assembler.md#variante`, ADR 0269): « Choose up to 1 of your opponent's Characters with a cost of 4 or
 * less and K.O. it. If you have 15 or more cards in your trash, choose up to 1 … with a cost of 6 or less **instead of
 * a Character with a cost of 4 or less** » — when its condition holds, the instruction takes the place of a node of the
 * same effect, which it names in `insteadOf`.
 *
 * The clause reading marks the instruction with the transient key `_insteadOf` — never in an artifact — and what X
 * reads as. Here the node is found among the EARLIER instructions of the effect, nearest first:
 *
 * - X an instruction (« instead of drawing 1 card »): the instruction of the same verb whose target has the same
 *   categories and quantity value — `insteadOf` is its id;
 * - X a noun group (« instead of a Character with a cost of 4 or less »): the target of the same categories and the same
 *   filters — `insteadOf` is the target's id: the variant designates another card, which what referred to the old one
 *   takes up;
 * - nothing printed after `instead` (« you may select your opponent's Character with a cost of 6 or less instead »,
 *   marked by the instruction parser): the instruction just before, when it has the same verb; else, the variant
 *   being a selection (`choose`), its target.
 *
 * With no such node the mark is undone: the words go back to the instruction's `_unparsed`, the instruction unresolved —
 * nothing is guessed. « you may … instead » keeps `optional`: the player chooses which version applies.
 */
final class Variant
{
    public const MARK = '_insteadOf';
    private const CHOOSE = 'choose';
    private const IGNORED = ['id', 'source', 'resolved', 'quantity', 'refersTo', 'zone'];

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? array_values($effect['instructions']) : [];
        foreach ($instructions as $index => $instruction) {
            if (!\is_array($instruction) || !\is_array($instruction[self::MARK] ?? null)) {
                continue;
            }
            $mark = $instruction[self::MARK];
            unset($instruction[self::MARK]);
            $found = self::found($mark, $instruction, \array_slice($instructions, 0, $index));
            $effect['instructions'][$index] = $found === null ? self::undone($instruction, $mark['source'])
                : InstructionNode::ordered([...$instruction, 'insteadOf' => $found]);
        }

        return $effect;
    }

    /**
     * @param array<string, mixed> $mark
     * @param array<string, mixed> $instruction
     * @param list<mixed>          $earlier
     */
    private static function found(array $mark, array $instruction, array $earlier): ?string
    {
        foreach (array_reverse($earlier) as $before) {
            $target = \is_array($before) ? ($before['target'] ?? null) : null;
            if (!\is_array($before) || !\is_array($target)) {
                continue;
            }
            if (\is_array($mark['instruction'] ?? null)) {
                $named = $mark['instruction'];
                if ($before['verb'] === $named['verb'] && self::same($target, (array) $named['target'], true)) {
                    return (string) $before['id'];
                }
            } elseif (\is_array($mark['selector'] ?? null)) {
                if (self::same($target, $mark['selector'], false)) {
                    return (string) $target['id'];
                }
            } else {
                return $before['verb'] === $instruction['verb'] ? (string) $before['id']
                    : ($instruction['verb'] === self::CHOOSE ? (string) $target['id'] : null);
            }
        }

        return null;
    }

    /**
     * Two selectors that designate the same cards: the same categories and filters (sources aside) — and, for an
     * instruction named whole, the same quantity value.
     *
     * @param array<string, mixed> $one
     * @param array<string, mixed> $other
     */
    private static function same(array $one, array $other, bool $quantity): bool
    {
        if ($quantity && (($one['quantity'] ?? [])['value'] ?? null) !== (($other['quantity'] ?? [])['value'] ?? null)) {
            return false;
        }

        return self::bare($one) === self::bare($other);
    }

    /**
     * @param array<string, mixed> $selector
     *
     * @return array<mixed>
     */
    private static function bare(array $selector): array
    {
        $kept = array_diff_key($selector, array_flip(self::IGNORED));
        $kept['owner'] = null;
        $kept['filters'] = array_map(
            static fn (mixed $filter): mixed => \is_array($filter) ? array_diff_key($filter, ['source' => true]) : $filter,
            (array) ($kept['filters'] ?? []),
        );

        return $kept;
    }

    /**
     * @param array<string, mixed>                     $instruction
     * @param array{text: string, start: int, end: int} $source
     *
     * @return array<string, mixed>
     */
    private static function undone(array $instruction, array $source): array
    {
        $instruction['_unparsed'] = [...(array) ($instruction['_unparsed'] ?? []), $source];
        $instruction['resolved'] = false;

        return InstructionNode::ordered($instruction);
    }
}

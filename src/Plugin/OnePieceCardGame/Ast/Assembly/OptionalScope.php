<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;

/**
 * **One « you may » covers the actions `and` joins to it** (one-piece E4/5.1.26, schema 1.9,
 * `document/ast/assembler.md#portee-du-may`, 8.1.2): « you may trash 1 card from your hand **and** rest 1 of your
 * DON!! cards. If you do, play … » — one choice for both actions, as an optional cost is one choice for all of its
 * actions (`Cost.optional`). The optional instruction carries `optionalScope`, the id of the last instruction of the
 * run of non-optional instructions linked to it by `and` that follows it; the instructions of the run keep
 * `optional` false — the choice is made once, on the first.
 */
final class OptionalScope
{
    private const SAME_SENTENCE = 'and';

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? array_values($effect['instructions']) : [];
        foreach ($instructions as $index => $instruction) {
            if (!\is_array($instruction) || ($instruction['optional'] ?? false) !== true) {
                continue;
            }
            $last = null;
            for ($at = $index + 1; self::joined($instructions[$at] ?? null); ++$at) {
                $last = $instructions[$at]['id'];
            }
            if (\is_string($last)) {
                $effect['instructions'][$index] = InstructionNode::ordered([...$instruction, 'optionalScope' => $last]);
            }
        }

        return $effect;
    }

    private static function joined(mixed $instruction): bool
    {
        return \is_array($instruction) && ($instruction['link'] ?? null) === self::SAME_SENTENCE
            && ($instruction['optional'] ?? false) === false && \is_string($instruction['id'] ?? null);
    }
}

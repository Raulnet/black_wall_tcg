<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\ConditionReader;

/**
 * **« If this Leader battles your opponent's Character during this turn, set this Leader as active » is a FACT that has
 * happened** (one-piece E4/5.1.28, schema 1.9 `ConditionLeaf.past`, ADR 0306,
 * `document/ast/assembler.md#fait-du-tour`): an action resolves when the effect does, so a present predicate over a
 * duration that conditions it can only be checked against what has happened during that duration — the leaf is
 * `past`, as « If you have activated an Event … during this turn » (`OP15-002`) is.
 *
 * The same words under a PROHIBITION stay an awaited event (ADR 0306): « If the selected Character attacks during this
 * turn, your opponent cannot activate [Blocker] » (`ST21-003`, `ST01-016`, `OP07-057`, `OP12-077`) — the prohibition
 * holds over the turn and bites when the attack comes, after the effect has resolved.
 *
 * Read off the assembled node, never off words: the condition of an instruction that is an ACTION (a verb, no
 * predicate), a leaf (no operator) named by a predicate and no event verb, a duration read and no `past` yet. Anything
 * else is left as it is.
 */
final class PastFact
{
    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        foreach ((array) ($effect['instructions'] ?? []) as $index => $instruction) {
            if (!\is_array($instruction) || !\is_array($instruction['condition'] ?? null)
                || ($instruction['verb'] ?? null) === null || ($instruction['predicate'] ?? null) !== null
                || !self::awaited($instruction['condition'])) {
                continue;
            }
            $effect['instructions'][$index]['condition'] = ConditionReader::ordered(
                [...$instruction['condition'], 'past' => true],
            );
        }

        return $effect;
    }

    /** @param array<string, mixed> $leaf */
    private static function awaited(array $leaf): bool
    {
        return !isset($leaf['operator']) && ($leaf['predicate'] ?? null) !== null && ($leaf['verb'] ?? null) === null
            && ($leaf['duration'] ?? null) !== null && !isset($leaf['past']);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **The destination printed once after two objects of one verb** (one-piece E4/5.1.13,
 * `document/ast/instruction.md#destination-partagee`): « place this Character **and** 1 [Kin'emon] with 0 power from
 * your trash **at the bottom of your deck in any order** », « Place up to 1 of your opponent's Characters … **and** up
 * to 1 Character … at the bottom of the owner's deck » — the second object's verb is elided (reading 5 of a body, the
 * second action of a cost), and the destination it is read with is where BOTH go.
 *
 * Only the destination (`to`, with its position and order) is recopied: a source printed after the second object
 * (« from your trash ») is its own, the first card being elsewhere. Only when the second instruction is an elided
 * verb's object — its source opens at its target, `link: and` — and the first has the same verb, no destination, no
 * predicate and no alternative. Shared by the body of a clause ({@see ClauseReading}) and the actions of a cost
 * (`Ast/Cost/CostReading`). No word of a language is written here.
 */
final class SharedDestination
{
    private const AND = 'and';

    /**
     * The first instruction with the second's destination, or `null` when the pair is not that form.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>|null
     */
    public static function first(array $first, array $second): ?array
    {
        $target = $second['target'] ?? null;
        $elided = \is_array($target) && ($second['source']['start'] ?? null) === ($target['source']['start'] ?? 0);
        if (!$elided || ($second['link'] ?? null) !== self::AND || !\is_string($first['verb'] ?? null)
            || $first['verb'] !== ($second['verb'] ?? null) || ($first['to'] ?? null) !== null
            || ($second['to'] ?? null) === null || ($first['predicate'] ?? null) !== null
            || ($first['choices'] ?? []) !== []) {
            return null;
        }

        return InstructionNode::ordered([...$first, 'to' => $second['to']]);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **A long form the card itself carries** (ADR 0221, one-piece E4/2.4.3, `document/ast/instruction.md#formes-longues`).
 *
 * The instruction parser reads a keyword's long form as the keyword GIVEN to its subject (`gains`, `longForm: true`).
 * When the effect says nothing else — a permanent effect, no window, no validity condition, no condition, no cost — and
 * the subject is the card itself (`this`, no quantity, no filter), the card simply HAS the keyword: « This Character
 * can attack Characters on the turn in which it is played » (OP07-032) is `[Rush: Character]` printed in words, and it
 * is written where a printed `[Rush: Character]` is (EB04-011) — `Effect.effectKeywords`, its source the words in full,
 * `longForm: true` — with no instruction left.
 *
 * Anything more and the keyword stays GIVEN: under a condition (« If your opponent has 2 or more Characters, this
 * Character can attack … », EB02-019), for a duration, to other cards (« Your {SWORD} type Characters … », OP11-001)
 * or by an activated effect (OP11-031). A keyword printed between brackets after « gains » never moves: only a long
 * form is the card's own words for its keyword.
 */
final class CarriedLongForm
{
    private const PERMANENT = 'permanent';
    private const GAINS = 'gains';
    private const THIS = 'this';

    /** Fields of the instruction that must be empty for the keyword to be the card's own. */
    private const EMPTY = ['condition', 'actor', 'verb', 'recipient', 'from', 'to', 'zone', 'modifier', 'state',
        'duration', 'circumstance', 'unless', 'phase', 'cause', 'name'];

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function carry(array $effect): array
    {
        $instruction = self::carried($effect);
        if ($instruction === null) {
            return $effect;
        }
        $effect['effectKeywords'] = array_map(
            static fn (array $grant): array => ['keyword' => $grant['keyword'], 'source' => $instruction['source'],
                'longForm' => true],
            $instruction['grants'],
        );
        $effect['instructions'] = [];

        return $effect;
    }

    /**
     * The single instruction of an effect that only says the card has its long-form keyword, or `null`.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>|null
     */
    private static function carried(array $effect): ?array
    {
        $instructions = (array) ($effect['instructions'] ?? []);
        if (($effect['category'] ?? null) !== self::PERMANENT || \count($instructions) !== 1
            || $effect['windows'] !== [] || $effect['restrictions'] !== [] || $effect['effectKeywords'] !== []
            || $effect['condition'] !== null || $effect['replaces'] !== null || $effect['cost'] !== null) {
            return null;
        }
        $instruction = $instructions[0];
        if (!\is_array($instruction) || $instruction['predicate'] !== self::GAINS || $instruction['resolved'] !== true
            || $instruction['grants'] === [] || $instruction['choices'] !== []
            || !self::isCard($instruction['target'])) {
            return null;
        }
        foreach (self::EMPTY as $field) {
            if ($instruction[$field] !== null) {
                return null;
            }
        }
        foreach ($instruction['grants'] as $grant) {
            if (($grant['longForm'] ?? false) !== true) {
                return null;
            }
        }

        return $instruction;
    }

    /** Whether a target is the card itself: `this Character`, `this card` — no quantity, no filter, no zone. */
    private static function isCard(mixed $target): bool
    {
        return \is_array($target) && ($target['owner'] ?? null) === self::THIS && $target['quantity'] === null
            && $target['filters'] === [] && $target['zone'] === null;
    }
}

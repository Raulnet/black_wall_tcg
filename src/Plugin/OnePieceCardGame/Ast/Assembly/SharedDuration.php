<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **A duration printed once after « A and B » holds for both** (one-piece E4/5.1.3,
 * `document/ast/assembler.md#duree-partagee`, decided by Fable): « negate the effect of up to 1 of your opponent's
 * Characters **and** that Character cannot attack **until the end of your opponent's next turn** », « Negate the effect
 * of … and give that card −4000 power **during this turn** » — the duration closes the sentence, and the two
 * instructions it joins are two continuous effects of one duration (8.1.4).
 *
 * The scope is narrow: two instructions next to each other, the second joined by `and` (the same sentence — never
 * across « Then, » nor a period), the second printing the duration and the first none, and BOTH continuous — a verb
 * or a predicate a duration qualifies (`CONTINUOUS`). An action that happens once (`draw`, `ko`, `trash`, `rest`…) is
 * never given a duration: « Draw 1 card and this Character gains [Rush] during this turn » keeps the draw as printed.
 * The first instruction takes the duration; nothing else moves.
 */
final class SharedDuration
{
    private const SAME_SENTENCE = 'and';

    /**
     * The verbs and the predicates whose instruction is a continuous effect a duration qualifies (8.1.4): a
     * modifier given, an effect negated, a value fixed; a gain, a value that becomes, a prohibition, a permission.
     */
    private const CONTINUOUS = [
        'verb' => ['give_modifier', 'negate', 'set_value'],
        'predicate' => ['gains', 'becomes', 'cannot', 'can', 'will_not'],
    ];

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function spread(array $effect): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? array_values($effect['instructions']) : [];
        foreach ($instructions as $index => $second) {
            $first = $instructions[$index - 1] ?? null;
            if (\is_array($first) && \is_array($second) && self::shares($first, $second)) {
                $effect['instructions'][$index - 1]['duration'] = $second['duration'];
            }
        }

        return $effect;
    }

    /**
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    private static function shares(array $first, array $second): bool
    {
        return ($second['link'] ?? null) === self::SAME_SENTENCE && \is_string($second['duration'] ?? null)
            && ($first['duration'] ?? null) === null && self::continuous($first) && self::continuous($second);
    }

    /** @param array<string, mixed> $instruction */
    private static function continuous(array $instruction): bool
    {
        return \in_array($instruction['verb'] ?? null, self::CONTINUOUS['verb'], true)
            || \in_array($instruction['predicate'] ?? null, self::CONTINUOUS['predicate'], true);
    }
}

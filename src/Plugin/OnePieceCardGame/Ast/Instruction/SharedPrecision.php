<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **A precision printed ONCE for two objects of one verb holds for both** (ADR 0268, one-piece E4/5.1.23,
 * `document/ast/instruction.md#precision-partagee`): the pair is two instructions, the second the object of an elided
 * verb (its source opens at its target, `link: and`, the same verb or predicate as the first) — the reading
 * {@see SharedDestination} already recopies the destination of. Three precisions are shared the same way:
 *
 * - **the SOURCE printed after the last** (« play up to 1 … and a cost of 4 or less and up to 1 … and a cost of 1
 *   **from your trash** », « Choose up to 1 … and up to 1 … **from your trash** ») is where the first comes from too;
 * - **the POSSESSIVE printed before the first** (« select **your opponent's rested** Leader and up to 1 Character card
 *   », « Place up to 1 of **your opponent's** Characters … and up to 1 Character … ») is the second's owner too, and
 *   the epithets printed with it, before the first group's noun, when that group prints no quantity — the possessive
 *   and its epithets then open the whole coordination;
 * - **the COUNT printed after the second modifier** (« gains +1000 power and +2 cost **for every 5 cards in your
 *   trash** ») multiplies the first modifier too, by its own value.
 *
 * **The bound, the same for each**: a precision is shared only into a group that does not print one of its own — a
 * source, an owner, a filter of that characteristic, a count —, never into the card itself (`this`), a pronoun or an
 * anaphora, which are where they are (« place **this Character** and 1 [Kin'emon] … from your trash »: this Character
 * is on the field), and never from an instruction that is not read whole. No word of a language is written here.
 */
final class SharedPrecision
{
    private const AND = 'and';
    private const THIS = 'this';
    private const DEFINITE = 'definite';
    private const PLAYERS = ['self_player', 'opponent_player', 'pronoun', 'rest'];

    /**
     * The two instructions with what one prints once recopied into the other; the pair unchanged when it is not two
     * objects of one verb.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array{array<string, mixed>, array<string, mixed>}
     */
    public static function share(array $first, array $second): array
    {
        if (!self::pair($first, $second)) {
            return [$first, $second];
        }
        $first = self::source($first, $second) ?? $first;
        $first = self::complement($first, $second) ?? $first;
        $first = self::count($first, $second) ?? $first;

        return [InstructionNode::ordered($first), InstructionNode::ordered($second)];
    }

    /**
     * The possessive printed before the first object, given to the second ({@see self::owner()}): the pass that goes
     * FORWARD through a series, where {@see self::share()} goes backward.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>
     */
    public static function possessive(array $first, array $second): array
    {
        $shared = self::pair($first, $second) ? self::owner($first, $second) : null;

        return $shared === null ? $second : InstructionNode::ordered($shared);
    }

    /**
     * The first with the filters written on the second's group outside its source — a complement printed after a
     * comma behind the last object of a series ({@see ImperativeReader}) — but those of a characteristic it prints.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>|null
     */
    private static function complement(array $first, array $second): ?array
    {
        $one = $first['target'] ?? null;
        $two = $second['target'] ?? null;
        if (!self::group($one) || !self::group($two) || !isset($one['filters'], $two['filters'])
            || !self::whole($second)) {
            return null;
        }
        $printed = array_column($one['filters'], 'filter');
        $after = array_values(array_filter(
            $two['filters'],
            static fn (array $filter): bool => isset($filter['filter'])
                && (int) $filter['source']['start'] >= (int) $two['source']['end']
                && !\in_array($filter['filter'], $printed, true),
        ));
        if ($after === []) {
            return null;
        }
        $one['filters'] = [...$one['filters'], ...$after];

        return [...$first, 'target' => $one];
    }

    /**
     * Whether the second instruction is the object of the first's verb, elided: `and`, its source opening at its
     * target or at its modifier, the same verb and predicate.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     */
    private static function pair(array $first, array $second): bool
    {
        $start = $second['source']['start'] ?? null;
        $opens = \in_array($start, [$second['target']['source']['start'] ?? null,
            $second['modifier']['source']['start'] ?? null, $second['recipient']['source']['start'] ?? null], true);

        return ($second['link'] ?? null) === self::AND && $start !== null && $opens
            && ($first['verb'] ?? null) === ($second['verb'] ?? null)
            && ($first['predicate'] ?? null) === ($second['predicate'] ?? null)
            && ($first['verb'] !== null || $first['predicate'] !== null)
            && ($first['choices'] ?? []) === [] && ($second['choices'] ?? []) === [];
    }

    /**
     * The first with the source printed after the second, when it prints none and its target is a group located
     * nowhere yet.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>|null
     */
    private static function source(array $first, array $second): ?array
    {
        if (($first['from'] ?? null) !== null || ($second['from'] ?? null) === null || !self::whole($second)
            || !self::group($first['target'] ?? null) || ($first['target']['zone'] ?? null) !== null) {
            return null;
        }

        return [...$first, 'from' => $second['from']];
    }

    /**
     * The second with the owner printed in the first — and, when the first group prints no quantity, the filters
     * printed before its noun — when it prints no owner and none of those characteristics.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>|null
     */
    private static function owner(array $first, array $second, string $field = 'target'): ?array
    {
        if ($field === 'target' && ($second['recipient'] ?? null) !== null && ($first['recipient'] ?? null) !== null) {
            // Two recipients of `give_don`, the DON!! cards printed once after the second (E4/5.1.24): the
            // possessive printed before the first recipient is the second's too.
            return self::owner($first, $second, 'recipient');
        }
        $one = $first[$field] ?? null;
        $two = $second[$field] ?? null;
        if (!self::group($one) || !self::group($two) || !self::whole($first) || !isset($one['filters'], $two['filters']) || ($two['owner'] ?? null) !== null
            || ($one['owner'] ?? null) === null || $one['owner'] === self::DEFINITE) {
            return null;
        }
        $printed = array_column($two['filters'], 'filter');
        $epithets = ($one['quantity'] ?? null) !== null ? [] : array_values(array_filter(
            $one['filters'],
            static fn (array $filter): bool => isset($filter['filter'])
                && (int) $filter['source']['end'] < (int) $one['source']['end']
                && !\in_array($filter['filter'], $printed, true),
        ));
        $two['owner'] = $one['owner'];
        $two['filters'] = [...$epithets, ...$two['filters']];

        return [...$second, $field => $two];
    }

    /**
     * The first with the second's count, multiplied by its own value: the second's modifier counted, the first's a
     * plain value of its own.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>|null
     */
    private static function count(array $first, array $second): ?array
    {
        $count = $second['modifier']['value'] ?? null;
        $modifier = $first['modifier'] ?? null;
        if (!\is_array($count) || !\is_array($modifier) || !\is_int($modifier['value']) || !self::whole($second)) {
            return null;
        }
        $shared = InstructionNode::rehomed($count, (string) $second['id'], (string) $first['id']);
        $shared['multiplier'] = $modifier['value'];

        return [...$first, 'modifier' => [...$modifier, 'value' => $shared]];
    }

    /** @param array<string, mixed> $instruction read whole: resolved, nothing left */
    private static function whole(array $instruction): bool
    {
        return $instruction['resolved'] === true && !isset($instruction['_unparsed']);
    }

    /** A group a precision may be shared into: neither the card itself, nor a player, a pronoun or an anaphora. */
    private static function group(mixed $target): bool
    {
        return \is_array($target) && ($target['owner'] ?? null) !== self::THIS && ($target['refersTo'] ?? null) === null
            && array_intersect($target['categories'] ?? [], self::PLAYERS) === [];
    }
}

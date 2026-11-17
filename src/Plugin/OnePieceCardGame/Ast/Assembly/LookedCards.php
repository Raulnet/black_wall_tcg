<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **A `reveal` printed right after a `look_at` designates AMONG the cards looked at** (one-piece E4/5.1.2,
 * `document/ast/assembler.md#parmi-les-cartes-regardees`). « Look at 5 cards from the top of your deck; reveal up to 1
 * {X} type card and add it to your hand » — the cards looked at stay in their zone (11.3.2), and what the text does
 * with them is the next action it prints (11.3.3): the revealed card is chosen from them (8.4.4.4), not from a zone
 * the `reveal` would name.
 *
 * The source is written as the `refersTo` of the reveal's target, toward the target of the `look_at` — the field the
 * anaphora `the rest` already uses for the same cards (`rest_of_cards`); the target keeps its own quantity, category
 * and filters, which say WHICH of those cards may be revealed. Read only when the `reveal` is the instruction that
 * directly follows the `look_at` in the effect and prints no zone of its own (`from` null) — or, for an alternative
 * (« reveal up to 1 X or up to 1 Y »), each option that is such a `reveal`. A `reveal` with no `look_at` before it
 * (« Reveal 1 card from the top of your deck ») keeps its own source.
 *
 * Run after the anaphoras are resolved: an anaphora taking up the reveal (« add **it** ») names the reveal's target,
 * never the cards looked at.
 */
final class LookedCards
{
    private const LOOK = 'look_at';
    private const REVEAL = 'reveal';

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function source(array $effect): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? $effect['instructions'] : [];
        foreach ($instructions as $index => $instruction) {
            $looked = self::looked($instructions[$index - 1] ?? null);
            if ($looked !== null && \is_array($instruction)) {
                $effect['instructions'][$index] = self::sourced($instruction, $looked);
            }
        }

        return $effect;
    }

    /** The target identifier of a `look_at`, `null` for anything else. */
    private static function looked(mixed $instruction): ?string
    {
        if (!\is_array($instruction) || ($instruction['verb'] ?? null) !== self::LOOK) {
            return null;
        }
        $id = $instruction['target']['id'] ?? null;

        return \is_string($id) ? $id : null;
    }

    /**
     * @param array<string, mixed> $instruction a `reveal`, or an alternative whose options may be
     *
     * @return array<string, mixed>
     */
    private static function sourced(array $instruction, string $looked): array
    {
        if (self::reveals($instruction)) {
            $instruction['target']['refersTo'] = $looked;

            return $instruction;
        }
        if (($instruction['verb'] ?? null) !== null || ($instruction['predicate'] ?? null) !== null) {
            return $instruction;
        }
        foreach ((array) ($instruction['choices'] ?? []) as $k => $option) {
            if (\is_array($option) && \is_array($option[0] ?? null) && self::reveals($option[0])) {
                $instruction['choices'][$k][0]['target']['refersTo'] = $looked;
            }
        }

        return $instruction;
    }

    /** @param array<string, mixed> $instruction */
    private static function reveals(array $instruction): bool
    {
        return ($instruction['verb'] ?? null) === self::REVEAL && ($instruction['from'] ?? null) === null
            && \is_array($instruction['target'] ?? null) && ($instruction['target']['refersTo'] ?? null) === null;
    }
}

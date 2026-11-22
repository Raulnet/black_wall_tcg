<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;

/**
 * **« at the top or bottom … in any order » is chosen card by card** (one-piece E4/5.1.26, schema 1.9,
 * `document/ast/assembler.md#dessus-ou-dessous-par-carte`, ADR 0277, ADR 0280): « Look at N cards from the top of your
 * deck and place them at the top or bottom of the deck in any order » — the player places as many of the cards as they
 * like at the bottom and the rest at the top, each group in the order they choose. One mechanic for N cards, never
 * written for the number a card prints: every arrival `to` whose position is `top_or_bottom` and whose order is
 * `any_order`, of cards the effect designated before (the cards looked at), carries `perCard`.
 *
 * The other printing, « Look at N cards …, **reorganize them in any order and** place them at the top or bottom of
 * your deck », prints the order as its own words before the `place`: the clause reading marks the instruction that
 * ends on them (`values:reorganized`, nothing else left) with the transient key `_reorganized` — never in an
 * artifact. Here the order goes to the `place` that follows it, joined by `and`, whose arrival is `top_or_bottom`:
 * `any_order` and `perCard`. With no such instruction the mark is undone: the words go back to the instruction's
 * `_unparsed`, the instruction unresolved — nothing is guessed.
 */
final class PerCardPosition
{
    public const MARK = '_reorganized';
    private const SAME_SENTENCE = 'and';
    private const TOP_OR_BOTTOM = 'top_or_bottom';
    private const ANY_ORDER = 'any_order';
    private const ZONE_ORDER = ['zone', 'owner', 'position', 'order', 'orderBy', 'perCard', 'source'];

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $effect): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? array_values($effect['instructions']) : [];
        foreach ($instructions as $index => $instruction) {
            if (!\is_array($instruction) || !\array_key_exists(self::MARK, $instruction)) {
                continue;
            }
            $next = $instructions[$index + 1] ?? null;
            $carries = \is_array($next) && ($next['link'] ?? null) === self::SAME_SENTENCE
                && (($next['to'] ?? null)['position'] ?? null) === self::TOP_OR_BOTTOM;
            $effect['instructions'][$index] = $carries ? self::cleared($instruction) : self::undone($instruction);
            if ($carries) {
                $effect['instructions'][$index + 1]['to']['order'] = self::ANY_ORDER;
            }
        }

        return self::perCard($effect);
    }

    /**
     * Every `to` arrival of `top_or_bottom` in `any_order` of an instruction whose target takes up cards already
     * designated (`refersTo`: « them », « the rest » — the cards looked at), at any depth (the options of an
     * alternative included). Cards newly chosen from the hand (« place 2 cards from your hand at the top or bottom of
     * your deck in any order ») are not what ADR 0280 decides: they keep their reading, and the question is asked.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function perCard(array $node): array
    {
        $to = $node['to'] ?? null;
        if (\is_array($to) && ($to['position'] ?? null) === self::TOP_OR_BOTTOM
            && ($to['order'] ?? null) === self::ANY_ORDER && \is_string(($node['target'] ?? null)['refersTo'] ?? null)) {
            $node['to'] = self::ordered([...$to, 'perCard' => true]);
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'to') {
                $node[$key] = self::perCard($value);
            }
        }

        return $node;
    }

    /**
     * @param array<string, mixed> $zone
     *
     * @return array<string, mixed>
     */
    private static function ordered(array $zone): array
    {
        $ordered = [];
        foreach (self::ZONE_ORDER as $key) {
            if (\array_key_exists($key, $zone)) {
                $ordered[$key] = $zone[$key];
            }
        }

        return $ordered;
    }

    /**
     * The mark taken off, the instruction resolved when nothing else was left in it.
     *
     * @param array<string, mixed> $instruction
     *
     * @return array<string, mixed>
     */
    private static function cleared(array $instruction): array
    {
        unset($instruction[self::MARK]);

        return $instruction;
    }

    /**
     * @param array<string, mixed> $instruction
     *
     * @return array<string, mixed>
     */
    private static function undone(array $instruction): array
    {
        $source = $instruction[self::MARK];
        unset($instruction[self::MARK]);
        $instruction['_unparsed'] = [...(array) ($instruction['_unparsed'] ?? []), $source];
        $instruction['resolved'] = false;

        return InstructionNode::ordered($instruction);
    }
}

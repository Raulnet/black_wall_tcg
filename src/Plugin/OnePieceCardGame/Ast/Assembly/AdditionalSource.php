<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **« and add up to 1 additional DON!! card » takes the source of the `add` before it** (one-piece E4/5.1.3,
 * `document/ast/assembler.md#source-additionnelle`, decided by Fable): « add up to 1 DON!! card from your DON!! deck
 * and set it as active, **and add up to 1 additional DON!! card** and rest it » — the zone is printed once, on the
 * first `add`; « additional » (`values:additional`) says the second takes more of the same cards, from the same zone.
 *
 * The instruction parser marks such a target (its only remainder a form of `values:additional`, nothing else left)
 * with the transient key `_additional` — never in an artifact. Here the instruction takes the `from` of the NEAREST
 * earlier instruction of the same verb that prints one, every link between them being `and` (the same sentence: never
 * across « Then, »); the zone is copied as printed, its source included. With no such instruction the mark is undone:
 * the word goes back to the target's `_unparsed`, the target and the instruction unresolved — nothing is guessed.
 */
final class AdditionalSource
{
    public const MARK = '_additional';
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
            if (!\is_array($instruction) || !\array_key_exists(self::MARK, $instruction)) {
                continue;
            }
            $from = self::earlier($instructions, $index);
            $effect['instructions'][$index] = $from === null ? self::undone($instruction)
                : self::sourced($instruction, $from);
        }

        return $effect;
    }

    /**
     * The `from` of the nearest earlier instruction of the same verb joined by `and` all the way, or `null`.
     *
     * @param list<mixed> $instructions
     *
     * @return array<string, mixed>|null
     */
    private static function earlier(array $instructions, int $index): ?array
    {
        $verb = $instructions[$index]['verb'] ?? null;
        for ($at = $index; $at > 0; --$at) {
            if (($instructions[$at]['link'] ?? null) !== self::SAME_SENTENCE) {
                return null;
            }
            $before = $instructions[$at - 1];
            if (\is_array($before) && ($before['verb'] ?? null) === $verb && \is_array($before['from'] ?? null)) {
                return $before['from'];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $instruction
     * @param array<string, mixed> $from
     *
     * @return array<string, mixed>
     */
    private static function sourced(array $instruction, array $from): array
    {
        unset($instruction[self::MARK]);
        $instruction['from'] = $from;

        return $instruction;
    }

    /**
     * @param array<string, mixed> $instruction
     *
     * @return array<string, mixed>
     */
    private static function undone(array $instruction): array
    {
        $fragment = $instruction[self::MARK];
        unset($instruction[self::MARK]);
        $target = (array) $instruction['target'];
        $ordered = [];
        foreach ($target as $key => $value) {
            $ordered[$key] = $key === 'resolved' ? false : $value;
            if ($key === 'resolved') {
                $ordered['_unparsed'] = [$fragment];
            }
        }
        $instruction['target'] = $ordered;
        $instruction['resolved'] = false;

        return $instruction;
    }
}

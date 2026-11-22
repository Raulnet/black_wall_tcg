<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;

/**
 * **« When …, X instead of {event} » — the EVENT a predicate names, replaced** (one-piece E4/5.1.26.1, schema 1.9,
 * ADR 0267, 8.1.3.4, `document/ast/assembler.md#evenement-remplace`): « When your deck is reduced to
 * 0, you win the game instead of losing, according to the rules. » The clause reading marks the instruction with the
 * transient `_insteadOf` and the predicate « losing » names (`loses_game`). It is not a variant (no earlier node of the
 * effect is replaced) nor an automatic effect (nothing activates after the defeat): the effect REPLACES the event, and
 * the window's event is the condition under which that event is replaced — the defeat of 1.2.1.1.2, the deck at 0.
 *
 * Written, when the effect has one instruction, a declarative whose subject is a player, and one window `when` whose
 * event is read: the category `replacement`, no window, `Effect.replaces` the event — the subject, the predicate `would`
 * and the replaced predicate (as « would take damage » reads, schema 1.7), its `condition` the window's event. Anything
 * else undoes the mark: the words go back to the instruction's `_unparsed` — nothing is guessed. ADR 0267 names a
 * replaceable defeat event « une idée à confirmer »: this is the reading of the card's text, not a rule of the engine.
 */
final class InsteadOfEvent
{
    private const WHEN = 'when';
    private const WOULD = 'would';
    private const PLAYERS = ['self_player', 'opponent_player'];

    /**
     * @param array<string, mixed> $effect an `Effect` node
     *
     * @return array{array<string, mixed>, ?string} the effect and its category
     */
    public static function resolve(array $effect, ?string $category): array
    {
        $instructions = \is_array($effect['instructions'] ?? null) ? array_values($effect['instructions']) : [];
        foreach ($instructions as $index => $instruction) {
            $mark = \is_array($instruction) ? ($instruction[Variant::MARK] ?? null) : null;
            if (!\is_array($mark) || !\is_string($mark['predicate'] ?? null)) {
                continue;
            }
            unset($instruction[Variant::MARK]);
            $replaces = \count($instructions) === 1 && $effect['replaces'] === null
                ? self::replaced($effect, $instruction, $mark['predicate']) : null;
            if ($replaces === null) {
                $instruction['_unparsed'] = [...(array) ($instruction['_unparsed'] ?? []), $mark['source']];
                $instruction['resolved'] = false;
                $effect['instructions'][$index] = InstructionNode::ordered($instruction);

                return [$effect, $category];
            }
            // The clause reading stretched the instruction's source over the mark: the words are read.
            $effect['instructions'][$index] = InstructionNode::ordered($instruction);

            return [[...$effect, 'category' => EffectCategory::REPLACEMENT, 'windows' => [], 'replaces' => $replaces],
                EffectCategory::REPLACEMENT];
        }

        return [$effect, $category];
    }

    /**
     * The replaced event, or `null` when the effect does not have the one form this reads.
     *
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $instruction
     *
     * @return array<string, mixed>|null
     */
    private static function replaced(array $effect, array $instruction, string $predicate): ?array
    {
        $windows = (array) $effect['windows'];
        $window = \count($windows) === 1 ? $windows[0] : null;
        $event = \is_array($window) && ($window['window'] ?? null) === self::WHEN ? ($window['event'] ?? null) : null;
        $subject = $instruction['target'] ?? null;
        if (!\is_array($event) || $event['resolved'] !== true || $instruction['verb'] !== null
            || $instruction['predicate'] === null || !\is_array($subject)
            || array_diff((array) $subject['categories'], self::PLAYERS) !== []) {
            return null;
        }
        $id = "{$effect['id']}.r";
        $node = [...InstructionNode::blank($id, $window['source'], null, false), 'resolved' => true,
            'condition' => InstructionNode::rehomed($event, (string) $event['id'], "{$id}.c"),
            'target' => InstructionNode::rehomed($subject, (string) $subject['id'], "{$id}.target"),
            'predicate' => self::WOULD, 'replacedPredicate' => $predicate];

        return InstructionNode::ordered($node);
    }
}

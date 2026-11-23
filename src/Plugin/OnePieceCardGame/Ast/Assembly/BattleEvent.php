<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

/**
 * **The event a card of a battle reprises** (one-piece E4/5.1.31, schema 1.10 `Selector.battle.event`, ADR 0352,
 * ADR 0353; `document/ast/assembler.md#evenement-du-combat`): « At the end of a battle in which this Character battles
 * your opponent's Character …, place **the opponent's Character you battled with** … » — a group marked
 * `battled_card` (7.1.5.2) designates the OBJECT of the effect's window event, a resolved leaf of the predicate
 * `battles`: its `event` is that leaf's identifier. With no such event in the effect, the group stays unresolved —
 * nothing names the battle it speaks of. A group marked `attacking_card` (7.1.1.1) keeps `event` `null`: the battle
 * is the current one, of a bracketed window that writes no event.
 */
final class BattleEvent
{
    private const BATTLED = 'battled_card';
    private const BATTLES = 'battles';

    /**
     * @param array<string, mixed> $node an effect
     *
     * @return array<string, mixed>
     */
    public static function resolve(array $node): array
    {
        $event = null;
        foreach ((array) ($node['windows'] ?? []) as $window) {
            $leaf = \is_array($window) ? ($window['event'] ?? null) : null;
            if (\is_array($leaf) && ($leaf['predicate'] ?? null) === self::BATTLES && ($leaf['resolved'] ?? false)) {
                $event = (string) $leaf['id'];
            }
        }
        foreach (['condition', 'cost', 'instructions', 'replaces'] as $key) {
            if (\is_array($node[$key] ?? null)) {
                $node[$key] = self::named($node[$key], $event);
            }
        }

        return $node;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function named(array $node, ?string $event): array
    {
        if (($node['battle']['card'] ?? null) === self::BATTLED) {
            $node['battle']['event'] = $event;
            $node['resolved'] = $event !== null && ($node['resolved'] ?? false);
        }
        foreach ($node as $key => $value) {
            if (\is_array($value) && $key !== 'source' && $key !== '_unparsed' && $key !== 'battle') {
                $node[$key] = self::named($value, $event);
            }
        }

        return $node;
    }
}

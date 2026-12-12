<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-valeurs"></a>
 * What the engine reads of the Gigs of a side — cyberpunk E8/2.14, E8/2.16.
 *
 * - **a filter's `reference`** that needs no antecedent: « cost equal to any friendly Gig values » (Hanako Arasaka: In a
 *   Gilded Cage) — the values of the Gigs of a side (6.3), a card's cost equal to ANY of them; « a value not shared by
 *   a friendly Gig » (Gorilla Arms, `not_shared`) — a die's value equal to none of them; « the value of a
 *   friendly d20 » (Over the Edge, E8/2.23.1) only the Gigs of that shape (FAQ A201: a d20 at the Fixer is no Gig). A
 *   reference to an antecedent
 *   (« that Gig's value ») is not read;
 * - **the value-pairs of a side** (6.6, 6.6.1): two dice of the same value in the same Gig area, each die counted in one
 *   pair at most — « for each friendly value-pair of Gigs » (`forEach` of `types: [value_pair]`);
 * - **the die a role designates** ([`chosen()`](#le-de-designe)) and where it lies (`located()`), read by the offer of
 *   a number (6.4: bounded by the die's faces) and by the verbs of the Gigs.
 */
final class GigValues
{
    /**
     * The Gigs a reference names, `null` when it is not that form.
     *
     * @return array<string, mixed>|null
     */
    public static function reference(mixed $reference): ?array
    {
        if (!\is_array($reference) || 'value' !== ($reference['property'] ?? null)) {
            return null;
        }
        $of = $reference['of'] ?? null;
        $dice = \is_array($of) && isset($of['dice']) && !isset($of['types']); // E8/2.23.1: « a friendly d20 »
        if (!\is_array($of) || (['gig'] !== ($of['types'] ?? null) && !$dice) || isset($of['ref'])) {
            return null;
        }
        if (!\in_array($of['quantifier'] ?? null, ['any', 'a'], true)) {
            return null;
        }

        return self::fields($of);
    }

    /**
     * E8/2.21: « that Gig's value » — the place whose binding holds the Gig (`triggers.0.event.target`, the Gig a
     * replacement's event names), `null` when the reference is not that form.
     */
    public static function referred(mixed $reference): ?string
    {
        if (!\is_array($reference) || 'value' !== ($reference['property'] ?? null)) {
            return null;
        }
        $of = $reference['of'] ?? null;
        $at = \is_array($of) ? ($of['antecedent']['at'] ?? null) : null;

        $named = \is_array($of) && ('that' === ($of['ref'] ?? null) // E8/2.23.5: « the Gig's value », the same
            || (!isset($of['ref']) && 'the' === ($of['quantifier'] ?? null)));

        return $named && ['gig'] === ($of['types'] ?? null) && \is_string($at) ? $at : null;
    }

    /**
     * The values of the Gigs of the side the node names, seen from the effect's controller (6.8: a Gig area's dice).
     *
     * @param array<string, mixed> $of
     *
     * @return list<int>
     */
    public static function of(GameState $state, int $controller, array $of): array
    {
        $values = [];
        foreach (self::seats($controller, $of) as $seat) {
            foreach ($state->seat($seat)->dice(ZoneKind::Gig) as $die) {
                if (!isset($of['dice']) || \in_array($die->shape->value, (array) $of['dice'], true)) {
                    $values[] = $die->value;
                }
            }
        }

        return $values;
    }

    /**
     * « each friendly value-pair of Gigs », `null` when the node is not that form.
     *
     * @return array<string, mixed>|null
     */
    public static function pairForm(mixed $node): ?array
    {
        if (!\is_array($node) || ['value_pair'] !== ($node['types'] ?? null) || 'each' !== ($node['quantifier'] ?? null)) {
            return null;
        }
        $extra = array_diff(array_map('strval', array_keys($node)), ['types', 'quantifier', 'allegiance', 'text']);

        return [] === $extra ? self::fields($node) : null;
    }

    /**
     * 6.6, 6.6.1: the value-pairs of the side `$of` names — in each Gig area, ⌊dice of a value / 2⌋ summed over its
     * values (the example of 6.6.1: a d4, a d6 and a d8 of the same value are ONE pair).
     *
     * @param array<string, mixed> $of
     */
    public static function pairs(GameState $state, int $controller, array $of): int
    {
        $pairs = 0;
        foreach (self::seats($controller, $of) as $seat) {
            $byValue = array_count_values(array_map(
                static fn (GigDie $die): int => $die->value,
                $state->seat($seat)->dice(ZoneKind::Gig),
            ));
            foreach ($byValue as $count) {
                $pairs += intdiv($count, 2);
            }
        }

        return $pairs;
    }

    /**
     * <a id="le-de-designe"></a>
     * The die a role of the instruction asked about designates: the one chosen for it (`choose_targets`), else, for a
     * `ref` (« increase it », « reroll it »), the first die its antecedent's binding names — `null` when none.
     */
    public static function chosen(Asked $asked, string $role): ?DieIdentity
    {
        $bound = $asked->bound($asked->place($role));
        if (null !== $bound) {
            return $bound->dice[0] ?? null;
        }
        $at = $asked->role($role)['antecedent']['at'] ?? null;
        if (!\is_string($at)) {
            return null;
        }
        $bound = $asked->bound($at) ?? $asked->bound((string) preg_replace('/\.[a-z]+$/', '', $at));

        return $bound->dice[0] ?? null;
    }

    /** @return array{0: int, 1: GigDie}|null the seat whose Gig area holds the die, and the die — `null` elsewhere */
    public static function located(GameState $state, DieIdentity $identity): ?array
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->dice(ZoneKind::Gig) as $die) {
                if ($identity->names($die)) {
                    return [$seat->seat, $die];
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $of
     *
     * @return list<int>
     */
    private static function seats(int $controller, array $of): array
    {
        return match ($of['allegiance'] ?? null) {
            'friendly' => [$controller],
            'rival' => [1 - $controller],
            default => [$controller, 1 - $controller],
        };
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function fields(array $node): array
    {
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }
}

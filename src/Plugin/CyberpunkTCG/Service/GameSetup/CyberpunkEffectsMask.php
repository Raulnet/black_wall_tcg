<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * What ONE seat may read of the effects of a state (contract 1.5, cyberpunk E8/1.7) — the key `effects` of
 * [`CyberpunkSeatMask::state()`](CyberpunkSeatMask.php#etat), every key where it is.
 *
 * <a id="effets"></a>
 * **No card the seat does not see passes through it**, the floor the fiche 4.8 builds on:
 *
 * - a **source** whose card the seat does not see is served `{id, hidden: true}`, its id the card's [name by
 *   place](CyberpunkHiddenCards.php#nom-de-place) — its corpus card, its face and its Power taken out;
 * - every card a **binding**, a lasting effect or a mark names is its name by place when the seat does not see it;
 * - a **first time past** is served only when the seat sees a card of its corpus card: its card would otherwise say
 *   what a hidden area holds.
 *
 * The cards an effect resolving shows ([`Sights`](../../Game/Effect/Sights.php#qui-voit)) are seen through the same
 * `CyberpunkHiddenCards` the seat's mask builds: a card searched or looked at by its looker only, a card revealed by
 * both (séquence B12, E8/2.14); `projection.effects` lists them ([`CyberpunkEffectsView`](CyberpunkEffectsView.php#forme), E8/4.8).
 */
final class CyberpunkEffectsMask
{
    /**
     * @param array<string, mixed> $effects  `Effects::toArray()`
     * @param list<string>         $visible  the corpus cards of the cards the seat sees
     *
     * @return array<string, mixed>
     */
    public static function of(array $effects, CyberpunkHiddenCards $hidden, array $visible): array
    {
        $effects['pending'] = array_map(
            static fn (array $one): array => self::instance($one, $hidden),
            $effects['pending'],
        );
        if (null !== $effects['resolving']) {
            $effects['resolving']['effect'] = self::instance($effects['resolving']['effect'], $hidden);
            $effects['resolving']['done'] = self::bindings($effects['resolving']['done'], $hidden);
        }
        if (null !== $effects['suspended']) { // E8/2.21: the effect a replacement stopped, masked as the one resolving
            $effects['suspended']['effect'] = self::instance($effects['suspended']['effect'], $hidden);
            $effects['suspended']['done'] = self::bindings($effects['suspended']['done'], $hidden);
        }
        $effects['replaced'] = array_map(static fn (array $one): array => [
            ...$one,
            'card' => $hidden->name($one['card']),
            'cards' => array_map($hidden->name(...), $one['cards']),
        ], $effects['replaced']);
        $effects['lasting'] = array_map(static fn (array $one): array => [
            ...$one,
            'source' => self::source($one['source'], $hidden),
            'cards' => array_map($hidden->name(...), $one['cards']),
        ], $effects['lasting']);
        $effects['delayed'] = array_map(static fn (array $one): array => [
            ...$one,
            'source' => self::source($one['source'], $hidden),
            'bound' => self::bindings($one['bound'], $hidden),
        ], $effects['delayed']);
        $effects['oncePerTurn'] = self::marks($effects['oncePerTurn'], $hidden, $visible);

        return $effects;
    }

    /**
     * @param list<array<string, mixed>> $marks
     * @param list<string>               $visible
     *
     * @return list<array<string, mixed>>
     */
    private static function marks(array $marks, CyberpunkHiddenCards $hidden, array $visible): array
    {
        $served = [];
        foreach ($marks as $mark) {
            if (in_array($mark['card'], $visible, true)) {
                $about = $mark['about'];
                $served[] = [...$mark, 'about' => null === $about ? null : $hidden->name($about)];
            }
        }

        return $served;
    }

    /**
     * @param array<string, mixed> $instance
     *
     * @return array<string, mixed>
     */
    private static function instance(array $instance, CyberpunkHiddenCards $hidden): array
    {
        return [
            ...$instance,
            'source' => self::source($instance['source'], $hidden),
            'bound' => self::bindings($instance['bound'], $hidden),
        ];
    }

    /**
     * @param array<string, mixed> $source
     *
     * @return array<string, mixed>
     */
    private static function source(array $source, CyberpunkHiddenCards $hidden): array
    {
        return $hidden->hides($source['id']) ? ['id' => $hidden->name($source['id']), 'hidden' => true] : $source;
    }

    /**
     * @param list<array<string, mixed>> $bindings
     *
     * @return list<array<string, mixed>>
     */
    private static function bindings(array $bindings, CyberpunkHiddenCards $hidden): array
    {
        return array_map(static fn (array $binding): array => [
            ...$binding,
            'cards' => array_map($hidden->name(...), $binding['cards']),
        ], $bindings);
    }
}

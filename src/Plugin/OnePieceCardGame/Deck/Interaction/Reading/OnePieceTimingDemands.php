<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Reading;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionSide;

/**
 * The demands an EFFECT carries outside its instructions — one-piece E8/2.1: a `[DON!! xN]` restriction asks for DON!!
 * given to the card itself (`don_given`, 10.2.9), an `[On K.O.]` window for its own K.O. (`ko`, 10.2.17) — both on the
 * card itself, fed by the rule (ADR 0614) — and a `DON!! −N` cost for DON!! on the player's field (`don_field`,
 * 10.2.10).
 */
final class OnePieceTimingDemands
{
    public static function read(OnePieceAstSpot $spot, OnePieceDemandCollector $demands): void
    {
        $effect = $spot->node;
        foreach (array_filter((array) ($effect['restrictions'] ?? []), 'is_array') as $restriction) {
            if ('don_x' === ($restriction['keyword'] ?? null)) {
                $demands->demand($spot, 'don_given', OnePieceInteractionSide::Self);
            }
        }
        foreach (array_filter((array) ($effect['windows'] ?? []), 'is_array') as $window) {
            if ('on_ko' === ($window['keyword'] ?? null)) {
                $demands->demand($spot, 'ko', OnePieceInteractionSide::Self);
            }
        }
        if (self::costsDon($effect)) {
            $demands->demand($spot, 'don_field', OnePieceInteractionSide::Own);
        }
    }

    /** @param array<string, mixed> $effect whether its cost holds a `DON!! −N` */
    public static function costsDon(array $effect): bool
    {
        $cost = \is_array($effect['cost'] ?? null) ? $effect['cost'] : [];
        foreach (array_filter((array) ($cost['actions'] ?? []), 'is_array') as $action) {
            if ('don_minus_x' === ($action['keyword'] ?? null)) {
                return true;
            }
        }

        return false;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Resolve\KoProhibitions;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The PROTECTION that plays (1.3.3, one-piece E5/4.27): a K.O. aimed at a Character that an effect in progress forbids
 * — « … cannot be K.O.'d [in battle | by your opponent's effects] » (`Resolve/KoProhibitions`, `effects[]` `cannot`
 * named `ko`, `ko_in_battle`, `ko_by_opponents`, `ko_by_your`, `ko_by_effect`) — does not happen, and nothing of it is
 * written in the state: the card simply stays. It is served only where the two states NAME the card the K.O. aimed
 * at, read with the same prohibition the engine reads:
 *
 * - the Character a battle won attacks (`battle.target`, [`DamageSteps`](DamageSteps.php#ordre)), still in its area
 *   after the Damage step — the cause a battle (10.2.1.3);
 * - a Character an instruction `ko` designated (`resolution.current.designated`, [`EffectVerbs`](EffectVerbs.php)),
 *   still in its area after the rank — the cause the effect of the seat that resolves it.
 *
 * <a id="forme"></a>
 * `prevent {seat, card, by, source}`: `seat` the Character's, `card` its identity (on the field, public), `by` the name
 * of the effect in progress that forbids it — the first in `effects[]` that alone forbids that K.O. —, `source` the
 * card that effect comes from (`effects[].source.card`, one-piece E5/4.27.1, ADR 0486 point 3): another card, or the
 * protected Character itself. A reader that sees `source` in neither state is not served it — the key is absent
 * ([`StepMove::prevented()`](StepMove.php#protection)).
 *
 * <a id="ce-qui-manque"></a>
 * **What the state does not say**: a K.O. an effect aims at without keeping its designation (« K.O. all … », the
 * effect over in the rank), and a printed prohibition (`KoGuards`, written `executed` in `resolution.outcomes`, window
 * `permanent`): the outcome names the card that protects, never the card protected. Neither is served, and no game of
 * the protocol plays either.
 */
final class ProtectionSteps
{
    /** The effect in progress that forbids the K.O. of `$card` by that cause — the first alone to —, or null. */
    public static function by(GameState $state, string $card, ?int $byEffectOf): ?ActiveEffect
    {
        foreach ($state->effects->effects as $effect) {
            if (ModifiedValue::Cannot !== $effect->modification->modifies || !in_array($card, $effect->cards, true)) {
                continue;
            }
            $alone = StateEffects::replaced($state, new ActiveEffects([$effect]));
            if (KoProhibitions::forbids($alone, $card, $byEffectOf)) {
                return $effect;
            }
        }

        return null;
    }

    /** [Above](#forme) — the battle's target, protected, still in `$seat`'s Character area after; else null. */
    public static function battled(GameState $before, GameState $after, int $seat, string $card): ?StepMove
    {
        $by = self::by($before, $card, null);

        return null !== $by && self::stays($before, $after, $seat, $card)
            ? self::prevent($seat, $card, $by, $before, $after) : null;
    }

    /**
     * [Above](#forme) — each Character an instruction `ko` of the rank designated, protected from the effect's seat,
     * still in its area after.
     *
     * @return list<StepMove>
     */
    public static function prevented(GameState $before, GameState $after, EffectVerbs $verbs): array
    {
        $seat = ($before->resolution->current ?? $after->resolution->current)?->effect->seat;
        if (null === $seat) {
            return [];
        }
        $moves = [];
        foreach ($verbs->designatedBy(KoProhibitions::VERB) as $card) {
            $owner = str_starts_with($card, 's1-') ? 1 : 0;
            $by = self::by($before, $card, $seat);
            if (null !== $by && self::stays($before, $after, $owner, $card)) {
                $moves[] = self::prevent($owner, $card, $by, $before, $after);
            }
        }

        return $moves;
    }

    private static function stays(GameState $before, GameState $after, int $seat, string $card): bool
    {
        return in_array($card, $before->seat($seat)->zone(ZoneKind::Character)->ids(), true)
            && in_array($card, $after->seat($seat)->zone(ZoneKind::Character)->ids(), true);
    }

    private static function prevent(int $seat, string $card, ActiveEffect $by, GameState $before, GameState $after): StepMove
    {
        return StepMove::prevented(['seat' => $seat, 'card' => $card, 'by' => (string) $by->modification->keyword,
            'source' => $by->modification->sourceCard], $before, $after);
    }
}

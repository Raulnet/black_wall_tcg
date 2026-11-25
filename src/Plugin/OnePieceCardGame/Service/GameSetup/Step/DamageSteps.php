<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The Damage step and the End of a battle (7.1.4, 7.1.5, one-piece E5/4.16) — read in the two states, never in the
 * engine. The imposed step that follows the last request of a battle chains them in ONE rank (ADR 0372), with the
 * `main` request posed again: it starts at the Damage step at rest (after « Ne pas contrer »), at the Counter step at
 * rest (after the last counter, none offered any more) or at the End step at rest (after the effects it opened).
 *
 * <a id="ordre"></a>
 * **The order**, the rule's:
 * - `clash {attacker, target, attack, defense, won}` (7.1.4) — the two powers read by `CurrentPower` on the state
 *   before, which is the state before the damage: nothing is written between the end of the Counter step and the
 *   comparison (7.1.3.1.3); `won` when the attack is at least the defense (7.1.4.1);
 * - the battle won on a **Leader** (7.1.4.1.1.2): `move` of the top card of its Life to its hand — a private card,
 *   named by its identity to its owner and by its place to the other seat (`StepNames`, as a draw);
 * - the battle won on a **Character** (7.1.4.1.2, 10.2.1.2): `don {seat, count, from: given, to: rested, card}` when it
 *   held DON!! (6.5.5.4), then `move` from the Character area to the trash;
 * - the battle lost (7.1.4.2): nothing more — « L'attaque échoue » is the line's;
 * - **the End** (7.1.5.3, 7.1.5.4): `expire {seat, cards}`, the effects « this battle » of the active seat then of the
 *   other that end, on the cards of the field after (`TurnEndSteps#expire`, the duration `this_battle`). `battle`
 *   becomes null.
 * A rank that starts at the End step serves its `expire` alone: its comparison was an earlier rank's.
 *
 * <a id="partiel"></a>
 * **What stays `partial`**, each until its fiche: a Life card with a `[Déclenchement]` (the `trigger` request, E5/4.26)
 * or taken by [Exil], a [Double attaque] (two Life cards), a replacement of the damage (E5/4.27), a Leader hit without
 * Life and the end of the game (E5/4.28), an effect the K.O. or the End opened (`[En cas de KO]`, « at the end of this
 * battle »): the two states must read as THIS step — the battle lifted, the `main` request posed to the active seat, no
 * effect opened (`resolution` unchanged), the effects in progress those before minus the K.O.'d card's and the « this
 * battle » ones, exactly. A rank that starts at the Attack step, the Block and Counter steps crossed in the same
 * snapshot, answers null: the state before the damage is not one it holds.
 */
final class DamageSteps
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove>|null the moves of the end of a battle, null when the two states are not it */
    public static function imposed(GameState $before, GameState $after, ?CurrentPower $power): ?array
    {
        $battle = $before->battle;
        $active = $before->activeSeat;
        if (null === $power || null === $battle || null === $battle->target || null === $active
            || !self::atRest($before, $after, $battle, $active)) {
            return null;
        }
        if (BattleStep::End === $battle->step) {
            return self::ended($before, $after, $before->effects);
        }
        $clash = self::clash($before, $battle, $active, $power);
        if (null === $clash) {
            return null;
        }
        $outcome = $clash->fields['won'] ? self::won($before, $after, $battle->target, 1 - $active) : [[], null];
        if (null === $outcome) {
            return null;
        }
        [$moves, $knockedOut] = $outcome;
        $effects = null === $knockedOut ? $before->effects : $before->effects->leaving($knockedOut);
        $expired = self::ended($before, $after, $effects);

        return null === $expired ? null : [$clash, ...$moves, ...$expired];
    }

    /**
     * Whether the two states are a battle at rest at its Counter, Damage or End step, lifted after with the `main`
     * request posed to the active seat — the same turn, no damage pending, no effect opened.
     */
    private static function atRest(GameState $before, GameState $after, Battle $battle, int $active): bool
    {
        $steps = [BattleStep::Counter, BattleStep::Damage, BattleStep::End];

        return in_array($battle->step, $steps, true) && null === $before->pending && null === $before->outcome
            && null === $battle->damages && null === $battle->replacement && null === $battle->checked
            && Phase::Main === $before->phase && Phase::Main === $after->phase && $after->turn === $before->turn
            && $after->activeSeat === $active && null === $after->battle && null === $after->outcome
            && RequestKind::Main === $after->pending?->kind && $active === $after->pending->seat
            && json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray());
    }

    /** [Above](#ordre) — the two powers compared, read on the state before the damage. */
    private static function clash(GameState $before, Battle $battle, int $active, CurrentPower $power): ?StepMove
    {
        $attacker = $before->seat($active)->cardsById()[$battle->attacker] ?? null;
        $target = $before->seat(1 - $active)->cardsById()[(string) $battle->target] ?? null;
        $attack = null === $attacker ? null : $power->of($before, $active, $attacker);
        $defense = null === $target ? null : $power->of($before, 1 - $active, $target);
        if (null === $attack || null === $defense) {
            return null;
        }

        return StepMove::plain(StepMoveKind::Clash, [
            'attacker' => $battle->attacker,
            'target' => $battle->target,
            'attack' => $attack,
            'defense' => $defense,
            'won' => $attack >= $defense,
        ]);
    }

    /**
     * [Above](#ordre) — the battle won: one Life card to the hand, or the Character K.O.'d with its DON!!.
     *
     * @return array{list<StepMove>, string|null}|null the moves and the card K.O.'d, null when the states are not it
     */
    private static function won(GameState $before, GameState $after, string $target, int $defender): ?array
    {
        $side = $before->seat($defender);
        if (in_array($target, $side->zone(ZoneKind::Leader)->ids(), true)) {
            $top = $side->zone(ZoneKind::Life)->ids()[0] ?? null;
            if (null === $top) {
                return null;
            }
            $where = ['seat' => $defender, 'zone' => ZoneKind::Life->value];
            $whence = ['seat' => $defender, 'zone' => ZoneKind::Hand->value];

            return [[StepMove::card($top, $where, $whence, false, $before, $after)], null];
        }
        $moves = [];
        $count = count($side->donsGivenTo($target));
        if (0 < $count) {
            $moves[] = StepMove::plain(StepMoveKind::Don, [
                'seat' => $defender,
                'count' => $count,
                'from' => DonState::Given->value,
                'to' => DonState::Rested->value,
                'card' => $target,
            ]);
        }
        $where = ['seat' => $defender, 'zone' => ZoneKind::Character->value];
        $whence = ['seat' => $defender, 'zone' => ZoneKind::Trash->value];
        $moves[] = StepMove::card($target, $where, $whence, false, $before, $after);

        return [$moves, $target];
    }

    /**
     * [Above](#ordre) — the `expire` of the End (7.1.5.3, 7.1.5.4): `$effects` (those before, the K.O.'d card's
     * gone) without the « this battle » ones of the active seat, then of the other, must be exactly those after.
     *
     * @return list<StepMove>|null
     */
    private static function ended(GameState $before, GameState $after, ActiveEffects $effects): ?array
    {
        $active = (int) $before->activeSeat;
        $field = self::field($after);
        $moves = [];
        foreach ([$active, 1 - $active] as $seat) {
            $cards = [];
            foreach ($effects->effects as $effect) {
                if (EffectDuration::ThisBattle === $effect->duration && $seat === $effect->seat) {
                    $cards = [...$cards, ...array_values(array_intersect($effect->cards, $field))];
                }
            }
            if ([] !== $cards) {
                $moves[] = StepMove::plain(StepMoveKind::Expire, ['seat' => $seat, 'cards' => array_values(
                    array_unique($cards),
                )]);
            }
            $effects = $effects->ending(EffectDuration::ThisBattle, $seat);
        }

        return json_encode($effects->toArray()) === json_encode($after->effects->toArray()) ? $moves : null;
    }

    /** @return list<string> the cards of the Leader, Character and Stage areas of both seats */
    private static function field(GameState $state): array
    {
        $ids = [];
        foreach ($state->seats as $seat) {
            foreach (self::FIELD as $kind) {
                $ids = [...$ids, ...$seat->zone($kind)->ids()];
            }
        }

        return $ids;
    }
}

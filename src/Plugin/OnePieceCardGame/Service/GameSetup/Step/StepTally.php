<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What a list of moves says of the DON!! and of the orientation of the cards, checked against the state it must end in
 * (one-piece E5/4.8) — the half of `StepMoves::covers()` that the card places do not see.
 *
 * <a id="don"></a>
 * **A DON!! has no identity served**: they are interchangeable (3.9.2), a `don` move carries a count. Its places are
 * `don_deck`, `active`, `rested` and `given` — the last with the card that holds it. The check counts, per seat, the
 * DON!! of each place in the state before, applies every `don` move, and compares with the state after.
 *
 * <a id="orientation"></a>
 * **The orientation** of every card of a Leader, Character or Stage area in both states is the one before, set active
 * by a `ready` move, rested by a `rest` move (E5/4.13); it must be the one after. A card that entered or left those
 * areas is the card places' business.
 *
 * <a id="cible"></a>
 * **The target of the battle** (`battle.target`, 7.1.1.2) is the one before, changed by an `attack` move — whose
 * attacker must be the battle's in the state after —; it must be the one after (E5/4.13). A battle lifted after its
 * Damage step (a `clash` move), from its End step (E5/4.16) or from its Damage step resumed after a `[Déclenchement]`
 * (`battle.damages` set, E5/4.26) has no target after; a step that ends a battle or changes its target otherwise is
 * `partial`.
 *
 * <a id="puissance"></a>
 * **The power a `power` move gives** (E5/4.15) is read in the effects in progress, the half of the power the state
 * stores (`ActiveEffects::on()`): for each card a `power` move names, the `power` modifications on it after, minus
 * those before, must add up to the amounts the moves say. The current power itself — printed, permanents, DON!! — is
 * derived at each read by a service (`Battle/CurrentPower`), never by this pure function — so a base power SET (`set`)
 * and a power served by the value of its Count (E5/4.21, [`EffectValues`](EffectValues.php#ordre)) are not added.
 */
final class StepTally
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** The place a DON!! in `$state` is served at — the DON!! deck under its zone's name. */
    public static function place(DonState $state): string
    {
        return DonState::Deck === $state ? ZoneKind::DonDeck->value : $state->value;
    }

    /** @param list<StepMove> $moves */
    public static function covers(GameState $before, GameState $after, array $moves): bool
    {
        [$dons, $orientations] = [self::dons($before), self::orientations($before)];
        foreach ($moves as $move) {
            $fields = $move->fields;
            if (StepMoveKind::Don === $move->kind) {
                $seat = (int) $fields['seat'];
                $count = (int) $fields['count'];
                $from = self::key((string) $fields['from'], $fields['card']);
                $to = self::key((string) $fields['to'], $fields['card']);
                $dons[$seat][$from] = ($dons[$seat][$from] ?? 0) - $count;
                $dons[$seat][$to] = ($dons[$seat][$to] ?? 0) + $count;
            }
            $turned = [StepMoveKind::Ready->value => 'active', StepMoveKind::Rest->value => 'rested'];
            if (isset($turned[$move->kind->value]) && is_array($fields['cards'])) {
                foreach ($fields['cards'] as $id) {
                    $orientations[(string) $id] = $turned[$move->kind->value];
                }
            }
        }
        $now = self::orientations($after);

        return self::same($dons, self::dons($after)) && self::aimed($before, $after, $moves)
            && self::powered($before, $after, $moves)
            && [] === array_diff_assoc(array_intersect_key($orientations, $now), $now);
    }

    /**
     * [Above](#cible) — whether the battle's target in `$after` is the one the moves say.
     *
     * @param list<StepMove> $moves
     */
    private static function aimed(GameState $before, GameState $after, array $moves): bool
    {
        $target = $before->battle?->target;
        $resumed = BattleStep::Damage === $before->battle?->step && null !== $before->battle->damages;
        if (null !== $before->battle && null === $after->battle && (BattleStep::End === $before->battle->step
            || $resumed
            || [] !== array_filter($moves, static fn (StepMove $move): bool => StepMoveKind::Clash === $move->kind))) {
            return true;
        }
        foreach ($moves as $move) {
            if (StepMoveKind::Attack === $move->kind) {
                if ($after->battle?->attacker !== $move->fields['attacker']) {
                    return false;
                }
                $target = $move->fields['target'];
            }
        }

        return $target === $after->battle?->target;
    }

    /**
     * [Above](#puissance) — whether the `power` effects on each card a `power` move names grew by what the moves say.
     *
     * @param list<StepMove> $moves
     */
    private static function powered(GameState $before, GameState $after, array $moves): bool
    {
        $said = [];
        foreach ($moves as $move) {
            if (StepMoveKind::Power === $move->kind && isset($move->fields['amount'])
                && EffectValues::COUNT !== $move->verb) {
                $card = (string) $move->fields['card'];
                $said[$card] = ($said[$card] ?? 0) + (int) $move->fields['amount'];
            }
        }
        foreach ($said as $card => $amount) {
            if (self::power($after, $card) - self::power($before, $card) !== $amount) {
                return false;
            }
        }

        return true;
    }

    /** The sum of the `power` modifications of the effects in progress on `$card`. */
    private static function power(GameState $state, string $card): int
    {
        $sum = 0;
        foreach ($state->effects->on($card) as $modification) {
            $sum += ModifiedValue::Power === $modification->modifies ? (int) $modification->amount : 0;
        }

        return $sum;
    }

    /**
     * @param array<int, array<string, int>> $one
     * @param array<int, array<string, int>> $other
     */
    private static function same(array $one, array $other): bool
    {
        foreach ([0, 1] as $seat) {
            $a = array_filter($one[$seat] ?? []);
            $b = array_filter($other[$seat] ?? []);
            ksort($a);
            ksort($b);
            if ($a !== $b) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, array<string, int>> per seat, the count of DON!! of each place */
    private static function dons(GameState $state): array
    {
        $counts = [];
        foreach ($state->seats as $seat) {
            $counts[$seat->seat] = [];
            foreach ($seat->dons as $don) {
                $key = self::key(self::place($don->state), $don->holder);
                $counts[$seat->seat][$key] = ($counts[$seat->seat][$key] ?? 0) + 1;
            }
        }

        return $counts;
    }

    private static function key(string $place, mixed $card): string
    {
        return DonState::Given->value === $place ? $place . ':' . (is_string($card) ? $card : '') : $place;
    }

    /** @return array<string, string> the orientation of every card of a Leader, Character or Stage area */
    private static function orientations(GameState $state): array
    {
        $orientations = [];
        foreach ($state->seats as $seat) {
            foreach (self::FIELD as $kind) {
                foreach ($seat->zone($kind)->cards as $card) {
                    $orientations[$card->id] = (string) $card->orientation?->value;
                }
            }
        }

        return $orientations;
    }
}

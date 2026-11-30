<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CounterApplier;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The fact `counter` (7.1.3.1, one-piece E5/4.15) — read in the two states, never in the engine. The attacked seat
 * answers the `counter` request of the battle's Counter step, the seat that is not active, once per counter.
 *
 * <a id="personnage"></a>
 * **A Character of the hand** (7.1.3.1.1) serves TWO moves, in that order: `move {card, from: hand, to: trash,
 * faceDown: false}` — « défausser depuis sa main », the card revealed to all at this rank (`revealed`, E5/4.12) —, then
 * `power {seat, card, amount, until}` — the card `card` gains `amount` power for this battle (`until`: `this_battle`,
 * E5/4.21). `amount` is the value of the
 * effect in progress the fact WROTE (`CounterApplier::symbol()`: `power`, source effect `counter`, source card the card
 * trashed), read in the state after, never recomputed. The two states must read as that counter: the battle at its
 * Counter step before and after, ONE card of the seat's hand now in its trash, ONE effect in progress more, that one.
 *
 * <a id="ne-pas-contrer"></a>
 * **No card** (« Ne pas contrer ») serves NO move: no card left the hand, the effects in progress unchanged, the battle
 * past its Counter step — its line says it.
 *
 * <a id="evenement"></a>
 * **An Event `[Contre]`** (7.1.3.1.2, 2.7.3, one-piece E5/4.25) — « s'acquitter du coût d'une carte Événement de sa
 * main ayant [Contre], puis la défausser pour activer l'effet [Contre] » — serves what an Event played in the Main
 * phase serves ([`MainSteps`](MainSteps.php#jouer-un-evenement)), in that order: the payment
 * `don {seat, count, from: active, to: rested, card: null}` — none for a cost of zero —, then
 * `move {card, from: hand, to: trash, faceDown: false}`, `revealed` to the other seat. The two states must read as
 * that counter: the battle at its Counter step before and after, NO effect in progress more — its `[Contre]` is only
 * queued (`CounterApplier`), it applies in the following imposed ranks. **The cost of that `[Contre]`**, paid with the
 * card (`DON!! −1`, « You may trash 1 card from your hand: »), follows, read by `CostSteps` as for an Event played
 * ([`MainSteps`](MainSteps.php#cout-de-l-effet), one-piece E5/5.2.4). Several counters in one step are one fact and
 * one rank each, each served alone.
 */
final class CounterSteps
{
    /** @return list<StepMove>|null the moves of a `counter` fact, null when the two states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if ('counter' !== $fact->kind || Phase::Main !== $before->phase || Phase::Main !== $after->phase
            || $after->turn !== $before->turn || null === $before->activeSeat || $fact->seat === $before->activeSeat
            || BattleStep::Counter !== $before->battle?->step) {
            return null;
        }
        $trashed = array_values(array_intersect(
            $before->seat($fact->seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($fact->seat)->zone(ZoneKind::Trash)->ids(),
        ));
        $added = self::added($before, $after);
        if ([] === $trashed && [] === $added) {
            return BattleStep::Counter === $after->battle?->step ? null : [];
        }
        if ([] === $added) {
            return BattleStep::Counter === $after->battle?->step
                ? MainSteps::playEvent($before, $after, $fact->seat, $fact->cards[0] ?? null)
                : null;
        }
        $effect = $added[0];
        if (1 !== count($trashed) || 1 !== count($added) || !self::symbol($effect, $trashed[0])
            || BattleStep::Counter !== $after->battle?->step) {
            return null;
        }
        $where = ['seat' => $fact->seat, 'zone' => ZoneKind::Hand->value];
        $whence = ['seat' => $fact->seat, 'zone' => ZoneKind::Trash->value];

        return [
            StepMove::revealed($trashed[0], $where, $whence, $before, $after),
            StepMove::plain(StepMoveKind::Power, [
                'seat' => $fact->seat,
                'card' => $effect->cards[0],
                'amount' => (int) $effect->modification->amount,
                'until' => $effect->duration->value,
            ]),
        ];
    }

    /** Whether `$effect` is the Counter of `$card` (`CounterApplier::symbol()`): `power`, one card, an amount. */
    private static function symbol(ActiveEffect $effect, string $card): bool
    {
        $modification = $effect->modification;

        return ModifiedValue::Power === $modification->modifies
            && CounterApplier::SYMBOL === $modification->sourceEffect
            && $card === $modification->sourceCard && null !== $modification->amount && 1 === count($effect->cards);
    }

    /** @return list<ActiveEffect> the effects in progress of `$after` that `$before` does not have, by their form */
    private static function added(GameState $before, GameState $after): array
    {
        $was = array_map(
            static fn (ActiveEffect $one): string => (string) json_encode($one->toArray()),
            $before->effects->effects,
        );
        $added = [];
        foreach ($after->effects->effects as $effect) {
            $key = array_search((string) json_encode($effect->toArray()), $was, true);
            if (false === $key) {
                $added[] = $effect;
            } else {
                unset($was[$key]);
            }
        }

        return $added;
    }
}

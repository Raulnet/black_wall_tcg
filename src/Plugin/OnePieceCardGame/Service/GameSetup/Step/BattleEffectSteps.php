<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="fin-du-combat"></a>
 * **The Damage step and the End of a battle, with the effect that resolves in the same rank** (one-piece E5/5.2.3,
 * ADR 0476): an imposed rank that comes to the Damage step or past it — the battle lifted, or kept at its Damage step
 * for a `[Déclenchement]`, or kept at its End step for an effect — while an effect opens, resolves or closes in it.
 * Its moves are the battle's ([`DamageSteps`](DamageSteps.php#ordre), the steps it crosses writing none, ADR 0430) and
 * the effect's ([`EffectCards`](EffectCards.php#en-entier) and the values it poses), each read on its half of the rank.
 *
 * <a id="etat"></a>
 * **The two halves** meet at one state (`worked()`): the state before with everything the effect did — its
 * resolution, the cards it moved (where the state after has them), the DON!! it moved, the orientations it changed,
 * the values it posed, the shuffles it drew — and nothing the battle did: the battle, the request, its target K.O.'d
 * and the Life cards it dealt where the state before has them, the seats' own marks. `EffectCards` reads the state
 * before to that one, `DamageSteps` that one to the state after: what each says is checked by its own reader, and the
 * whole list by `StepMoves::covers()`.
 *
 * <a id="ordre"></a>
 * **The order** is the engine's, read in the window of the effect: an effect at work before the rank, or one the
 * Attack step opens (7.1.1.3: `[En attaquant]`, `[Attaque adverse]`, « when … attacks »), is done before the Damage
 * step — its cards and values first, then the battle's moves; an `[En cas de KO]` (10.2.17) or a « when … » that the
 * battle's K.O. opens comes after that K.O. — the battle's moves, then the effect's, then the `expire` of the End. The
 * `effect` moves themselves are placed by `StepMoves` as everywhere ([`EffectSteps`](EffectSteps.php#ordre)).
 *
 * <a id="declenchement"></a>
 * **The effect of an activated `[Déclenchement]`** (10.1.5.3, one-piece E5/5.2.6): the battle resumed at its Damage
 * step, its card held in no zone (`resolution.outside`, E5/4.26) while its effect, current or queued, is done in the
 * rank — then the card placed on its owner's trash (`TriggerSteps::aftermath()`) and the battle goes on. The state the
 * two halves meet at keeps that card in no zone: the effect is done, the card not placed yet. Its moves: the effect's,
 * then the card from `outside` to the trash, then what is left of the battle (the `expire` of the End).
 *
 * <a id="coup-final"></a>
 * **The final blow with an effect** (7.1.4.1.1.1, 9.2.1.1, one-piece E5/5.2.7): the battle compared on a Leader with
 * no Life left while an effect opens, resolves or closes in the rank — the game over, the battle kept at its End step.
 * The second half is the final blow ([`DamageSteps#coup-final`](DamageSteps.php#coup-final)) read from the state the
 * two halves meet at, and `game_over` ends the rank as everywhere ([`EndSteps#fin`](EndSteps.php#fin)): the effect's
 * moves, then `clash`, then `game_over`.
 *
 * <a id="ko-qui-ouvre"></a>
 * **An effect at work before the rank and one the K.O. opens** (one-piece E5/5.2.7): when the one the K.O. opens has
 * done nothing yet — current after, at its first instruction, nothing designated, its request posed —, every move of
 * the first half is the earlier effect's, done before the Damage step: its moves, then the battle's.
 *
 * <a id="joue"></a>
 * **The card of a `[Déclenchement]` « Play this card »** (10.1.5.3, one-piece E5/5.5) that its own effect places on
 * its owner's field in the rank is the effect's ([`EffectCardRest#joue`](EffectCardRest.php#joue)): `move` from
 * `outside` to the Character area, among the effect's moves — the state the two halves meet at holds it there, and
 * the battle places nothing on the trash.
 *
 * <a id="franchi"></a>
 * **From the Attack or Block step** (one-piece E5/5.5): a battle at rest there, not blocked, whose rank opens only
 * `[En cas de KO]` (10.2.17, a window only the K.O. opens; a « when … » may open before the damage) crosses to the
 * Damage step as one that opens nothing ([`DamageSteps#attaque`](DamageSteps.php#attaque), `crossedTo()`): nothing
 * opened before the damage, so nothing changed a power or a place between the attack and the comparison.
 *
 * <a id="invisible"></a>
 * **What stays `partial`**: an effect at work in the rank that lasts « this battle » (a `[Contre]` « gains +1000
 * power during this battle », 7.1.3.1.2) — the value is posed, compared by the Damage step and ended by the End in the
 * same rank, so neither state shows it and the `clash` would read a wrong power; an effect that designated a card the
 * battle moves (its value leaves with it, in neither state either); an effect the K.O. opens that poses a value, or
 * that did something while an earlier one was at work; more than one card held in no zone, or one still held after
 * the rank; a replacement — each its fiche's.
 */
final class BattleEffectSteps
{
    private const array REACHED = [BattleStep::Damage, BattleStep::End];

    /** The windows of an effect the battle's K.O. opens (10.2.17, 8.1.3.1.1): after the K.O., not before the damage. */
    private const array AFTER_KO = [EffectWindow::OnKo, EffectWindow::When];

    /** @return list<StepMove>|null [above](#ordre), null for a rank that is not one */
    public static function imposed(
        GameState $before,
        GameState $after,
        ?CompiledTexts $texts,
        ?CurrentPower $power = null,
    ): ?array {
        if (self::afterKoOnly($before, $after)) { // [above](#franchi)
            $before = DamageSteps::crossedTo($before);
        }
        [$was, $is] = [$before->battle, $after->battle];
        if (null === $texts || null === $was || null === $was->target || null !== $before->pending
            || null !== $before->outcome || (null !== $is && ($is->step === $was->step
                || !in_array($is->step, self::REACHED, true) || $is->target !== $was->target))
            || null === self::held($before, $after)
            || json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray())) {
            return null;
        }
        $verbs = EffectVerbs::of($texts, $before, $after);
        $fought = self::fought($before, $after);
        foreach ($fought as $id) {
            if ($verbs->designates($id)) {
                return null;
            }
        }
        if ($verbs->lasts(EffectDuration::ThisBattle->value)) { // [above](#invisible)
            return null;
        }
        $worked = self::worked($before, $after, $fought);
        $effect = EffectCards::imposed($before, $worked, $texts, $power);
        $battle = null === $effect ? null : self::battle($worked, $after, $power);

        return null === $effect || null === $battle ? null : self::ordered($before, $after, $fought, $effect, $battle);
    }

    /**
     * The second half: the battle lifted or kept at its Damage step, kept at its End step by the effect its K.O.
     * opened, or — the game over — the final blow ([above](#coup-final)).
     *
     * @return list<StepMove>|null
     */
    private static function battle(GameState $worked, GameState $after, ?CurrentPower $power): ?array
    {
        if (null !== $after->outcome) {
            return DamageSteps::finalBlow($worked, $after, $power);
        }

        return DamageSteps::imposed($worked, $after, $power) ?? DamageSteps::held($worked, $after, $power);
    }

    /**
     * [Above](#declenchement) — the card held in no zone before and placed in the rank (none, or the one of a
     * `[Déclenchement]` done); null when more are held, or one still is after.
     *
     * @return list<CardInstance>|null
     */
    private static function held(GameState $before, GameState $after): ?array
    {
        $held = $before->resolution->outside;

        return 1 < count($held) || [] !== $after->resolution->outside ? null : $held;
    }

    /**
     * The cards the battle moved — its target K.O.'d (from the field to the trash) or the Life cards it dealt to the
     * defender's Leader — read only when the rank starts before the End, where nothing is compared any more.
     *
     * @return list<string>
     */
    private static function fought(GameState $before, GameState $after): array
    {
        $battle = $before->battle;
        $active = $before->activeSeat;
        if (null === $battle || null === $battle->target || null === $active || BattleStep::End === $battle->step) {
            return [];
        }
        $defender = 1 - $active;
        [$was, $is] = [StepPlaces::of($before), StepPlaces::of($after)];
        $leader = $before->seat($defender)->zone(ZoneKind::Leader)->ids();
        if (!in_array($battle->target, $leader, true)) {
            $place = $was[$battle->target] ?? null;

            return ZoneKind::Character->value === ($place['zone'] ?? null) && ($is[$battle->target] ?? null) !== $place
                ? [$battle->target] : [];
        }

        return array_values(array_filter(
            $before->seat($defender)->zone(ZoneKind::Life)->ids(),
            static fn (string $id): bool => ($is[$id] ?? null) !== $was[$id],
        ));
    }

    /**
     * [Above](#etat) — the state before with what the effect did and nothing the battle did.
     *
     * @param list<string> $fought
     */
    private static function worked(GameState $before, GameState $after, array $fought): GameState
    {
        $state = $before->toArray();
        $later = $after->toArray();
        $state['resolution'] = $later['resolution'];
        $state['draws'] = $later['draws'];
        $state['effects'] = self::effects($before, $after, $fought);
        $held = EffectCardRest::played($before, $after) ? [] : (array) self::held($before, $after); // [above](#joue)
        $placed = [...$fought, ...array_map(static fn (CardInstance $card): string => $card->id, $held)];
        foreach ([0, 1] as $seat) {
            $state['seats'][$seat]['zones'] = self::zones($before, $after, $seat, $fought, $placed);
            $state['seats'][$seat]['don'] = self::dons($before, $after, $seat, $fought);
        }
        $worked = GameState::fromArray($state);
        foreach ($held as $card) { // [above](#declenchement): done, not placed yet
            $worked = NoZone::holding($worked, $card);
        }

        return $worked;
    }

    /**
     * The effects in progress of `worked()`: those before, less the cards the effect took off the field, then those the
     * state after carries that the state before did not — the ones the rank posed.
     *
     * @param list<string> $fought
     *
     * @return list<array<string, mixed>>
     */
    private static function effects(GameState $before, GameState $after, array $fought): array
    {
        $left = $before->effects;
        foreach (array_diff(EffectCards::departing($before, $after), $fought) as $id) {
            $left = $left->leaving($id);
        }
        $was = array_map(static fn (array $effect): string => (string) json_encode($effect), $before->effects->toArray());
        $posed = array_values(array_filter(
            $after->effects->toArray(),
            static fn (array $effect): bool => !in_array(json_encode($effect), $was, true),
        ));

        return [...$left->toArray(), ...$posed];
    }

    /**
     * The zones of `$seat` in `worked()`: those after, but for the cards the battle placed — each card it moved where
     * the state before has it, at its place there; the card of a `[Déclenchement]` in none ([above](#declenchement)).
     *
     * @param list<string> $fought
     * @param list<string> $placed the cards the battle moved, and the one it takes out of no zone
     *
     * @return array<string, list<array<string, int|string|bool>>>
     */
    private static function zones(GameState $before, GameState $after, int $seat, array $fought, array $placed): array
    {
        $zones = [];
        foreach (ZoneKind::cardZones() as $kind) {
            $cards = array_values(array_filter(
                $after->seat($seat)->zone($kind)->cards,
                static fn ($card): bool => !in_array($card->id, $placed, true),
            ));
            $data = array_map(static fn ($card): array => $card->toArray(), $cards);
            foreach ($before->seat($seat)->zone($kind)->cards as $index => $card) {
                if (in_array($card->id, $fought, true)) {
                    array_splice($data, min($index, count($data)), 0, [$card->toArray()]);
                }
            }
            $zones[$kind->value] = $data;
        }

        return $zones;
    }

    /**
     * The DON!! of `$seat` in `worked()`: those after, but the ones a card the battle moved held, as before.
     *
     * @param list<string> $fought
     *
     * @return list<array<string, string>>
     */
    private static function dons(GameState $before, GameState $after, int $seat, array $fought): array
    {
        $was = [];
        foreach ($before->seat($seat)->dons as $don) {
            $was[$don->id] = $don;
        }

        return array_map(static fn ($don): array => in_array($was[$don->id]->holder ?? null, $fought, true)
            ? $was[$don->id]->toArray() : $don->toArray(), $after->seat($seat)->dons);
    }

    /**
     * [Above](#ordre) — the effect's moves before the battle's, or, after a K.O. that opened the effect, between the
     * battle's and its `expire`; null when an effect at work before meets one the K.O. opened that did something
     * ([above](#ko-qui-ouvre)), or that one poses a value.
     *
     * @param list<string>   $fought
     * @param list<StepMove> $effect
     * @param list<StepMove> $battle
     *
     * @return list<StepMove>|null
     */
    private static function ordered(
        GameState $before,
        GameState $after,
        array $fought,
        array $effect,
        array $battle,
    ): ?array {
        $knocked = in_array($before->battle?->target, $fought, true); // a Character: the Life cards are not it
        if (!$knocked || !self::opened($before, $after)) {
            return [...$effect, ...$battle];
        }
        if (!$before->resolution->isIdle()) { // [above](#ko-qui-ouvre)
            return self::waiting($before, $after) ? [...$effect, ...$battle] : null;
        }
        $values = [StepMoveKind::Power, StepMoveKind::Cost];
        foreach ($effect as $move) {
            if (in_array($move->kind, $values, true)) {
                return null;
            }
        }
        $end = count($battle);
        while (0 < $end && StepMoveKind::Expire === $battle[$end - 1]->kind) {
            --$end;
        }

        return [...array_slice($battle, 0, $end), ...$effect, ...array_slice($battle, $end)];
    }

    /**
     * [Above](#ko-qui-ouvre) — the effect current after is not the one current before, has done nothing yet, and asks:
     * at its first instruction, nothing designated or decided, the queue empty, its request posed.
     */
    private static function waiting(GameState $before, GameState $after): bool
    {
        $current = $after->resolution->current;
        $was = $before->resolution->current?->effect->toArray();

        return null !== $current && null !== $after->pending && [] === $after->resolution->queue
            && 0 === $current->next && [] === $current->designated && [] === $current->decisions
            && json_encode($current->effect->toArray()) !== json_encode($was);
    }

    /**
     * [Above](#franchi) — whether the rank opened effects, each an `[En cas de KO]` (10.2.17) — a window only a K.O.
     * opens; a « when … » may open before the damage —, and nothing else: nothing that could have changed a power or a
     * place before the Damage step.
     */
    private static function afterKoOnly(GameState $before, GameState $after): bool
    {
        $moves = EffectSteps::of($before, $after, null);
        foreach ($moves as $move) {
            if (EffectWindow::OnKo->value !== $move->fields['window']) {
                return false;
            }
        }

        return [] !== $moves;
    }

    /** Whether an effect new to the rank has a window the battle's K.O. opens. */
    private static function opened(GameState $before, GameState $after): bool
    {
        $windows = array_map(static fn (EffectWindow $window): string => $window->value, self::AFTER_KO);
        foreach (EffectSteps::of($before, $after, null) as $move) {
            if (in_array($move->fields['window'], $windows, true)) {
                return true;
            }
        }

        return false;
    }
}

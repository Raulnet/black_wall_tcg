<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The Damage step and the End of a battle (7.1.4, 7.1.5, one-piece E5/4.16, E5/4.26) — read in the two states, never in
 * the engine. The imposed step that follows the last request of a battle chains them in ONE rank (ADR 0372): it starts
 * at the Damage step at rest (after « Ne pas contrer »), at the Counter step at rest (after the last counter, none
 * offered any more), at the End step at rest (after the effects it opened), — E5/4.26 — at the Damage step resumed
 * after a `[Déclenchement]` was answered (`battle.damages` set: the damages it still has to deal), or — E5/4.32 — at
 * the Attack step, neither a block nor a counter offered ([below](#attaque)).
 *
 * <a id="ordre"></a>
 * **The order**, the rule's:
 * - `clash {attacker, target, attack, defense, won}` (7.1.4) — the two powers read by `CurrentPower` on the state
 *   before, which is the state before the damage: nothing is written between the end of the Counter step and the
 *   comparison (7.1.3.1.3); `won` when the attack is at least the defense (7.1.4.1). A rank resumed at the Damage step
 *   has none: the powers were compared once, at an earlier rank (`Battle/DamageStep#degats-un-par-un`);
 * - the battle won on a **Leader** (7.1.4.1.1.2, 7.1.4.1.1.3): one `move` per damage dealt, in order, each the top card
 *   of its Life ([`LifeSteps`](LifeSteps.php)) — to its hand (a private card, named by its identity to its owner and by
 *   its place to the other seat, `StepNames`, as a draw), or to its trash face up under `[Exil]` (10.1.3.1). Two under
 *   `[Double attaque]` (10.1.2.1). A Life card whose `[Déclenchement]` is asked stays on top of its Life: no move, and
 *   the rank ends there, the `trigger` request posed (10.1.5.1) — its answer is a fact ([`TriggerSteps`](TriggerSteps.php));
 * - the battle won on a **Character** (7.1.4.1.2, 10.2.1.2): `ko {card}` (E5/4.20), `don {seat, count, from: given, to:
 *   rested, card}` when it held DON!! (6.5.5.4), then `move` from the Character area to the trash — or, an effect in
 *   progress forbidding that K.O. (1.3.3), `prevent {seat, card, by, source}` and the Character stays
 *   ([`ProtectionSteps`](ProtectionSteps.php), E5/4.27);
 * - the battle lost (7.1.4.2): nothing more — « L'attaque échoue » is the line's;
 * - **the End** (7.1.5.3, 7.1.5.4): `expire {seat, cards, modifies}`, the effects « this battle » of the active seat
 *   then of the other that end, on the cards of the field after, one per `modifies` (`TurnEndSteps#expire`). `battle`
 *   becomes null.
 * A rank that starts at the End step serves its `expire` alone: its comparison was an earlier rank's. A rank resumed
 * after an activated `[Déclenchement]` whose effect is done starts with the card held in no zone placed on its owner's
 * trash (10.1.5.3, `TriggerSteps::aftermath()`).
 *
 * <a id="partiel"></a>
 * **What this reader does not say alone**: a `[Déclenchement]` whose effect is done in the rank
 * ([`BattleEffectSteps#declenchement`](BattleEffectSteps.php#declenchement) reads it, E5/5.2.6), an effect the
 * damage, the K.O. or the End opened (« when … deals damage », `[En cas de KO]`, « at the end of this battle »): the
 * two states must read as THIS step — the battle lifted with the `main` request posed to the active seat, or kept
 * at its Damage step with the `trigger` request posed to the other; no effect opened (`resolution` unchanged); the
 * effects in progress those before minus the K.O.'d card's and the « this battle » ones, exactly.
 *
 * <a id="attaque"></a>
 * **A rank that starts at the Attack step** (E5/4.32, ADR 0430) — the target chosen, the Block and Counter steps
 * crossed in the same snapshot, neither request posed — is served as one that starts at the Damage step, the final
 * blow too (`crossed()`): the state before the damage is the state before, its battle at the Damage step,
 * when NOTHING opened in the rank — the effect resolution identical in the two states, idle. An effect whose window
 * opens in an imposed rank joins the queue, then leaves its outcome in `resolution.outcomes`, which only a fact empties
 * (`Procedure/AdvancingRules#les-issues-d-un-fait`): an identical resolution says no `[En attaquant]`, no
 * `[Attaque adverse]`, no « when … attacks » opened (7.1.1.3), so nothing changed a power or a place between the
 * attack and the damage — the Block and Counter steps posing no request write nothing but their step. One that opened
 * leaves the rank `partial`, its moves the difference of the two states. The crossed steps write no move and no line
 * of their own.
 *
 * **From the Block step too** (E5/5.2.3): a battle at rest at its Block step, not blocked — the effect it waited for
 * resolved there at an earlier rank — crosses the Block step's end, the Counter step and comes to the Damage step the
 * same way, under the same conditions.
 *
 * <a id="demande"></a>
 * **The rank that poses the request of a replacement** (8.1.3.4.1, E5/5.2.5): the battle at rest at its Counter or
 * Damage step — or crossed from its Attack or Block step — compared, won, then the damage to the Leader or the K.O.
 * of the Character waiting for the defender's answer ([`ReplacementSteps::asked()`](ReplacementSteps.php#demande)):
 * `clash`, and nothing more — the damage and the K.O. that wait move nothing, the request is the state's own key.
 *
 * <a id="repris"></a>
 * **The battle resumed after the answer** (E5/5.2.5): `battle.replacement: settled` stays written until the battle
 * ends; a battle at rest with its damages to deal reads as any battle resumed — the Life cards the damages declined
 * take (none when the replacement was applied, `damages` 0), the `[Déclenchement]` a Life card asks, the card of a
 * `[Déclenchement]` done placed on the trash, then the End — the kept battle keeping its `settled`.
 *
 * <a id="tenu"></a>
 * **The battle kept at its End step** (`held()`, E5/5.2.3): the battle compared, a Character K.O.'d, and the effect
 * that K.O. opened (`[En cas de KO]`, 10.2.17, or « when … is K.O.'d ») waits for its request before the End
 * (7.1.5): the battle is kept at its End step, its effects « this battle » still running — no `expire`. The state
 * before is the one the effect did not touch yet ([`BattleEffectSteps`](BattleEffectSteps.php#etat)): the same
 * resolution as after.
 *
 * <a id="coup-final"></a>
 * **The final blow** (7.1.4.1.1.1, 9.2.1.1, E5/4.28, `finalBlow()`): a damage dealt to a Leader with no Life left moves
 * nothing, and the rule processing ends the game at the next step — the End is never played, the battle kept at its
 * End step, no `expire`. The rank serves what came before: `clash` (none for a Damage step resumed), the Life cards the
 * battle took, in order, under `[Double attaque]` ([`LifeSteps`](LifeSteps.php)); then `game_over`
 * ([`EndSteps`](EndSteps.php)). Read in the two states: the defender's `leaderDamagedWithoutLife` false before and
 * true after, its cause in `outcome` `no_life`, no request on either side, nothing opened, the effects unchanged. An
 * effect that opens or closes in the same rank is read before it, from the state where it is done
 * ([`BattleEffectSteps#coup-final`](BattleEffectSteps.php#coup-final), one-piece E5/5.2.7). **After a replacement
 * settled** ([above](#repris), one-piece E5/5.5) the damage still to deal is the final blow too: no `clash`, nothing
 * taken from an empty Life, then `game_over`.
 */
final class DamageSteps
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** [Below](#attaque) — the steps a rank starts from at rest, the steps up to the Damage step crossed in it. */
    private const array CROSSED = [BattleStep::Attack, BattleStep::Block];

    /** @return list<StepMove>|null the moves of the damage and the end of a battle, null when the states are not it */
    public static function imposed(GameState $before, GameState $after, ?CurrentPower $power): ?array
    {
        $before = self::crossed($before, $after);
        $battle = $before->battle;
        $active = $before->activeSeat;
        if (null === $battle || null === $battle->target || null === $active) {
            return null;
        }
        if (!self::atRest($before, $after, $battle, $active)) {
            return self::asking($before, $after, $battle, $active, $power);
        }
        $released = TriggerSteps::aftermath($before, $after);
        if (null === $released) {
            return null;
        }
        if (BattleStep::End === $battle->step) {
            return [] === $released ? self::ended($before, $after, $before->effects) : null;
        }
        if (null !== $battle->damages) { // resumed after a [Déclenchement]: the damages it still deals
            $dealt = BattleStep::Damage === $battle->step
                ? LifeSteps::dealt($before, $after, 1 - $active, $battle->damages)
                : null;

            return null === $dealt ? null : self::closed($before, $after, $before->effects, [...$released, ...$dealt]);
        }

        return [] === $released ? self::compared($before, $after, $battle, $power) : null;
    }

    /**
     * [Above](#coup-final) — the moves of the final blow, before its `game_over`; null when the states are not it.
     *
     * @return list<StepMove>|null
     */
    public static function finalBlow(GameState $before, GameState $after, ?CurrentPower $power): ?array
    {
        $before = self::crossed($before, $after);
        $battle = $before->battle;
        $active = $before->activeSeat;
        if (null === $battle || null === $battle->target || null === $active
            || !self::lifeless($before, $after, $battle, 1 - $active)) {
            return null;
        }
        if (null !== $battle->damages) { // resumed after a [Déclenchement]: the damages it still deals
            return BattleStep::Damage === $battle->step
                ? LifeSteps::dealt($before, $after, 1 - $active, $battle->damages)
                : null;
        }
        $clash = null === $power ? null : self::clash($before, $battle, $active, $power);
        $leader = $before->seat(1 - $active)->zone(ZoneKind::Leader)->ids();
        if (null === $clash || true !== $clash->fields['won'] || !in_array($battle->target, $leader, true)) {
            return null;
        }
        $dealt = LifeSteps::dealt($before, $after, 1 - $active, null);

        return null === $dealt ? null : [$clash, ...$dealt];
    }

    /**
     * [Above](#tenu) — the moves of the battle compared and the Character K.O.'d, the battle then kept at its End step
     * by the effect that K.O. opened: `clash`, `ko`, its DON!!, its move; no `expire`. Null when the states are not it.
     *
     * @return list<StepMove>|null
     */
    public static function held(GameState $before, GameState $after, ?CurrentPower $power): ?array
    {
        $battle = $before->battle;
        $active = $before->activeSeat;
        if (null === $battle || null === $battle->target || null === $active || null === $power
            || !self::opened($before, $after, $battle)) {
            return null;
        }
        $defender = 1 - $active;
        $clash = self::clash($before, $battle, $active, $power);
        $leader = $before->seat($defender)->zone(ZoneKind::Leader)->ids();
        $left = $before->effects->leaving($battle->target)->toArray();
        if (null === $clash || true !== $clash->fields['won'] || in_array($battle->target, $leader, true)
            || json_encode($left) !== json_encode($after->effects->toArray())) {
            return null;
        }

        return [$clash, ...self::knockedOut($before, $after, $battle->target, $defender)];
    }

    /**
     * [Above](#tenu) — a battle at rest at its Counter or Damage step, then kept at its End step, the same attacker
     * and target, the request an effect current after poses: nothing else of the resolution changed.
     */
    private static function opened(GameState $before, GameState $after, Battle $battle): bool
    {
        $kept = $after->battle;

        return in_array($battle->step, [BattleStep::Counter, BattleStep::Damage], true)
            && null === $before->pending && null === $before->outcome && null === $after->outcome
            && null === $battle->replacement && null === $battle->checked && null === $battle->damages
            && null !== $kept && BattleStep::End === $kept->step
            && $kept->attacker === $battle->attacker && $kept->target === $battle->target
            && null !== $after->pending && null !== $after->resolution->current
            && Phase::Main === $after->phase && $after->turn === $before->turn
            && json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray());
    }

    /**
     * [Above](#attaque) — `$before` at rest at its Attack or Block step, its target chosen, and nothing opened in the
     * rank: the state the Damage step started from, its battle at the Damage step. Any other `$before` is returned as
     * it is.
     */
    private static function crossed(GameState $before, GameState $after): GameState
    {
        if (json_encode($before->resolution->toArray()) !== json_encode($after->resolution->toArray())) {
            return $before;
        }

        return self::crossedTo($before);
    }

    /**
     * [Above](#attaque) — `$before` at rest at its Attack or Block step, its target chosen, idle: the state the Damage
     * step started from, its battle at the Damage step; any other `$before` as it is. What the rank opened is the
     * caller's to read — nothing at all (`crossed()`), or only what the battle's K.O. opens
     * ([`BattleEffectSteps#franchi`](BattleEffectSteps.php#franchi), one-piece E5/5.5).
     */
    public static function crossedTo(GameState $before): GameState
    {
        $battle = $before->battle;
        if (null === $battle || !in_array($battle->step, self::CROSSED, true) || null === $battle->target
            || $battle->blocked || $battle->ending || null !== $battle->checked || null !== $battle->damages
            || null !== $before->pending || null !== $before->outcome
            || !$before->resolution->isIdle() || [] !== $before->resolution->outside) {
            return $before;
        }

        return $before->withBattle($battle->withStep(BattleStep::Damage));
    }

    /**
     * [Above](#coup-final) — a battle at rest at its Counter or Damage step, then kept at its End step with the game
     * over by the defender's Leader hit without Life: nothing asked, nothing opened, the effects unchanged. A battle
     * resumed after a replacement settled with its damages still to deal ([above](#repris)) is one (one-piece E5/5.5).
     */
    private static function lifeless(GameState $before, GameState $after, Battle $battle, int $defender): bool
    {
        $kept = $after->battle;

        return in_array($battle->step, [BattleStep::Counter, BattleStep::Damage], true)
            && null === $before->pending && null === $after->pending && null === $before->outcome
            && self::settled($battle) && null === $battle->checked
            && null !== $kept && BattleStep::End === $kept->step
            && $kept->attacker === $battle->attacker && $kept->target === $battle->target
            && Phase::Main === $after->phase && $after->turn === $before->turn
            && !$before->seat($defender)->leaderDamagedWithoutLife && $after->seat($defender)->leaderDamagedWithoutLife
            && EndCause::LeaderDamagedWithoutLife === $after->outcome?->causes[$defender]
            && json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray())
            && json_encode($before->effects->toArray()) === json_encode($after->effects->toArray());
    }

    /**
     * Whether the two states are a battle at rest at its Counter, Damage or End step, then lifted with the `main` request
     * posed to the active seat — or kept at its Damage step, a `[Déclenchement]` asked of the other seat (`#partiel`).
     */
    private static function atRest(GameState $before, GameState $after, Battle $battle, int $active): bool
    {
        $steps = [BattleStep::Counter, BattleStep::Damage, BattleStep::End];

        return in_array($battle->step, $steps, true) && null === $before->pending && null === $before->outcome
            && self::settled($battle) && null === $battle->checked
            && Phase::Main === $before->phase && Phase::Main === $after->phase && $after->turn === $before->turn
            && $after->activeSeat === $active && null === $after->outcome
            && (self::lifted($after, $active) || self::asked($after, $battle, 1 - $active))
            && (json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray())
                || [] !== $before->resolution->outside);
    }

    /**
     * [Above](#repris) — no replacement of the damage written, or one settled on a battle that resumes its damages: the
     * battle goes on as one that never asked.
     */
    private static function settled(Battle $battle): bool
    {
        return null === $battle->replacement || (Battle::SETTLED === $battle->replacement && null !== $battle->damages);
    }

    /**
     * [Above](#demande) — the battle compared, then the request of a replacement posed: `clash` alone, the damage or
     * the K.O. that waits moving nothing; null when the two states are not it.
     *
     * @return list<StepMove>|null
     */
    private static function asking(
        GameState $before,
        GameState $after,
        Battle $battle,
        int $active,
        ?CurrentPower $power,
    ): ?array {
        if (!in_array($battle->step, [BattleStep::Counter, BattleStep::Damage], true) || null === $power
            || null !== $before->pending || null !== $before->outcome || null !== $after->outcome
            || null !== $battle->replacement || null !== $battle->damages || null !== $battle->checked
            || Phase::Main !== $after->phase || $after->turn !== $before->turn
            || null === ReplacementSteps::asked($before, $after, $battle, 1 - $active)) {
            return null;
        }
        $clash = self::clash($before, $battle, $active, $power);

        return true === $clash?->fields['won'] ? [$clash] : null;
    }

    private static function lifted(GameState $after, int $active): bool
    {
        return null === $after->battle && RequestKind::Main === $after->pending?->kind
            && $active === $after->pending->seat;
    }

    /** The battle kept at its Damage step, the `trigger` request posed to the defender about the top of its Life. */
    private static function asked(GameState $after, Battle $battle, int $defender): bool
    {
        $kept = $after->battle;
        $top = $after->seat($defender)->zone(ZoneKind::Life)->ids()[0] ?? null;

        return null !== $kept && BattleStep::Damage === $kept->step && null !== $kept->damages
            && $kept->attacker === $battle->attacker && $kept->target === $battle->target
            && $kept->replacement === $battle->replacement && null === $kept->checked
            && RequestKind::Trigger === $after->pending?->kind && $defender === $after->pending->seat
            && null !== $top && [$top] === $after->pending->about;
    }

    /**
     * [Above](#ordre) — the battle compared: `clash`, then what it did.
     *
     * @return list<StepMove>|null
     */
    private static function compared(GameState $before, GameState $after, Battle $battle, ?CurrentPower $power): ?array
    {
        $active = (int) $before->activeSeat;
        $clash = null === $power ? null : self::clash($before, $battle, $active, $power);
        if (null === $clash) {
            return null;
        }
        if (true !== $clash->fields['won']) {
            return self::closed($before, $after, $before->effects, [$clash]);
        }
        $defender = 1 - $active;
        if (in_array($battle->target, $before->seat($defender)->zone(ZoneKind::Leader)->ids(), true)) {
            $dealt = LifeSteps::dealt($before, $after, $defender, null);

            return null === $dealt ? null : self::closed($before, $after, $before->effects, [$clash, ...$dealt]);
        }
        if (null !== $after->battle) {
            return null;
        }
        $prevented = ProtectionSteps::battled($before, $after, $defender, (string) $battle->target);
        if (null !== $prevented) { // E5/4.27: the K.O. forbidden, the Character stays
            $expired = self::ended($before, $after, $before->effects);

            return null === $expired ? null : [$clash, $prevented, ...$expired];
        }
        $moves = self::knockedOut($before, $after, (string) $battle->target, $defender);
        $expired = self::ended($before, $after, $before->effects->leaving((string) $battle->target));

        return null === $expired ? null : [$clash, ...$moves, ...$expired];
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
     * The moves said, then: the battle lifted — its `expire` ([below](#ordre)) —, or kept for a `[Déclenchement]` —
     * nothing more, the effects in progress exactly those before.
     *
     * @param list<StepMove> $moves
     *
     * @return list<StepMove>|null
     */
    private static function closed(GameState $before, GameState $after, ActiveEffects $effects, array $moves): ?array
    {
        if (null !== $after->battle) {
            return json_encode($effects->toArray()) === json_encode($after->effects->toArray()) ? $moves : null;
        }
        $expired = self::ended($before, $after, $effects);

        return null === $expired ? null : [...$moves, ...$expired];
    }

    /**
     * [Above](#ordre) — the Character K.O.'d: `ko` (E5/4.20), its DON!! rested, then its move to the trash.
     *
     * @return list<StepMove>
     */
    private static function knockedOut(GameState $before, GameState $after, string $target, int $defender): array
    {
        $moves = [StepMove::plain(StepMoveKind::Ko, ['card' => $target])];
        $count = count($before->seat($defender)->donsGivenTo($target));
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

        return $moves;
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
            $ending = array_values(array_filter(
                $effects->effects,
                static fn (ActiveEffect $effect): bool => EffectDuration::ThisBattle === $effect->duration,
            ));
            $moves = [...$moves, ...TurnEndSteps::expires($ending, $seat, $field)];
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

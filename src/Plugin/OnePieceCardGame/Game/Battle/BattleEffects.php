<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The NAMED PLACES of a battle where effects activate or end — called by the steps in the order the rulebook prints
 * (the stance of `Turn/TurnEffects`): two where effects activate are empty (wave 3), the attack's is written (fiche
 * 3.5), the one where they end is written (fiche 3.1).
 *
 * <a id="places"></a>
 * - 7.1.1.3 — `whenAttacking()`: [En attaquant] (10.2.5.1) and [Attaque adverse] (10.2.16.1) activate — the artefact's
 *   `when_attacking` window of the ATTACKER's text, then the `on_opponents_attack` windows of the attacked seat's
 *   Leader, Characters and Stage. Each joins the queue of the executor (`Resolve/ResolveEffects`), the active seat's
 *   first (8.6.1: [Attaque adverse] activates « après les effets [En attaquant] »); several of ONE seat opening
 *   together are ordered by that seat (8.6.1.1), whose `order` request is not written: they are skipped, cause
 *   `moteur` — the stance of `Play/PlayEffects`. They resolve before the Block step (`BlockStep`, 8.6.3). The
 *   attacker's `when` window whose event is this attack (« When this Leader attacks … », 8.1.3.1.1) opens with its
 *   [En attaquant]; the attacked seat's `when` windows whose event is « your opponent attacks » (« quand vous vous
 *   faites attaquer », 7.1.1.3) open with its [Attaque adverse];
 * - 7.1.2.2 — `whenBlocking()`: [En bloquant] and « quand vous bloquez » activate once a [Bloqueur] is activated
 *   (10.2.15.1, wave 3);
 * - 7.1.5.2 — `atEndOfBattle()`: « à la fin de ce combat » and « si ce … combat » activate (wave 3);
 * - 7.1.5.3, 7.1.5.4 — `thisBattleEffectsEnd()`: the « pour tout le combat » effects of a seat become invalid, the
 *   active seat's first, then the other's (fiche 3.1, `GameState::$effects`).
 *
 * The steps already call them in the right order, so filling one changes no step.
 */
#[Draft]
final readonly class BattleEffects
{
    public const string WHEN_ATTACKING = 'when_attacking';
    public const string ON_OPPONENTS_ATTACK = 'on_opponents_attack';

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** 7.1.1.3 — the effects of an attack declared and aimed activate: the attacker's, then the attacked seat's. */
    public function whenAttacking(GameState $state): GameState
    {
        $active = $state->activeSeat;
        $battle = $state->battle;
        if (null === $active || null === $battle) {
            return $state;
        }
        $side = $state->seat($active);
        $attacker = array_values(array_filter(
            [...$side->zone(ZoneKind::Leader)->cards, ...$side->zone(ZoneKind::Character)->cards],
            static fn (CardInstance $card): bool => $card->id === $battle->attacker,
        ));
        $opened = [...$this->opened($active, $attacker, self::WHEN_ATTACKING),
            ...$this->attacks($state, $active, $attacker)];
        $state = $this->opening($state, $opened);
        $other = $state->seat(1 - $active);
        $field = [...$other->zone(ZoneKind::Leader)->cards, ...$other->zone(ZoneKind::Character)->cards,
            ...$other->zone(ZoneKind::Stage)->cards];

        return $this->opening($state, [...$this->opened(1 - $active, $field, self::ON_OPPONENTS_ATTACK),
            ...$this->attacks($state, 1 - $active, $field)]);
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<QueuedEffect> the text effects of `$cards` whose window is `$window`, card order then text order
     */
    private function opened(int $seat, array $cards, string $window): array
    {
        $opened = [];
        foreach ($cards as $card) {
            foreach ($this->texts->effects($card->cardNumber) as $effect) {
                if (CompiledEffect::TEXT === $effect->section && $effect->opensOn($window)) {
                    $opened[] = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), $window);
                }
            }
        }

        return $opened;
    }

    /**
     * 8.1.3.1.1, 7.1.1.3 — the `when` windows whose event is an attack (`Resolve/WindowEvents`), of `$seat`'s `$cards`:
     * the attacker's « When this Leader attacks your opponent's Leader » opened with its [En attaquant] (10.2.5.1),
     * the attacked seat's « … when your opponent attacks » with its [Attaque adverse] (10.2.16.1) — each opened when
     * the attack is the one it waits for, the target being chosen; one this engine cannot read justly is opened and
     * skipped, named. The side decides which: the subject `this` is read on the attacker's side only, the opponent on
     * the attacked side only.
     *
     * @param list<CardInstance> $cards
     *
     * @return list<QueuedEffect>
     */
    private function attacks(GameState $state, int $seat, array $cards): array
    {
        $attacked = $seat !== $state->activeSeat;
        $opened = [];
        foreach ($cards as $card) {
            foreach ($this->texts->effects($card->cardNumber) as $effect) {
                $event = WindowEvents::event($effect, WindowEvents::ATTACKS);
                if (null === $event || WindowEvents::byOpponent($event) !== $attacked) {
                    continue;
                }
                $read = null === WindowEvents::effectGap($effect);
                if (!$read || WindowEvents::attacks($state, $seat, $event, $card->id)) {
                    $number = $card->cardNumber;
                    $opened[] = new QueuedEffect($seat, $card->id, $number, $effect->id(), WindowEvents::WHEN);
                }
            }
        }

        return $opened;
    }

    /**
     * The effects of ONE seat opened together join the queue — or, being several, are skipped (8.6.1.1).
     *
     * @param list<QueuedEffect> $opened
     */
    private function opening(GameState $state, array $opened): GameState
    {
        $resolution = $state->resolution;
        if (1 === count($opened)) {
            return StateResolution::replaced($state, $resolution->queued($opened[0]));
        }
        foreach ($opened as $queued) {
            $resolution = $resolution->noting(EffectOutcome::skipped(
                $queued,
                EffectOutcome::CAUSE_ENGINE,
                'ordre de plusieurs effets d\'un joueur ouverts ensemble (8.6.1.1, demande `order`)',
            ));
        }

        return [] === $opened ? $state : StateResolution::replaced($state, $resolution);
    }

    /** 7.1.2.2 — a [Bloqueur] was activated: the [En bloquant] effects activate. Wave 3. */
    public function whenBlocking(GameState $state): GameState
    {
        return $state;
    }

    /** 7.1.5.2 — the « at the end of this battle » effects activate. Wave 3. */
    public function atEndOfBattle(GameState $state): GameState
    {
        return $state;
    }

    /**
     * 7.1.5.3, 7.1.5.4 — `$seat`'s effects lasting « for this battle » become invalid: the End of the battle calls it
     * for the active seat (7.1.5.3), then for the other (7.1.5.4).
     */
    public function thisBattleEffectsEnd(GameState $state, int $seat): GameState
    {
        return StateEffects::replaced($state, $state->effects->ending(EffectDuration::ThisBattle, $seat));
    }
}

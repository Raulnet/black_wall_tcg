<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\DamageEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\KnockOut;
use App\Plugin\OnePieceCardGame\Game\Resolve\ZoneEvents;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.4 — the Damage step: the powers of the attacking card and of the attacked card are compared (`CurrentPower`).
 *
 * <a id="degats"></a>
 * - **Attacker ≥ attacked** (7.1.4.1), the battle is won:
 *   - on a **Leader** (7.1.4.1.1), one damage is dealt to it (`LeaderDamage`): the top card of its Life goes to its
 *     hand, or — no Life left — the event is kept for the rule processing (9.2.1.1, `End/RuleProcessing`);
 *   - on a **Character** (7.1.4.1.2), it is K.O. (10.2.1.2): placed in its owner's trash by `Resolve/KnockOut`, whose
 *     DON!! come back to the cost area rested (6.5.5.4), and which opens the windows the K.O. satisfies — its
 *     `[En cas de KO]`, the « when … is K.O.'d » of the cards in play —, resolved before the End (8.6.2, 7.1.5).
 * - **Attacker < attacked** (7.1.4.2): nothing happens.
 *
 * Then the battle goes to its End (7.1.5). Before the powers are compared, the cards that battle a Character are kept
 * for the turn (`Battled`, ADR 0306): a battle that reaches this step is one that happened.
 *
 * <a id="degats-un-par-un"></a>
 * **The damages to a Leader, one at a time** (`Battle::$damages`): the battle won, the step FIXES how many damages it
 * deals — 2 when the attacker has [Double attaque] (`double_attack`, 10.1.2.1), else 1 — and deals one per pass, each
 * with [Exil] read on the attacker (`banish`, 10.1.3.1). When a Life card taken poses the `trigger` request, the step
 * stays at Damage: the application of the damages is suspended (8.6.2.1), the [Déclenchement] is processed by the
 * executor (which runs before this step), then the next pass deals the next damage — « répétez 7.1.4.1.1.2. autant de
 * fois que de dégâts subis » (7.1.4.1.1.3), two `trigger` requests in a row and never a double one — or, none left,
 * goes to the End. The powers are compared once: a second pass never asks again whether the battle was won.
 *
 * <a id="remplacer-un-degat"></a>
 * **A damage that a replacement may replace** (8.1.3.4, `DamageReplacements`): before the first damage is dealt, the
 * player who would take it is asked whether to apply the replacement (`choice`); the step stays at Damage until the
 * answer, which settles it for the battle — applied, no damage is dealt (`damages` falls to 0); declined, it is. A
 * damage of 2 is one damage, asked once and replaced whole (ADR 0260, `DamageReplacements#un-degat-de-deux`).
 */
#[Draft]
final readonly class DamageStep implements Procedure
{
    public function __construct(
        private CurrentPower $power,
        private LeaderDamage $damage,
        private CurrentKeywords $keywords,
        private KnockOut $knockOut,
        private ?DamageReplacements $replacing = null,
        private ?ZoneEvents $zones = null,
        private ?DamageEvents $events = null,
    ) {
    }

    public function rule(): string
    {
        return '7.1.4';
    }

    /** `ZoneEvents#ou-c-est-ouvert` — a Character K.O.'d in battle, a Life card a damage takes: no effect. */
    public function next(GameState $state): ?GameState
    {
        $after = $this->step($state);

        return null === $after ? null : ($this->zones?->opened($state, $after, null) ?? $after);
    }

    private function step(GameState $state): ?GameState
    {
        $battle = BattleSteps::at($state, BattleStep::Damage);
        $active = $state->activeSeat;
        if (null === $battle || null === $active || null === $battle->target) {
            return null;
        }
        if (null !== $battle->damages) {
            return $this->dealing($state, $battle, $active);
        }
        $defender = 1 - $active;
        $attacker = self::card($state, $active, $battle->attacker);
        $target = self::card($state, $defender, $battle->target);
        $state = Battled::atDamage($state, $battle, $active); // ADR 0306: a Character battled, kept for the turn
        if ($this->power($state, $active, $attacker) < $this->power($state, $defender, $target)) {
            return self::end($state, $battle);
        }
        if (in_array($target->id, $state->seat($defender)->zone(ZoneKind::Leader)->ids(), true)) {
            $double = $this->keywords->has($state, $active, $attacker, EffectKeyword::DoubleAttack);

            return $this->dealing($state, $battle->withDamages($double ? 2 : 1), $active);
        }
        $knockedOut = $this->knockOut->of($state, $defender, $target->id, null);

        return self::end($knockedOut, $battle);
    }

    /** 7.1.4.1.1, 7.1.4.1.1.3 — one more damage to the Leader, or the End when none is left. */
    private function dealing(GameState $state, Battle $battle, int $active): ?GameState
    {
        if (null !== $battle->checked) { // DamageEvents#apres-le-dommage: its effects resolved, the trigger asked
            $request = new PendingRequest(1 - $active, RequestKind::Trigger, [$battle->checked]);

            return $state->withBattle($battle->withChecked(null))->withPending($request);
        }
        $left = (int) $battle->damages;
        if (0 === $left) {
            return self::end($state, $battle);
        }
        $asked = null === $battle->replacement ? $this->replacing?->ask($state, $battle, 1 - $active) : null;
        if (null !== $asked || Battle::ASKED === $battle->replacement) {
            return $asked;
        }
        $attacker = $state->seat($active)->cardsById()[$battle->attacker] ?? null;
        $banish = null !== $attacker && $this->keywords->has($state, $active, $attacker, EffectKeyword::Banish);
        $dealt = $battle->withDamages($left - 1);
        $life = $state->seat(1 - $active)->zone(ZoneKind::Life)->count();
        $state = $this->damage->deal($state->withBattle($dealt), 1 - $active, $banish);
        $state = 1 === $left && $life > 0 ? $this->damaged($state, $active, $dealt) : $state; // DamageEvents

        return null === $state->pending && 1 === $left && null === $state->battle?->checked
            ? self::end($state, $dealt)
            : $state;
    }

    /**
     * `Resolve/DamageEvents#degats-infliges` — the last damage of the battle dealt to a Life: the windows it opens on
     * the attacking side join the queue, and the [Déclenchement] it asked waits for them (`#apres-le-dommage`).
     */
    private function damaged(GameState $state, int $active, Battle $dealt): GameState
    {
        $opened = $this->events?->opened($state, $active, $dealt->attacker) ?? [];
        if ([] === $opened) {
            return $state;
        }
        $resolution = $state->resolution;
        foreach ($opened as $queued) {
            $resolution = $resolution->queued($queued);
        }
        $state = StateResolution::replaced($state, $resolution);
        $pending = $state->pending;
        if (RequestKind::Trigger !== $pending?->kind) {
            return $state;
        }

        return $state->withPending(null)->withBattle($dealt->withChecked($pending->about[0]));
    }

    /**
     * A card in a battle is a Leader or a Character (7.1.1), which always has a power — « - » is 0, ADR 0253 —, so
     * a card without one here is a defect, said as such.
     */
    private function power(GameState $state, int $seat, CardInstance $card): int
    {
        return $this->power->of($state, $seat, $card) ?? throw new \LogicException(sprintf(
            'Card %s (%s) has no power and is in a battle: only Leaders and Characters have one (2.6.2, 7.1.4.1).',
            $card->id,
            $card->cardNumber,
        ));
    }

    private static function card(GameState $state, int $seat, string $cardId): CardInstance
    {
        return $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not seat %d\'s (7.1.4.1).', $cardId, $seat));
    }

    private static function end(GameState $state, Battle $battle): GameState
    {
        return $state->withBattle($battle->withStep(BattleStep::End));
    }
}

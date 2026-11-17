<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What the five steps of a battle (7.1.1 → 7.1.5) share: where a step starts from, and how it hands over to the next.
 *
 * <a id="changement-de-zone"></a>
 * **The guard of a changed zone** (7.1.1.4, 7.1.2.3, 7.1.3.1.3): at the end of the Attack, Block and Counter steps,
 * « si la carte attaquante ou la carte ciblée par l'attaque a changé de zone pour quelconque raison », the battle goes
 * to its End (7.1.5) instead of its next step. A card « has changed zone » when it is no longer in its seat's Leader or
 * Character area — the two areas a battle card starts from, which no card moves between. A card that would leave and
 * come back within one step keeps its identity in this state and is not seen; 3.1.6 (it is a new card) is the
 * effects' business, and no rule of the Draft moves a card in the middle of a battle yet.
 *
 * A rule that ends a step after a request (the `block` answer of fiche 3.3, the end of the `counter` request of fiche
 * 3.5) hands over through `after()`, so that the guard is read once. The Attack step's guard is read by `BlockStep`
 * (`stayed()`), once the effects the attack opened have resolved (7.1.1.3, 8.6.3).
 */
#[Draft]
final class BattleSteps
{
    /** The battle, when the state is at rest at step `$step` with a target chosen; null otherwise. */
    public static function at(GameState $state, BattleStep $step): ?Battle
    {
        $battle = $state->battle;
        if (null === $battle || $step !== $battle->step || null === $battle->target || null !== $state->pending
            || null !== $state->outcome || Phase::Main !== $state->phase || null === $state->activeSeat) {
            return null;
        }

        return $battle;
    }

    /** The step that ends hands over to `$next`, or to the End of the battle when a card changed zone. */
    public static function after(GameState $state, Battle $battle, BattleStep $next): GameState
    {
        return $state->withBattle($battle->withStep(self::stayed($state, $battle) ? $next : BattleStep::End));
    }

    /** Both the attacker and the target are still in a Leader or Character area of their seat. */
    public static function stayed(GameState $state, Battle $battle): bool
    {
        $active = $state->activeSeat ?? throw new \LogicException('A battle happens in a turn (7.1).');

        return self::onField($state, $active, $battle->attacker)
            && null !== $battle->target && self::onField($state, 1 - $active, $battle->target);
    }

    /**
     * The card `$cardId` of `$zone` RESTED: what declaring an attack does to the attacker (7.1.1.1) and activating
     * [Bloqueur] to the blocker (10.1.4.1).
     */
    public static function rest(SeatState $seat, ZoneKind $zone, string $cardId): SeatState
    {
        return $seat->withZone(new CardZone($zone, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $cardId
                ? $card->withOrientation(Orientation::Rested)
                : $card,
            $seat->zone($zone)->cards,
        )));
    }

    private static function onField(GameState $state, int $seat, string $cardId): bool
    {
        $side = $state->seat($seat);

        $field = [...$side->zone(ZoneKind::Leader)->ids(), ...$side->zone(ZoneKind::Character)->ids()];

        return in_array($cardId, $field, true);
    }
}

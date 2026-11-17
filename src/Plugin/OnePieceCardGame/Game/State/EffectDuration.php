<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 8.1.4.2 — how long an effect in progress lasts: the durations the Règles complètes make EXPIRE, each by its rule.
 *
 * <a id="durees"></a>
 * - `this_turn` — « pour tout le tour » / « jusqu'à la fin du tour » become invalid in the End phase, the active seat's
 *   (6.6.1.2) then the other's (6.6.1.3): `Turn/TurnEffects::thisTurnEffectsEnd()`;
 * - `this_battle` — « pour tout le combat » become invalid at the End of the battle, the active seat's (7.1.5.3) then
 *   the other's (7.1.5.4): `Battle/BattleEffects::thisBattleEffectsEnd()`;
 * - `until_start_of_your_next_turn` — « jusqu'au début de votre prochain tour » ends at the Refresh phase of the seat
 *   whose effect it is (6.2.1): `Turn/TurnEffects::untilYourNextTurnEnds()`;
 * - `until_end_of_opponents_next_turn`, `until_end_of_opponents_next_end_phase` — at 6.6.1.3 of the next turn, read
 *   below: `Turn/TurnEffects::thisTurnEffectsEnd()` for the non-active seat.
 *
 * <a id="durees-nommees"></a>
 * **Two durations no rule makes expire, written by the LITERAL reading of their words** (fiche 3.6.5, a doubt named for
 * Raulnet): « until the end of your opponent's next turn » and « … of your opponent's next End Phase » (the
 * compiler's dictionary, `Resources/Dictionary/durations.json`, gives them `rule: null`). Produced during the turn
 * of the seat whose effect it is — the only case the decks print, an `[On Play]` or an `[Activate: Main]` —, the
 * opponent's next turn is the next turn, where that seat is the NON-active player: they end at 6.6.1.3, the place
 * where the non-active player's « jusqu'à la fin du tour » end — the end of that turn and the end of its End Phase are
 * the same moment, nothing happening between 6.6.1.3 and 6.6.1.4. `rule()` names that place, not a rule that says
 * so. Produced during the OPPONENT's turn, « next » reads two ways (this turn, or the one after): the effect is
 * skipped, « durée sans règle hors du tour de son joueur » (`Turn/TurnDurations`). « Until the end of your next
 * turn » (`until_end_of_your_next_turn`) is not written: no card of the decks prints it. The values are the
 * dictionary's identifiers, by equality — this enum imports nothing from `Ast/` (a test reads the dictionary file).
 */
#[Draft]
enum EffectDuration: string implements CitesRule
{
    case ThisTurn = 'this_turn';
    case ThisBattle = 'this_battle';
    case UntilStartOfYourNextTurn = 'until_start_of_your_next_turn';
    case UntilEndOfOpponentsNextTurn = 'until_end_of_opponents_next_turn';
    case UntilEndOfOpponentsNextEndPhase = 'until_end_of_opponents_next_end_phase';

    public function rule(): string
    {
        return match ($this) {
            self::ThisTurn => '6.6.1.2',
            self::ThisBattle => '7.1.5.3',
            self::UntilStartOfYourNextTurn => '6.2.1',
            self::UntilEndOfOpponentsNextTurn, self::UntilEndOfOpponentsNextEndPhase => '6.6.1.3',
        };
    }
}

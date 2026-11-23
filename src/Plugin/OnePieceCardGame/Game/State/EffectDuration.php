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
 * - `until_end_of_opponents_next_turn`, `until_end_of_opponents_next_end_phase` — at 6.6.1.3 of the first End phase
 *   of an opponent's turn that comes, read below: `Turn/TurnEffects::thisTurnEffectsEnd()` for the non-active seat.
 *
 * <a id="durees-nommees"></a>
 * **Two durations no rule makes expire** — « until the end of your opponent's next turn » and « … of your opponent's
 * next End Phase » (the compiler's dictionary, `Resources/Dictionary/durations.json`, gives them `rule: null`) — end
 * at **the first End phase of an opponent's turn that comes** (ADR 0300, for both formulas). Produced during the turn
 * of the seat whose effect it is, the effect lasts through the opponent's next turn; produced during the opponent's
 * turn, it ends in the End phase of that turn (reading A of ADR 0300). Either way it ends at 6.6.1.3, the place where
 * the non-active player's « jusqu'à la fin du tour » end, after the `[End of Your Turn]` effects (6.6.1.1) — the end of
 * that turn and the end of its End Phase are the same moment, nothing happening between 6.6.1.3 and 6.6.1.4. No turn
 * number is stored: the first 6.6.1.3 where its seat is not active is that place, whichever turn produced it. `rule()`
 * names that place, not a rule that says so. « Until the end of your next turn » (`until_end_of_your_next_turn`) is
 * not written: no card of the decks prints it. The values are the dictionary's identifiers, by equality — this enum
 * imports nothing from `Ast/` (a test reads the dictionary file).
 *
 * <a id="prochaine-recharge"></a>
 * **One lifetime is not a duration of the dictionary**: `next_refresh_phase`, the effect in progress a `will_not`
 * leaves (« … will not become active in your opponent's next Refresh Phase », ADR 0330) — its words are a `phase`, not
 * a `duration`. It ends at the first Refresh Phase of the OWNER of its cards that comes, after 6.2.4 has left them
 * rested (`Turn/RefreshPhase`, `ActiveEffects::refreshed()`), whichever seat's effect it is.
 */
#[Draft]
enum EffectDuration: string implements CitesRule
{
    case ThisTurn = 'this_turn';
    case ThisBattle = 'this_battle';
    case UntilStartOfYourNextTurn = 'until_start_of_your_next_turn';
    case UntilEndOfOpponentsNextTurn = 'until_end_of_opponents_next_turn';
    case UntilEndOfOpponentsNextEndPhase = 'until_end_of_opponents_next_end_phase';
    case NextRefreshPhase = 'next_refresh_phase';

    public function rule(): string
    {
        return match ($this) {
            self::ThisTurn => '6.6.1.2',
            self::ThisBattle => '7.1.5.3',
            self::UntilStartOfYourNextTurn => '6.2.1',
            self::UntilEndOfOpponentsNextTurn, self::UntilEndOfOpponentsNextEndPhase => '6.6.1.3',
            self::NextRefreshPhase => '6.2.4',
        };
    }
}

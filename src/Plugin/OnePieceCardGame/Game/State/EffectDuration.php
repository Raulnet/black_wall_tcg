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
 *   whose effect it is (6.2.1): `Turn/TurnEffects::untilYourNextTurnEnds()`.
 *
 * <a id="durees-nommees"></a>
 * **A duration the rulebook does not make expire is NOT a case here**: the compiler's dictionary
 * (`Resources/Dictionary/durations.json`) also reads « until the end of your opponent's next turn », « … of your
 * opponent's next End Phase » and « until the end of your next turn », each with `rule: null`. No rule of the
 * Règles complètes 1.2.1 says when they end, so none is written: an effect carrying one cannot be put in a state, and
 * the executor (fiche 3.2) skips it with that cause. The values are the dictionary's identifiers, by equality — this
 * enum imports nothing from `Ast/` (a test reads the dictionary file).
 */
#[Draft]
enum EffectDuration: string implements CitesRule
{
    case ThisTurn = 'this_turn';
    case ThisBattle = 'this_battle';
    case UntilStartOfYourNextTurn = 'until_start_of_your_next_turn';

    public function rule(): string
    {
        return match ($this) {
            self::ThisTurn => '6.6.1.2',
            self::ThisBattle => '7.1.5.3',
            self::UntilStartOfYourNextTurn => '6.2.1',
        };
    }
}

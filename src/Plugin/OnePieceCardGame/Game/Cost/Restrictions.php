<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Negations;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 8.3.2 — the conditions of an effect (`Effect.restrictions`), all of which must hold (8.3.2.1), read on the state at
 * the moment the effect would activate. `failed()` names the first rule that does not hold, or null.
 *
 * <a id="les-conditions"></a>
 * - `your_turn` (8.3.2.4, 10.2.11.1) — the turn of the effect's player; `opponents_turn` (8.3.2.5, 10.2.12.1) — the
 *   other's;
 * - `don_x` (8.3.2.3, 10.2.9.1) — the card carries at least X given DON!!;
 * - `once_per_turn` (10.2.13.3) — not yet activated this turn by this card (`OncePerTurn`).
 *
 * <a id="invalide"></a>
 * **An effect of a card whose effects are invalidated** (8.2.1.1, `Resolve/Negations::cardNegated()`, « negate the
 * effect of up to 1 of your opponent's Characters »): `failed()` names 8.2.1.1 first — the invalidation is not a
 * condition of the effect, but this is THE reading every reader of an effect of a card in play asks before taking it
 * as valid, so it is written once, here.
 *
 * **The one reading of the conditions of an effect**: the executor (an automatic effect when it opens), the activation
 * (`ActivatedEffects`) and the keywords a card carries (`Effect/CurrentKeywords`) all ask here. Any other keyword is
 * a gap of `Resolve/EffectCheck` before an effect is executed; read here, it does not hold (`8.3.2`), so a keyword
 * carried under a condition nobody reads stays off, never on.
 */
#[Draft]
final class Restrictions
{
    public const array KEYWORDS = ['your_turn', 'opponents_turn', 'don_x', 'once_per_turn'];

    public static function failed(GameState $state, int $seat, string $cardId, Node $effect): ?string
    {
        if (Negations::cardNegated($state, $cardId)) {
            return '8.2.1.1';
        }
        foreach ($effect->nodes('restrictions') as $restriction) {
            $keyword = (string) $restriction->string('keyword');
            $rule = match ($keyword) {
                'your_turn', 'opponents_turn' => self::turn($state, $seat, $keyword),
                'don_x' => self::donReached($state, $seat, $cardId, (int) $restriction->int('value'))
                    ? null
                    : '8.3.2.3',
                'once_per_turn' => OncePerTurn::used($state, $cardId, (string) $effect->id()) ? '10.2.13.3' : null,
                default => '8.3.2',
            };
            if (null !== $rule) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * 8.3.2.3, 10.2.9.1 — the condition `[DON!! xX]` alone: `$x` DON!! or more given to the card (`6.5.5.1`). The one
     * reading of it, which `failed()` asks and the projection serves per effect (`OnePieceDerivedValues#seuil`).
     */
    public static function donReached(GameState $state, int $seat, string $cardId, int $x): bool
    {
        return count($state->seat($seat)->donsGivenTo($cardId)) >= $x;
    }

    /**
     * 10.2.11.1, 10.2.12.1 — `your_turn` holds during the turn of `$seat`, `opponents_turn` during the other's: the
     * rule that does not hold (8.3.2.4, 8.3.2.5), or null. The one reading of a turn, whether it is printed as a
     * restriction in brackets or in words in a clause (`ConditionLeaf.turn`, `Resolve/Conditions`).
     */
    public static function turn(GameState $state, int $seat, string $keyword): ?string
    {
        $yours = $seat === $state->activeSeat;

        return match ($keyword) {
            'your_turn' => $yours ? null : '8.3.2.4',
            'opponents_turn' => null !== $state->activeSeat && !$yours ? null : '8.3.2.5',
            default => '8.3.2',
        };
    }
}

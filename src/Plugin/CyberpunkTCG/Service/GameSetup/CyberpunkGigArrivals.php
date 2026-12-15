<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\GigMoves;
use App\Plugin\CyberpunkTCG\Game\Effect\StreetCred;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="l-arrivee"></a>
 * Where each number offered for a Gig takes it — cyberpunk E9/5.34.1 (ADR 0853; 6.4, 10.31.3, 11.2): for a
 * `choose_number` request about a Gig, `awaiting.effect.arrivals` serves, per offer designation (`n1`, `n-1`, `n0`),
 * `{value, streetCred}` — the value the die shows and the Street Cred of the seat whose Gig area holds it, once that
 * number is chosen. The adjustment modal writes « 2 → 3 » and that Street Cred (kit B11); the screen adds nothing.
 *
 * **Every number is the engine's own reading, never a rule rewritten here**: the instruction and its die are those
 * the offer reads (`Asked::of()`, [`GigValues::chosen()`](../../Game/Request/Effect/GigValues.php#le-de-designe) and
 * `located()`, as `EffectOffer::number()`); a designation becomes the binding's change as the answer does
 * (`n-1` → amount 1, `Adjustment::DECREASE`) then [`Adjustment::delta()`](../../Game/Request/Effect/Adjustment.php#l-ajustement)
 * for its verb, as `AdjustHandler`; a change of 0 or one that would leave the faces (6.4.3, 6.3.3) leaves the value
 * as it is, as the handler does; the die takes its value by `GigMoves::valued()` and the Street Cred is
 * `StreetCred::of()` on that state (11.2.1, the sum of the Gig area). Triggers the adjustment would set off are not
 * played: the arrival is the instruction's own result.
 *
 * `null` — nothing served — when the request is not about one Gig of a Gig area (« draw up to N », no die chosen).
 * Public to both seats: the dice and their values are (5.11.2).
 */
final class CyberpunkGigArrivals
{
    /** @return array<string, array{value: int, streetCred: int|null}>|null */
    public static function of(GameState $state, Abilities $abilities, Offer $offer): ?array
    {
        if (null === $state->effects->resolving) {
            return null;
        }
        $asked = Asked::of($state, $abilities);
        $verb = (string) $asked->node->verb;
        $chosen = \in_array($verb, Adjustment::VERBS, true) ? GigValues::chosen($asked, 'target') : null;
        $located = null === $chosen ? null : GigValues::located($state, $chosen);
        if (null === $located) {
            return null;
        }
        [$seat, $die] = $located;
        $arrivals = [];
        foreach ($offer->actions as $action) {
            $number = Designation::indexOf('n', $action->designates[0] ?? '');
            if (ActionKind::ChooseNumber !== $action->kind || null === $number) {
                continue;
            }
            $delta = Adjustment::delta($verb, abs($number), $number < 0 ? Adjustment::DECREASE : null);
            $value = 0 !== $delta && $die->shape->allows($die->value + $delta) ? $die->value + $delta : $die->value;
            $arrivals[$action->designates[0]] = [
                'value' => $value,
                'streetCred' => StreetCred::of(GigMoves::valued($state, $seat, $die, $value), $seat),
            ];
        }

        return [] === $arrivals ? null : $arrivals;
    }
}

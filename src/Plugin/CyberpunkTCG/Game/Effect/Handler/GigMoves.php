<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-gestes"></a>
 * The two gestures the verbs of the Gigs make on a die in play — cyberpunk E8/2.16, common to `adjust`, `increase`,
 * `decrease`, `set`, `reroll` (a new value, in place) and `swap`, `steal` (another Gig area, last of its list, as the
 * steal of an attack moves it, 11.5.1.6.1). **The owner of a die never changes (1.7.3)**; its controller is the seat
 * whose Gig area holds it (6.1.2), so moving it is changing its controller, and the Street Cred of both seats follows
 * (11.2.1), never stored.
 *
 * What each gesture shows (`seen()`, the view of the step, kit B11): `{die, owner, from, to, before, after}` — the die
 * `s0-d6`, the Gig area it left and the one it lies in (`s1-gig`, the same for a new value), its value before and
 * after. All of it is public (5.11.2, 5.12.2).
 */
final class GigMoves
{
    /** The state with the die at `$seat`'s Gig area showing `$value`, in its place. */
    public static function valued(GameState $state, int $seat, GigDie $die, int $value): GameState
    {
        $identity = self::identity($die);
        $area = array_map(
            static fn (GigDie $one): GigDie => $identity->names($one) ? $one->withValue($value) : $one,
            $state->seat($seat)->dice(ZoneKind::Gig),
        );

        return $state->withSeat($state->seat($seat)->withDice(ZoneKind::Gig, $area));
    }

    /** The state with the die moved from `$from`'s Gig area to the end of `$to`'s, its value and owner kept. */
    public static function moved(GameState $state, int $from, int $to, GigDie $die): GameState
    {
        $identity = self::identity($die);
        $left = array_values(array_filter(
            $state->seat($from)->dice(ZoneKind::Gig),
            static fn (GigDie $one): bool => !$identity->names($one),
        ));
        $state = $state->withSeat($state->seat($from)->withDice(ZoneKind::Gig, $left));

        return $state->withSeat($state->seat($to)->withDice(
            ZoneKind::Gig,
            [...$state->seat($to)->dice(ZoneKind::Gig), $die],
        ));
    }

    /** @return array{die: string, owner: int, from: string, to: string, before: int, after: int} */
    public static function seen(GigDie $die, int $from, int $to, int $after): array
    {
        return [
            'die' => Designation::die(new DieIdentity($die->owner, $die->shape)),
            'owner' => $die->owner,
            'from' => Designation::gigArea($from),
            'to' => Designation::gigArea($to),
            'before' => $die->value,
            'after' => $after,
        ];
    }

    public static function identity(GigDie $die): DieIdentity
    {
        return new DieIdentity($die->owner, $die->shape);
    }
}

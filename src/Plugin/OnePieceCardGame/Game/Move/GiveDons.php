<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Move;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;

/**
 * 6.5.5.1, 4.4.2 — `count` DON!! of the seat's cost area, in a given state, GIVEN to one card: each becomes « given »,
 * neither active nor rested (4.4.2), and points to its holder (`DonCard::$holder`).
 *
 * <a id="donner"></a>
 * **The one writing of the move**, shared by the two that give: the action of the Main phase (6.5.5, `GiveDon/`), which
 * gives ACTIVE DON!!, and the instruction `give_don` of an effect (`Resolve/GiveDonByEffect`), which gives the DON!!
 * its selector names — rested ones, « give up to 1 rested DON!! card ». The DON!! are interchangeable (3.9.2): the
 * first `count` in that state, in identity order. The caller has judged who gives, to whom and how many; this class
 * moves, and a count it cannot give THROWS.
 */
#[Draft]
final class GiveDons
{
    public static function to(SeatState $seat, string $receiver, DonState $from, int $count): SeatState
    {
        $given = self::first($seat, $from, $count);
        if (count($given) !== $count) {
            throw new \LogicException(sprintf(
                'Seat %d has %d %s DON!! in its cost area, not %d to give.',
                $seat->seat,
                count($given),
                $from->value,
                $count,
            ));
        }

        return $seat->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $given, true) ? $don->givenTo($receiver) : $don,
            $seat->dons,
        ));
    }

    /**
     * The identities of the first `$count` DON!! of the cost area in the state `$from`, in identity order (3.9.2) —
     * fewer when there are fewer.
     *
     * @return list<string>
     */
    public static function first(SeatState $seat, DonState $from, int $count): array
    {
        $ids = array_map(static fn (DonCard $don): string => $don->id, $seat->donsIn($from));
        sort($ids, SORT_STRING);

        return array_slice($ids, 0, max(0, $count));
    }
}

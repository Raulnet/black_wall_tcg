<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The dice and the Eddies of one seat as the board serves them — cyberpunk E9/4.2, readings 1 to 3, derived at each
 * reading from the state and never stored.
 *
 * <a id="les-des"></a>
 * - `dice` — `{fixer, gig}`, each die of the two areas in the order of the state (7.8.1 for the fixer area, the order
 *   of entry for the Gig area): `{id, owner, shape, value, min, max}`. `id` is the identifier the offers designate
 *   (`Designation::die()`, 7.2: its owner and its shape, `s0-d10`), so that the screen never composes it; `min` and
 *   `max` say that the die shows its lowest or its highest value (6.3.1, 6.3.2: 1, and its number of sides, 6.3.3) —
 *   a die of the fixer area shows its highest (ADR 0666), so it is `max`, which no effect reads there (5.10.4);
 * - `eddies` — `{ready, total}`: the cards of its Eddies area and how many of them are ready (5.8, 11.11.1), read from
 *   orientations, public whatever their face (ADR 0689).
 */
final class CyberpunkBoardDice
{
    /** @return array{fixer: list<array<string, mixed>>, gig: list<array<string, mixed>>} */
    public static function of(SeatState $seat): array
    {
        return [
            'fixer' => array_map(self::die(...), $seat->dice(ZoneKind::Fixer)),
            'gig' => array_map(self::die(...), $seat->dice(ZoneKind::Gig)),
        ];
    }

    /** @return array{ready: int, total: int} */
    public static function eddies(SeatState $seat): array
    {
        $eddies = $seat->cards(ZoneKind::Eddies);

        return [
            'ready' => \count(array_filter(
                $eddies,
                static fn (CardInstance $card): bool => Readiness::Ready === $card->readiness,
            )),
            'total' => \count($eddies),
        ];
    }

    /** The identifier of a die the offers designate, `s0-d4`. */
    public static function id(DieIdentity $die): string
    {
        return Designation::die($die);
    }

    /** @return array{id: string, owner: int, shape: string, value: int, min: bool, max: bool} */
    private static function die(GigDie $die): array
    {
        return [
            'id' => self::id(new DieIdentity($die->owner, $die->shape)),
            ...$die->toArray(),
            'min' => $die->isMin(),
            'max' => $die->isMax(),
        ];
    }
}

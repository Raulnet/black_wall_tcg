<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="donnees-a-une-carte"></a>
 * **The DON!! given to a card** (`Selector.givenTo`, schema 1.10, ADR 0353) — « If you have any DON!! cards given to
 * your Leader »: of the DON!! of the side counted that are given (6.5.5.1, `Conditions#les-don-comptees`), only those
 * whose holder is a card the `givenTo` selector designates on that same side's field — its Leader (`leader`), its
 * Characters (`character`), both, or the card of the effect (`this`), each holding the selector's filters
 * (`CardFilters`). The selector is read whole, or the condition is a gap that names it.
 */
#[Draft]
final class GivenDons
{
    public const string FIELD = 'givenTo';

    private const array READ = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array ZONES = [
        'leader' => [ZoneKind::Leader],
        'character' => [ZoneKind::Character],
        'leader_or_character' => [ZoneKind::Leader, ZoneKind::Character],
        'leader,character' => [ZoneKind::Leader, ZoneKind::Character],
    ];

    /** What keeps `$givenTo` from being read, or null; `$side`: `your` or `opponents`, the side whose DON!! count. */
    public static function gap(Node $givenTo, string $side): ?string
    {
        $owner = $givenTo->string('owner');
        $read = [] === array_diff($givenTo->filled(), self::READ)
            && isset(self::ZONES[implode(',', $givenTo->strings('categories'))])
            && ($side === $owner || ('this' === $owner && 'your' === $side));
        $filters = null;
        foreach ($givenTo->nodes('filters') as $filter) {
            $filters ??= CardFilters::gap($filter, null, true);
        }

        return $read && null === $filters ? null : '`givenTo` d\'un sélecteur compté';
    }

    /** How many DON!! of `$side` are given to a card `$givenTo` designates on that side's field. */
    public static function count(
        GameState $state,
        SeatState $side,
        Node $givenTo,
        CardFilters $filters,
        ?string $card,
    ): int {
        $count = 0;
        foreach (self::ZONES[implode(',', $givenTo->strings('categories'))] ?? [] as $zone) {
            foreach ($side->zone($zone)->cards as $holder) {
                $mine = 'this' !== $givenTo->string('owner') || $holder->id === $card;
                if ($mine && $filters->hold($state, $side->seat, $holder, $givenTo->nodes('filters'), $card)) {
                    $count += count($side->donsGivenTo($holder->id));
                }
            }
        }

        return $count;
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The rolls of a declared game's turns — cyberpunk E8/2.6, ADR 0688: the `gigs` of its [declaration](
 * Declaration.php#forme), read from the state the roll is drawn on and never from a rank.
 *
 * <a id="le-jet"></a>
 * **A draw of the turn is a « roll in »** at the palier B — no card effect draws (ADR 0692) —, made by the turn
 * player (8.6.5) while the die chosen is still in its fixer area (`Turn\RollIn` draws, then moves it). Its index in
 * that seat's list is the number of Gigs that seat has already rolled in: the six dice it brought (7.2) less those
 * still in its fixer area — nothing else empties a fixer area at the palier B. The mulligans of the setup, which shift
 * every rank after them, change nothing here.
 */
final readonly class DeclaredGigRolls
{
    /** @param array{list<int>, list<int>} $gigs */
    public function __construct(private array $gigs)
    {
    }

    public function at(GameState $state): ?int
    {
        $seat = $state->activeSeat;
        if (null === $seat) {
            return null;
        }
        $rolled = count(DieShape::cases()) - count($state->seat($seat)->dice(ZoneKind::Fixer));

        return $this->gigs[$seat][$rolled] ?? null;
    }
}

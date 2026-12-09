<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The consequence of `roll_gig` — 8.6.5, cyberpunk E8/2.6: the Gig the turn player chose (8.6.5.1) is rolled, its
 * value drawn from the game's chance (8.6.5.2, ADR 0688: `between(1, sides)`, one draw), and placed in the friendly
 * Gig area at that value (8.6.5.3, 6.2.6), last of its list. Nobody is asked after it: the next imposed step opens the
 * Main Phase (`StartPhaseSteps`).
 *
 * The roll belongs to the answer and not to a step of its own: choosing, rolling and placing are the three steps of
 * ONE action of the Start Phase (8.6.5), the screen plays them in one stroke (B2 2.8 → 2.10, « Lancer le d10 »), and
 * a die chosen but not rolled would be a state the rules never stand in. The fact is legal (`Offer::judge()`).
 */
final readonly class RollIn
{
    public function __construct(private Chance $chance)
    {
    }

    public function consequence(GameState $state, int $seat, string $designation): GameState
    {
        $die = Designation::dieOf($designation) ?? throw new \LogicException(sprintf(
            '%s names no Gig: the offer of `roll_in` names one.',
            $designation,
        ));
        $current = $state->seat($seat);
        $fixer = $current->dice(ZoneKind::Fixer);
        $kept = array_values(array_filter($fixer, static fn (GigDie $one): bool => !$die->names($one)));
        if (count($kept) !== count($fixer) - 1) {
            throw new \LogicException(sprintf('%s is not in the fixer area of seat %d.', $designation, $seat));
        }
        $rolled = $this->chance->between($state, 1, $die->shape->sides());
        $after = $rolled->state;
        $placed = new GigDie($die->owner, $die->shape, $rolled->value);

        return $after->withSeat($after->seat($seat)
            ->withDice(ZoneKind::Fixer, $kept)
            ->withDice(ZoneKind::Gig, [...$current->dice(ZoneKind::Gig), $placed]))
            ->withRequest(null);
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `roll_gig` — 8.6.5.1: « Choose a Gig from your fixer area », and 8.6.5.1.1: « You may only choose the d20 if there
 * are no other Gigs in your fixer area ». The roll itself is drawn from the seed (ADR 0688): the seat chooses the die,
 * never its value.
 */
final class RollInRules implements ActionRules
{
    public function kinds(): array
    {
        return [ActionKind::RollGig];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            static fn (GigDie $die): LegalAction => new LegalAction(
                ActionKind::RollGig,
                [Designation::die(new DieIdentity($die->owner, $die->shape))],
            ),
            $state->seat($seat)->dice(ZoneKind::Fixer),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $fixer = $state->seat($seat)->dice(ZoneKind::Fixer);
        $die = Designation::dieOf($action->designates[0]);
        $held = null !== $die && [] !== array_filter($fixer, static fn (GigDie $one): bool => $die->names($one));
        if (null === $die || !$held) {
            return ActionVerdict::refuse('8.6.5.1', sprintf(
                '%s is not a Gig of the fixer area of seat %d.',
                $action->designates[0],
                $seat,
            ));
        }
        if (DieShape::D20 === $die->shape && count($fixer) > 1) {
            return ActionVerdict::refuse('8.6.5.1.1', sprintf(
                'The d20 is chosen only when no other Gig is left in the fixer area; seat %d has %d.',
                $seat,
                count($fixer),
            ));
        }

        return null;
    }
}

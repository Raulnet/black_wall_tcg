<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `steal_gig` — 11.5.1.4: the attacker selects the Gigs it steals before any moves, one at a time (11.5.1.4.2), any Gig
 * of the defending Gig area whatever its value (11.5.1.4.1) and whoever owns it (6.8), never one already chosen
 * (`Attack::$chosen`). How many it steals (9.20.1, ⌊P / 10⌋ + 1, at most as many as there are — 9.20.1.3) is the
 * step's that asks again or stops (fiche 2.9): the offer is the next choice only.
 */
final class StealRules implements ActionRules
{
    public function kinds(): array
    {
        return [ActionKind::StealGig];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            static fn (GigDie $die): LegalAction => new LegalAction(
                ActionKind::StealGig,
                [Designation::die(new DieIdentity($die->owner, $die->shape))],
            ),
            $state->seat(1 - $seat)->dice(ZoneKind::Gig),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $die = Designation::dieOf($action->designates[0]);
        $defending = $state->seat(1 - $seat)->dice(ZoneKind::Gig);
        if (null === $die || [] === array_filter($defending, static fn (GigDie $one): bool => $die->names($one))) {
            return ActionVerdict::refuse('11.5.1.4', sprintf(
                '%s is not a Gig of the defending Gig area of seat %d.',
                $action->designates[0],
                1 - $seat,
            ));
        }
        foreach ($state->attack->chosen ?? [] as $chosen) {
            if ($chosen->owner === $die->owner && $chosen->shape === $die->shape) {
                return ActionVerdict::refuse('11.5.1.4.2', sprintf(
                    '%s is already chosen: each Gig is chosen once.',
                    $action->designates[0],
                ));
            }
        }

        return null;
    }
}

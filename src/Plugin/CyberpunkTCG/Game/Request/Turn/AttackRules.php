<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `attack` — 9.3, the declaration: a friendly ready Unit of the field that can attack (9.3.1), never a lagging one
 * (9.3.1.1, 11.3.1.1), against a valid target (9.3.2): a spent rival Unit (9.3.2.1) or the rival Gig area holding one
 * Gig or more (9.3.2.2). No target, no attack (9.3.2.4). It costs nothing: the attacker is spent by the attack (9.3.3).
 *
 * A Unit of the field is any card of it that is not an equipped Gear: a Legend played to the field is a Unit too
 * (4.2.1, 4.5). No effect adds, removes nor restricts a target at palier B (9.3.2.3, ADR 0692).
 */
final class AttackRules implements ActionRules
{
    public function kinds(): array
    {
        return [ActionKind::Attack];
    }

    public function candidates(GameState $state, int $seat): array
    {
        $rival = 1 - $seat;
        $targets = [
            ...array_map(
                static fn (CardInstance $unit): string => $unit->id,
                Board::bodies($state->seat($rival), ZoneKind::Field),
            ),
            Designation::gigArea($rival),
        ];
        $actions = [];
        foreach (Board::bodies($state->seat($seat), ZoneKind::Field) as $attacker) {
            foreach ($targets as $target) {
                $actions[] = new LegalAction(ActionKind::Attack, [$attacker->id, $target]);
            }
        }

        return $actions;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 2);
        if (null !== $arity) {
            return $arity;
        }
        [$attacker, $target] = $action->designates;
        $unit = Board::card($state->seat($seat), ZoneKind::Field, $attacker);
        if (null === $unit || null !== $unit->equippedTo || Readiness::Ready !== $unit->readiness) {
            return ActionVerdict::refuse('9.3.1', sprintf(
                '%s is not a ready Unit of the field of seat %d.',
                $attacker,
                $seat,
            ));
        }
        if ($unit->lag) {
            return ActionVerdict::refuse('9.3.1.1', sprintf('%s is lagging: a lagging Unit can\'t attack.', $attacker));
        }

        return $this->target($state, 1 - $seat, $target);
    }

    private function target(GameState $state, int $rival, string $target): ?ActionVerdict
    {
        if ($rival === Designation::gigAreaOf($target)) {
            return [] === $state->seat($rival)->dice(ZoneKind::Gig)
                ? ActionVerdict::refuse('9.3.2.2', sprintf('The Gig area of seat %d is empty.', $rival))
                : null;
        }
        $unit = Board::card($state->seat($rival), ZoneKind::Field, $target);
        if (null === $unit || null !== $unit->equippedTo) {
            return ActionVerdict::refuse('9.3.2', sprintf(
                '%s is neither a Unit of the field of seat %d nor its Gig area.',
                $target,
                $rival,
            ));
        }

        return Readiness::Spent === $unit->readiness ? null : ActionVerdict::refuse('9.3.2.1', sprintf(
            '%s is ready: only a spent rival Unit is a valid attack target.',
            $target,
        ));
    }
}

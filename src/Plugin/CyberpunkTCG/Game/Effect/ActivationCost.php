<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Ability;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-cout-d-une-activation"></a>
 * The €$ an activated line asks — cyberpunk E8/2.23.2, 10.19, 10.19.1: its printed `N €$` changed by the cost changes
 * it prints, paid and never resolved — « This effect costs -1 €$ for each friendly Gig with 8+ value » (Johnny
 * Silverhand: Rocking Renegade), the friendly Gigs counted when the effect is offered and when it is paid, never below
 * 0 (FAQ A137: two Gigs with 8+ value, it is activated for 0 €$). Judged by `Request\Turn\ActivateRules`, paid by
 * `Turn\ActivateAnEffect`.
 *
 * **The form read**: `verb: cost`, the actor « This effect » (`ref: this`, `types: [effect]`), a signed
 * `costChange.value`, and a `forEach` over the friendly Gigs filtered by value — read as
 * [`ProgramCost`](ProgramCost.php#le-cout-d-un-program) reads it for a card of the hand. Any other is named unread.
 */
final class ActivationCost
{
    private const array KEYS = ['kind', 'verb', 'actor', 'costChange', 'forEach', 'text'];

    public static function unread(Effect $change): ?string
    {
        $fields = $change->fields;
        $actor = $fields['actor'] ?? null;
        $read = 'cost' === $change->verb && [] === array_diff(array_keys($fields), self::KEYS)
            && \is_array($actor) && 'this' === ($actor['ref'] ?? null) && ['effect'] === ($actor['types'] ?? null)
            && \is_int($fields['costChange']['value'] ?? null)
            && (!isset($fields['forEach']) || null !== ProgramCost::gigsBy($fields['forEach']));

        return $read ? null : sprintf('« %s »: a cost change of the activation not read', $change->text);
    }

    /** The €$ to pay to activate the line of `$ability` for the seat `$owner`. */
    public static function eddies(Ability $ability, SeatState $owner): int
    {
        $printed = $ability->cost['eddies'] ?? null;
        $eddies = \is_int($printed) ? $printed : 0;
        foreach ($ability->costChanges as $change) {
            if (null !== self::unread($change)) {
                throw new \LogicException(sprintf('« %s »: not read, the line is not executed.', $change->text));
            }
            $filters = isset($change->fields['forEach']) ? ProgramCost::gigsBy($change->fields['forEach']) : null;
            $times = null === $filters ? 1 : \count(array_filter(
                $owner->dice(ZoneKind::Gig),
                static fn (GigDie $die): bool => ProgramCost::matches($die, $filters),
            ));
            $eddies += (int) $change->fields['costChange']['value'] * $times;
        }

        return max(0, $eddies);
    }
}

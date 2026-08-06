<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;

/**
 * Turns a policy **written down** back into the policy itself.
 *
 * The counterpart of `MulliganPolicy::name()`, and the reason it belongs here rather than in the
 * command that first needed it: every simulated value stores the name of the strategy that
 * produced it, so reading one back is the same operation as parsing a CLI option. One place
 * decides what a name means, or a stored result and a command line could disagree about it.
 *
 * **No aliases.** `unplayable_first_turn` is verbose for a command line and stays that way: a
 * second spelling would make two names for one strategy, and the whole point of the name is that
 * a measurement can be traced to exactly one behaviour.
 *
 * A **list of hand positions** — `0,2` — is the third form, and it is `DeclaredMulliganPolicy`
 * written the way a caller actually supplies it. It is per seat by construction: the positions
 * name cards in *that* seat's hand, so the policy it builds knows only about that seat.
 */
final class MulliganPolicyCatalog
{
    /**
     * Resolves one seat's policy from its written form.
     *
     * @param string $spec `keep`, `unplayable_first_turn`, or hand positions like `0,2`
     */
    public function fromSpec(string $spec, int $seatIndex): MulliganPolicy
    {
        $spec = trim($spec);

        if ($spec === KeepHandPolicy::NAME) {
            return new KeepHandPolicy();
        }

        if ($spec === UnplayableFirstTurnPolicy::NAME) {
            return new UnplayableFirstTurnPolicy();
        }

        if (preg_match('/^\d+(\s*,\s*\d+)*$/', $spec) === 1) {
            $positions = array_map(intval(...), array_map(trim(...), explode(',', $spec)));

            return new DeclaredMulliganPolicy([$seatIndex => $positions]);
        }

        throw new MulliganPolicyViolationException(
            sprintf(
                'Unknown mulligan policy "%s". Use "%s", "%s", or hand positions such as "0,2".',
                $spec,
                KeepHandPolicy::NAME,
                UnplayableFirstTurnPolicy::NAME,
            ),
            '117',
        );
    }

    /**
     * The names a caller may write, for an error message or a `--help` line. Positions are not
     * listed because they are a form rather than a name.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return [KeepHandPolicy::NAME, UnplayableFirstTurnPolicy::NAME];
    }
}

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
     * Two spellings reach `DeclaredMulliganPolicy`, and both are needed. `0,2` is what a caller
     * types; `declared:0,2` is what the policy calls itself, so a **stored** measurement resolves
     * back to the strategy that produced it. `declared:none` is a declared keep. That round trip
     * is asserted by `MulliganInformationRuleTest`, and its absence is what revealed that
     * `declared` alone named a family rather than a strategy.
     *
     * @param string $spec `keep`, `unplayable_first_turn`, hand positions like `0,2`, or the
     *                     canonical `declared:0,2` a measurement stores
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

        $positions = $this->positionsIn($spec);
        if ($positions !== null) {
            return new DeclaredMulliganPolicy($positions);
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

    /**
     * The hand positions a spec names, or `null` when it names none of them.
     *
     * @return list<int>|null
     */
    private function positionsIn(string $spec): ?array
    {
        $prefix = DeclaredMulliganPolicy::NAME.':';
        if (str_starts_with($spec, $prefix)) {
            $spec = substr($spec, strlen($prefix));
            if ($spec === DeclaredMulliganPolicy::NONE) {
                return [];
            }
        }

        if (preg_match('/^\d+(\s*,\s*\d+)*$/', $spec) !== 1) {
            return null;
        }

        return array_map(intval(...), array_map(trim(...), explode(',', $spec)));
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * **Schema 2.169 (task-191) — the object an activated ability's COST designated, named by its effect.**
 *
 * "Exhaust a unit you control, [E]: Move a DIFFERENT unit you control to the location of THE UNIT YOU
 * EXHAUSTED TO PAY FOR THIS ABILITY" (Forgotten Signpost unl-045-219). Rule 355.10.c makes that unit
 * no target — it is designated while paying (357.2) — so the effect cannot mint a `choose` for it: the
 * cost's own target carries the binding the effect reads, and "a different unit" excludes it.
 *
 * Both builders of an activated ability call this (`AstAssembler::buildActivatedAbility()` and
 * `KeywordAbilityResolver`, which assembles the "[Action][>] cost: effect" spelling), so the two
 * cannot disagree. Any shape other than ONE exhaust cost designating something else than the source
 * is left untouched: the reference then dangles, and the engine refuses it by name.
 */
final class PaidCostBinding
{
    /**
     * @param list<array<string, mixed>> $costs
     * @param array<string, mixed>       $effect
     *
     * @return array{0: list<array<string, mixed>>, 1: array<string, mixed>}
     */
    public static function bind(array $costs, array $effect): array
    {
        $binding = ActionEffectParser::PAID_EXHAUST_BINDING;

        if (!str_contains((string) json_encode($effect), '"' . $binding . '"')) {
            return [$costs, $effect];
        }

        $designating = [];
        foreach ($costs as $i => $cost) {
            if (($cost['kind'] ?? null) === 'exhaust' && is_array($cost['target'] ?? null)
                && ($cost['target']['determiner'] ?? null) !== 'self' && ($cost['target']['bindingId'] ?? null) === null
            ) {
                $designating[] = $i;
            }
        }

        if (count($designating) !== 1) {
            return [$costs, $effect];
        }

        $costs[$designating[0]]['target']['bindingId'] = $binding;

        return [$costs, self::excludeThePaidObject($effect, $binding)];
    }

    /**
     * "a DIFFERENT unit" — the antecedent pass found no earlier selection and pointed the exclusion at
     * the target's own binding, which excludes nothing. The only earlier object is the paid one.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function excludeThePaidObject(array $node, string $binding): array
    {
        $own = $node['target']['bindingId'] ?? null;
        $excludes = $node['target']['filter']['excludes'] ?? null;

        if (is_string($own) && is_array($excludes) && ($excludes['role'] ?? null) === 'target_binding'
            && ($excludes['targetBindingId'] ?? null) === $own
        ) {
            $node['target']['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $binding];
        }

        foreach (is_array($node['steps'] ?? null) ? $node['steps'] : [] as $i => $step) {
            if (is_array($step)) {
                $node['steps'][$i] = self::excludeThePaidObject($step, $binding);
            }
        }

        return $node;
    }
}

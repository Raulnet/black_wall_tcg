<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Builds the "reference-only" TargetNode: no binding, no filter, no zone - the
 * node just points at something already identified (self, an earlier target
 * binding, the controller, an event parameter).
 *
 * This exact six-key literal was written out by hand at 40+ sites across nine
 * parsers, plus once as InEffectConditionParser's own private asTargetNode().
 * Key ORDER is load-bearing: these arrays are json_encoded straight into the
 * CardAst artifacts, so a site that spelled the keys in a different order (or
 * omitted one) would produce a silently different file. Funnelling every site
 * through one builder is what makes that impossible rather than merely
 * unlikely.
 *
 * Static for the same reason as SentenceSplitter/UnresolvedNodeFactory: the
 * pipeline is hand-wired with no DI, and a stateless node builder should not
 * become a constructor argument on every parser that emits a target.
 */
final class TargetNodeFactory
{
    /**
     * @param array $reference a ReferenceNode-shaped array (role + role-specific keys)
     * @return array a TargetNode-shaped array
     */
    public static function forReference(array $reference): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => (object) [],
            'zone' => null,
            'reference' => $reference,
        ];
    }
}

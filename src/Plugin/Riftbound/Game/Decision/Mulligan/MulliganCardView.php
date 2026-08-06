<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * One card of a hand, as its holder sees it at rule 117 — **scalars only, never the entity**.
 *
 * That is the point of the class rather than an implementation detail. A view handing a policy
 * a `CardRiftbound` would let it navigate the whole Doctrine object graph, and from there back
 * to anything; a view carrying copied scalars cannot leak what it does not hold. The masking is
 * structural, so a policy that wanted more would have to change a signature — which is visible
 * in review — instead of following a relation nobody thought about.
 *
 * The three cost fields mirror `RiftboundResourceKpi::isPayable()` exactly, because the whole
 * point of the KPI-11 policy is that the gap it produces is measured against *that* predicate
 * and not a paraphrase of it: `convertedCost` is `max(energy, power)` (the runes a play
 * demands), `powerCost` is what must come from the card's own Domains, and `domainIds` says
 * which those are.
 */
final readonly class MulliganCardView
{
    /**
     * @param list<string> $domainIds
     */
    public function __construct(
        public string $cardId,
        public string $name,
        public int $convertedCost,
        public int $powerCost,
        public array $domainIds,
    ) {
    }
}

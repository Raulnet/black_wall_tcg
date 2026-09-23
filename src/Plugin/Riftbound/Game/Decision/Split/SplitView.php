<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Split;

/**
 * **355.14.e — ce qu'une politique voit d'une répartition** : le montant restant et les parts
 * offertes, cible par cible dans l'ordre de leur désignation (355.14.b), montants croissants.
 *
 * <a id="jamais-vide"></a>
 * Jamais vide : l'arrêt ne s'ouvre que sur deux cibles au moins, donc la première en a toujours
 * une part à recevoir.
 */
final readonly class SplitView
{
    /**
     * @param list<OfferedSplit> $offered
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public int $remaining,
        public array $offered,
    ) {
        if ($offered === []) {
            throw new \LogicException('Rule 355.14.e: a split decision was raised with nothing to assign.');
        }
    }

    /** La plus GROSSE part de la première cible désignée — ce que l'aveu prend. */
    public function largestToTheFirst(): string
    {
        $first = $this->offered[0]->instanceId;
        $best = $this->offered[0];

        foreach ($this->offered as $offer) {
            if ($offer->instanceId === $first && $offer->amount > $best->amount) {
                $best = $offer;
            }
        }

        return $best->id;
    }
}

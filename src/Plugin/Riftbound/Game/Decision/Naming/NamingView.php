<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Naming;

use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;

/**
 * **Ce qu'une politique de nommage voit** (762 / 763, task-204, ADR 0065) : le vocabulaire, les valeurs
 * offertes et leur lecture. Jamais le plateau — le service a déjà lu ce qui est public.
 */
final readonly class NamingView
{
    /**
     * @param list<OfferedName> $offered dans l'ordre de l'énumération (alphabétique pour un nom ou un
     *                                   tag, celui du Board pour une unité)
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public NamingVocabulary $vocabulary,
        public array $offered,
    ) {
        if ($offered === []) {
            throw new \LogicException(sprintf('Rule %s: a naming decision was raised with nothing to name.', $vocabulary->rule()));
        }
    }

    /** La valeur à la plus forte lecture (la première à égalité), ou `null` quand aucune n'a rien lu. */
    public function mostRead(): ?OfferedName
    {
        $best = null;

        foreach ($this->offered as $offer) {
            if ($offer->reading > 0 && ($best === null || $offer->reading > $best->reading)) {
                $best = $offer;
            }
        }

        return $best;
    }
}

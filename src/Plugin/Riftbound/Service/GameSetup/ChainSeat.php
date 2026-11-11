<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainFallbackMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * Ce qu'un siège `chain:{profil}` porte en plus d'un profil ordinaire (E3/3.7) : les **poids** que l'arbitre tend à
 * `ChainViewFactory::build()` (la vue les porte, la politique les vérifie) et le **repli nommé** auquel la main
 * passe sur un `D(S)` critique ({@see ChainFallbackMainPhasePolicy} `#repli-nomme`).
 *
 * Un objet de l'arbitre, jamais de la vue : la politique ne le voit pas.
 */
final readonly class ChainSeat
{
    public function __construct(
        public SeatWeights $weights,
        public ChainFallbackMainPhasePolicy $fallback,
    ) {
    }
}

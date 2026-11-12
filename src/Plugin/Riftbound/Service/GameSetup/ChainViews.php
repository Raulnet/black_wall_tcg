<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * **Construire une vue de la chaîne** — ce que {@see ChainMainPhaseArbiter} demande (E3/3.7.1). Une seule
 * implémentation, {@see ChainViewFactory} ; l'interface existe pour qu'un test compte les vues construites sans que
 * l'arbitre porte un compteur, la forme de {@see CopyStep} pour les copies.
 */
interface ChainViews
{
    /** `ChainViewFactory#budget-de-copies` — la vue, et le budget de copies que sa construction a dépensé. */
    public function counted(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        MainPhaseView $offer,
        SeatWeights $weights,
        int $decisionNumber,
    ): ChainBuild;
}

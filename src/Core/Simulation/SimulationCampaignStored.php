<?php

declare(strict_types=1);

namespace App\Core\Simulation;

use App\Core\Simulation\Entity\SimulationCampaign;

/**
 * Une campagne vient d'être stockée, finie, avec sa synthèse : un plugin qui en dérive quelque chose l'écoute, pour les
 * campagnes de son jeu. Le Core l'annonce et ne sait pas qui l'écoute.
 *
 * **Annoncée APRÈS l'écriture** : ce qu'un écouteur manque ne fait pas perdre la campagne, et se redérive d'elle.
 */
final readonly class SimulationCampaignStored
{
    public function __construct(public SimulationCampaign $campaign)
    {
    }
}

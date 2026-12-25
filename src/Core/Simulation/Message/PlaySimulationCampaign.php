<?php

declare(strict_types=1);

namespace App\Core\Simulation\Message;

/**
 * Une campagne lancée, à jouer hors de la requête qui l'a lancée ({@see
 * \App\MessageHandler\PlaySimulationCampaignHandler}).
 */
final readonly class PlaySimulationCampaign
{
    public function __construct(public int $campaignId)
    {
    }
}

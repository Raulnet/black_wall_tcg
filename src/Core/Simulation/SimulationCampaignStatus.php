<?php

declare(strict_types=1);

namespace App\Core\Simulation;

/** Où en est une campagne de simulations : la seule chose d'elle, avec son nombre de parties, que le Core interprète. */
enum SimulationCampaignStatus: string
{
    /** Décrite, jamais lancée. */
    case Created = 'created';

    /** Lancée, sa synthèse pas encore rendue. */
    case Running = 'running';

    /** Jouée : sa synthèse est là. */
    case Finished = 'finished';

    /** Arrêtée sans synthèse. */
    case Failed = 'failed';
}

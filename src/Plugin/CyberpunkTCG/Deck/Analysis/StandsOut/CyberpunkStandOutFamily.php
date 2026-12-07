<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

/**
 * The family of the analysis a line of « What stands out » leads to — cyberpunk E6/2.1: the identifiers of the
 * design's families (`FAMS`, `an-{id}`) and of its Legality tab (`legal`), a closed vocabulary of the plugin.
 */
enum CyberpunkStandOutFamily: string
{
    case Draw = 'draw';
    case Cost = 'cost';
    case Legends = 'legends';
    case Gigs = 'gigs';
    case Effects = 'effects';
    case Attack = 'attack';
    case Interactions = 'inter';
    case Legality = 'legal';
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **D'où vient un Play** — l'enum `discovery.origin` de `Play.schema.json` (task 1.8, note du 2026-10-21 §3-§4).
 * Le « renforcement » de la note est l'analyse qui lance une simulation, pas une origine à part.
 */
enum DiscoveryOrigin: string
{
    /** Une partie du moteur : le marqueur de contexte non anticipé. */
    case Game = 'game';

    /** Une partie humaine : un coup réussi que rien n'avait proposé. */
    case HumanPlay = 'human_play';

    /** Une simulation Monte-Carlo depuis un snapshot et la croyance. */
    case Simulation = 'simulation';

    /** Une écriture à la main (les trois Plays de la task 1.10). */
    case Manual = 'manual';
}

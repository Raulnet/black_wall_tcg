<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **La classe d'un flux** — *accélère / stable / ralentit* (guideline §6.1, `05-3-3` §8). En partie, un flux se lit
 * en classe ; ses nombres ne sortent qu'au niveau 3 du coach.
 *
 * <a id="sans-seuil"></a>
 * ## « Stable » veut dire ÉGAL, et aucun seuil ne l'élargit
 *
 * Une classe compare **deux variations** successives d'un même stock : la variation de la variation. `stable` est
 * leur **égalité exacte** — deux pas égaux, une différence seconde nulle ; `accelerating` la seconde plus grande que
 * la première, `slowing` plus petite. Aucune tolérance ne range « presque égal » sous `stable` : tout seuil est une
 * donnée qu'il faudrait fonder par une mesure (RFT-IA-006), et ce type n'en porte aucun.
 *
 * <a id="un-seul-pas"></a>
 * ## Un seul pas n'a pas de classe
 *
 * Une classe demande deux variations, donc trois états. Un flux lu sur **un seul pas** (une seule variation, au
 * premier tour ou dans une fenêtre trop courte) n'est **pas** `stable` : il est indisponible, et le lecteur (task
 * 2.2) le rend {@see \App\Core\Evaluation\TermStatus::Unavailable} avec sa raison — jamais un quatrième cas ici, qui
 * se lirait comme une classe.
 */
enum FlowClass: string
{
    case Accelerating = 'accelerating';

    case Stable = 'stable';

    case Slowing = 'slowing';
}

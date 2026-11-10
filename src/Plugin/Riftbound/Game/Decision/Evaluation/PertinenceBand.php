<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Les quatre bandes nommées de l'échelle de pertinence** (guideline §6.4, `02-9`) — *non pertinent / marginal /
 * pertinent / très pertinent*, de la plus basse à la plus haute : l'ordre des cas EST l'ordre des bandes, et
 * {@see PertinenceScale::bandOf()} le lit.
 *
 * <a id="sans-bornes"></a>
 * ## Une bande n'a pas de borne ici
 *
 * Les bornes « se fixent avec les positions de référence » (`02-9`), donc sur la mesure de la task 5.4 : les écrire
 * dans cet enum serait le seuil choisi que RFT-IA-006 interdit. Elles ne se posent que par
 * {@see PertinenceScale::withBounds()}, en fixture de test ou depuis la 5.4 ; tant qu'aucune ne l'est,
 * {@see PertinenceScale::bandOf()} rend `null`.
 */
enum PertinenceBand: string
{
    case Irrelevant = 'irrelevant';

    case Marginal = 'marginal';

    case Relevant = 'relevant';

    case HighlyRelevant = 'highly_relevant';
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce que répond un balayage terminal** — guideline §7.1 : il « *répond trouvé ou non trouvé, jamais
 * « interrompu »* ».
 *
 * <a id="deux-cas"></a>
 * ## Deux cas, et aucun troisième
 *
 * Il n'y a **pas** de cas `interrupted`, et c'est délibéré (RFT-IA-007, `12-9-17` §8 (a)) : le balayage est borné par
 * le **but** (seules les actions qui rapprochent d'un point entrent) et par le **budget du tour** (les réservations,
 * finies par règle), jamais par un nombre de nœuds ni une profondeur choisie. Un balayage borné ainsi termine, donc
 * une réponse « interrompu » ne peut pas exister — l'ajouter rouvrirait le plafond que la fiche écarte : une porte 1
 * qui s'arrête avant d'avoir fini contredit « aucune valeur ne bat un état terminal ».
 */
enum SweepOutcome: string
{
    /** Une séquence atteint le but : {@see SweepResult::$sequence} la porte. */
    case Found = 'found';

    /** Aucune séquence n'atteint le but, ou le balayage n'était pas actif : {@see SweepResult::$reason} dit lequel. */
    case NotFound = 'not_found';
}

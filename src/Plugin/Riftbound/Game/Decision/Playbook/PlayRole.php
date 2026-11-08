<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

/**
 * **Le rôle d'un Play dans les plans d'un deck** — les quatre valeurs fermées de la guideline §3.3
 * (*principal / variante / défense / repli*, sans plafond par rôle), plus l'aveu `unspecified`.
 *
 * Recopié de `$defs.PlayReference.role` de `Playbook.schema.json` (task E2/1.11) : le schéma est la
 * source. Le rôle porté ici est le **rôle de départ** ; §3.3 le réattribue en partie, et cette
 * réattribution n'est pas un champ du Playbook.
 */
enum PlayRole: string
{
    /** Le plan principal du portefeuille (guideline §3.3, *principal*). */
    case Main = 'main';

    /** Une variante du plan principal (guideline §3.3, *variante*). */
    case Variant = 'variant';

    /** Un plan de défense (guideline §3.3, *défense*). */
    case Defense = 'defense';

    /** Un plan de repli (guideline §3.3, *repli*). */
    case Fallback = 'fallback';

    /**
     * **L'aveu** (guideline §3.3, hors des quatre rôles) : le Play est référencé sans qu'aucune mesure
     * n'ait fondé son rôle parmi les quatre. Jamais un défaut choisi à la place de `main`.
     */
    case Unspecified = 'unspecified';
}

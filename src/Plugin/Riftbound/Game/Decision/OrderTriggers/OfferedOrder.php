<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OrderTriggers;

/**
 * Un ordre de placement que la 383.3.d propose, tel qu'une politique le voit.
 *
 * Deux champs, la parenté avec {@see \App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard} est
 * voulue — et ce qu'elle **omet** l'est autant :
 *
 * - **`id` est opaque** : la politique le rend tel quel, l'appelant seul sait l'exécuter. Le
 *   fabriquer ici serait une seconde définition du format d'action ;
 * - **`ranks` dit ce que l'ordre FAIT**, parce qu'un identifiant qu'on découperait pour le savoir
 *   ferait de la grammaire de l'action une constante de la politique ;
 * - **rien ne dit ce que les capacités font.** C'est le point : choisir « piocher avant de
 *   brûler » demande de comparer deux effets, donc `CardScorer` et `HeuristicWeight`
 *   (`.agent/ai.md`). Tant que rien ne les mesure, une politique ne peut que rendre un ordre
 *   qu'elle n'a pas jugé — et son nom doit le dire.
 *
 * **Aucun champ `features`**, à la différence des trois autres offres notables (`OfferedDiscard`,
 * `OfferedTarget`, `MainPhaseAction`) : les sept lectures d'`ActionFeature` portent sur un **objet**
 * qu'une action désigne (142.4.b, 414.1, 163.1…), et un ordre n'en désigne aucun. Lui en fabriquer
 * — « la Might de la source de la première capacité » — serait une opinion déguisée en lecture,
 * exactement ce que `ActionFeature` `#lecture-jamais-opinion` refuse.
 */
final readonly class OfferedOrder
{
    /**
     * @param list<int> $ranks les rangs du lot, dans l'ordre choisi
     */
    public function __construct(
        public string $id,
        public array $ranks,
        public string $rule = '383.3.d',
    ) {
    }
}

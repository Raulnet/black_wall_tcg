<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Choice;

/**
 * Une carte de main que la 422.1.a propose de défausser, telle qu'une politique la voit.
 *
 * Trois champs, la parenté avec {@see \App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget}
 * est voulue — et ce qu'elle **omet** l'est autant :
 *
 * - **`id` est opaque** : la politique le rend tel quel, l'appelant seul sait l'exécuter. Le
 *   fabriquer ici serait une seconde définition du format d'action ;
 * - **`stepIndex`** dit *à quelle instruction* cette défausse répond, parce qu'un texte peut en
 *   porter plusieurs (« *Discard 1, then draw 1* » n'est pas « *draw 1, then discard 1* », 359.3.d) ;
 * - **ni le nom, ni le coût, ni le type de la carte n'y sont.** Choisir *laquelle* défausser en la
 *   regardant est un profil d'IA, avec `CardScorer` et `HeuristicWeight` derrière lui
 *   (`.agent/ai.md`) — et c'est ici que ça compte le plus de tout le chantier : une défausse est la
 *   seule décision où **jeter la mauvaise carte** est une faute qu'un joueur voit tout de suite. Le
 *   jour où ce sera mesuré, c'est ce champ-là qu'il faudra ajouter, et l'ajouter sera un geste
 *   visible.
 */
final readonly class OfferedDiscard
{
    public function __construct(
        public string $id,
        public int $stepIndex,
        public string $rule = '422.1.a',
        /**
         * Ce que le moteur a lu de cette carte de main (task-31) — au plus `energy_cost` (163.1),
         * les cinq autres lectures portant sur des objets du Board qu'une main ne contient pas
         * ({@see \App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy}
         * `#l-aveu-du-genre`).
         *
         * @var array<string, float>
         */
        public array $features = [],
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

/**
 * Une cible légale que la 355.8 propose, telle qu'une politique la voit.
 *
 * Trois champs, et la parenté avec {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction}
 * est voulue jusque dans ce qu'elle **omet** :
 *
 * - **`id` est opaque** : la politique le rend tel quel, l'appelant seul sait l'exécuter. Le
 *   fabriquer ici serait une seconde définition du format d'action ;
 * - **`stepIndex`** dit *à quelle instruction* cette cible répond, parce qu'une carte peut en
 *   demander plusieurs — `Icathian Rain` (ogn-248-298) en demande **six** et ce sont six choix, pas
 *   un répété (`CompiledEffect` `#par-rang`) ;
 * - **ni le nom, ni le Might, ni les dégâts déjà marqués n'y sont**, et c'est le même refus
 *   qu'ailleurs : choisir *quelle* unité viser en la regardant serait un profil d'IA, avec
 *   `CardScorer` et `HeuristicWeight` derrière lui (`.agent/ai.md`). Le jour où ce sera le cas,
 *   c'est ce champ-là qu'il faudra ajouter — et l'ajouter sera un geste visible, là où le laisser
 *   passer d'avance aurait rendu le manque invisible.
 */
final readonly class OfferedTarget
{
    public function __construct(
        public string $id,
        public int $stepIndex,
        public string $rule = '355.8',
    ) {
    }
}

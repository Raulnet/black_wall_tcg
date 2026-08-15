<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * Une action que la Main Phase offre à ce siège, telle qu'une politique la voit.
 *
 * Trois champs et pas plus : ce qu'on rejoue (`id`), de quel genre il s'agit (`kind`, voir
 * {@see MainPhaseActionKind} `#pourquoi-pas-le-prefixe`) et la règle qui l'ouvre.
 *
 * <a id="id-opaque"></a>
 * **`id` est opaque pour la politique** : elle le rend tel quel à l'appelant, qui seul sait
 * l'exécuter. Une politique qui le fabriquerait ou le découperait serait une seconde définition du
 * format d'action — la faute que `RiftboundTurnActions` `#decoupe` documente déjà pour le
 * navigateur, et qui n'est pas moins grave ici.
 *
 * **Ni `instanceId` ni `cardId` n'y sont**, alors que l'offre les porte. Ce n'est pas un oubli :
 * une politique qui choisirait *quelle* carte jouer en la regardant serait un profil d'IA, avec
 * `CardScorer` et `HeuristicWeight` derrière lui (`.agent/ai.md`), et rien de tout cela n'existe.
 * Le jour où ce sera le cas, c'est ce champ-là qu'il faudra ajouter — et l'ajouter sera un geste
 * visible, là où le laisser passer d'avance aurait rendu le manque invisible.
 */
final readonly class OfferedAction
{
    public function __construct(
        public string $id,
        public MainPhaseActionKind $kind,
        public string $rule,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

/**
 * **Quels profils ce jeu déclare, et ce que chacun pense** — le contrat que
 * `RiftboundSeatPolicyResolver` lit, sans savoir d'où ça vient.
 *
 * <a id="le-precedent"></a>
 * ## Le montage de `UnitMight`, repris à l'identique
 *
 * `PrintedCharacteristics` a deux implémentations pour la même raison : `RiftboundPrintedMight` lit
 * le corpus en partie réelle, `DeclaredCharacteristics` porte ce qu'un test annonce. Ici de même —
 * `RiftboundSeatWeights` lit `heuristic_weights`, {@see DeclaredSeatWeights} porte ce qu'un test
 * énonce, et le résolveur ne distingue pas les deux.
 *
 * Ce que ça achète est plus qu'une commodité de test : le résolveur vit sous `Service/GameSetup/` et
 * ce contrat sous `Game/Decision/`, donc **la couche qui décide ne connaît ni Doctrine ni le corpus**
 * — la frontière que tout ce dossier tient.
 */
interface SeatWeightsCatalog
{
    /**
     * Les poids de ce profil, ou `null` s'il n'est pas déclaré.
     *
     * **Jamais un vecteur vide** : un profil qui ne pense rien noterait tout à zéro, donc l'ordre de
     * l'offre trancherait tout — ce serait `first_*` sous un autre nom, écrit dans `decided_by`, et
     * une mesure ne pourrait plus le distinguer.
     */
    public function named(string $profile): ?SeatWeights;

    /**
     * Tous les profils déclarés, clefés par nom.
     *
     * @return array<string, SeatWeights>
     */
    public function all(): array;

    /**
     * Ce que l'écran de création affiche pour un profil, ou `null` s'il n'existe pas.
     *
     * L'aveu d'un profil de conception vit **dans cette description**, écrite par l'import à côté de
     * la provenance de chaque poids ({@see \App\Core\AI\WeightProvenance}) : l'écran le rend sans
     * avoir à savoir ce qu'est une provenance, et il ne peut pas diverger de la ligne qu'il décrit.
     *
     * @return array{label: string, description: string}|null
     */
    public function describe(string $profile): ?array;
}

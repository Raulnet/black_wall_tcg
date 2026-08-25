<?php

declare(strict_types=1);

namespace App\Core\AI;

/**
 * **D'où vient un poids** — et c'est la colonne la plus importante de `heuristic_weights`.
 *
 * <a id="pourquoi-une-colonne"></a>
 * ## L'aveu est dans la DONNÉE, pas dans un commentaire
 *
 * `docs/PROJECT_GUIDELINES.md` et `.agent/ai.md` interdisent le seuil choisi : un nombre de ce dépôt
 * est **mesuré ou n'existe pas**, et `resources/deck-baseline/` en est la forme licite. Or les
 * quatre profils de `.agent/ai.md` (agressif, défensif, midrange, combo) sont des valeurs de
 * **conception** — écrites avant qu'aucune partie n'ait été jouée, et jamais confrontées à un taux
 * de victoire.
 *
 * Les écrire sans le dire les ferait passer pour des mesures ; ne pas les écrire du tout perdrait la
 * conception. Cette colonne est la troisième issue : ils entrent, **étiquetés**, et une requête
 * compte combien de poids de ce dépôt sont réellement mesurés. Aujourd'hui : **zéro**.
 *
 * C'est la même discipline que `report-gaps` applique aux pertes de grammaire — « *setting one aside
 * is allowed; setting it aside in silence is not* » — appliquée à un nombre plutôt qu'à une carte.
 */
enum WeightProvenance: string
{
    /**
     * **Aucun choix n'a été fait.** Le profil `uniform` : toutes les lectures au même rang, ce qui
     * est la seule façon de n'en préférer aucune.
     *
     * Ce n'est pas « non mesuré » au sens d'un manque — il n'y a rien à mesurer, puisqu'il n'y a
     * aucune opinion. C'est ce qui rend ce profil **comparable** aux politiques d'aveu sans qu'un
     * poids ait été choisi (task-31, ⚖️ n°1).
     */
    case Neutral = 'neutral';

    /**
     * **Une valeur de CONCEPTION, jamais confrontée.** Les quatre profils de `.agent/ai.md`, dérivés
     * de la posture que leur tableau décrit (`attack_threshold`, `risk_tolerance`,
     * `preferred_phase`) et d'aucune partie.
     *
     * Un poids `design` est une **hypothèse**, au sens exact que `.agent/plan-de-deck.md` donne au
     * mot : « *une hypothèse cite les mesures qui la fondent et celles qui l'ont validée, un verdict
     * n'en cite aucune* ». Celles-ci n'en citent aucune non plus, et c'est pourquoi elles portent
     * cette étiquette plutôt que de se faire passer pour l'autre.
     *
     * **Aucune mesure ne doit les comparer à `uniform` comme si les deux disaient la même chose** :
     * l'écart mesuré serait celui d'un goût, pas d'une stratégie.
     */
    case Design = 'design';

    /**
     * **Réglé contre un taux de victoire.** La seule provenance qui autorise un verdict, et la seule
     * qui n'ait **aucun producteur** aujourd'hui.
     *
     * Ce qui la débloque est nommé : l'optimiseur génétique de la phase 5
     * (`.agent/ai.md`, `Core/Optimizer/`), dont `WeightUpdater` serait l'écrivain. Une valeur écrite
     * ici par une main humaine serait exactement le seuil choisi que la colonne existe pour rendre
     * visible.
     */
    case Measured = 'measured';
}

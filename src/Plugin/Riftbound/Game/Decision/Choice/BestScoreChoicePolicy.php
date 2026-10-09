<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Choice;

use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * Choisir la carte à défausser (423.1.a) par un score — **et le genre où le score dit le moins**.
 *
 * <a id="l-aveu-du-genre"></a>
 * ## L'aveu de ce genre-ci, dit plutôt que caché
 *
 * Les cinq lectures qui font tout le travail ailleurs sont des lectures du **Board** : la Might
 * courante (142.4.b), le contrôleur (355.9.b), le Battlefield contesté (190.3.a.1), l'épuisement
 * (415.1), la désignation de Combat (466.2.c). Or les candidates de la 423.1.a sont toutes dans la
 * **main** (108.7) — aucune n'est un Game Object sur le Board, donc **aucune de ces cinq lectures
 * ne s'applique**.
 *
 * Il en reste **une seule** : `energy_cost` (163.1), l'Energy imprimée. Sous des poids uniformes,
 * cette politique défausse donc la carte la plus chère, et deux cartes de même coût sont départagées
 * par l'ordre de la main — c'est-à-dire exactement ce que `first_card_in_hand` fait de tout.
 *
 * **Ce que ça vaut est mesurable et petit**, et il faut le savoir avant de lire une mesure :
 * `OfferedDiscard` écrit que c'est « *la seule décision où jeter la mauvaise carte est une faute
 * qu'un joueur voit tout de suite* », et le coût imprimé n'est pas ce qui la révèle. Ce qui la
 * révélerait est *ce que la carte fait*, c'est-à-dire un `CardKnowledge` que
 * `docs/PROJECT_GUIDELINES.md` place une couche plus haut et qui n'existe pas.
 *
 * <a id="ecrite-quand-meme"></a>
 * **Elle est écrite quand même, et pour deux raisons.** La première est le contrat des deux moitiés
 * (task-07) : un profil nomme une politique **par genre d'attente**, donc un `best_score:{profil}`
 * qui laisserait ce genre au `first_card_in_hand` du défaut ferait varier deux choses à la fois
 * dans la mesure de la tranche 3. La seconde est que l'aveu devient **mesurable** : le journal porte
 * les scores, donc une relecture peut compter les ex æquo et dire à quelle fréquence ce genre n'a
 * rien tranché.
 *
 * <a id="jamais-null"></a>
 * **Jamais `null`** : la 423.2.a impose de défausser quand on y est instruit, et `ChoiceView` refuse
 * de naître sur une main vide ({@see ChoicePolicy::choose()} `#pas-de-null`).
 */
final readonly class BestScoreChoicePolicy implements ChoicePolicy, ScoringPolicy
{
    public function __construct(
        private ActionScoring $scoring,
        private SeatWeights $weights,
    ) {
    }

    public function name(): string
    {
        return $this->weights->decidedBy();
    }

    public function choose(ChoiceView $view): string
    {
        // `ChoiceView` garantit au moins une carte (423.4), donc ce repli est un garde bruyant et
        // non un choix par défaut.
        return $this->scoring->best($view->candidates())
            ?? throw new \LogicException('Rule 423.1.a: a discard decision was ranked with no candidate.');
    }

    public function explain(array $candidates): array
    {
        return $this->scoring->explain($candidates);
    }
}

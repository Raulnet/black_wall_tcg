<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\Scoring\ActionScoring;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoringPolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;

/**
 * **La première politique de ce moteur qui JUGE** — la Main Phase (411.1) décidée par un score, et
 * non par le rang d'une carte dans une liste.
 *
 * <a id="ce-qui-change"></a>
 * ## Ce qu'elle remplace, et ce qu'elle ne remplace pas
 *
 * {@see FirstPlayThenFirstMovePolicy} `#aveu` prend « la première carte offerte, puis la première
 * unité offerte, puis on finit la phase ». Les trois choix sont arbitraires et déterministes, et
 * son nom l'avoue. Celle-ci lit ce que le moteur sait déjà de chaque option
 * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature}) et retient la mieux notée.
 *
 * **Elle ne devient PAS le défaut pour autant** (⚖️ n°1, Raulnet 2026-08-25, option A) : `deck_plan`
 * garde `first_play_then_first_move` tant qu'aucune mesure ne dit que le score fait mieux. Ce dépôt
 * change un défaut sur un chiffre, jamais sur une intuition — et le chiffre est ce que la tranche 3
 * produit. Ce qui existe ici est un **profil nommé** qu'une mesure peut opposer à l'aveu.
 *
 * <a id="l-ordre-des-genres-disparait"></a>
 * ## L'ordre des genres n'existe plus, et c'est le vrai changement
 *
 * `FirstPlayThenFirstMovePolicy` déclare `ORDER = [Play, Move]` — jouer avant bouger, pour un motif
 * de règle qu'elle explique (un Move suppose une unité posée, et un Move peut couper la phase).
 * Celle-ci n'a **aucun ordre de genre** : un `move:` et un `play:` concourent au même score, et
 * c'est ce que « juger » veut dire. La conséquence est à connaître avant de lire une mesure — le
 * motif de règle que l'ordre protégeait n'est plus protégé par la politique, il l'est par le
 * moteur, qui rouvre la phase après chaque action (`RiftboundAdvanceSession` `#un-pas-par-action`)
 * et refuse de son côté ce que la 144.1.c interdit.
 *
 * <a id="passer"></a>
 * ## Passer est un score de zéro, et ce n'est pas un cas particulier
 *
 * La 305 est dans l'offre comme les autres, et elle ne porte **aucune** lecture — il n'y a pas
 * d'objet à lire. Son score est donc `0.0`, et la politique finit la phase exactement quand toutes
 * les autres options notent zéro ou moins. C'est ce qui donne son sens à une lecture négative le
 * jour où un profil mesuré en pondèrera une : « ce coup est pire que ne rien faire » devient
 * exprimable, ce qu'un ordre de genres ne pouvait pas dire.
 *
 * **`null` est rendu quand la 305 gagne**, jamais son identifiant : la distinction que
 * {@see MainPhasePolicy::choose()} `#null` impose, et elle reste vraie ici — finir la phase est le
 * seul geste qui rende la main au moteur de tour.
 */
final readonly class BestScoreMainPhasePolicy implements MainPhasePolicy, ScoringPolicy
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

    public function choose(MainPhaseView $view): ?string
    {
        $best = $this->scoring->best($view->candidates());

        // La 305 est offerte comme les autres, et la rendre par son identifiant ferait exécuter un
        // `pass` là où l'appelant attend « finir la phase » (`MainPhasePolicy::choose()` `#null`).
        if ($best === null || $this->isPass($view, $best)) {
            return null;
        }

        return $best;
    }

    public function explain(array $candidates): array
    {
        return $this->scoring->explain($candidates);
    }

    /**
     * Le genre est **lu de la vue** et jamais déduit de l'identifiant : `MainPhaseActionKind`
     * `#pourquoi-pas-le-prefixe` interdit le `substr` ici pour la raison qui l'interdit partout —
     * un identifiant d'instance contient lui-même des deux-points.
     */
    private function isPass(MainPhaseView $view, string $actionId): bool
    {
        foreach ($view->actions as $action) {
            if ($action->id === $actionId) {
                return $action->kind === MainPhaseActionKind::Pass;
            }
        }

        return false;
    }
}

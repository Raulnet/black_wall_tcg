<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

/**
 * Ce qu'un siège peut consulter pour choisir une cible (355.8) — **et rien d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, comme pour `MainPhaseView`
 *
 * Elle porte exactement ce que `projection.legalActions` sert au navigateur : la liste des cibles
 * que le moteur a déclarées légales, sous leur identifiant d'action. Une machine et un joueur
 * décident donc **de la même liste**, ce qui est la forme la plus forte de RFT-GAME-023 — la
 * question « l'IA en voit-elle plus ? » n'a pas de lieu où se poser.
 *
 * **Ce que ça écarte concrètement** : la main d'en face, l'ordre des decks, la graine, et — plus
 * subtil ici — le **plateau**. Une politique de cible ne reçoit pas de `Boardgame`, donc elle ne
 * peut pas compter les dégâts déjà marqués sur une unité pour finir le travail ; c'est
 * délibérément hors de sa portée tant qu'aucun `CardScorer` ne mesure ce jugement.
 * `PolicyViewIsolationTest` le vérifie sur les signatures pour toutes les politiques à la fois.
 *
 * <a id="un-pas"></a>
 * **Une vue par pas d'instruction, pas une par carte.** La 355.5 fait choisir « une ou plusieurs
 * cibles » à l'étape 2 ; ce moteur les demande **une à la fois**, dans l'ordre des instructions,
 * ce qui rend chaque choix observable dans le journal et évite d'inventer une forme d'action
 * composite. La 355.16 (« ne pas faire de choix qui rendra la suite illégale ») est vraie par
 * vacuité tant qu'aucune contrainte du corpus ne lie deux cibles entre elles.
 */
final readonly class TargetView
{
    /**
     * @param list<OfferedTarget> $targets dans l'ordre stable du plateau — voir
     *                                     `RiftboundTargetView::legalFor()`, dont l'ordre est
     *                                     lui-même un engagement pour que deux journaux se
     *                                     comparent ligne à ligne
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public array $targets,
    ) {
        if ($targets === []) {
            // 355.8 — une clause sans cible légale empêche de poser l'item sur la Chain, donc la
            // carte n'est pas offerte du tout (`RiftboundPlayableCards`). Arriver ici avec une
            // liste vide veut dire que l'offre et l'exécution ont cessé d'être d'accord.
            throw new \LogicException('Rule 355.8: a target decision was raised with no legal choice.');
        }
    }

    /**
     * L'identifiant de la **première** cible offerte.
     *
     * « Première » veut dire première dans l'ordre où le moteur a énuméré, et c'est tout ce que ça
     * veut dire — voir {@see FirstLegalTargetPolicy} `#aveu`.
     */
    public function first(): string
    {
        return $this->targets[0]->id;
    }

    /** Combien de cibles étaient ouvertes — ce qui distingue un choix d'une réponse unique. */
    public function count(): int
    {
        return count($this->targets);
    }
}

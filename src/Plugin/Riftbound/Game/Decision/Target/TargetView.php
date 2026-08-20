<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Target;

/**
 * Ce qu'un siège peut consulter pour choisir une cible (355.8) — **et rien d'autre**.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, comme pour `MainPhaseView`
 *
 * Elle porte exactement l'offre du moteur : la liste des cibles qu'il a déclarées légales, sous
 * leur identifiant d'action — celle-là même contre laquelle `POST /action` vérifie l'identifiant
 * d'un joueur. Une machine et un joueur décident donc **de la même liste**, ce qui est la forme la
 * plus forte de RFT-GAME-023 — la question « l'IA en voit-elle plus ? » n'a pas de lieu où se poser.
 *
 * <a id="plus-servie"></a>
 * **Le chemin HUMAIN de la 355.8 n'a plus de porte, et c'est nommé** (⚖️ Raulnet, sous-tranche 5.5
 * de la task-19, 2026-08-20). La phrase disait « ce que `projection.legalActions` sert au
 * navigateur » ; ce champ n'est plus servi, et les `target:{rang}:{instance}` n'existaient QUE là —
 * le rang n'est pas composable sans connaître l'instruction pendante. Le retrait a donc été fait
 * **total**, cet écart compris : entre 5.5 et la tranche 7, un humain qui joue un sort à cible
 * tombe dans une attente à laquelle rien ne sait plus répondre (le rollback la défait). La tranche 7
 * servira les candidates par `awaiting.detail`, la forme que le `{energy, power}` de 5.1.3 a
 * installée — jamais un retour de la liste globale.
 *
 * **Le chemin CPU est indemne** : `FirstLegalTargetPolicy` lit cette vue, que le moteur lui tend
 * directement.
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

<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OrderTriggers;

/**
 * Ce qu'un siège peut consulter pour **ordonner** ses déclenchements (383.3.d) — et rien d'autre.
 *
 * <a id="masquage"></a>
 * ## Le masquage est structurel, comme partout dans ce dossier — et il est ici presque vide
 *
 * Elle porte exactement l'offre du moteur : les ordres possibles, sous leur identifiant d'action,
 * celui-là même contre lequel `POST /action` vérifie. Une machine et un joueur décident donc **de
 * la même liste** (RFT-GAME-023), et c'est la quatrième fois que ce dossier le tient.
 *
 * **Ce qu'elle omet est plus intéressant que ce qu'elle porte** : ni le nom des capacités, ni ce
 * qu'elles font, ni la carte qui les porte. Une politique ne peut donc pas décider « piocher avant
 * de brûler » — ce qui est précisément le jugement que la 383.3.d confie au joueur et qu'aucune
 * mesure de ce dépôt n'a produit. Le jour où `CardScorer` existera, ce sont ces champs-là qu'il
 * faudra ajouter, et les ajouter sera un geste visible.
 *
 * <a id="une-vue-par-lot"></a>
 * **Une vue par LOT et non par capacité**, à l'inverse de `ChoiceView` `#une-a-la-fois` : la
 * 383.3.d demande un ordre, c'est-à-dire une réponse unique sur l'ensemble. Poser N questions
 * successives (« laquelle en premier ? ») serait une autre forme d'offre — celle que
 * `RiftboundOrderTriggersActions` `#une-seule-action` nomme comme la suite le jour où un lot
 * dépasserait ce qu'une énumération peut porter.
 */
final readonly class OrderTriggersView
{
    /**
     * @param list<OfferedOrder> $orders dans l'ordre de l'offre, dont le premier est l'IDENTITÉ —
     *                                   celui que le moteur prenait seul avant la task-40
     *                                   ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundOrderTriggersActions}
     *                                   `#l-ordre-de-l-offre-est-l-aveu`)
     */
    public function __construct(
        public int $seatIndex,
        public array $orders,
    ) {
        if ($orders === []) {
            // 383.3.d ne pose la question qu'à partir de deux capacités, et l'offre le sait
            // (`RiftboundOrderTriggersActions::forBatch()`). Arriver ici avec une liste vide veut
            // dire que l'offre et l'attente ont cessé d'être d'accord.
            throw new \LogicException('Rule 383.3.d: a trigger-order decision was raised with no order to pick.');
        }
    }

    /** Le premier ordre offert — l'identité, donc « ne rien changer ». */
    public function first(): string
    {
        return $this->orders[0]->id;
    }
}

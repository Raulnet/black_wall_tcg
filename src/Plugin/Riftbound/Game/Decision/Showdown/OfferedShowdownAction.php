<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * Un geste que la fenêtre d'un Showdown offre à ce siège, tel qu'une politique le voit.
 *
 * Trois champs, ceux de {@see \App\Plugin\Riftbound\Game\Decision\Reaction\OfferedReaction} moins
 * un : ce qu'on rejoue (`id`), de quel genre il s'agit ({@see ShowdownActionKind}), et la règle qui
 * l'ouvre.
 *
 * <a id="pas-de-features"></a>
 * **`features` est ABSENTE, et c'est le périmètre de la task-115 lu à la lettre.** Les lectures
 * d'`ActionFeature` n'ont qu'un lecteur — une politique qui **note** —, et il n'en existe aucune
 * pour cette fenêtre : la DÉCISION d'un siège dans un Showdown est un produit du plan de jeu et des
 * simulations, pas une politique écrite à la main
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md),
 * recadrage Raulnet du 2026-09-14). Poser le champ dès maintenant serait écrire la plomberie d'une
 * tranche que la task n'a pas, et payer à chaque fenêtre une requête de corpus que personne ne lit
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\ReactionViewFactory} `#scored-on` chiffre ce que
 * cette lecture coûte). Le jour où une politique notera, le champ arrivera avec elle.
 *
 * **`id` est opaque pour la politique** : elle le rend tel quel à l'appelant, qui seul sait
 * l'exécuter. Une politique qui le fabriquerait ou le découperait serait une seconde définition du
 * format d'action — la faute que `RiftboundTurnActions` `#decoupe` documente pour le navigateur.
 *
 * **Ni `instanceId` ni `cardId` n'y sont**, alors que l'offre les porte : c'est la frontière que
 * `OfferedAction` `#le-geste-visible` a tracée une fois pour toutes — la politique note ce qu'on lui
 * a **lu**, elle ne lit rien elle-même.
 */
final readonly class OfferedShowdownAction
{
    public function __construct(
        public string $id,
        public ShowdownActionKind $kind,
        public string $rule,
    ) {
    }
}

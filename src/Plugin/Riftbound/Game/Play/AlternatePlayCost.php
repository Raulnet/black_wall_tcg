<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **829.1.c.1 — le coût ALTERNATIF pour lequel une carte a été jouée**, quand ce n'est pas le sien.
 *
 * ```
 * 829.1.c.1. This is an alternative cost, replacing the base cost of the card, paid during
 *            finalization of playing the card.
 * 829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
 * ```
 *
 * <a id="pourquoi-un-champ"></a>
 * ## Pourquoi ce n'est PAS redérivable de `origin: trash`
 *
 * Trois familles jouent depuis le Trash et **une seule bannit** : les sorts à `[Flow]` (829.1.b),
 * les cartes qu'un effet rejoue (« *play me from your trash* », 16 nœuds du corpus) et une
 * permission globale (`Endless Riches`). Lire `origin === Trash` pour décider du bannissement
 * enverrait les deux dernières au Bannissement, ce que rien dans leur texte ne dit.
 *
 * **C'est un FAIT et pas un choix**, la stance de `ChainItem::$origin` `#origin` : personne ne
 * décide de jouer « pour son Flow » à côté de décider de le jouer depuis le Trash — l'offre ne
 * porte le geste QUE sous cette forme (829.1.b, « *for its flow cost* »), donc le constater à la
 * pose est exact. Le jour où une carte porterait DEUX Flow (829.1.c.3, aucun occupant mesuré), le
 * rang choisi s'ajouterait dans `choices` à côté, sans que cet enum bouge.
 *
 * **Un enum et pas un booléen** : la 356.1 (« *for [Cost]* ») et la 356.5 (« *ignoring any and all
 * costs* ») sont deux autres coûts alternatifs sans producteur, et un `playedForItsFlow: true` les
 * aurait obligées à un second champ disant la même chose sous un autre nom.
 */
enum AlternatePlayCost: string
{
    /** 829 — le mot-clef `[Flow]`, 15 sorts du corpus, tous à `thenBanish: true`. */
    case Flow = 'flow';

    /**
     * <a id="legion"></a>
     * **366.1 / 812.1.c — « *[Legion][>] You may play me from your trash for [3][C]* »**
     * (`Undying Legion`, task-179, schéma 1.76) : un coût qui remplace l'imprimé, ouvert depuis le
     * Trash tant que la Legion Ability est Active. Il ne bannit RIEN — la 829.1.b.1 est le texte du
     * seul `[Flow]` —, donc {@see \App\Plugin\Riftbound\Game\Action\LeaveChain} ne le lit pas.
     */
    case Legion = 'legion';

    /**
     * <a id="le-trash-ouvert"></a>
     * **419.1.a / 366.1 — « *You may play cards from your trash* »** (`Endless Riches`, task-202, schéma 1.89) :
     * la carte est jouée depuis le Trash pour son coût IMPRIMÉ, sous la permission d'un objet du Board que son
     * contrôleur contrôle. Ce n'est pas un coût qui remplace l'imprimé — c'est l'imprimé —, mais c'est la même
     * question que ce champ existe pour répondre : POUR QUOI la carte a été offerte depuis le Trash. Elle ne
     * bannit RIEN par elle-même ({@see \App\Plugin\Riftbound\Game\Action\LeaveChain} ne lit que `Flow`) ; la
     * sortie vers le Trash est celle de tout sort, et un Replacement du Trash la lit au point de passage
     * (`ZoneTransfer` `#vers-le-trash`).
     */
    case TrashPermission = 'trash_permission';

    /**
     * <a id="ouvert-par-le-tour"></a>
     * **356.1.a / 366.2.a — « *If you've spent [4] or more to play a spell this turn, you may play me for [Mind]* »**
     * (`Jhin, Meticulous Killer`, task-206, schéma 1.92) : un coût qui REMPLACE l'imprimé, ouvert depuis la MAIN
     * (et la Champion Zone) par un fait du registre du tour. La carte ne quitte aucune zone inhabituelle et ne
     * bannit rien ; c'est une SECONDE forme de la même instance, que la provenance `turn` distingue
     * ({@see FormProvenance}).
     */
    case OpenedThisTurn = 'opened_this_turn';

    /**
     * 419.1.a — ce coût alternatif fait-il jouer la carte depuis le TRASH ? Vrai des trois coûts du Trash
     * (829.1.b, 812.1.c, 419.1.a), faux du coût que le tour ouvre en main (`#ouvert-par-le-tour`).
     */
    public function playsFromTheTrash(): bool
    {
        return $this !== self::OpenedThisTurn;
    }
}

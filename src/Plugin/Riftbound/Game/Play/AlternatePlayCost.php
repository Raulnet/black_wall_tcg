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
}

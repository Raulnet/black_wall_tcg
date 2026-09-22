/*
 * `F9` RANGE CE QUI RECOUVRE LE PLATEAU — les deux mains et le bandeau du tour (2026-08-25,
 * demande de Raulnet).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci est le second module de ce dossier dont ce soit vrai au sens le plus
 * strict — comme `chrome-toggle.js`, il bascule **une classe**, ne lit aucun état de partie,
 * n'envoie rien, et ne sait même pas qu'il y a une partie. Ce qu'il déplace est une préférence
 * d'affichage, pas un fait du jeu.
 *
 * <a id="un-seul-geste"></a>
 * ## Un seul geste, et pas un par overlay
 *
 * La question que le joueur se pose est « montre-moi le plateau », jamais « montre-moi le plateau
 * sauf ce coin ». Les trois overlays partent donc ensemble : les deux mains, qui recouvrent les
 * bords du cadre comme dans tout jeu de cartes numérique, et le bandeau du tour, qui est posé en
 * `position: fixed` par-dessus le coin bas droit (`rb-bd-turn.css`). Deux touches à retenir pour un
 * même besoin, c'est déjà une de trop.
 *
 * Un appui range, un autre rend — **pas de maintien** : on veut regarder le plateau le temps qu'on
 * veut, pas le temps d'un doigt.
 *
 * <a id="espace-devient-f9"></a>
 * ## `Espace` est devenue `F9`, et c'est mieux
 *
 * Ce geste a existé : il vivait dans `session-play.js` sur la **barre d'espace**, et il est parti
 * avec tout le JS du plateau le 2026-08-16 (commit `c0a05e5`). Le CSS, lui, a survécu —
 * `.rb-bd-hand.is-hidden` et `.rb-bd-turn.is-hidden` sont dans le dépôt depuis, sans producteur, et
 * ce module est ce qui leur en redonne un. Rien n'a été redessiné pour lui.
 *
 * La touche change, et le motif n'est pas le goût : `Espace` est une touche d'**activation**
 * (`ACTIVATION_KEYS` dans `keys.js`), employée pour taper une rune, confirmer un armement de Move,
 * désigner une cible. Lui donner en plus un rôle global la ferait faire deux choses selon ce qui a
 * le focus — exactement le genre de raccourci dont on n'ose plus se servir.
 *
 * <a id="f9-f10-f11"></a>
 * **`F9` et pas une lettre, parce que la rangée entière raconte la même chose** (précision de
 * Raulnet le jour même) : `F9` range les overlays **posés sur** le cadre, `F10` replie le chrome
 * **autour** de lui, `F11` passe le navigateur en plein écran. Trois crans contigus du plus petit
 * au plus grand, pour un seul besoin — voir le plateau. Le troisième n'est lié **nulle part** :
 * c'est le navigateur, et c'est justement ce qui rend l'ordre lisible plutôt qu'inventé. Une lettre
 * au milieu du clavier, il aurait fallu la retenir seule.
 *
 * `guardTyping: false` suit du même fait, comme pour F10 : une touche de fonction n'est pas
 * imprimable et ne veut jamais dire autre chose dans un champ de saisie. Le `preventDefault` de
 * `bindKey`, lui, reste utile — un navigateur peut lier F9.
 *
 * **Cette rangée est devenue une GUIDELINE le jour même** (demande de Raulnet) : les touches de
 * fonction sont réservées aux bascules d'affichage, les lettres à un geste sur la carte désignée,
 * et toute touche neuve entre dans `#help-modal` dans le même commit. Elle est écrite une fois, en
 * `src/Plugin/Riftbound/.agent/plateau.md#touches`, et pas ici — un module ne pose pas la règle de tout un écran.
 *
 * <a id="aucun-etat"></a>
 * ## Aucun état gardé — mais UNE autorité
 *
 * `keys.js` appelle, ce module bascule les classes, et le DOM est la seule source de vérité : un
 * module qui mémoriserait « rangé / montré » en serait une seconde.
 *
 * L'état visé est néanmoins lu **une fois**, sur le premier overlay trouvé, puis appliqué aux trois
 * — au lieu de trois `toggle()` indépendants comme le faisait la version d'avant. Trois bascules
 * peuvent diverger (un overlay absent du gabarit, un nœud qui arrive plus tard), et il faudrait
 * alors deux appuis pour les recoller ; une seule lecture ne le peut pas.
 *
 * <a id="la-classe-survit"></a>
 * ## La classe survit aux rendus d'état, et c'est structurel
 *
 * Un bandeau rangé ne doit pas revenir tout seul au pas suivant, et rien n'a eu à être écrit pour
 * ça — les trois hôtes sont les **mêmes nœuds** pendant toute la vie de la page :
 *
 *  - `Chrome.awaiting()` et `TurnControl.render()` remplacent les **enfants** de
 *    `[data-turn-actions]` et posent `hidden = false` dessus, jamais le nœud lui-même. `hidden`
 *    et `is-hidden` répondent d'ailleurs à deux questions différentes — « rien à afficher » et
 *    « le joueur regarde le plateau » — donc elles ne se battent pas : ranger un bandeau qui n'a
 *    rien à dire ne change rien, et le déranger ne le fait pas apparaître sans contenu ;
 *  - `PlayerHand` reçoit son hôte **une fois** à la construction (`board.js`) et n'y touche ensuite
 *    qu'en `classList.add()` / `toggle()` sur ses propres classes — il réconcilie les cartes, il ne
 *    remplace pas l'éventail (`hand.js` `#rendu-stable`).
 *
 * Les nœuds sont donc cherchés **à l'appui** plutôt que gardés : c'est la même chose, en plus court,
 * et ça reste vrai si un hôte arrive après le premier rendu.
 */

import { bindKey } from '../keys.js';

/** Les trois overlays qui recouvrent le cadre 16/9, et rien d'autre. */
const OVERLAYS = '[data-hand="p1"], [data-hand="p2"], [data-turn-actions]';

/** La classe que `rb-bd-hand.css` et `rb-bd-turn.css` dessinent déjà. */
const HIDDEN = 'is-hidden';

/**
 * Attache `F9` au rangement des overlays du plateau.
 *
 * @returns {() => void} le détachement, rendu par `bindKey` — comme pour F10, personne ne s'en sert
 *                       aujourd'hui, et le rendre coûte moins que de le retrouver plus tard
 */
export function bindHandsToggle() {
    return bindKey('F9', () => {
        const overlays = [...document.querySelectorAll(OVERLAYS)];
        if (overlays.length === 0) {
            return;
        }

        // Une seule lecture pour les trois — voir « [aucun état gardé](#aucun-etat) ».
        const hide = !overlays[0].classList.contains(HIDDEN);
        for (const overlay of overlays) {
            overlay.classList.toggle(HIDDEN, hide);
        }
    }, { guardTyping: false });
}

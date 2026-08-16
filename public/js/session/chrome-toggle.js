/*
 * F10 RANGE LE BANDEAU — le seul raccourci de cet écran, et du rendu pur.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci est le cas le plus net du dossier : il bascule **une classe**, ne lit
 * aucun état de partie, n'envoie rien, et ne sait même pas qu'il y a une partie. Ce qu'il déplace
 * est une préférence d'affichage, pas un fait du jeu.
 *
 * ## Une classe, et tout le reste suit
 *
 * `body.is-chrome-hidden` remet `--app-chrome` à zéro (`app.css`), et **trois** choses en dépendent
 * sans qu'aucune n'ait à être avertie : le bandeau se referme, le cadre récupère la hauteur (son
 * budget est `calc(2 * var(--app-chrome))` depuis l'équilibre haut/bas du 2026-08-16, donc les deux
 * épaisseurs se replient d'un seul geste), et la main d'en face remonte. C'est tout l'intérêt de
 * n'avoir écrit la variable qu'une fois — un `display: none` sur l'en-tête n'aurait rien donné aux
 * deux autres, et n'aurait rien laissé à animer.
 *
 * ## Pourquoi il a fallu le remettre
 *
 * La bascule vivait dans `session-play.js`, supprimé en entier le 2026-08-16 : F10 ne faisait plus
 * rien, constaté par Raulnet. `keys.js` avait survécu à la suppression et était resté **orphelin** ;
 * il cesse de l'être ici, et il est réemployé plutôt que réécrit — c'est lui qui porte la garde de
 * saisie et le `preventDefault`, et un second écouteur écrit à la main aurait divergé du premier
 * sur exactement ce point.
 *
 * `guardTyping: false`, comme avant : F10 n'est pas une touche imprimable, elle ne veut jamais dire
 * autre chose dans un champ. Le `preventDefault` de `bindKey`, lui, reste indispensable — c'est la
 * touche du menu du navigateur.
 *
 * **Aucun état gardé ici non plus.** `keys.js` appelle, ce module bascule la classe, et le DOM est
 * la seule source de vérité. Un module qui mémoriserait « ouvert / fermé » en serait une seconde.
 */

import { bindKey } from '../keys.js';

/**
 * Attache F10 au repli du bandeau.
 *
 * @returns {() => void} le détachement, rendu par `bindKey` — personne ne s'en sert aujourd'hui, et
 *                       le rendre coûte moins que de le retrouver le jour où un écran se démonte
 */
export function bindChromeToggle() {
    return bindKey('F10', () => {
        document.body.classList.toggle('is-chrome-hidden');
    }, { guardTyping: false });
}

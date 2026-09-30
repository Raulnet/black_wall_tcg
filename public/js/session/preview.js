/*
 * CONSULTER UNE CARTE — la touche `I`, sur la carte que le pointeur ou le focus désigne.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci n'envoie même rien : consulter une carte n'est pas une Command (UX §14),
 * aucune règle n'est consultée, aucun état de partie n'est lu. Il ne fait que désigner une carte et
 * demander à la modale partagée de l'ouvrir.
 *
 * <a id="pourquoi-pas-le-clic"></a>
 * ## Pourquoi ce n'est plus le clic (correctif Raulnet, 2026-08-16)
 *
 * Ça l'était : `cards.js` posait `data-card-preview` sur chaque face, et `card-modal.js` — partagé
 * avec le catalogue et les fiches de deck — délègue depuis `document` sur cet attribut. Le jour où
 * le plateau a gagné son premier geste (taper une rune, tranche 4), **un clic gauche faisait deux
 * choses** : il jouait la 164.2 et il ouvrait une modale par-dessus le plateau. Raulnet l'a constaté
 * en jouant, et le parcours e2e des runes l'a reproduit tout seul — il n'arrivait plus à cliquer la
 * seconde fois, la modale interceptant le pointeur.
 *
 * **Sur le plateau, un clic est un geste de JEU.** C'est vrai des runes aujourd'hui, de la main
 * demain (tranche 5), et le rester est ce qui garde le geste lisible. La consultation change donc
 * de porte : **le pointeur désigne, le clavier confirme**. Ouvrir au simple survol serait un piège
 * sur un écran où l'on déplace la souris pour jouer.
 *
 * `Échap` referme — c'est Bootstrap, et il n'y a rien à écrire pour ça. `I` aussi, et l'ordre des
 * deux questions dans `toggle()` n'est pas indifférent : voir son commentaire.
 *
 * <a id="la-route"></a>
 * ## La route vient du gabarit, l'identifiant du snapshot
 *
 * `[data-preview-url]` est écrite par `path()` côté serveur, avec `__ORIGIN__` là où l'identifiant
 * de corpus ira (`.agent/routing.md` — une route ne se concatène jamais côté navigateur). C'est le
 * seul endroit de ce dossier où un `data-*` porte un **gabarit** plutôt qu'une adresse : la fiche
 * d'aperçu est clefée sur l'identifiant de corpus, qui n'est connu qu'au survol.
 *
 * L'alternative — garder `/cards/origin/{id}/preview` écrit en JavaScript, ce que faisait l'écran
 * précédent — est ce qu'on vient de retirer : c'était une route Symfony recopiée dans le navigateur,
 * que rien ne mettrait à jour le jour où elle bouge.
 */

import { bindKey } from '../keys.js';
import { causeLines } from './reading.js';

/** Ce que `path()` laisse dans l'URL à la place de l'identifiant — voir « [la route](#la-route) ». */
export const ORIGIN_PLACEHOLDER = '__ORIGIN__';

/**
 * L'adresse de l'aperçu d'une carte, depuis le gabarit d'URL du plateau.
 *
 * `encodeURIComponent` alors que la route n'accepte que `[A-Za-z0-9_.-]+` : le corpus n'a jamais
 * produit autre chose, et c'est précisément pourquoi l'échappement ne coûte rien — il ne change
 * aucun identifiant existant, et il empêche qu'un identifiant exotique compose un chemin.
 *
 * Un gabarit sans marque **lève**, comme un geste de rune inconnu : ce ne peut être qu'un défaut de
 * l'attribut servi, et fabriquer une URL qui ignorerait la carte demandée produirait un aperçu qui
 * montre toujours la même — ce que personne ne relierait à sa cause.
 *
 * @param   {string} template la valeur de `[data-preview-url]`
 * @param   {string} cardId   l'identifiant de CORPUS, le seul que le snapshot nomme
 * @returns {string}
 */
export function previewUrl(template, cardId) {
    if (typeof template !== 'string' || !template.includes(ORIGIN_PLACEHOLDER)) {
        throw new TypeError(`[data-preview-url] ne porte pas « ${ORIGIN_PLACEHOLDER} » : ${String(template)}.`);
    }

    return template.replace(ORIGIN_PLACEHOLDER, encodeURIComponent(cardId));
}

/**
 * La carte qu'un nœud désigne, ou `null`.
 *
 * `data-card-id` est posé par `cards.js` sur la face **et** sur son illustration, parce que le
 * pointeur atteint l'une et le Tab l'autre. Une carte face cachée n'en porte aucun — c'est la règle
 * (108.7, 128) et non une limite du code : la main d'en face n'est donc pas consultable, sans
 * qu'une seule ligne d'ici ne parle de l'adversaire.
 *
 * @param   {?EventTarget} node
 * @returns {?string}
 */
export function cardIdUnder(node) {
    return node?.closest?.('[data-card-id]')?.dataset.cardId ?? null;
}

/**
 * <a id="louverture-doit-finir"></a>
 * L'aperçu n'est plus en FONDU sur cet écran, et c'est une mesure et non un goût.
 *
 * Bootstrap attend la fin de la transition d'ouverture avant d'activer sa garde de focus et de se
 * déclarer ouvert (`_isTransitioning`). Mesuré sur cette page : cet instant **n'arrive jamais** —
 * `shown.bs.modal` ne se déclenche pas, `_isTransitioning` reste vrai plusieurs secondes après que
 * la modale est à l'écran, et un `transitionend` posé à la main la débloque instantanément. Les
 * deux conséquences sont exactement celles qui comptent ici : le focus reste sur la carte du
 * plateau, donc `Échap` ne trouve personne à qui parler ; et `hide()` sort tout de suite, donc rien
 * ne referme.
 *
 * `fade` retiré, `_isAnimated()` répond non et Bootstrap n'attend plus rien. Le fondu reste
 * **partout ailleurs** — c'est la modale partagée, et ce module n'est chargé que par la vue de
 * partie —, et `card-modal.js` n'est pas touché.
 *
 * **À remonter**, parce que c'est plus large que cette tranche : la même modale s'ouvre au clic sur
 * les écrans de deck et de carte, où elle est probablement dans le même état ; personne ne s'en est
 * aperçu parce qu'on l'y ferme au bouton de titre, qui ne passe pas par `hide()` de la même façon.
 * La cause exacte du blocage n'est pas établie et ce n'est pas le travail de cette tranche.
 */
const NO_FADE = 'fade';

export class CardPreview {
    /**
     * @param {HTMLElement} board `#board`, qui porte `[data-preview-url]`
     */
    constructor(board) {
        this.template = board.dataset.previewUrl ?? null;
        /* La carte désignée — par le pointeur ou par le focus. Un seul champ pour les deux, parce
           que c'est une seule question : « de quelle carte parle-t-on ? ». */
        this.cardId = null;
        /* Le NŒUD désigné, pour ce que l'objet porte en plus de sa carte (task-177). */
        this.node = null;
    }

    /**
     * Les trois écoutes, **déléguées depuis `document`**.
     *
     * Depuis `document` et non depuis `#board`, contrairement aux gestes de rune, et pour une
     * raison de mise en page : les deux mains sont des overlays `position: fixed` **hors** du cadre
     * 16/9 (`rb-bd-hand.css`), et la modale du Mulligan aussi. Une délégation depuis le plateau
     * laisserait donc muettes exactement les cartes qu'on regarde le plus.
     *
     * Ce module ne s'attache qu'à cet écran, puisqu'il n'est chargé que par lui — c'est la même
     * portée qu'`card-modal.js`, qui délègue de la même façon depuis les autres.
     */
    bind() {
        // Voir « [l'ouverture doit finir](#louverture-doit-finir) » : sans ça, la modale s'ouvre et
        // ne se referme plus.
        document.getElementById('card-preview-modal')?.classList.remove(NO_FADE);

        document.addEventListener('pointerover', (event) => {
            this.cardId = cardIdUnder(event.target) ?? this.cardId;
            this.node = event.target?.closest?.('[data-card-id]') ?? this.node;
        });

        document.addEventListener('pointerout', (event) => {
            // On n'oublie que si le pointeur quitte réellement la carte : passer de la face à son
            // illustration produit un `pointerout` sur la face, et effacer là ferait clignoter la
            // désignation au milieu d'une carte.
            const left = event.target?.closest?.('[data-card-id]') ?? null;
            if (left !== null && !left.contains(event.relatedTarget)) {
                this.cardId = null;
                this.node = null;
            }
        });

        // Le Tab désigne comme le pointeur : une rune atteinte au clavier (tranche 4) doit pouvoir
        // se consulter sans souris, sinon l'accessibilité s'arrêterait au geste de jeu.
        document.addEventListener('focusin', (event) => {
            const focused = cardIdUnder(event.target);
            if (focused !== null) {
                this.cardId = focused;
                this.node = event.target?.closest?.('[data-card-id]') ?? null;
            }
        });

        bindKey('KeyI', () => this.toggle());
    }

    /** Ouvrir sur la carte désignée, ou refermer. */
    toggle() {
        const preview = globalThis.rbCardPreview;
        if (!preview) {
            return;
        }

        /* `I` referme ce que `I` a ouvert, et ce test passe AVANT celui de la carte désignée, pas
           après : la modale ouverte couvre le plateau, donc le pointeur n'est plus sur aucune carte
           et `cardId` est nul. Dans l'autre ordre, la touche n'aurait plus jamais rien fermé. */
        if (preview.isOpen()) {
            preview.close();

            return;
        }

        if (this.cardId === null || this.template === null) {
            // Aucune carte désignée : on ne fait rien. Ouvrir « la dernière vue » serait montrer une
            // carte que personne ne regarde.
            return;
        }

        // Ni nom ni lien : le snapshot ne porte que l'identifiant de corpus. Le fragment les apporte,
        // et `card-modal.js` corrige son titre et son pied à l'arrivée — c'est déjà écrit là-bas, et
        // une seconde ouverture aurait divergé sur le jeton de requête ou sur le repli en cas
        // d'échec.
        preview.open({ url: previewUrl(this.template, this.cardId), extra: causesBlock(this.node) });
    }
}

/**
 * <a id="les-causes-au-panneau"></a>
 * ⚖️ n°1 (task-177) — les causes de la Might d'une UNITÉ du plateau, sous sa fiche de corpus. La
 * liste est SERVIE (`units[].mightCauses`, posée par `reading.js applyUnit()`) ; une carte qui n'est
 * pas une unité du Board n'en porte pas, et la fiche reste seule.
 *
 * @param {?HTMLElement} node
 * @returns {?HTMLElement}
 */
function causesBlock(node) {
    const face = node?.closest?.('[data-might-causes]') ?? null;
    if (face === null) {
        return null;
    }

    let causes;
    try {
        causes = JSON.parse(face.dataset.mightCauses ?? '[]');
    } catch {
        return null;
    }
    if (!Array.isArray(causes) || causes.length === 0) {
        return null;
    }

    const block = document.createElement('dl');
    block.className = 'rb-bd-causes mt-3 mb-0';
    block.dataset.mightCausesPanel = '';
    const title = document.createElement('dt');
    title.className = 'rb-label';
    title.textContent = `Might ${face.dataset.might ?? ''} — ses causes`;
    block.append(title);
    for (const line of causeLines(causes)) {
        const row = document.createElement('dd');
        row.className = 'mb-0 font-monospace';
        row.textContent = line;
        block.append(row);
    }

    return block;
}

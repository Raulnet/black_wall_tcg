/*
 * CE QUE LE PAS A MONTRÉ — 424.1 / 427 / 108.6.c, task-177 (⚖️ n°11, schéma 1.71, ADR 0104).
 *
 * ```
 * 424.1.a.3. … if there is no duration specified and the state was caused by a Reveal action as
 *            instructed by a spell or ability, it lasts until the resolution of that spell or
 *            ability finishes.
 * ```
 *
 * Une révélation et un aller-retour par le Bannissement passent ENTRE deux snapshots : l'état d'après
 * ne les garde pas. Le pas qui les a produits les NOTE (`Boardgame` `#ce-que-le-pas-a-montre`) et la
 * projection les sert en `shown` — ce module les rend, il ne les déduit jamais de deux états
 * comparés (§12.12 : déclenché par le pas, jamais par une déduction du front).
 *
 * <a id="jusquau-prochain-geste"></a>
 * ## Jusqu'au prochain geste, jamais un fondu à durée fixe
 *
 * La surimpression reste tant que le spectateur n'a rien fait : un fondu minuté ferait manquer
 * l'information à qui regardait ailleurs. Elle se ferme au bouton, au prochain `pointerdown` sur le
 * plateau, ou au rendu d'un état qui n'a rien montré. Un même rang n'est montré qu'une fois : un
 * état relu (le sondage) ne la rouvre pas après qu'on l'a fermée.
 *
 * <a id="pas-une-decision"></a>
 * **Ce n'est pas une décision** : rien de ceci n'entre dans `session_decisions`, et la doctrine « une
 * décision n'est pas un événement » (`.agent/database.md`) n'a pas bougé.
 */

import { face } from './cards.js';
import { part, shownTitle } from './reading.js';
import { sideOf } from './translate.js';

export class ShownOverlay {
    /**
     * @param {HTMLElement}  board `#board`
     * @param {?HTMLElement} host  `[data-shown]`
     */
    constructor(board, host) {
        this.board = board;
        this.host = host ?? null;
        this.seen = null;
    }

    bind() {
        this.board.addEventListener('pointerdown', (event) => {
            if (!this.host?.contains(event.target)) {
                this.close();
            }
        });
    }

    /** @param {?{sequence?: number, projection?: {shown?: Array<object>, seats?: Array<object>}}} data */
    render(data) {
        if (this.host === null) {
            return;
        }

        const shown = data?.projection?.shown ?? [];
        const sequence = data?.sequence ?? null;
        if (shown.length === 0) {
            this.close();

            return;
        }
        if (sequence !== null && sequence === this.seen) {
            return;
        }

        this.seen = sequence;
        const seats = data?.projection?.seats ?? [];
        this.host.replaceChildren(...shown.map((entry) => block(entry, seats)), foot(() => this.close()));
        this.host.hidden = false;
    }

    close() {
        if (this.host !== null) {
            this.host.hidden = true;
            this.host.replaceChildren();
        }
    }
}

function block(entry, seats) {
    const node = document.createElement('section');
    node.dataset.shownKind = entry.kind;
    node.dataset.shownSide = sideOf(entry.seat);

    const who = seats.find((seat) => seat.index === entry.seat)?.name ?? `Siège ${entry.seat}`;
    const head = document.createElement('div');
    head.className = 'rb-shown__head';
    const rule = part('rb-ruleref', entry.rule);
    head.append(part('', shownTitle(entry, who)), rule);

    const cards = document.createElement('div');
    cards.className = 'rb-shown__cards';
    cards.append(...(entry.cards ?? []).map((card) => face(card)));

    node.append(head, cards);

    return node;
}

function foot(close) {
    const node = document.createElement('div');
    node.className = 'rb-shown__foot d-flex justify-content-between align-items-center';
    node.append('reste jusqu’à votre prochain geste');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline-secondary btn-sm';
    button.dataset.shownClose = '';
    button.textContent = 'Fermer';
    button.addEventListener('click', close);
    node.append(button);

    return node;
}

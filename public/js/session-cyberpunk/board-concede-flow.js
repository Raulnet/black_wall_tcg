/*
 * LA CONCESSION À L'ÉCRAN — cyberpunk E9/5.16. Le bouton « Abandonner » de la colonne d'outils, sa fenêtre de
 * confirmation et l'envoi ; le contenu est celui de `board-concede.js`, la fenêtre s'ouvre et se ferme par
 * `board-gesture.js` (la seule porte de `CpAnim`).
 *
 * Utilisable à tout moment (ADR 0425), même pendant le tour adverse ou une demande posée à l'autre siège :
 *
 *   - le clic sur le bouton ouvre la fenêtre et RETIENT le lecteur de pas (`reader.hold()`) : le pas en cours se finit
 *     (le clic l'a déjà fait filer à sa fin, §7 bis), le suivant n'est pas demandé tant que la fenêtre est ouverte ;
 *   - « Annuler », Échap ou un clic sur le voile la referment sans rien envoyer, rendent le focus au bouton et
 *     relâchent le lecteur, qui reprend où il était ;
 *   - « Abandonner » ferme la fenêtre, ARRÊTE le lecteur (`release(true)`), attend que la page soit au repos (un envoi
 *     de réponse en vol, un pas en vol, finis), puis envoie `POST /concede`. Acceptée, la page relit `/state` et peint
 *     ce qui est servi — l'écran de fin de la 5.14, sa cause et sa règle — sans que le lecteur redemande rien (la
 *     partie est finie). Refusée, le refus de la 5.13 (la ligne, la bulle sur le bouton qui secoue), puis la relecture
 *     de `/state`, où le lecteur reprend. Sans réponse, la panne de la 5.20 : la ligne, le bouton rallumé, et
 *     « Reprendre » quand le lecteur avait encore des pas à demander ; un moteur qui ne sert pas (E12/5.1), la même ligne
 *     avec son message et « Reprendre ».
 */

import { closeModal, openModal } from './board-gesture.js';
import { concedeDialogHtml, sendConcession, trapTarget } from './board-concede.js';
import { mayAdvance } from './board-advance.js';
import { sayEngine, sayUnreached } from './board-unreached.js';

const NAME = 'concede';

/** Attend que la page soit au repos : plus d'envoi de réponse ni de lecture en cours. */
async function settle(busy) {
    while (busy()) {
        await new Promise((resolve) => { setTimeout(resolve, 40); });
    }
}

/**
 * Branche la concession sur le plateau.
 *
 * @param {HTMLElement} root `[data-cyberpunk-board]`
 * @param {{t: object, reader: object, model: function(): object|null, busy: function(): boolean,
 *     refused: function(object, Element): Promise<void>, refresh: function(): Promise<boolean>}} deps `busy()` dit
 *     qu'une réponse s'envoie ou qu'une lecture tourne ; `refused()` et `refresh()` sont ceux de la page
 * @returns {{click: function(Event): boolean, key: function(KeyboardEvent): boolean, busy: function(): boolean}}
 */
export function bindConcede(root, deps) {
    const box = root.querySelector(`.cp-modal[data-modal="${NAME}"]`);
    let sending = false;

    const tool = () => root.querySelector('[data-concede]');
    const open = () => root.dataset.modal === NAME;

    async function ask() {
        if (sending || root.dataset.modal || !box) {
            return;
        }
        deps.reader.hold();
        box.innerHTML = concedeDialogHtml(deps.t);
        await openModal(root, NAME);
        box.querySelector('[data-concede-cancel]')?.focus({ preventScroll: true });
    }

    async function shut() {
        await closeModal(root, NAME);
        box.innerHTML = '';
    }

    async function cancel() {
        await shut();
        deps.reader.release(false);
        tool()?.focus({ preventScroll: true });
    }

    async function confirm() {
        box.querySelectorAll('button').forEach((one) => { one.disabled = true; });
        sending = true;
        await shut();
        const source = tool();
        if (source) {
            source.disabled = true;
        }
        deps.reader.release(true);
        await settle(deps.busy);
        const line = root.querySelector('[data-refused]');
        if (line) {
            line.hidden = true;
            delete line.dataset.unreached;
        }
        const result = await sendConcession(root.dataset.concedeUrl);
        deps.reader.release(false);
        if (result.unreached || result.engine) {
            if (source?.isConnected) {
                source.disabled = false;
            }
            if (result.engine) {
                sayEngine(root, deps.t, result.message);
            } else {
                sayUnreached(root, deps.t, mayAdvance(deps.model()));
            }
        } else {
            if (!result.ok) {
                await deps.refused(result, source?.isConnected ? source : tool());
            }
            root.dataset.painted = 'false';
            await deps.refresh();
        }
        sending = false;
    }

    return {
        /** Un clic sur le plateau : rend `true` s'il concerne la concession (la page ne le lit pas plus loin). */
        click(event) {
            if (open()) {
                if (event.target.closest('[data-concede-confirm]')) {
                    confirm();
                } else if (event.target.closest('[data-concede-cancel]') || event.target === box) {
                    cancel();
                }

                return true;
            }
            const button = event.target.closest('[data-concede]');
            if (button && !button.disabled) {
                ask();

                return true;
            }

            return false;
        },

        /** Une touche, la fenêtre ouverte : Échap la referme, `Tab` reste dans la fenêtre. Rend `true` si lue. */
        key(event) {
            if (!open()) {
                return false;
            }
            if (event.key === 'Escape') {
                event.preventDefault();
                cancel();
            } else if (event.key === 'Tab') {
                event.preventDefault();
                const buttons = [...box.querySelectorAll('button:not([disabled])')];
                trapTarget(buttons, document.activeElement, event.shiftKey)?.focus({ preventScroll: true });
            }

            return true;
        },

        /** Une concession est-elle en cours d'envoi ? */
        busy() {
            return sending;
        },
    };
}

/*
 * LE PLATEAU ONE PIECE, en lecture seule — one-piece E6/4.2.
 *
 * Son seul geste réseau est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang
 * que l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js`, la dessine par
 * `board-view.js` et `board-mid.js`, et pose le balisage dans le gabarit. Il n'envoie AUCUNE action, ne rejoue aucune
 * animation : les pilotes d'Ink Panel (`OpAnim`, `OpDnD`, `OpLook`) sont chargés par la page et ne sont pas appelés.
 */

import { readBoard } from './board-read.js';
import { halfHtml, handHtml } from './board-view.js';
import { askHtml, inPlayHtml, midHtml, stateSentence } from './board-mid.js';

const root = document.querySelector('[data-op-board]');

if (root) {
    // Une image absente ou en erreur s'efface : la fiche de repli, posée dessous, reste (§8.5).
    root.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement && event.target.classList.contains('op-card__art')) {
            event.target.remove();
        }
    }, true);
    load(root);
}

async function load(root) {
    try {
        const url = new URL(root.dataset.stateUrl, window.location.origin);
        const sequence = new URLSearchParams(window.location.search).get('sequence');
        if (sequence !== null && /^\d+$/.test(sequence)) {
            url.searchParams.set('sequence', sequence);
        }
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();
        if (!response.ok || !body.success) {
            throw new Error(body?.error?.message ?? 'The server could not read this game.');
        }
        render(root, body.data);
    } catch (error) {
        const box = root.querySelector('[data-state-error]');
        box.textContent = error.message;
        box.hidden = false;
    }
}

function render(root, data) {
    const viewer = Number.parseInt(root.dataset.viewer ?? '', 10);
    const model = readBoard(data, Number.isInteger(viewer) ? viewer : null);
    const catalogue = JSON.parse(root.dataset.cards || '{}');
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);

    root.dataset.sequence = String(model.sequence ?? '');
    root.dataset.status = model.status ?? '';
    root.querySelector('[data-rank]').textContent = `#${model.sequence ?? '—'}`;
    fillHalf(root.querySelector('[data-half="top"]'), them, model, catalogue, false);
    fillHalf(root.querySelector('[data-half="bottom"]'), me, model, catalogue, true);
    root.querySelector('[data-mid]').innerHTML = midHtml(model, catalogue);
    fillHand(root, '[data-hand="top"]', them, catalogue, false);
    fillHand(root, '[data-hand="bottom"]', me, catalogue, true);
    root.querySelector('[data-in-play]').innerHTML = inPlayHtml(model, catalogue);
    root.querySelector('[data-ask]').innerHTML = askHtml(model);
    root.querySelector('[data-state-sentence]').textContent = stateSentence(model);
}

function fillHalf(node, seat, model, catalogue, mine) {
    if (!seat) {
        node.replaceChildren();
        return;
    }
    node.dataset.seat = String(seat.position);
    node.setAttribute('aria-label', mine ? 'You' : 'Opponent');
    node.classList.toggle('op-bp--active', seat.position === model.activeSeat);
    node.innerHTML = halfHtml(seat, catalogue, mine);
}

function fillHand(root, selector, seat, catalogue, mine) {
    const node = root.querySelector(selector);
    const hand = seat ? handHtml(seat, catalogue, mine) : { n: 0, html: '' };
    node.style.setProperty('--n', String(Math.max(hand.n, 1)));
    node.dataset.count = String(hand.n);
    node.setAttribute('aria-label', `${mine ? 'Your hand' : "Opponent's hand"}: ${hand.n} cards`);
    node.innerHTML = hand.html;
    if (!mine) {
        root.querySelector('[data-handbar="top"]').textContent = `Opponent's hand · ${hand.n}`;
    }
}

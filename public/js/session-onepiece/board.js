/*
 * LE PLATEAU ONE PIECE, en lecture seule — one-piece E6/4.2.
 *
 * Son seul geste réseau est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang
 * que l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js`, la dessine par
 * `board-view.js` et `board-mid.js`, et pose le balisage dans le gabarit. Il n'envoie AUCUNE action, ne rejoue aucune
 * animation : les pilotes d'Ink Panel (`OpAnim`, `OpDnD`, `OpLook`) sont chargés par la page et ne sont pas appelés.
 *
 * Ses textes sont ceux que le gabarit sert dans la langue rendue (`data-texts`, domaine `onepiece_board`, ADR 0370),
 * lus une fois et passés aux modules de dessin (`board-text.js`) : aucun n'est écrit ici.
 */

import { readBoard } from './board-read.js';
import { halfHtml, handHtml } from './board-view.js';
import { askHtml, inPlayHtml, midHtml, stateSentence } from './board-mid.js';
import { boardText } from './board-text.js';

const root = document.querySelector('[data-op-board]');

if (root) {
    // Une image absente ou en erreur s'efface : la fiche de repli, posée dessous, reste (§8.5).
    root.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement && event.target.classList.contains('op-card__art')) {
            event.target.remove();
        }
    }, true);
    load(root, boardText(JSON.parse(root.dataset.texts || '{}')));
}

async function load(root, t) {
    try {
        const url = new URL(root.dataset.stateUrl, window.location.origin);
        const sequence = new URLSearchParams(window.location.search).get('sequence');
        if (sequence !== null && /^\d+$/.test(sequence)) {
            url.searchParams.set('sequence', sequence);
        }
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();
        if (!response.ok || !body.success) {
            throw new Error(body?.error?.message ?? t.text('board.error'));
        }
        render(root, body.data, t);
    } catch (error) {
        const box = root.querySelector('[data-state-error]');
        box.textContent = error.message;
        box.hidden = false;
    }
}

function render(root, data, t) {
    const viewer = Number.parseInt(root.dataset.viewer ?? '', 10);
    const model = readBoard(data, Number.isInteger(viewer) ? viewer : null);
    const catalogue = JSON.parse(root.dataset.cards || '{}');
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);

    root.dataset.sequence = String(model.sequence ?? '');
    root.dataset.status = model.status ?? '';
    root.querySelector('[data-rank]').textContent = `#${model.sequence ?? '—'}`;
    fillHalf(root.querySelector('[data-half="top"]'), them, model, catalogue, false, t);
    fillHalf(root.querySelector('[data-half="bottom"]'), me, model, catalogue, true, t);
    root.querySelector('[data-mid]').innerHTML = midHtml(model, catalogue, t);
    fillHand(root, them, catalogue, false, t);
    fillHand(root, me, catalogue, true, t);
    root.querySelector('[data-in-play]').innerHTML = inPlayHtml(model, catalogue, t);
    root.querySelector('[data-ask]').innerHTML = askHtml(model, t);
    root.querySelector('[data-state-sentence]').textContent = stateSentence(model, t);
}

function fillHalf(node, seat, model, catalogue, mine, t) {
    if (!seat) {
        node.replaceChildren();
        return;
    }
    node.dataset.seat = String(seat.position);
    node.setAttribute('aria-label', t.text(mine ? 'seat.mine' : 'seat.theirs'));
    node.classList.toggle('op-bp--active', seat.position === model.activeSeat);
    node.innerHTML = halfHtml(seat, catalogue, mine, t);
}

function fillHand(root, seat, catalogue, mine, t) {
    const node = root.querySelector(mine ? '[data-hand="bottom"]' : '[data-hand="top"]');
    const hand = seat ? handHtml(seat, catalogue, mine, t) : { n: 0, html: '' };
    node.style.setProperty('--n', String(Math.max(hand.n, 1)));
    node.dataset.count = String(hand.n);
    node.setAttribute('aria-label', t.text(mine ? 'hand.mine_count' : 'hand.theirs_count', { n: hand.n }));
    node.innerHTML = hand.html;
    if (!mine) {
        root.querySelector('[data-handbar="top"]').textContent = t.text('hand.theirs_bar', { n: hand.n });
    }
}

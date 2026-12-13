/*
 * LE PLATEAU CYBERPUNK — cyberpunk E9/3.1. Il PEINT, il n'envoie rien.
 *
 * Son premier geste est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang que
 * l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js` — la PROJECTION du
 * siège, jamais l'état brut —, la dessine zone par zone par les modules purs (`board-mat.js`, `board-gigs.js`,
 * `board-hand.js`, `board-turn.js`, `board-ask.js`, `board-piles.js`) et pose le balisage dans le gabarit. Rien ici
 * n'écrit un texte (le catalogue `data-texts` du gabarit), ne compte une carte ni ne compare deux valeurs : tout ce qui
 * est peint est servi.
 *
 * Ce qu'il ne fait pas encore, et que les fiches suivantes de E9 apportent : avancer la partie (`/advance`), répondre
 * (`/action`), concéder, animer un pas, ouvrir une fenêtre (trash, détail, touches), le journal.
 */

import { readBoard, seatAt } from './board-read.js';
import { matHtml } from './board-mat.js';
import { gigsBandHtml } from './board-gigs.js';
import { bottomHandHtml, topHandHtml } from './board-hand.js';
import { removedToolHtml } from './board-piles.js';
import { turnbarHtml } from './board-turn.js';
import { askHtml } from './board-ask.js';
import { fit } from './board-fit.js';
import { say } from './board-html.js';

const root = document.querySelector('[data-cyberpunk-board]');

function json(value, fallback) {
    try {
        return JSON.parse(value ?? '');
    } catch {
        return fallback;
    }
}

function set(selector, html) {
    const node = root.querySelector(selector);
    if (node) {
        node.innerHTML = html;
    }

    return node;
}

/** Pose un état lu sur le plateau : le rendu direct, le seul. */
export function paint(model, ctx) {
    const top = seatAt(model, 'p2');
    const bottom = seatAt(model, 'p1');
    if (!top || !bottom) {
        return;
    }
    set('[data-k="turnbar"]', turnbarHtml(model, ctx.t));
    set('[data-mat="p2"]', matHtml(top, 'p2', ctx));
    set('[data-mat="p1"]', matHtml(bottom, 'p1', ctx));
    set('[data-gigs-band]', gigsBandHtml(model, top, bottom, ctx.t));
    set('[data-removed-tools]', removedToolHtml(top, 'p2', ctx) + removedToolHtml(bottom, 'p1', ctx)
        + `<span class="cp-bd__tools-label">${say(ctx.t, 'tools.label')}</span>`);
    const theirs = topHandHtml(top, ctx);
    set('[data-k="p2-hand"]', theirs.list)?.setAttribute('data-cp-n', String(theirs.n));
    set('[data-handbar="p2"]', theirs.bar);
    const mine = bottomHandHtml(model, bottom, ctx);
    const hand = set('[data-k="p1-hand"]', mine.list);
    hand?.setAttribute('data-cp-n', String(mine.n));
    hand?.setAttribute('aria-label', mine.label);
    set('[data-handbar="p1"]', mine.bar);
    set('[data-ask]', askHtml(model, ctx.t));
    root.dataset.sequence = String(model.sequence ?? '');
}

async function load() {
    const ctx = { cards: json(root.dataset.cards, {}), t: json(root.dataset.texts, {}) };
    const sequence = new URLSearchParams(window.location.search).get('sequence');
    const url = root.dataset.stateUrl + (sequence === null ? '' : `?sequence=${encodeURIComponent(sequence)}`);
    const error = root.querySelector('[data-state-error]');
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();
        const model = response.ok ? readBoard(body.data) : null;
        if (!model) {
            throw new Error(body?.error?.message ?? ctx.t['board.error'] ?? 'board.error');
        }
        paint(model, ctx);
        root.dataset.painted = 'true';
    } catch (failure) {
        if (error) {
            error.textContent = failure.message;
            error.hidden = false;
        }
    }
}

if (root) {
    fit(root);
    load();
}

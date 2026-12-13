/*
 * LE PLATEAU CYBERPUNK — cyberpunk E9/3.1, et ses premiers envois en E9/5.1.
 *
 * Son premier geste est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang que
 * l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js` — la PROJECTION du
 * siège, jamais l'état brut —, la dessine zone par zone par les modules purs (`board-mat.js`, `board-gigs.js`,
 * `board-hand.js`, `board-turn.js`, `board-ask.js`, `board-piles.js`) et pose le balisage dans le gabarit. Rien ici
 * n'écrit un texte (le catalogue `data-texts` du gabarit), ne compte une carte ni ne compare deux valeurs : tout ce qui
 * est peint est servi.
 *
 * E9/5.1 (la mise en place, B1) : il RÉPOND aux deux questions de la mise en place posées au siège qui regarde
 * (`board-setup.js`) — un clic sur un bouton envoie son identifiant servi par `POST /action` (`board-act.js`), puis la
 * page relit `/state` et repeint ; un refus s'affiche tel que le serveur l'a écrit. Il joue le geste que le pas servi
 * nomme (`board-gesture.js`, la seule porte de `CpAnim`), ouvre la fenêtre du mulligan (`board-mulligan.js`), et ne
 * pose `data-painted` qu'une fois le geste fini — l'écran est alors celui de l'état servi.
 *
 * Ce qu'il ne fait pas encore, et que les fiches suivantes de E9 apportent : avancer la partie (`/advance`, la 5.2 —
 * il ne l'appelle JAMAIS), les gestes du tour, concéder, les fenêtres du trash, du détail, des touches, le journal.
 */

import { readBoard, seatAt } from './board-read.js';
import { matHtml } from './board-mat.js';
import { gigsBandHtml } from './board-gigs.js';
import { bottomHandHtml, topHandHtml } from './board-hand.js';
import { removedToolHtml } from './board-piles.js';
import { turnbarHtml } from './board-turn.js';
import { askHtml } from './board-ask.js';
import { fit } from './board-fit.js';
import { escape, say } from './board-html.js';
import { mulliganHtml } from './board-mulligan.js';
import { gestureOf, questionOf } from './board-setup.js';
import { closeMulligan, openMulligan, playGesture, returnHand } from './board-gesture.js';
import { sendAction } from './board-act.js';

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
    set('[data-mull]', mulliganHtml(model, ctx));
    root.dataset.sequence = String(model.sequence ?? '');
}

const ctx = { cards: json(root?.dataset.cards, {}), t: json(root?.dataset.texts, {}) };
let current = null;
let sending = false;

async function read() {
    const sequence = new URLSearchParams(window.location.search).get('sequence');
    const url = root.dataset.stateUrl + (sequence === null ? '' : `?sequence=${encodeURIComponent(sequence)}`);
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const body = await response.json();
    const model = response.ok ? readBoard(body.data) : null;
    if (!model) {
        throw new Error(body?.error?.message ?? ctx.t['board.error'] ?? 'board.error');
    }

    return model;
}

/** Lit `/state`, peint, joue le geste que le pas servi nomme, ouvre la fenêtre du mulligan s'il est demandé. */
async function refresh() {
    const error = root.querySelector('[data-state-error]');
    try {
        current = await read();
        paint(current, ctx);
        const gesture = gestureOf(current.step);
        root.dataset.gesture = gesture?.name ?? '';
        await playGesture(gesture, root, current, ctx);
        if (questionOf(current)?.kind === 'mulligan') {
            await openMulligan(root);
        }
        root.dataset.painted = 'true';
    } catch (failure) {
        if (error) {
            error.textContent = failure.message;
            error.hidden = false;
        }
    }
}

function refused(message, button) {
    const line = root.querySelector('[data-refused]');
    if (line) {
        line.textContent = message;
        line.hidden = false;
    }
    if (button?.isConnected && window.CpAnim) {
        window.CpAnim.refuse(button, escape(message));
    }
}

/** Un bouton de réponse : son identifiant servi, envoyé tel quel au rang peint ; puis la page relit l'état. */
async function answer(button) {
    if (sending || !current) {
        return;
    }
    sending = true;
    root.querySelectorAll('[data-action]').forEach((one) => { one.disabled = true; });
    const line = root.querySelector('[data-refused]');
    if (line) {
        line.hidden = true;
    }
    const actionId = button.dataset.action;
    const result = await sendAction(root.dataset.actionUrl, current.sequence, actionId);
    if (!result.ok) {
        refused(result.message, button);
    } else if (root.dataset.modal === 'mull') {
        await closeMulligan(root);
        if (actionId === 'use_mulligan') {
            await returnHand(root);
        }
    }
    root.dataset.painted = 'false';
    await refresh();
    sending = false;
}

if (root) {
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (button && root.contains(button) && !button.disabled) {
            answer(button);
        }
    });
    fit(root);
    refresh();
}

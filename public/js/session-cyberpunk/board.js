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
 * E9/5.2 (le lecteur de pas) : après le chargement et après chaque réponse acceptée, il fait AVANCER la partie par
 * `POST /advance`, un pas à la fois (`board-advance.js`), tant qu'aucune demande n'est posée au siège qui regarde et que
 * la partie n'est pas finie — un pas imposé comme un pas du CPU. Chaque pas servi est peint depuis la réponse (jamais
 * une relecture de `/state`), son geste joué sous le jeton `CpAnim.step()` ; un clic sur le plateau pendant un geste
 * le fait filer à sa fin (`skip()`). Un refus ou un serveur qui ne fait plus avancer la partie s'affiche tel quel.
 * Une page ouverte à un rang passé (`?sequence=N`) est une LECTURE : elle n'avance rien et n'envoie rien.
 *
 * Ce qu'il ne fait pas encore, et que les fiches suivantes de E9 apportent : les gestes du tour (un pas sans geste
 * dessiné se peint par le simple repeint de l'état servi), concéder, les fenêtres du trash, du détail, des touches, le
 * journal.
 */

import { readBoard, seatAt } from './board-read.js';
import { matHtml } from './board-mat.js';
import { gigsBandHtml } from './board-gigs.js';
import { bottomHandHtml, topHandHtml } from './board-hand.js';
import { removedToolHtml } from './board-piles.js';
import { turnbarHtml } from './board-turn.js';
import { askHtml } from './board-ask.js';
import { fit } from './board-fit.js';
import { escape, plain, say } from './board-html.js';
import { mulliganHtml } from './board-mulligan.js';
import { gestureOf, questionOf } from './board-setup.js';
import { closeMulligan, openMulligan, playGesture, returnHand } from './board-gesture.js';
import { sendAction } from './board-act.js';
import { stepReader } from './board-advance.js';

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
const live = new URLSearchParams(window.location.search).get('sequence') === null;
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

/** Peint un état et joue le geste que son pas nomme (un pas sans geste dessiné : le repeint seul). */
async function show(model) {
    current = model;
    paint(current, ctx);
    const gesture = gestureOf(current.step);
    root.dataset.gesture = gesture?.name ?? '';
    await playGesture(gesture, root, current, ctx);
}

const reader = stepReader({
    url: root?.dataset.advanceUrl ?? '',
    show,
    token: () => window.CpAnim?.step(root) ?? null,
});

function failed(message) {
    const error = root.querySelector('[data-state-error]');
    if (error) {
        error.textContent = message;
        error.hidden = false;
    }
}

/** Les pas que la partie fait seule, lus jusqu'à la prochaine demande au siège qui regarde. */
async function advance() {
    if (!live) {
        return;
    }
    root.dataset.reading = 'true';
    const issue = await reader.run(current);
    root.dataset.reading = 'false';
    current = issue.model;
    if (issue.error !== undefined) {
        failed(issue.error);
    } else if (issue.stalled) {
        failed(plain(ctx.t, 'board.stalled', { sequence: String(current.sequence ?? '') }));
    }
}

/**
 * Lit `/state`, peint, joue le geste que le pas servi nomme, lit les pas que la partie fait seule, puis ouvre la
 * fenêtre du mulligan s'il est demandé.
 */
async function refresh() {
    try {
        await show(await read());
        await advance();
        if (questionOf(current)?.kind === 'mulligan') {
            await openMulligan(root);
        }
        root.dataset.painted = 'true';
    } catch (failure) {
        failed(failure.message);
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
    // §7 bis : un clic sur le plateau pendant le geste d'un pas le fait filer à son état d'après.
    root.addEventListener('pointerdown', () => {
        if (reader.busy()) {
            reader.skip();
        }
    });
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action]');
        if (button && root.contains(button) && !button.disabled) {
            answer(button);
        }
    });
    fit(root);
    refresh();
}

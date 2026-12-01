/*
 * REPRENDRE LA PARTIE, À L'ÉCRAN — one-piece E6/4.27. La moitié DOM de `board-rewind.js`.
 *
 * L'outil « Reprendre » de la barre (touche `R`) ouvre la feuille d'outil de l'épreuve (`op-anim-kit.html`, « Reprendre
 * la partie ») : les points de reprise que le serveur sert (`GET /rollback`), du plus récent au plus ancien, le tour
 * courant coché ; « Annuler » (Échap, la croix, le voile) la referme sans rien envoyer ; « Reprendre au tour n » envoie
 * `POST /rollback {seq, target}` et passe la réponse acceptée à `done()` (`board-play.js`), qui la pose par le rendu
 * direct. Un refus se dit par la bulle de la règle sur le bouton, mot pour mot, et la liste est relue.
 *
 * Tant que la feuille est ouverte, les touches du plateau ne répondent pas (capture, comme la confirmation de
 * « Concéder ») ; les flèches parcourent les points, Entrée presse le bouton qui a le focus. La touche `R` n'ouvre rien
 * tant qu'une autre fenêtre est ouverte — la fenêtre du mulligan, où `R` est « Redraw », d'abord.
 */

import { activeSeatOf, checkedPoint, readTargets, rewindPoints, rewindRequest } from './board-rewind.js';
import { refusalHtml } from './board-anim.js';
import { escapeHtml } from './board-view.js';

const ESCAPE = 'escape';
const KEY = 'r';

/** Une autre fenêtre est ouverte sur le plateau : une feuille d'outil, la consultation `OpLook`, le menu d'une carte. */
function otherWindow(root, veil) {
    return [...root.querySelectorAll('.op-veil')].some((one) => one !== veil && !one.hidden)
        || root.querySelector('.op-menu') !== null;
}

/** La touche `R`, seule, hors d'un champ de saisie. */
export function opensRewind(event) {
    return typeof event.key === 'string' && event.key.toLowerCase() === KEY && !event.altKey && !event.ctrlKey
        && !event.metaKey && !event.repeat && !event.defaultPrevented
        && !/^(input|select|textarea)$/i.test(event.target?.tagName ?? '');
}

/** Une ligne de la liste : le bouton radio, le rang, ce que le point dit, sa note. */
export function pointHtml(point, checked) {
    return `<label class="op-rewind__opt"><input type="radio" name="op-rewind" value="${point.sequence}"`
        + `${checked ? ' checked' : ''}><span class="op-rewind__n">${escapeHtml(point.rank)}</span>`
        + `<span class="op-rewind__what">${escapeHtml(point.what)}</span>`
        + `<span class="op-rewind__note">${escapeHtml(point.note)}</span></label>`;
}

async function getJson(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const body = await response.json().catch(() => ({}));

    return { ok: response.ok && body?.success === true, body };
}

/** Le siège dont c'est le tour, par rang : l'état servi à chaque point (`GET /state?sequence=N`). */
async function seatsOf(stateUrl, points) {
    const seats = new Map();
    await Promise.all(points.filter((point) => !point.setup).map(async (point) => {
        const url = new URL(stateUrl, window.location.origin);
        url.searchParams.set('sequence', String(point.sequence));
        const { ok, body } = await getJson(url);
        const seat = ok ? activeSeatOf(body.data) : null;
        if (seat !== null) {
            seats.set(point.sequence, seat);
        }
    }));

    return seats;
}

/**
 * L'outil et sa feuille, branchés une fois pour la partie (l'écran qui joue seulement).
 *
 * @param {HTMLElement} root le plateau
 * @param {{t: object, viewer: number}} context
 * @param {function(object): Promise<void>} done reçoit `data` de la réponse acceptée de `POST /rollback`
 */
export function rewindTool(root, { t, viewer }, done) {
    const button = root.querySelector('[data-tool="rewind"]');
    const veil = root.querySelector('[data-rewind]');
    if (!button || !veil) {
        return;
    }
    const url = root.dataset.rollbackUrl;
    const list = veil.querySelector('[data-rewind-points]');
    const confirm = veil.querySelector('[data-rewind-confirm]');
    const empty = veil.querySelector('[data-rewind-empty]');
    let drawn = [];
    let latest = null;
    button.hidden = false;
    button.disabled = false;

    const chosen = () => drawn.find((point) => String(point.sequence) === list.querySelector('input:checked')?.value)
        ?? null;
    const label = () => {
        const point = chosen();
        confirm.textContent = point ? point.confirm : t.text('rewind.confirm_none');
        confirm.disabled = point === null || confirm.dataset.sending === '1';
    };
    const load = async () => {
        list.dataset.loading = '';
        const { ok, body } = await getJson(url);
        const targets = ok ? readTargets(body) : { points: [], latest: null };
        const seats = await seatsOf(root.dataset.stateUrl, targets.points);
        drawn = rewindPoints(targets.points, seats, viewer, t);
        latest = targets.latest;
        const checked = checkedPoint(drawn);
        list.querySelectorAll('.op-rewind__opt').forEach((node) => node.remove());
        list.insertAdjacentHTML('beforeend', drawn.map((point) => pointHtml(point, point === checked)).join(''));
        empty.hidden = drawn.length > 0;
        delete list.dataset.loading;
        label();
    };
    const close = () => {
        veil.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        window.removeEventListener('keydown', onKey, true);
        button.focus();
    };
    // Pendant la feuille, le plateau n'entend aucune touche (capture) : Échap annule, le reste (flèches sur les points,
    // Tab, Entrée sur le bouton qui a le focus) garde son effet natif.
    const onKey = (event) => {
        event.stopPropagation();
        if (event.key?.toLowerCase() === ESCAPE) {
            event.preventDefault();
            close();
        }
    };
    const open = async () => {
        if (button.disabled || !veil.hidden || otherWindow(root, veil)) {
            return;
        }
        veil.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        window.addEventListener('keydown', onKey, true);
        list.querySelectorAll('.op-rewind__opt').forEach((node) => node.remove());
        await load();
        (list.querySelector('input:checked') ?? veil.querySelector('[data-rewind-cancel].op-btn'))?.focus();
    };
    const send = async () => {
        const point = chosen();
        if (!point || latest === null) {
            return;
        }
        confirm.dataset.sending = '1';
        label();
        let response;
        try {
            const fetched = await fetch(url, {
                method: 'post',
                headers: { Accept: 'application/json', 'content-type': 'application/json' },
                body: JSON.stringify(rewindRequest(latest, point)),
            });
            const body = await fetched.json().catch(() => ({}));
            response = { ok: fetched.ok && body?.success === true, body };
        } finally {
            delete confirm.dataset.sending;
        }
        if (!response.ok) {
            const message = response.body?.error?.message ?? t.text('board.error');
            await window.OpAnim.refuse(confirm, refusalHtml(message), veil.querySelector('.op-modal'));
            await load();

            return;
        }
        close();
        await done(response.body.data);
    };

    button.addEventListener('click', open);
    document.addEventListener('keydown', (event) => {
        if (opensRewind(event) && !otherWindow(root, veil) && veil.hidden && !button.disabled) {
            event.preventDefault();
            open();
        }
    });
    list.addEventListener('change', label);
    veil.addEventListener('click', (event) => {
        if (event.target.closest('[data-rewind-cancel]') || event.target === veil) {
            close();

            return;
        }
        if (event.target.closest('[data-rewind-confirm]')) {
            send();
        }
    });
}

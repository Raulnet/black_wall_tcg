/*
 * LE JOURNAL CHARGÉ AU DÉFILEMENT — one-piece E6/4.32, ADR 0426. Le serveur sert les six dernières lignes
 * (`projection.journal`) et, à côté, le curseur de la page d'avant (`projection.journalBefore`, E5/4.34) ; ce module
 * demande cette page quand le joueur atteint le haut de la liste, et pose ses lignes AU-DESSUS de celles que le plateau
 * tient, sans que la liste saute.
 *
 * Trois moitiés :
 *   - des fonctions PURES sur le journal tenu `{lines, before}` — `holdLog` (une pose), `withPage` (une page reçue) —,
 *     éprouvées par `tests/js/unit/session-onepiece-log-pages.test.js` ;
 *   - LA SEULE fonction qui sait l'adresse et la forme du curseur, `fetchPage` : la E5/4.34 laisse ouvertes la route
 *     et la forme (ses questions 1 à 3) ; l'option A, celle du code, est écrite ici, et une autre réponse ne coûte
 *     qu'elle. Partout ailleurs le curseur est opaque : recopié tel que servi, comparé tel quel ;
 *   - deux gestes DOM : `prependLog` (poser au-dessus, la ligne lue gardée à sa place) et `logPages` (les écouteurs,
 *     une demande à la fois, le repère pendant la demande).
 *
 * Le JS ne calcule aucun curseur : celui qu'il envoie est le dernier servi pour la plus ancienne ligne tenue.
 */

import { logHtml, logLine } from './board-mid.js';
import { readPage } from './board-read.js';
import { LOG_KEEP, holdJournal, scrollTo } from './board-log.js';

/** Le journal d'un plateau qui n'a encore rien lu. */
export const NO_LOG = Object.freeze({ lines: [], before: null });

/** Sous cet écart du haut, la liste est « en haut » (le seuil de l'épreuve pour le bas, `logAtBottom`). */
const TOP = 8;

/**
 * Les touches qui remontent (`KeyboardEvent.key`, comparé sans casse : des identifiants, pas des textes) : en haut
 * d'une liste qui ne défile pas, elles demandent la page d'avant.
 */
const UP = new Set(['arrowup', 'pageup', 'home']);

/**
 * Le journal tenu après la pose d'un rang : ses lignes fusionnées aux servies (`holdJournal`), et le curseur de la
 * PLUS ANCIENNE ligne tenue. Si la pose n'a rien gardé de ce qui était tenu (une page ouverte, une reprise à
 * l'origine), c'est le curseur servi ; si elle a gardé des lignes plus anciennes, le curseur tenu reste le leur.
 * Le plafond de l'épreuve (`LOG_KEEP`) ne tombe que sur les lignes neuves du bas : s'il fait tomber le haut, ce qui
 * est au-dessus ne se redemande plus (`before: null`), une page n'y ramènerait que les lignes tombées.
 */
export function holdLog(log, served, before) {
    const whole = holdJournal(log.lines, served, Infinity);
    const lines = whole.slice(-LOG_KEEP);
    if (lines.length < whole.length) {
        return { lines, before: null };
    }

    return { lines, before: whole.length === served.length ? before : log.before };
}

/**
 * Le journal tenu après une page reçue : ses lignes au-dessus, son curseur à la place du tenu. Une page ne fait
 * tomber AUCUNE ligne tenue : au plafond, ce sont ses propres lignes les plus anciennes qui restent dehors, et le
 * haut s'arrête là (`before: null`).
 */
export function withPage(log, page) {
    const lines = [...page.lines, ...log.lines];
    if (lines.length <= LOG_KEEP) {
        return { lines, before: page.before };
    }

    return { lines: lines.slice(-LOG_KEEP), before: null };
}

/** Deux curseurs servis sont le même s'ils s'écrivent pareil : le plateau n'en lit aucun champ. */
export function sameCursor(one, other) {
    return JSON.stringify(one) === JSON.stringify(other);
}

/**
 * <a id="page-demandee"></a>
 * **La page d'avant, demandée au serveur** — option A de la E5/4.34 : un paramètre de `/state`,
 * `?journalBefore=S&journalSkip=K`, le curseur `{sequence, skip}` recopié. La réponse porte toute la projection du
 * dernier rang ; seule `projection.journalPage` est lue, l'état reste celui que le plateau a posé. `null` : un curseur
 * refusé (`journalPage: null`) ; une réponse en erreur lève.
 */
export async function fetchPage(stateUrl, before) {
    const url = new URL(stateUrl, globalThis.location?.origin ?? 'http://localhost');
    url.search = new URLSearchParams({ journalBefore: String(before.sequence), journalSkip: String(before.skip) })
        .toString();
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const body = await response.json();
    if (!response.ok || !body?.success) {
        throw new Error(body?.error?.message ?? String(response.status));
    }

    return readPage(body.data);
}

/**
 * Pose des lignes AU-DESSUS de la liste, sans que la liste saute : l'écart au BAS est gardé, si bien que la ligne lue
 * reste à sa place — et qu'une ligne arrivée en bas pendant la demande, déjà posée, ne décale rien. Les lignes sont
 * insérées, jamais réécrites : une ligne neuve en train d'entrer (`OpAnim.log`) n'est pas touchée. Le trait de nouveau
 * tour suit la règle d'`OpAnim.log` : l'ancienne première ligne le prend si son tour diffère de la ligne posée juste
 * au-dessus d'elle.
 */
export function prependLog(list, lines, t) {
    if (lines.length === 0) {
        return;
    }
    const fromBottom = list.scrollHeight - list.scrollTop;
    const first = list.firstElementChild;
    const turn = first?.querySelector('.op-log__turn')?.textContent ?? null;
    list.insertAdjacentHTML('afterbegin', logHtml({ journal: lines }, t));
    if (turn !== null && turn !== logLine(lines.at(-1), t).turn) {
        first.classList.add('op-log__newturn');
    }
    scrollTo(list, list.scrollHeight - fromBottom);
}

/**
 * Branche le chargement sur la liste : en haut d'une liste qui défile (`scroll`), ou en haut d'une liste qui ne défile
 * pas quand le joueur remonte encore (molette, `↑`, `Page ↑`, `Début`), la page d'avant est demandée — une seule à la
 * fois. Pendant la demande, `marks.more` (le repère) remplace `marks.hint` et la liste porte `aria-busy`. Une page
 * arrivée pour un curseur qui n'est plus le tenu (un retour arrière, une page reposée depuis l'origine) est laissée.
 * Rend la fonction qui charge, pour les tests.
 *
 * @param {{t: object, get: function(): object, set: function(object): void, fetch: function(object): Promise,
 *          marks?: {more?: Element, hint?: Element}}} options
 */
export function logPages(list, { t, get, set, fetch, marks = {} }) {
    let busy = false;
    const load = async () => {
        const asked = get().before;
        if (busy || asked === null) {
            return;
        }
        busy = true;
        mark(list, marks, true);
        try {
            const page = await fetch(asked);
            const now = get();
            if (sameCursor(now.before, asked)) {
                const next = page === null ? { ...now, before: null } : withPage(now, page);
                prependLog(list, next.lines.slice(0, next.lines.length - now.lines.length), t);
                set(next);
            }
        } catch {
            // Une réponse en erreur ne pose rien et garde le curseur : la remontée suivante redemande la page.
        } finally {
            busy = false;
            mark(list, marks, false);
        }
    };
    const atTop = () => list.scrollTop <= TOP;
    list.addEventListener('scroll', () => {
        if (atTop() && list.scrollHeight > list.clientHeight) {
            load();
        }
    }, { passive: true });
    list.addEventListener('wheel', (event) => {
        if (event.deltaY < 0 && atTop()) {
            load();
        }
    }, { passive: true });
    list.addEventListener('keydown', (event) => {
        if (UP.has(String(event.key).toLowerCase()) && atTop()) {
            load();
        }
    });

    return load;
}

/** Le repère de la demande : il prend la place de l'indication, puis la lui rend. */
function mark(list, marks, on) {
    list.setAttribute('aria-busy', on ? 'true' : 'false');
    if (marks.more) {
        marks.more.hidden = !on;
    }
    if (marks.hint) {
        marks.hint.hidden = on;
    }
}

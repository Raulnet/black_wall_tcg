/*
 * LES TOUCHES DU PLATEAU ET LEUR LISTE — one-piece E6/4.28, sa moitié PURE. Éprouvée par
 * `tests/js/unit/session-onepiece-keys.test.js`, sans DOM ; `board-keys-gesture.js` la pose sur le plateau.
 *
 * LE REGISTRE (`KEYS`) : chaque geste du plateau y déclare sa touche — l'identifiant que son gestionnaire compare
 * (`KeyboardEvent.key` en minuscules, `space` pour `event.code`, `alt+…`/`shift+…` pour une touche à modificateur),
 * repris de la constante que son module exporte quand il en a une —, la clef du pool qui l'AFFICHE (`shown`), celle de
 * son libellé (`label`), son groupe (Partie · Lecture · Outils, ceux de l'épreuve `op-anim-kit.html`) et les MOMENTS
 * où il l'écoute. La liste de l'outil « ? » se construit depuis lui (`keysHtml()`) : un geste déclaré y apparaît sans
 * autre travail.
 *
 * LES MOMENTS sont un vocabulaire fermé de l'écran, pas du moteur : ce qui attend le joueur quand la touche est
 * pressée (une demande `main`, une carte tenue au clavier, une fenêtre ouverte…). `board` dit « sur le plateau, quelle
 * que soit la demande, aucune fenêtre ouverte » : il croise tous les moments, sauf ceux d'une fenêtre (`WINDOWS`), où
 * la fenêtre tient le clavier. Deux déclarations de la même touche pour un même moment sont un conflit
 * (`conflicts()`), que le test unitaire tient vide.
 *
 * Il ne décide rien (`.agent/plateau.md`) : il nomme ce que les gestes écoutent déjà, et `browse()` ne fait que passer
 * le focus d'une carte que l'offre a rendue prenable à la suivante.
 */

import { KEY_ATTACK, KEY_CANCEL as ATTACK_CANCEL } from './board-attack.js';
import { KEY_COUNTER, KEY_NO_BLOCK, KEY_NO_COUNTER, KEY_SEND } from './board-battle.js';
import { KEY_CANCEL as PAY_CANCEL, KEY_CONFIRM as PAY_CONFIRM } from './board-pay.js';
import { KEY_CONFIRM as REQUEST_CONFIRM, KEY_REFUSE } from './board-request.js';
import { KEY_ACTIVATE, KEY_KEEP } from './board-trigger.js';

/** Les trois groupes de l'épreuve, dans son ordre : leur titre est `keys.group_{groupe}`. */
export const GROUPS = ['game', 'reading', 'tools'];

/** Les moments d'une FENÊTRE ouverte : la fenêtre tient le clavier, le plateau (`board`) ne l'entend pas. */
export const WINDOWS = ['window', 'mulligan', 'look', 'option'];

/** Tous les moments, fermés : une déclaration hors de cette liste est un défaut. */
export const MOMENTS = ['board', 'main', 'held', 'target', 'attack', 'counter', 'block', 'pay', 'question', 'first',
    'rest', 'journal', ...WINDOWS];

/** Les flèches, et `Tab` : parcourir (une carte offerte à la suivante, ou les destinations d'une carte tenue). */
const ARROWS = ['arrowleft', 'arrowright', 'arrowup', 'arrowdown'];
const BROWSE = ['tab', ...ARROWS];

/** Les chiffres d'une modale d'options (`board-request.js`, `data-key` = rang + 1). */
const DIGITS = ['1', '2', '3', '4', '5', '6', '7', '8', '9'];

const ENTER = 'enter';
const ESCAPE = 'escape';

/**
 * Le registre, dans l'ordre de la liste. L'épreuve fait foi pour ses huit lignes (Espace, C, Échap, Entrée, I,
 * Tab / flèches, ?, R) ; les autres sont les touches que le plateau porte et qu'elle ne liste pas.
 */
export const KEYS = Object.freeze([
    // Partie
    { id: 'hands', keys: ['space'], shown: 'hand.key', label: 'keys.hands', group: 'game', moments: ['board'] },
    { id: 'counter', keys: [KEY_COUNTER], shown: 'ask.key_counter', label: 'keys.counter', group: 'game',
        moments: ['counter'] },
    { id: 'cancel', keys: [KEY_NO_COUNTER, PAY_CANCEL, ESCAPE], shown: 'ask.key_cancel', label: 'keys.cancel',
        group: 'game', moments: ['counter', 'pay', 'held'] },
    { id: 'confirm', keys: [REQUEST_CONFIRM, KEY_SEND, KEY_ATTACK], shown: 'ask.key_confirm', label: 'keys.confirm',
        group: 'game', moments: ['target', 'attack', 'counter', 'block'] },
    { id: 'take', keys: [ENTER], shown: 'ask.key_confirm', label: 'keys.take', group: 'game', moments: ['main', 'held'] },
    { id: 'destinations', keys: BROWSE, shown: 'keys.key_browse', label: 'keys.destinations', group: 'game',
        moments: ['held'] },
    // `A` sur un Leader ou un Personnage qui a le focus : le geste 4 d'`op-dnd.js` (E6/4.10), qui n'exporte rien.
    { id: 'attack', keys: ['a'], shown: 'keys.key_attack', label: 'keys.attack',
        group: 'game', moments: ['main'] },
    { id: 'end_turn', keys: ['f'], shown: 'ask.key_end_turn', label: 'keys.end_turn', group: 'game',
        moments: ['main'] },
    { id: 'pay', keys: [PAY_CONFIRM], shown: 'ask.key_confirm', label: 'keys.pay', group: 'game', moments: ['pay'] },
    { id: 'no_block', keys: [KEY_NO_BLOCK], shown: 'ask.key_cancel', label: 'keys.no_block', group: 'game',
        moments: ['block'] },
    { id: 'nothing', keys: [KEY_REFUSE, ATTACK_CANCEL], shown: 'ask.key_cancel', label: 'keys.nothing',
        group: 'game', moments: ['target', 'attack'] },
    { id: 'question', keys: [KEY_ACTIVATE, KEY_KEEP], shown: 'keys.key_question', label: 'keys.question',
        group: 'game', moments: ['question'] },
    { id: 'first', keys: ['1', '2'], shown: 'keys.key_first', label: 'keys.first', group: 'game', moments: ['first'] },
    { id: 'option', keys: DIGITS, shown: 'keys.key_option', label: 'keys.option', group: 'game', moments: ['option'] },
    { id: 'mulligan', keys: [ENTER, 'r'], shown: 'keys.key_mulligan', label: 'keys.mulligan', group: 'game',
        moments: ['mulligan'] },
    { id: 'look', keys: [ENTER], shown: 'ask.key_confirm', label: 'keys.look', group: 'game', moments: ['look'] },
    // Lecture
    { id: 'details', keys: ['i'], shown: 'keys.key_details', label: 'keys.details', group: 'reading',
        moments: ['board'] },
    { id: 'browse', keys: BROWSE, shown: 'keys.key_browse', label: 'keys.browse', group: 'reading',
        moments: ['main', 'target'] },
    { id: 'arrange', keys: ['alt+arrowleft', 'alt+arrowright'], shown: 'keys.key_arrange', label: 'keys.arrange',
        group: 'reading', moments: ['rest'] },
    { id: 'menu', keys: ['contextmenu', 'shift+f10'], shown: 'keys.key_menu', label: 'keys.menu', group: 'reading',
        moments: ['board'] },
    { id: 'journal', keys: ['home', 'end'], shown: 'keys.key_journal', label: 'keys.journal', group: 'reading',
        moments: ['journal'] },
    // Outils
    { id: 'list', keys: ['?'], shown: 'keys.key_list', label: 'keys.list', group: 'tools', moments: ['board'] },
    { id: 'rewind', keys: ['r'], shown: 'keys.key_rewind', label: 'keys.rewind', group: 'tools', moments: ['board'] },
    { id: 'close', keys: [ESCAPE], shown: 'ask.key_cancel', label: 'keys.close_window', group: 'tools',
        moments: ['window'] },
].map((entry) => Object.freeze({ ...entry, keys: [...new Set(entry.keys)] })));

/** Deux moments se croisent : le même, ou `board` et un moment hors fenêtre. */
function overlap(a, b) {
    const board = (one, other) => one === 'board' && !WINDOWS.includes(other);

    return a === b || board(a, b) || board(b, a);
}

/**
 * Les conflits d'un registre : la même touche déclarée deux fois pour un même moment. `[]` attendu.
 *
 * @returns {Array<{key: string, moment: string, ids: string[]}>}
 */
export function conflicts(registry = KEYS) {
    const out = [];
    registry.forEach((one, i) => registry.slice(i + 1).forEach((other) => {
        one.keys.filter((key) => other.keys.includes(key)).forEach((key) => {
            const moment = one.moments.find((a) => other.moments.some((b) => overlap(a, b)));
            if (moment !== undefined) {
                out.push({ key, moment, ids: [one.id, other.id] });
            }
        });
    }));

    return out;
}

/** La liste de l'outil « ? », balisage de l'épreuve : un titre par groupe, une ligne par déclaration. */
export function keysHtml(t, registry = KEYS) {
    return GROUPS.map((group) => {
        const rows = registry.filter((entry) => entry.group === group);
        if (rows.length === 0) {
            return '';
        }

        return `<p class="op-keys__group">${t.html(`keys.group_${group}`)}</p>`
            + rows.map((entry) => `<div class="op-keys__row" data-key-id="${entry.id}"><dt><kbd>`
                + `${t.html(entry.shown)}</kbd></dt><dd>${t.html(entry.label)}</dd></div>`).join('');
    }).join('');
}

/**
 * Le sens où `Tab` ou une flèche parcourt les cartes offertes : `1`, `-1`, ou `0` (une autre touche, un modificateur).
 * `Maj` + `Tab` remonte ; `Alt` + flèche est le rangement (E6/4.25), jamais un parcours.
 */
export function browseStep(event) {
    if (event.altKey || event.ctrlKey || event.metaKey || typeof event.key !== 'string') {
        return 0;
    }
    const key = event.key.toLowerCase();
    if (key === 'tab') {
        return event.shiftKey ? -1 : 1;
    }
    if (event.shiftKey || !ARROWS.includes(key)) {
        return 0;
    }

    return key === 'arrowleft' || key === 'arrowup' ? -1 : 1;
}

/**
 * La carte offerte suivante dans le sens `step`, depuis `current` : les flèches bouclent, `Tab` non (`wrap` faux) — au
 * bout de la liste, `null` rend la touche à la navigation du navigateur, pour sortir du plateau.
 */
export function nextOffered(cards, current, step, wrap) {
    const at = cards.indexOf(current);
    if (at < 0 || step === 0 || cards.length === 0) {
        return null;
    }
    const next = at + step;
    if (next >= 0 && next < cards.length) {
        return cards[next];
    }

    return wrap ? cards[(next + cards.length) % cards.length] : null;
}

/** La touche `?`, sans `Ctrl` ni `Alt`, hors d'un champ de saisie (`Maj` est ce qui la tape). */
export function opensKeys(event) {
    return event.key === '?' && !event.altKey && !event.ctrlKey && !event.metaKey && !event.repeat
        && !event.defaultPrevented && !/^(input|select|textarea)$/i.test(event.target?.tagName ?? '');
}

/*
 * LE JOURNAL À L'ÉCRAN — cyberpunk E9/5.24, ADR 0730, ADR 0823. Deux moitiés : des fonctions PURES (lire la réponse de
 * `GET /api/sessions/{id}/journal`, écrire ses lignes), éprouvées par `tests/js/unit/session-cyberpunk-log.test.js`, et
 * deux gestes DOM (poser la liste sans perdre le défilement du joueur, relire la route sans empiler les demandes).
 *
 * L'écran ne compose AUCUNE phrase : chaque ligne recopie ce que la route sert au siège qui regarde (4.3), masqué par
 * le serveur — `text`, la phrase ; `seat`, le siège qui a agi, que la colonne du joueur écrit « Vous » ou « Adv. » du
 * point de vue du plateau (`sideOf()`, le côté que la page peint déjà) ; `turn`, le tour de l'état où la ligne a été
 * donnée (servi par `CyberpunkJournalLine`, E9/5.24), écrit « T6 » comme la colonne de l'épreuve, et rien pendant la
 * mise en place (tour 0). La forme est celle de l'épreuve (`cp-board-kit.html`, `<ol class="cp-log">` : trois colonnes
 * tour · joueur · phrase ; la dernière ligne en gras par le thème).
 *
 * `sequence` est le rang STOCKÉ d'une ligne : les rangs servis ont des trous (un pas imposé n'a pas de ligne, un refus de
 * l'adversaire n'est pas servi, ADR 0822). Il sert à ordonner et à borner — une ligne d'un rang que l'écran n'a pas
 * encore peint n'est pas montrée, si bien qu'une page ouverte à un rang passé (`?sequence=N`) ne lit que ce qui le
 * précède —, jamais à numéroter.
 *
 * Ce que ce module NE montre PAS, rapporté dans la fiche plutôt qu'inventé : les pas imposés (une pioche, un mélange)
 * que l'ADR 0823 fait tirer de la projection — la projection les sert (`step.drawn`) sans phrase, et l'écran n'en écrit
 * pas une à sa place ; la marque `is-key` de l'épreuve, qu'aucune clef servie ne fonde. Un journal rechargé ne montre que
 * les décisions (ADR 0823).
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/** L'écart sous lequel la liste est tenue pour « calée en bas » : une ligne neuve l'y garde. */
const BOTTOM = 8;

/**
 * Les lignes servies par `/journal`, réduites à ce que l'écran lit, dans l'ordre de leur rang (stable). Une ligne sans
 * phrase servie n'est pas écrite ; une réponse refusée rend `null` (l'écran garde ce qu'il tenait).
 */
export function journalOf(body) {
    if (!body || body.success === false || !Array.isArray(body.data)) {
        return null;
    }

    return body.data
        .filter((line) => typeof line?.text === 'string' && line.text !== '' && Number.isInteger(line.sequence))
        .map((line, index) => ({
            sequence: line.sequence,
            seat: Number.isInteger(line.seat) ? line.seat : null,
            turn: Number.isInteger(line.turn) ? line.turn : null,
            text: line.text,
            outcome: typeof line.outcome === 'string' ? line.outcome : null,
            masked: line.masked === true,
            index,
        }))
        .sort((a, b) => a.sequence - b.sequence || a.index - b.index)
        .map(({ index, ...line }) => line);
}

/** Les lignes que l'écran montre au rang qu'il a peint : aucune d'un rang qu'il n'a pas encore atteint. */
export function shownAt(lines, sequence) {
    return Number.isInteger(sequence) ? lines.filter((line) => line.sequence <= sequence) : lines;
}

/** Une ligne de l'épreuve : `<li><span>T6</span><span data-seat="p1">Vous</span><span>phrase</span></li>`. */
function lineHtml(line, model, t) {
    const turn = line.turn !== null && line.turn > 0 ? say(t, 'log.turn', { n: line.turn }) : '';
    const side = line.seat === null ? null : sideOf(model, line.seat);
    const who = side === null ? '<span></span>' : `<span data-seat="${side}">${say(t, `log.${side}`)}</span>`;
    const marks = ` data-sequence="${line.sequence}"`
        + (line.outcome ? ` data-outcome="${escape(line.outcome)}"` : '') + (line.masked ? ' data-masked' : '');

    return `<li${marks}><span>${turn}</span>${who}<span>${escape(line.text)}</span></li>`;
}

/** Le contenu de la liste `cp-log` : les lignes montrées au rang peint, dans l'ordre servi. */
export function logHtml(lines, model, t) {
    if (!model) {
        return '';
    }

    return shownAt(lines, model.sequence).map((line) => lineHtml(line, model, t)).join('');
}

/** La liste est-elle calée en bas (ou trop courte pour défiler) ? */
function atBottom(list) {
    return list.scrollHeight - list.scrollTop - list.clientHeight <= BOTTOM;
}

/**
 * Pose la liste sans toucher au défilement du joueur : calée en bas, elle y reste, la dernière ligne visible ;
 * remontée dans l'historique, elle garde sa position. Une liste inchangée n'est pas réécrite.
 */
export function fillLog(list, html) {
    if (!list || list.dataset.html === html) {
        return;
    }
    const bottom = atBottom(list);
    const top = list.scrollTop;
    list.innerHTML = html;
    list.dataset.html = html;
    list.scrollTop = bottom ? list.scrollHeight : top;
}

/**
 * Le lecteur du journal : `reload()` demande `/journal` et rend les lignes à `apply` ; une demande pendant qu'une
 * autre est en cours n'en ajoute qu'une, jouée après (la réponse la plus récente gagne). Une route qui ne répond pas
 * laisse l'écran tel quel : le journal n'arrête jamais le plateau.
 */
export function journalReader({ url, apply, fetchImpl = fetch }) {
    let running = null;
    let again = false;

    async function once() {
        try {
            const response = await fetchImpl(url, { headers: { Accept: 'application/json' } });
            const lines = journalOf(await response.json());
            if (lines) {
                apply(lines);
            }
        } catch {
            // Rien : la ligne du refus et « Reprendre » disent déjà un serveur muet (E9/5.20).
        }
    }

    async function loop() {
        do {
            again = false;
            await once();
        } while (again);
        running = null;
    }

    return {
        /** Relit le journal ; rend la promesse de la lecture en cours (pour qui veut l'attendre). */
        reload() {
            if (!url) {
                return Promise.resolve();
            }
            if (running) {
                again = true;

                return running;
            }
            running = loop();

            return running;
        },
    };
}

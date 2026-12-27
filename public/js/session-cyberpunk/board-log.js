/*
 * LE JOURNAL À L'ÉCRAN — cyberpunk E9/5.24, ADR 0730, ADR 0823. Deux moitiés : des fonctions PURES (lire la réponse de
 * `GET /api/sessions/{id}/journal`, écrire ses lignes), éprouvées par `tests/js/unit/session-cyberpunk-log.test.js`, et
 * le lecteur de la route (la relire sans empiler les demandes) ; la pose sur la liste est `board-log-panel.js`.
 *
 * L'écran ne compose AUCUNE phrase : chaque ligne recopie ce que le serveur sert au siège qui regarde (4.3), masqué par
 * le serveur — `text`, la phrase ; `name`, le nom du siège qui a agi, servi et recopié dans la colonne du joueur, le
 * même pour les deux joueurs et pour un spectateur (E9/5.24.2, ADR 0836, à la place de « Vous » / « Adv. ») ; `seat`, dont
 * la colonne garde le côté que la page peint (`sideOf()`, `data-seat`) ; `turn`, le tour de l'état où la ligne a été
 * donnée (servi par `journal/mod.rs`, E9/5.24), écrit « T6 » comme la colonne de l'épreuve. La forme est celle de
 * l'épreuve (`cp-board-kit.html`, `<ol class="cp-log">` : trois colonnes tour · joueur · phrase ; la dernière ligne en
 * gras par le thème).
 *
 * `sequence` est le rang STOCKÉ d'une ligne : les rangs servis ont des trous. Il sert à ordonner et à borner — une
 * ligne d'un rang que l'écran n'a pas encore peint n'est pas montrée, si bien qu'une page ouverte à un rang passé
 * (`?sequence=N`) ne lit que ce qui le précède —, jamais à numéroter.
 *
 * E9/5.24.2 (ADR 0834) : **aucune ligne de refus** n'est écrite, comme One Piece ; la route la sert encore au siège
 * refusé (ADR 0822), l'écran la laisse (`journalOf()`), la bulle et la ligne de refus du plateau le disent.
 *
 * E9/5.24.2 (ADR 0835, qui remplace l'ADR 0823) : **les pas imposés sont servis par la projection**
 * (`projection.journalSteps` : la pioche, les mélanges, le d20 et la Ready Step, recomposés par le serveur à chaque
 * lecture jusqu'au rang lu, un compte et jamais une carte) ; l'écran les range entre les lignes du journal par leur
 * rang (`mergedLines()`), marqués `data-imposed`, et un rechargement les retrouve. Les lignes de pioche que la page
 * tirait de `step.label` (5.25.1) ne sont plus écrites.
 *
 * E9/5.24.1 (ADR 0832, les spécifications du journal de One Piece, réécrites ici sans rien en importer, ADR 0064) : une
 * ligne sans tour (la mise en place) écrit « — » dans la colonne du tour (`log.turn_none`, le « — » de `logLine()` du
 * plateau One Piece) ; la première ligne d'un tour neuf porte le trait de nouveau tour (`cp-log__newturn`), par la règle
 * de One Piece — le tour écrit diffère de celui de la ligne d'avant, jamais la première ligne ; seules les `LOG_KEEP`
 * dernières lignes sont montrées, le plafond de One Piece. Le défilement, le bouton « ↓ N nouveaux » et l'entrée d'une
 * ligne neuve sont dans `board-log-panel.js`.
 *
 * E15/4.2 : une ligne qu'une recherche a décidée (`search`, servi) porte sous sa phrase ce qu'elle a essayé, plié
 * (`board-search.js`).
 */

import { escape, say } from './board-html.js';
import { searchHtml } from './board-search.js';
import { sideOf } from './board-read.js';

/** Le plafond du journal de One Piece (`LOG_KEEP`) : au-delà, les plus anciennes lignes ne sont plus montrées. */
export const LOG_KEEP = 500;

/**
 * Les lignes servies par `/journal`, réduites à ce que l'écran lit, dans l'ordre de leur rang (stable). Une ligne sans
 * phrase servie n'est pas écrite, ni une ligne refusée (ADR 0834) ; une réponse refusée rend `null` (l'écran garde ce
 * qu'il tenait).
 */
export function journalOf(body) {
    if (!body || body.success === false || !Array.isArray(body.data)) {
        return null;
    }

    return body.data
        .filter((line) => typeof line?.text === 'string' && line.text !== '' && Number.isInteger(line.sequence)
            && line.outcome !== 'refused')
        .map((line, index) => ({
            sequence: line.sequence,
            seat: Number.isInteger(line.seat) ? line.seat : null,
            name: nameOf(line.name),
            turn: Number.isInteger(line.turn) ? line.turn : null,
            text: line.text,
            outcome: typeof line.outcome === 'string' ? line.outcome : null,
            masked: line.masked === true,
            ...(line.search ? { search: line.search } : {}),
            index,
        }))
        .sort((a, b) => a.sequence - b.sequence || a.index - b.index)
        .map(({ index, ...line }) => line);
}

/** Le nom servi d'un siège, ou `null` : jamais composé ici. */
function nameOf(name) {
    return typeof name === 'string' && name !== '' ? name : null;
}

/**
 * Les lignes des pas imposés servies par la projection (`journalSteps`, ADR 0835) : `{sequence, seat, name, turn,
 * text, outcome: null, masked: false, imposed: true}`, le texte celui que le serveur sert.
 *
 * @param {object|null} model le modèle de `readBoard()`
 */
export function stepLinesOf(model) {
    const steps = Array.isArray(model?.journalSteps) ? model.journalSteps : [];

    return steps.filter((line) => typeof line?.text === 'string' && line.text !== '' && Number.isInteger(line.sequence))
        .map((line) => ({ sequence: line.sequence, seat: Number.isInteger(line.seat) ? line.seat : null,
            name: nameOf(line.name), turn: Number.isInteger(line.turn) ? line.turn : null, text: line.text,
            outcome: null, masked: false, imposed: true }));
}

/** Les lignes du journal et celles des pas imposés, rangées par rang (une décision avant un pas du même rang). */
export function mergedLines(journal, imposed) {
    return [...journal, ...imposed].map((line, index) => ({ line, index }))
        .sort((a, b) => a.line.sequence - b.line.sequence || a.index - b.index).map(({ line }) => line);
}

/** Les lignes que l'écran montre au rang qu'il a peint : aucune d'un rang qu'il n'a pas encore atteint. */
export function shownAt(lines, sequence) {
    return Number.isInteger(sequence) ? lines.filter((line) => line.sequence <= sequence) : lines;
}

/** La colonne du tour d'une ligne : « T6 », ou « — » sans tour (la mise en place, tour 0), comme One Piece. */
function turnOf(line, t) {
    return line.turn !== null && line.turn > 0 ? say(t, 'log.turn', { n: line.turn }) : say(t, 'log.turn_none');
}

/**
 * Une ligne de l'épreuve : `<li><span>T6</span><span data-seat="p1">Nom</span><span>phrase</span></li>`, le nom servi
 * du siège (ADR 0836) ; `fresh`, la première ligne d'un tour neuf, porte le trait (`cp-log__newturn`).
 */
function lineHtml(line, turn, fresh, model, t) {
    const side = line.seat === null ? null : sideOf(model, line.seat);
    const name = escape(line.name ?? '');
    const title = name === '' ? '' : ` title="${name}"`;
    const who = side === null ? `<span${title}>${name}</span>` : `<span data-seat="${side}"${title}>${name}</span>`;
    const marks = ` data-sequence="${line.sequence}"`
        + (line.outcome ? ` data-outcome="${escape(line.outcome)}"` : '') + (line.masked ? ' data-masked' : '')
        + (line.imposed ? ' data-imposed' : '') + (fresh ? ' class="cp-log__newturn"' : '');

    return `<li${marks}><span>${turn}</span>${who}<span>${escape(line.text)}</span>${searchHtml(line.search, t)}</li>`;
}

/**
 * Le contenu de la liste `cp-log` : les lignes montrées au rang peint, dans l'ordre servi, les `LOG_KEEP` dernières.
 * Le trait de nouveau tour suit la règle de One Piece : une ligne dont le tour écrit diffère de celui de la ligne
 * d'avant, jamais la première — si bien qu'une ligne ajoutée ne change jamais le balisage de celles d'avant.
 */
export function logHtml(lines, model, t) {
    if (!model) {
        return '';
    }
    let previous = null;

    return shownAt(lines, model.sequence).slice(-LOG_KEEP).map((line) => {
        const turn = turnOf(line, t);
        const fresh = previous !== null && previous !== turn;
        previous = turn;

        return lineHtml(line, turn, fresh, model, t);
    }).join('');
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

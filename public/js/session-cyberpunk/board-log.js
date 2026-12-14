/*
 * LE JOURNAL À L'ÉCRAN — cyberpunk E9/5.24, ADR 0730, ADR 0823. Deux moitiés : des fonctions PURES (lire la réponse de
 * `GET /api/sessions/{id}/journal`, écrire ses lignes), éprouvées par `tests/js/unit/session-cyberpunk-log.test.js`, et
 * le lecteur de la route (la relire sans empiler les demandes) ; la pose sur la liste est `board-log-panel.js`.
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
 * E9/5.25.1 (ADR 0823) : les pas qui piochent, tirés de la projection et non du journal. Un pas imposé qui sert son
 * libellé (`step.label`, « Pioche 1 », servi sur `shuffle_and_draw`, `mulligan_redraw`, `draw` et la résolution d'une
 * instruction `draw`, la même phrase pour les deux sièges : un compte, jamais une carte) devient une ligne de l'écran
 * au rang du pas (`projection.sequence`), son siège celui de `step.drawn` quand un seul siège pioche, son tour celui de
 * la projection (`imposedLineOf()`) ; l'écran la range entre les lignes du journal par son rang (`mergedLines()`) et
 * ne l'écrit pas autrement qu'une décision. Elle ne vit que dans la page qui a vu passer le pas : un journal rechargé
 * ne montre que les décisions (ADR 0823). La marque `is-key` de l'épreuve, qu'aucune clef servie ne fonde, n'est pas
 * posée.
 *
 * E9/5.24.1 (ADR 0832, les spécifications du journal de One Piece, réécrites ici sans rien en importer, ADR 0064) : une
 * ligne sans tour (la mise en place) écrit « — » dans la colonne du tour (`log.turn_none`, le « — » de `logLine()` du
 * plateau One Piece) ; la première ligne d'un tour neuf porte le trait de nouveau tour (`cp-log__newturn`), par la règle
 * de One Piece — le tour écrit diffère de celui de la ligne d'avant, jamais la première ligne ; seules les `LOG_KEEP`
 * dernières lignes sont montrées, le plafond de One Piece. Le défilement, le bouton « ↓ N nouveaux » et l'entrée d'une
 * ligne neuve sont dans `board-log-panel.js`.
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/** Le plafond du journal de One Piece (`LOG_KEEP`) : au-delà, les plus anciennes lignes ne sont plus montrées. */
export const LOG_KEEP = 500;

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

/** Les pas imposés que l'écran ajoute au journal (ADR 0823) : ceux qui piochent. */
const DRAW_STEPS = ['shuffle_and_draw', 'mulligan_redraw', 'draw', 'resolve_instruction'];

/**
 * La ligne de l'écran d'un pas imposé qui pioche et sert son libellé, ou `null` : `{sequence, seat, turn, text,
 * outcome: null, masked: false, imposed: true}`, le texte celui que le serveur sert (`step.label`).
 *
 * @param {object|null} model le modèle de `readBoard()`
 */
export function imposedLineOf(model) {
    const step = model?.step;
    if (step?.kind !== 'imposed' || !DRAW_STEPS.includes(step.step) || typeof step.label !== 'string'
        || step.label === '' || !Number.isInteger(model.sequence)) {
        return null;
    }
    const drawn = Array.isArray(step.drawn) ? step.drawn : [];
    const seat = drawn.length === 1 && Number.isInteger(drawn[0]?.seat) ? drawn[0].seat : null;

    return { sequence: model.sequence, seat, turn: Number.isInteger(model.turn) ? model.turn : null, text: step.label,
        outcome: null, masked: false, imposed: true };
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
 * Une ligne de l'épreuve : `<li><span>T6</span><span data-seat="p1">Vous</span><span>phrase</span></li>` ; `fresh`, la
 * première ligne d'un tour neuf, porte le trait (`cp-log__newturn`).
 */
function lineHtml(line, turn, fresh, model, t) {
    const side = line.seat === null ? null : sideOf(model, line.seat);
    const who = side === null ? '<span></span>' : `<span data-seat="${side}">${say(t, `log.${side}`)}</span>`;
    const marks = ` data-sequence="${line.sequence}"`
        + (line.outcome ? ` data-outcome="${escape(line.outcome)}"` : '') + (line.masked ? ' data-masked' : '')
        + (line.imposed ? ' data-imposed' : '') + (fresh ? ' class="cp-log__newturn"' : '');

    return `<li${marks}><span>${turn}</span>${who}<span>${escape(line.text)}</span></li>`;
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

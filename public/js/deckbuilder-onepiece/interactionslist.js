/*
 * What the « Interactions » tab says beside its drawing (one-piece E8/5.2) — pure, no DOM.
 *
 * - the STATE of a served graph: measured with keys, measured without a key, or not measured (with the server's
 *   reason, as `OnePieceCompiledKnowledge` gives it);
 * - the LEGEND, its family « against the opponent » and its mark « Your opponent can also fill it » under the words the
 *   server serves (ADR 0615, ADR 0616), and only when the deck has them;
 * - the LIST: the same served information without a drawing, one entry per key under its family, every card named
 *   (never folded), each with its copies, each demand with the text it prints;
 * - what is SET ASIDE: the demands that are no edge, grouped by the reason the server states in clear
 *   (`reasonLabel`), and the numbers the compiler does not read whole, with their state.
 *
 * Every label of a key, a family, a rule or a reason is the served one: nothing here composes a reading of a card.
 */

import { cardTitle } from './interactionsfold.js';

/** The three states of a served graph; a refusal (`422`) never reaches here, it has no graph. */
export function graphState(payload) {
    if (payload.status === 'not_measured') {
        return { state: 'not-measured', text: `Not measured — ${payload.reason}` };
    }
    if ((payload.keys || []).length === 0) {
        return { state: 'empty', text: 'No interaction key: no card of this deck demands what a card of the deck or '
            + 'a rule provides.' };
    }

    return { state: 'ready', text: null };
}

/** The legend of THIS graph: the kinds always, the opponent family and the mark only when the deck has them. */
export function legendView(payload) {
    const opponent = (payload.families || []).find((family) => family.opponent);
    const marked = (payload.keys || []).find((key) => key.mark);
    const items = [
        { kind: 'card', label: 'Card of the deck, ×copies' },
        { kind: 'card', leader: true, label: '◆ The Leader' },
        { kind: 'key', label: 'Key: what a card demands' },
        { kind: 'rule', label: 'Rule that provides a key — its page' },
        { kind: 'group', label: 'Group of cards — click to unfold' },
    ];
    if (opponent) {
        items.push({ kind: 'key', opponent: true, label: `⚔ Key: ${opponent.label}` });
    }
    if (marked) {
        items.push({ kind: 'key', mark: marked.mark, label: `⇄ Key: ${marked.mark}` });
    }
    items.push({ edge: 'provides', label: 'provides →' }, { edge: 'demands', label: '→ demanded by' });

    return items;
}

function namesOf(payload) {
    const names = new Map();
    (payload.cards || []).forEach((card) => names.set(`card:${card.number}`, { kind: 'card',
        name: card.name || card.number, number: card.number, path: card.path || null, preview: card.preview || null,
        copies: card.leader ? 'Leader' : `×${card.copies}`, title: cardTitle(card) }));
    (payload.rules || []).forEach((rule) => names.set(`rule:${rule.number}`, { kind: 'rule',
        name: `rule ${rule.number}`, number: rule.number, path: rule.path || null, title: rule.label }));

    return names;
}

function entry(names, edge) {
    const id = edge.by === 'rule' ? `rule:${edge.node}` : `card:${edge.node}`;
    const known = names.get(id) || { kind: 'card', name: edge.node, number: edge.node, path: null, preview: null };

    return { id, ...known, printed: (edge.sites || []).map((site) => site.printed).filter(Boolean) };
}

/** The graph without a drawing: per served family, its keys in the served order, every provider and demander. */
export function listView(payload) {
    const names = namesOf(payload);
    const families = (payload.families || []).map((family) => ({ id: family.id, label: family.label,
        opponent: Boolean(family.opponent), keys: [] }));
    const byId = new Map(families.map((family) => [family.id, family]));
    (payload.keys || []).forEach((key) => {
        let family = byId.get(key.family);
        if (!family) {
            family = { id: key.family, label: key.family, opponent: false, keys: [] };
            byId.set(key.family, family);
            families.push(family);
        }
        family.keys.push({ id: key.id, label: key.label, mark: key.mark || null,
            providers: (key.providers || []).map((edge) => entry(names, edge)),
            demanders: (key.demanders || []).map((edge) => entry(names, edge)) });
    });

    return families.filter((family) => family.keys.length > 0);
}

/** What is not an edge: per served reason, in the served order, each with its card and what it prints. */
export function asideView(payload) {
    const names = namesOf(payload);
    const reasons = [];
    const byReason = new Map();
    (payload.aside || []).forEach((row) => {
        if (!byReason.has(row.reason)) {
            const group = { reason: row.reason, label: row.reasonLabel || row.reason, rows: [] };
            byReason.set(row.reason, group);
            reasons.push(group);
        }
        const card = names.get(`card:${row.number}`);
        byReason.get(row.reason).rows.push({ number: row.number, name: card ? card.name : row.number,
            path: card ? card.path : null, preview: card ? card.preview : null, label: row.label || null,
            printed: row.printed || null });
    });
    const outside = (payload.outside || []).map((row) => {
        const card = names.get(`card:${row.number}`);
        return { number: row.number, name: card ? card.name : row.number, state: row.state,
            path: card ? card.path : null, preview: card ? card.preview : null };
    });

    return { reasons, outside };
}

/*
 * The DOM of the « Interactions » tab around its drawing (one-piece E8/5.2): the legend, the list without a drawing
 * and what is set aside — each a node built from the pure views of `interactionslist.js`. Everything served goes
 * through `textContent`; a card is a link to its page, marked for the platform's preview like the drawing's.
 */

import { markPreview, swatch } from './interactionssvg.js';

export const GESTURES = 'Click a card: its page · click a rule: its page · click a group: unfold or fold · '
    + 'right-click a node: isolate its paths · Escape or a click on the background: the whole graph.';

export function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== undefined && text !== null) {
        node.textContent = text;
    }

    return node;
}

function link(entry) {
    if (!entry.path) {
        return el('span', null, entry.name);
    }
    const anchor = el('a', null, entry.name);
    anchor.href = entry.path;
    anchor.target = '_blank';
    anchor.rel = 'noopener';
    if (entry.title) {
        anchor.title = entry.title;
    }
    if (entry.kind !== 'rule') {
        markPreview(anchor, entry.preview, entry.name);
    }

    return anchor;
}

export function legendNode(items) {
    const box = el('div', 'rb-op-graph__legend small');
    box.dataset.interactionsLegend = '1';
    const list = el('ul', 'list-unstyled d-flex flex-wrap gap-3 mb-1');
    items.forEach((item) => {
        const entry = el('li', 'd-flex align-items-center gap-1');
        entry.append(swatch(item), el('span', null, item.label));
        list.append(entry);
    });
    box.append(list, el('p', 'text-body-secondary mb-2', GESTURES));

    return box;
}

function ends(title, entries) {
    const line = el('div', 'small');
    line.append(el('span', 'text-body-secondary', `${title}: `));
    const list = el('ul', 'mb-1 ps-3');
    entries.forEach((entry) => {
        const item = el('li');
        item.dataset.end = entry.id;
        item.append(link(entry));
        if (entry.copies) {
            item.append(document.createTextNode(` ${entry.copies}`));
        }
        entry.printed.forEach((text) => item.append(el('span', 'text-body-secondary', ` — « ${text} »`)));
        list.append(item);
    });
    line.append(list);

    return line;
}

/** The graph without a drawing: a folded section per family, one foldable entry per key. */
export function listNode(families) {
    const box = el('details', 'rb-op-graph__list mt-3');
    box.dataset.interactionsList = '1';
    const count = families.reduce((n, family) => n + family.keys.length, 0);
    box.append(el('summary', 'rb-hud-title', `As a list (${count} keys)`));
    families.forEach((family) => {
        const section = el('section', 'mt-2');
        section.dataset.family = family.id;
        section.append(el('h4', 'rb-label', family.opponent ? `⚔ ${family.label}` : family.label));
        family.keys.forEach((key) => {
            const entry = el('details', 'rb-op-graph__listkey');
            entry.dataset.key = key.id;
            const summary = el('summary', null, key.label);
            if (key.mark) {
                summary.append(el('span', 'ms-2 small text-body-secondary', `⇄ ${key.mark}`));
            }
            entry.append(summary, ends('Provided by', key.providers), ends('Demanded by', key.demanders));
            section.append(entry);
        });
        box.append(section);
    });

    return box;
}

function asidePart(attribute, title, rows, write) {
    const part = el('section', 'mb-2');
    part.dataset[attribute] = '1';
    part.append(el('h4', 'rb-hud-title', `${title} (${rows.length})`));
    const list = el('ul', 'small mb-0 ps-3');
    rows.forEach((row) => list.append(write(row)));
    part.append(list);

    return part;
}

/** What the drawing leaves out, in clear: each served reason, then the numbers outside the graph. */
export function asideNode(view) {
    const box = el('div', 'mt-3');
    box.dataset.interactionsAside = '1';
    view.reasons.forEach((group) => {
        const part = asidePart('interactionsReason', group.label, group.rows, (row) => {
            const item = el('li');
            item.dataset.number = row.number;
            item.append(link({ ...row, kind: 'card' }));
            const said = [row.label, row.printed ? `« ${row.printed} »` : null].filter(Boolean).join(' — ');
            item.append(document.createTextNode(` (${row.number})${said ? ` — ${said}` : ''}`));
            return item;
        });
        part.dataset.reason = group.reason;
        box.append(part);
    });
    if (view.outside.length > 0) {
        box.append(asidePart('interactionsOutside', 'Outside the graph: not read whole by the compiler', view.outside,
            (row) => {
                const item = el('li');
                item.dataset.number = row.number;
                item.append(link({ ...row, kind: 'card' }), document.createTextNode(` (${row.number}) — ${row.state}`));
                return item;
            }));
    }

    return box;
}

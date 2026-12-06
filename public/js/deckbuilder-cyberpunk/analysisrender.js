/*
 * The analysis drawer's blocks drawn as DOM (cyberpunk E5/5.1). Everything the server sent is written by
 * `textContent`, never by `innerHTML` (`deckbuilder/dom.js`). A value is the served value; its rank over its
 * denominator sits beside it, the corpus range in its title — no colour says good or bad. A card's name links to its
 * page and opens its preview on a plain click (cyberpunk E5/5.7, `preview.js`).
 */

import { markPreview } from './preview.js';

const MARKS = Object.freeze({ pass: '✓', fail: '✕', open: '!' });

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== undefined && text !== null) {
        node.textContent = text;
    }

    return node;
}

function ruleLink(rule, ctx) {
    const link = el('a', 'rb-cp-analysis__rule', rule);
    link.href = ctx.rulesPattern.replace('__RULE__', encodeURIComponent(rule));

    return link;
}

const OUTSIDE = 'outside the corpus';

/** The served value; a probability shown as a percentage keeps its served form in its title (cyberpunk E5/5.6). */
function valueSpan(cell) {
    const value = el('span', 'rb-cp-analysis__value', cell.text);
    if (cell.exact) {
        value.title = `served value: ${cell.exact}`;
        value.dataset.exact = cell.exact;
    }

    return value;
}

/**
 * A value and, when the server situated it, its rank — the range in the title. A rank every deck shares is not shown
 * (`flat`); a value outside the range of the corpus carries a visible mark, not only a title.
 */
function valueCell(tag, cell) {
    const node = el(tag, 'rb-num');
    node.append(valueSpan(cell));
    if (cell.position && cell.position.flat) {
        node.dataset.flat = '1';
        node.title = `Every deck of the baseline has this value (${cell.position.range}).`;
    } else if (cell.position) {
        const rank = el('span', 'rb-cp-analysis__rank', cell.position.rank);
        rank.title = cell.position.title;
        node.append(rank);
        node.dataset.rank = cell.position.rank;
    }
    if (cell.position && cell.position.outside) {
        node.dataset.outside = '1';
        node.append(el('span', 'rb-cp-analysis__outside', OUTSIDE));
    }

    return node;
}

/** A card's name, linked to the page of its default printing when the answer's `cards` table names it. */
function cardName(cardId, name, ctx) {
    const entry = cardId && ctx.cards ? ctx.cards[cardId] : null;
    if (!entry || !entry.path) {
        return el('span', null, name);
    }
    const link = el('a', null, name || entry.name);
    link.href = entry.path;
    link.dataset.cardLink = cardId;
    markPreview(link, entry.preview, entry.name);

    return link;
}

function cardList(cards, ctx) {
    const list = el('ul', 'rb-cp-analysis__cards list-unstyled small mb-0');
    cards.forEach((card) => {
        const item = el('li');
        item.append(cardName(card.card_id, card.name, ctx));
        if (card.copies !== undefined) {
            item.append(document.createTextNode(` ×${card.copies}`));
        }
        list.append(item);
    });

    return list;
}

function tableShell(title, head) {
    const wrap = el('div', 'table-responsive rb-cp-analysis__table');
    const table = el('table', 'table table-sm rb-table mb-0');
    if (title) {
        table.append(el('caption', null, title));
    }
    const row = el('tr');
    head.forEach((text) => row.append(el('th', null, text)));
    const thead = el('thead');
    thead.append(row);
    const tbody = el('tbody');
    table.append(thead, tbody);
    wrap.append(table);

    return { wrap, tbody };
}

function rowLabel(row, ctx) {
    const cell = el('th', 'rb-cp-analysis__label');
    cell.scope = 'row';
    const cards = [...(row.cards || []), ...(row.legends || [])];
    if (cards.length) {
        const details = el('details');
        details.append(el('summary', null, row.label), cardList(cards, ctx));
        cell.append(details);
    } else {
        cell.append(el('span', null, row.label));
    }
    (row.notes || []).forEach((note) => cell.append(el('div', 'small text-body-secondary', note)));

    return cell;
}

function drawTurns(block, ctx) {
    const box = el('div', 'rb-cp-analysis__block');
    const { wrap, tbody } = tableShell(block.title, ['', 'Copies', ...block.turns.map((turn) => `T${turn}`)]);
    wrap.classList.add('rb-cp-analysis__turns');
    let hidden = 0;
    block.rows.forEach((row) => {
        const tr = el('tr');
        tr.dataset.row = row.label;
        if (row.sub) {
            tr.className = 'rb-cp-analysis__sub';
        }
        const label = rowLabel(row, ctx);
        if (row.rule) {
            const rule = el('div', 'small');
            rule.append(ruleLink(row.rule, ctx));
            label.append(rule);
        }
        tr.append(label, row.copies ? valueCell('td', row.copies) : el('td'));
        if (row.reason) {
            const reason = el('td', 'small text-body-secondary', `No probability: ${row.reason}`);
            reason.colSpan = Math.max(1, block.turns.length);
            tr.append(reason);
        } else {
            row.cells.forEach((cell) => tr.append(valueCell('td', cell)));
        }
        if (block.hideZero && row.zero) {
            tr.dataset.zero = '1';
            tr.hidden = true;
            hidden += 1;
        }
        tbody.append(tr);
    });
    box.append(wrap);
    if (hidden > 0) {
        box.append(zeroToggle(box, hidden));
    }

    return box;
}

function zeroToggle(box, count) {
    const button = el('button', 'btn btn-link btn-sm px-0', `Show the ${count} rows at zero`);
    button.type = 'button';
    button.dataset.zeroToggle = '1';
    button.addEventListener('click', () => {
        const show = button.dataset.shown !== '1';
        box.querySelectorAll('tr[data-zero]').forEach((tr) => {
            tr.hidden = !show;
        });
        button.dataset.shown = show ? '1' : '0';
        button.textContent = show ? `Hide the ${count} rows at zero` : `Show the ${count} rows at zero`;
    });

    return button;
}

function drawFacts(block) {
    const { wrap, tbody } = tableShell(block.title, ['', 'Value', 'Rank', 'Corpus']);
    block.rows.forEach((row) => {
        const tr = el('tr');
        const label = el('th', 'rb-cp-analysis__label', row.label);
        label.scope = 'row';
        const value = el('td', 'rb-num');
        value.append(valueSpan(row));
        const flat = row.position && row.position.flat;
        const rank = el('td', 'rb-num rb-cp-analysis__rank', row.position && !flat ? row.position.rank : '');
        if (row.position && row.position.outside) {
            tr.dataset.outside = '1';
            rank.append(el('span', 'rb-cp-analysis__outside', OUTSIDE));
        }
        if (flat) {
            tr.dataset.flat = '1';
        }
        tr.append(label, value, rank);
        tr.append(el('td', 'small text-body-secondary', row.position
            ? `${flat ? 'every deck: ' : ''}${row.position.range}` : ''));
        tbody.append(tr);
    });

    return wrap;
}

function drawTable(block, ctx) {
    const { wrap, tbody } = tableShell(block.title, [block.corner || '', ...block.columns]);
    block.rows.forEach((row) => {
        const tr = el('tr');
        const label = el('th', 'rb-cp-analysis__label');
        label.scope = 'row';
        label.append(row.cardId ? cardName(row.cardId, row.label, ctx) : document.createTextNode(row.label));
        tr.append(label);
        row.cells.forEach((cell) => tr.append(valueCell('td', cell)));
        tbody.append(tr);
    });

    return wrap;
}

function drawChecks(block, ctx) {
    const box = el('div', 'rb-legality');
    block.rows.forEach((check) => {
        const row = el('div', `rb-legality__row${check.status === 'fail' ? ' rb-legality__row--fail' : ''}`
            + `${check.status === 'open' ? ' rb-legality__row--warn' : ''}`);
        row.dataset.status = check.status;
        row.append(el('span', 'rb-legality__mark', MARKS[check.status] || '?'), el('span', null, check.label));
        if (check.rule) {
            const link = ruleLink(check.rule, ctx);
            link.className = 'rb-legality__rule';
            row.append(link);
        }
        box.append(row);
    });

    return box;
}

const DRAW = {
    facts: (block) => drawFacts(block),
    turns: drawTurns,
    table: drawTable,
    checks: drawChecks,
    cards: (block, ctx) => {
        const box = el('div', 'rb-cp-analysis__block');
        box.append(el('div', 'small text-body-secondary', block.title), cardList(block.cards, ctx));

        return box;
    },
    note: (block) => {
        const box = el('div', 'rb-cp-analysis__block');
        if (block.title) {
            box.append(el('div', 'rb-hud-title', block.title));
        }
        box.append(el('p', 'small text-body-secondary mb-2', block.text));

        return box;
    },
    pair: (block, ctx) => {
        const box = el('div', 'rb-cp-analysis__pair');
        block.items.forEach((blocks) => {
            const column = el('div');
            blocks.forEach((inner) => column.append(drawBlock(inner, ctx)));
            box.append(column);
        });

        return box;
    },
    section: (block, ctx) => {
        const box = el('div', 'rb-cp-analysis__block');
        box.append(el('div', 'rb-hud-title', block.title));
        block.blocks.forEach((inner) => box.append(drawBlock(inner, ctx)));

        return box;
    },
};

export function drawBlock(block, ctx) {
    const draw = DRAW[block.kind];

    return draw ? draw(block, ctx) : el('p', 'small', `(${block.kind})`);
}

/** The rules and assumptions of a KPI, read on demand. */
function drawGrounds(grounds, ctx) {
    const details = el('details', 'rb-cp-analysis__grounds small');
    details.append(el('summary', null, `Rules (${grounds.rules.length}) · Assumptions (${grounds.assumptions.length})`));
    const rules = el('div', 'd-flex flex-wrap gap-2');
    grounds.rules.forEach((rule) => rules.append(ruleLink(rule.rule, ctx)));
    details.append(rules);
    const list = el('ul', 'mb-0 ps-3');
    grounds.assumptions.forEach((assumption) => list.append(el('li', null, `${assumption.label} (${assumption.id})`)));
    details.append(list);

    return details;
}

/** A tab's sections, each KPI under its title. */
export function drawSections(panel, sections, ctx) {
    sections.forEach((section) => {
        const node = el('section', 'rb-cp-analysis__kpi');
        node.dataset.kpi = section.id;
        node.append(el('h3', 'rb-hud-title', section.title), drawGrounds(section.grounds, ctx));
        if (section.unsituated > 0) {
            node.append(el('p', 'small text-body-secondary mb-1',
                `${section.unsituated} value(s) of this KPI are not in the baseline.`));
        }
        section.blocks.forEach((block) => node.append(drawBlock(block, ctx)));
        panel.append(node);
    });
}

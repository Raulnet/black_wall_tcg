/*
 * The DOM of the One Piece deck builder, written from the view models of `view.js` — and nothing else.
 *
 * Nothing that comes from the server is inserted as HTML: a card name is data, written by `textContent` (the
 * rule `public/js/deckbuilder/dom.js` states for the other builder). Every node carries the `data-*` hook the
 * listeners of `index.js` read; no handler is attached here, so a re-render never stacks listeners.
 *
 * The classes are those of the theme (`.rb-card-tile`, `.rb-deckgroup`, `.rb-legality`, `.rb-legend-card`,
 * `.rb-meter`, `.rb-bars`, `.rb-decktext`, `.rb-ruleref`) and of `public/css/deck-build-op.css` (`.rb-quota`,
 * `.rb-buildline`, `.rb-buildcount`, `.rb-verdict`, `.rb-leaderslot--empty`, `.rb-minibars`, `.rb-op-hex`).
 */

import { clear } from '../deckbuilder/dom.js';

export function el(tag, className = '', text = null) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== null && text !== undefined) {
        node.textContent = String(text);
    }

    return node;
}

/** A rule chip that leads to the rule, or the `§20` mention as plain text (no rule to open). */
export function ruleChip(rule, rulesUrl, className = 'rb-ruleref') {
    if (!rule || rule.startsWith('§') || !rulesUrl) {
        return el('span', className, rule);
    }
    const link = el('a', className, rule);
    link.href = rulesUrl.replace('__RULE__', encodeURIComponent(rule));

    return link;
}

/** A colour: the hexagon (fixed sectors, 2.3.3.1) and its name — the name carries the information (§17). */
export function colourNode(colour, tag = 'span') {
    const node = el(tag, 'rb-op-color');
    const hex = el('span', `rb-op-hex has-${colour.value}`);
    hex.setAttribute('aria-hidden', 'true');
    node.append(hex, document.createTextNode(colour.label));

    return node;
}

/** `− n / max +`, both buttons always in the DOM (§15.2). */
export function quotaNode(quota) {
    const classes = ['rb-quota', quota.full ? 'is-full' : '', quota.over ? 'is-over' : ''].filter(Boolean);
    const node = el('span', classes.join(' '));
    node.dataset.quota = '';

    const minus = stepButton('-1', '−', 'Remove one', !quota.canRemove);
    const plus = stepButton('1', '+', 'Add one', !quota.canAdd);
    if (quota.addTitle) {
        plus.title = quota.addTitle;
    }

    const count = el('span', 'rb-quota__n', quota.quantity);
    count.dataset.quantity = String(quota.quantity);
    count.append(el('small', '', ` / ${quota.max}`));

    node.append(minus, count, plus);

    return node;
}

function stepButton(step, text, label, disabled) {
    const button = el('button', 'btn btn-secondary btn-sm rb-btn-icon', text);
    button.type = 'button';
    button.dataset.step = step;
    button.setAttribute('aria-label', label);
    button.disabled = disabled;

    return button;
}

/** The art of a tile or of the Leader: the image when the server names one, the number otherwise. */
function artNode(view, className) {
    // The number is always there, UNDER the image: an image that never arrives (not mirrored, no network) leaves
    // the placeholder of the design rather than an empty frame.
    const art = el('div', `${className} rb-card-tile__ph rb-op-art`, view.number);
    if (view.image) {
        const image = el('img', 'rb-op-art__img');
        image.src = view.image;
        image.alt = view.name;
        image.loading = 'lazy';
        image.addEventListener('error', () => image.remove(), { once: true });
        art.append(image);
    }

    return art;
}

/** A tile: catalogue entry or deck line — number and step under the image, nothing on the art (spec §3). */
export function tileNode(view) {
    const tile = el('div', `rb-card-tile${view.inDeck ? ' is-indeck' : ''}`);
    tile.dataset.number = view.number;
    tile.dataset.tile = '';

    const bar = el('span', 'rb-card-tile__bar d-block');
    bar.append(el('span', 'rb-card-tile__name', view.name));

    const build = el('span', 'rb-card-tile__build');
    build.append(el('span', 'rb-card-tile__id', view.number));
    build.append(view.choosing ? chooseButton(view) : quotaNode(view.quota));

    tile.append(artNode(view, 'rb-card-tile__art'), bar, build);

    return tile;
}

function chooseButton(view) {
    const button = el('button', 'btn btn-secondary btn-sm', view.current ? 'Current' : 'Choose');
    button.type = 'button';
    button.dataset.choose = view.number;
    button.disabled = !view.canChoose;
    button.setAttribute('aria-label', `Choose ${view.name} as Leader`);

    return button;
}

/** A row of the catalogue's Table view. */
export function rowNode(view) {
    const row = el('tr');
    row.dataset.number = view.number;
    row.append(
        el('td', 'rb-num', view.number),
        el('td', '', view.name),
        el('td', '', view.category),
    );
    const colours = el('td');
    view.colours.forEach((colour) => colours.append(colourNode(colour), document.createTextNode(' ')));
    row.append(colours, el('td', 'rb-num', view.cost), el('td', 'rb-num', view.power), el('td', 'rb-num', view.counter));
    const action = el('td');
    action.append(view.choosing ? chooseButton(view) : quotaNode(view.quota));
    row.append(action);

    return row;
}

/** One line of the deck panel, with its notes (printed phrase of a listed card, printings summed). */
export function lineNodes(view) {
    const classes = ['rb-buildline', view.failing ? 'is-failing' : '', view.flagged ? 'is-flagged' : ''];
    const line = el('div', classes.filter(Boolean).join(' '));
    line.dataset.line = view.number;
    line.dataset.number = view.number;
    line.tabIndex = -1;

    const name = el('span', 'rb-buildline__name', view.name);
    name.append(el('small', '', view.printings ? `${view.number} · ${view.printings}` : view.number));

    line.append(quotaNode(view.quota), el('span', 'rb-buildline__cost', view.cost), name,
        el('span', 'rb-buildline__ctr', view.counter));

    const nodes = [line];
    if (view.printed) {
        const note = el('small', 'd-block text-body-secondary px-2 mb-1', `« ${view.printed} » — check by hand`);
        note.dataset.printed = view.number;
        if (view.overrideRule) {
            note.append(document.createTextNode(` (${view.overrideRule})`));
        }
        nodes.push(note);
    }

    return nodes;
}

export function renderGroups(container, groups) {
    clear(container);
    groups.forEach((group) => {
        const section = el('section', 'rb-deckgroup mb-3');
        section.dataset.group = group.category;
        const head = el('div', 'rb-deckgroup__head');
        head.append(el('span', 'rb-deckgroup__name', group.label), el('span', 'rb-deckgroup__count', group.count));
        if (group.rule) {
            head.append(el('span', 'rb-deckgroup__rule', `rule ${group.rule}`));
        }
        section.append(head);
        if (group.lines.length === 0) {
            section.append(el('p', 'small text-body-secondary mb-0 px-2', 'No card yet.'));
        }
        group.lines.forEach((line) => section.append(...lineNodes(line)));
        container.append(section);
    });
}

export function renderDeckGrid(container, groups) {
    clear(container);
    groups.forEach((group) => group.lines.forEach((line) => {
        container.append(tileNode({ ...line, inDeck: true, choosing: false }));
    }));
}

/**
 * The Leader slot (spec §2): the card with its colours, Life, Power and number — or the empty step. While
 * « Change Leader » is open (`picking`), the Leader stays and the slot offers to keep it (E2/5.2.1).
 */
export function renderLeader(container, view, { writable, rulesUrl, picking = false }) {
    clear(container);
    if (view.empty) {
        const slot = el('div', 'rb-leaderslot--empty');
        slot.dataset.leaderEmpty = '';
        slot.append(el('span', 'rb-empty__title', 'Choose a Leader first'));
        const text = el('p', 'rb-empty__text mb-0',
            'Its colours decide which cards the deck may hold. The catalogue opens to the other categories once it is set. ');
        if (view.rule) {
            text.append(ruleChip(view.rule, rulesUrl));
        }
        slot.append(text);
        container.append(slot);

        return;
    }

    const card = el('div', 'rb-legend-card');
    card.dataset.leader = view.number;
    const body = el('div');
    body.append(el('span', 'rb-label', 'Leader'), el('span', 'rb-legend-card__name d-block', view.name));

    const meta = el('div', 'rb-leaderslot__meta mt-1');
    view.colours.forEach((colour) => meta.append(colourNode(colour)));
    meta.append(metaValue('Life', view.life), metaValue('Power', view.power), el('span', 'rb-num', view.number));
    body.append(meta);

    const why = el('small', 'd-block text-body-secondary mt-2', 'Its colours decide which cards the deck may hold');
    if (view.rule) {
        why.append(document.createTextNode(` — rule ${view.rule}`));
    }
    why.append(document.createTextNode('.'));
    body.append(why);

    if (view.printed) {
        const printed = el('small', 'd-block text-body-secondary mt-1', `« ${view.printed} » Not applied — check by hand`);
        printed.dataset.printed = view.number;
        if (view.overrideRule) {
            printed.append(document.createTextNode(` (${view.overrideRule})`));
        }
        body.append(printed);
    }

    if (writable && picking) {
        body.append(el('small', 'd-block mt-2', 'Choose the new Leader in the catalogue — this one stays until then.'));
        const keep = el('button', 'btn btn-secondary btn-sm mt-2', 'Keep current Leader');
        keep.type = 'button';
        keep.dataset.keepLeader = '';
        body.append(keep);
    } else if (writable) {
        const change = el('button', 'btn btn-secondary btn-sm mt-2', 'Change Leader');
        change.type = 'button';
        change.dataset.changeLeader = '';
        body.append(change);
    }

    card.append(artNode(view, 'rb-legend-card__art'), body);
    container.append(card);
}

function metaValue(label, value) {
    const node = el('span', '', `${label} `);
    node.append(el('b', '', value === null || value === undefined ? '—' : value));

    return node;
}

export function renderCounter(container, view) {
    container.querySelector('[data-count-n]').textContent = String(view.count);
    container.querySelector('[data-count-target]').textContent = ` / ${view.target}`;
    container.querySelector('[data-count-todo]').textContent = view.todo;
    const meter = container.querySelector('[role="meter"]');
    meter.setAttribute('aria-valuenow', String(view.count));
    meter.setAttribute('aria-valuemax', String(view.target));
    // A width that exists only once the count is known: no stylesheet can write it in advance (frontend.md).
    meter.querySelector('.rb-meter__fill').style.width = `${view.percent}%`;
}

/** The verdict line (spec §5.1): rail, sign and words, the failing culprits named and clickable. */
export function renderVerdict(container, view) {
    container.className = `rb-verdict rb-verdict--${view.modifier}`;
    container.dataset.state = view.modifier;
    container.querySelector('[data-verdict-mark]').textContent = view.mark;
    container.querySelector('[data-verdict-label]').textContent = view.title;

    const sub = container.querySelector('[data-verdict-sub]');
    clear(sub);
    if (view.sub) {
        sub.textContent = view.sub;
    }
    view.items.forEach((item, index) => {
        if (index > 0) {
            sub.append(document.createTextNode(' · '));
        }
        sub.append(document.createTextNode(item.text));
        appendCulprits(sub, item.culprits);
    });
}

function appendCulprits(node, culprits) {
    if (culprits.length === 0) {
        return;
    }
    node.append(document.createTextNode(': '));
    culprits.forEach((number, index) => {
        if (index > 0) {
            node.append(document.createTextNode(', '));
        }
        const link = el('button', 'btn btn-link btn-sm p-0 align-baseline rb-num', number);
        link.type = 'button';
        link.dataset.culprit = number;
        node.append(link);
    });
}

/** The checklist (spec §5.2), in the server's order, each row with its rule chip. */
export function renderChecklist(container, rows, rulesUrl) {
    clear(container);
    rows.forEach((row) => {
        const node = el('div', ['rb-legality__row', row.modifier].filter(Boolean).join(' '));
        node.dataset.check = row.subject;
        node.dataset.status = row.status;
        const mark = el('span', 'rb-legality__mark', row.mark);
        mark.setAttribute('aria-hidden', 'true');

        const text = el('span', '', row.label);
        appendCulprits(text, row.status === 'fail' ? row.culprits : []);
        if (row.shortfall) {
            text.append(el('small', 'd-block text-body-secondary', row.shortfall));
        }
        if (row.detail) {
            text.append(el('small', 'd-block text-body-secondary', row.detail));
        }

        node.append(mark, text, ruleChip(row.rule, rulesUrl, 'rb-legality__rule'));
        container.append(node);
    });
}

export function renderBars(container, bars) {
    const chart = container.querySelector('.rb-bars');
    const axis = container.querySelector('.rb-minibars__axis');
    clear(chart);
    clear(axis);
    bars.forEach((bar) => {
        const node = el('div', 'rb-bar');
        // Same reason as the meter: a height that only the counts give.
        node.style.height = `${bar.height}%`;
        node.title = `${bar.label}: ${bar.count}`;
        node.setAttribute('aria-label', `${bar.label}: ${bar.count}`);
        chart.append(node);
        axis.append(el('span', '', bar.label));
    });
}

export function renderColourButtons(container, buttons) {
    clear(container);
    buttons.forEach((button) => {
        const node = colourNode(button, 'button');
        node.type = 'button';
        node.dataset.filter = 'color';
        node.value = button.value;
        node.setAttribute('aria-pressed', button.pressed ? 'true' : 'false');
        node.disabled = button.disabled;
        container.append(node);
    });
}

/** A `<select>`'s options after its first one (« all », the template's), and its value. */
export function renderOptions(select, options, value) {
    while (select.options.length > 1) {
        select.remove(1);
    }
    options.forEach((option) => {
        const node = el('option', '', option.label);
        node.value = option.value;
        select.append(node);
    });
    select.value = value;
}

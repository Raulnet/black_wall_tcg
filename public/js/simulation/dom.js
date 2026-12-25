/*
 * Le DOM des écrans de campagnes : des nœuds, jamais d'`innerHTML` — un nom de deck est une donnée.
 */

import { number } from './read.js';

/** `el('td', { class: 'rb-num' }, 'texte', nœud)` ; un attribut `true` est posé vide, `false` ou `null` ne l'est pas. */
export function el(tag, attributes = {}, ...children) {
    const node = document.createElement(tag);
    for (const [name, value] of Object.entries(attributes)) {
        if (value !== false && value !== null && value !== undefined) {
            node.setAttribute(name, value === true ? '' : String(value));
        }
    }
    node.append(...children.flat().filter((child) => child !== null && child !== undefined));

    return node;
}

export function title(text) {
    return el('h2', { class: 'rb-hud-title mt-4' }, text);
}

export function note(...children) {
    return el('p', { class: 'text-body-secondary' }, ...children);
}

/** Une phrase, et la commande qu'elle demande. */
export function standingNote({ text, command = null }) {
    return command === null ? [text] : [`${text} `, el('code', {}, command), '.'];
}

/**
 * Une table du thème. `head` : des textes, ou `{text, num}` pour une colonne de nombres. `rows` : des tableaux de
 * cellules (texte ou nœud), la première étant l'en-tête de sa ligne.
 */
export function table(caption, head, rows) {
    const columns = head.map((column) => (typeof column === 'string' ? { text: column, num: false } : column));
    const line = (cells) => el('tr', {}, cells.map((cell, rank) => (rank === 0
        ? el('th', { scope: 'row', class: 'fw-normal align-middle' }, cell)
        : el('td', { class: columns[rank].num ? 'rb-num' : null }, cell))));

    return el('div', { class: 'rb-table-wrap rb-table-wrap--auto mb-3' }, el(
        'table',
        { class: 'table rb-table' },
        el('caption', { class: 'visually-hidden' }, caption),
        el('thead', {}, el('tr', {}, columns.map(({ text, num }) => (
            el('th', { scope: 'col', class: num ? 'rb-num' : null }, text)
        )))),
        el('tbody', {}, rows.length > 0 ? rows.map(line) : el('tr', {}, el(
            'td',
            { colspan: columns.length, class: 'text-body-secondary' },
            'Nothing was counted here.',
        ))),
    ));
}

/** La même, page par page : toutes les lignes sont atteignables, et leur nombre est écrit. */
export function pagedTable(caption, head, rows, cellsOf, size = 25) {
    const host = el('div', { 'data-paged': true });
    const show = (from) => {
        const turn = (label, to, off) => {
            const button = el('button', { type: 'button', class: 'btn btn-secondary btn-sm', disabled: off }, label);
            button.addEventListener('click', () => {
                show(to);
                // Le bouton cliqué n'existe plus : le focus passe à son remplaçant, ou à l'autre au bout de la liste.
                const again = [...host.querySelectorAll('button')];
                (again.find((other) => other.textContent === label && !other.disabled)
                    ?? again.find((other) => !other.disabled))?.focus();
            });

            return button;
        };
        const until = Math.min(from + size, rows.length);
        host.replaceChildren(
            table(caption, head, rows.slice(from, until).map(cellsOf)),
            rows.length <= size ? '' : el(
                'div',
                { class: 'd-flex gap-2 align-items-center mb-3' },
                turn('Previous', from - size, from === 0),
                turn('Next', from + size, until === rows.length),
                el('span', { class: 'rb-num', 'data-range': true },
                    `${number(from + 1)}–${number(until)} of ${number(rows.length)}`),
            ),
        );
    };
    show(0);

    return host;
}

/** Un bloc replié, dessiné à sa première ouverture : une synthèse pèse des mégaoctets. */
export function folded(summary, draw) {
    const block = el('details', { class: 'mb-3' }, el('summary', {}, summary));
    block.addEventListener('toggle', () => {
        if (block.open && block.children.length === 1) {
            block.append(el('div', { class: 'mt-2' }, draw()));
        }
    });

    return block;
}

/** Un choix parmi des `[valeur, libellé]`. */
export function picker(id, label, options, onChange) {
    const select = el('select', { class: 'form-select', id }, options.map(([value, text]) => (
        el('option', { value }, text)
    )));
    select.addEventListener('change', () => onChange(select.value));

    return el('div', { class: 'col-12 col-md-4' }, el('label', { class: 'form-label', for: id }, label), select);
}

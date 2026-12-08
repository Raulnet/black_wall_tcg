/*
 * What the e2e of the Cyberpunk deck sheet and of the builder's drawer hold of the Sankey of the interactions
 * (cyberpunk E7/5.2, ADR 0646, ADR 0651 to 0656) — the drawing read back against the block the page serves, never
 * against a frozen number (the compiler learns forms in parallel, ADR 0602).
 */

import { expect } from '@playwright/test';

/**
 * Bootstrap, the one third party `base.html.twig` loads from a CDN on every page (`.agent/frontend.md`): not the
 * Sankey's, which is served locally (ADR 0646).
 */
const BASE_CDN = /^https:\/\/cdn\.jsdelivr\.net\/npm\/bootstrap@/;

/** Records the console errors, every request to another host but the base's Bootstrap, and to `/interactions`. */
export function watchPage(page, origin) {
    const seen = { errors: [], foreign: [], graph: [] };
    page.on('console', (message) => {
        if (message.type() === 'error') {
            seen.errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => seen.errors.push(error.message));
    page.on('request', (request) => {
        const url = new URL(request.url());
        if (!['http:', 'https:'].includes(url.protocol)) {
            return;
        }
        if (url.host !== new URL(origin).host && !BASE_CDN.test(request.url())) {
            seen.foreign.push(request.url());
        }
        if (url.pathname.endsWith('/interactions')) {
            seen.graph.push(request.url());
        }
    });

    return seen;
}

/**
 * Reads the Sankey drawn in `view` against the block served before it: the columns, a card on both sides, a key
 * nothing provides, the dashes of a `printed` link and of a `text` one, the widths, the labels that overlap.
 */
export function readSankey(view) {
    return view.evaluate((place) => {
        let script = place.previousElementSibling;
        while (script && !script.matches('script[data-cp-sankey]')) {
            script = script.previousElementSibling;
        }
        const served = JSON.parse(script.textContent);
        const svg = place.querySelector('svg[role="img"]');
        const nodes = [...svg.querySelectorAll('[data-cp-node]')];
        const links = [...svg.querySelectorAll('path[data-cp-kind]')];
        const xOf = (node) => Number(node.querySelector('.rb-cp-sankey__bar').getAttribute('x'));
        const columns = [0, 1, 2].map((column) => nodes.filter((node) => node.dataset.cpColumn === String(column)));
        const cards = served.nodes.filter((node) => node.kind === 'card');
        const both = cards.filter((node) => node.column === 0)
            .find((left) => cards.some((right) => right.column === 2 && right.card === left.card));
        const unfed = served.nodes.find((node) => node.flag === 'unfed');
        const unfedNode = unfed ? svg.querySelector(`[data-cp-node="${CSS.escape(unfed.id)}"]`) : null;
        const printed = links.find((link) => link.dataset.cpKind === 'printed');
        const text = links.find((link) => link.dataset.cpKind === 'text');
        let overlaps = 0;
        columns.forEach((column) => {
            const boxes = column.flatMap((node) => [...node.querySelectorAll('text')].map((label) => label.getBBox()));
            boxes.forEach((a, i) => boxes.slice(i + 1).forEach((b) => {
                const rows = a.y < b.y + b.height - 1 && b.y < a.y + a.height - 1;
                if (rows && a.x < b.x + b.width && b.x < a.x + a.width) {
                    overlaps += 1;
                }
            }));
        });
        const right = Number(svg.getAttribute('width'));
        const outside = nodes.flatMap((node) => [...node.querySelectorAll('text')])
            .map((label) => label.getBBox()).filter((box) => box.x < 0 || box.x + box.width > right).length;

        return {
            label: svg.getAttribute('aria-label') === served.label,
            see: place.querySelector('[data-cp-sankey-see]').textContent === served.see,
            heads: [...svg.querySelectorAll('.rb-cp-sankey__head')].map((head) => head.textContent),
            served: [0, 1, 2].map((column) => served.nodes.filter((node) => node.column === column).length),
            drawn: columns.map((column) => column.length),
            xs: columns.map((column) => [...new Set(column.map(xOf))]),
            links: [served.links.length, links.length],
            widths: [...new Set(links.map((link) => link.getAttribute('stroke-width')))],
            both: both ? {
                card: both.card,
                left: Boolean(svg.querySelector(`[data-cp-node="${CSS.escape(both.id)}"]`)),
                right: Boolean(svg.querySelector(`[data-cp-node="${CSS.escape(`demands:${both.card}`)}"]`)),
            } : null,
            unfed: unfed ? {
                column: unfedNode.dataset.cpColumn,
                x: xOf(unfedNode),
                incoming: links.filter((link) => link.dataset.cpTarget === unfed.id).length,
                text: unfedNode.textContent,
                word: unfed.word,
            } : null,
            dashes: [printed ? getComputedStyle(printed).strokeDasharray : null,
                text ? getComputedStyle(text).strokeDasharray : null],
            legend: place.querySelector('.rb-cp-sankey__legend').textContent,
            height: Number(svg.getAttribute('height')),
            overlaps,
            outside,
        };
    });
}

/** What every Sankey drawn holds, whatever the list. */
export function expectSankey(measure) {
    expect(measure.label, 'the SVG carries the served label').toBe(true);
    expect(measure.see, 'the served sentence is under the Sankey').toBe(true);
    expect(measure.heads).toEqual(['the deck provides', 'keys', 'the deck demands']);
    expect(measure.drawn, 'every served node is drawn in its column').toEqual(measure.served);
    measure.xs.forEach((xs) => expect(xs, 'a column has one x').toHaveLength(1));
    expect(measure.xs[0][0]).toBeLessThan(measure.xs[1][0]);
    expect(measure.xs[1][0]).toBeLessThan(measure.xs[2][0]);
    expect(measure.links[1], 'every served link is drawn').toBe(measure.links[0]);
    expect(measure.widths, 'every link has the same width (ADR 0651)').toHaveLength(1);
    expect(measure.dashes[0], 'a printed link is dashed').not.toBe('none');
    expect(measure.dashes[1], 'a text link is not').toBe('none');
    expect(measure.legend).toContain('printed');
    expect(measure.legend).toContain('rule');
}

/** A card on both sides, a dashed printed link, and a key nothing provides in the middle with no link on its left. */
export function expectBothSidesAndUnfed(measure) {
    expect(measure.dashes[0], 'the list has a printed link, dashed').toMatch(/\d/);
    expect(measure.both, 'the list has a card that provides and demands').not.toBeNull();
    expect([measure.both.left, measure.both.right]).toEqual([true, true]);
    expect(measure.unfed, 'the list has a key nothing provides').not.toBeNull();
    expect(measure.unfed.column).toBe('1');
    expect(measure.unfed.x).toBe(measure.xs[1][0]);
    expect(measure.unfed.incoming).toBe(0);
    expect(measure.unfed.text).toContain('∅');
    expect(measure.unfed.text).toContain(measure.unfed.word);
}

/** The measure without the legend's text, for the log. */
export function logged(measure) {
    const { legend, ...rest } = measure;

    return JSON.stringify(rest);
}

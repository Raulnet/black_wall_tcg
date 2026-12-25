/* Deux campagnes côte à côte ; ce qui ne se compare pas est dit par l'API. */

import { ask } from './api.js';
import { el, table } from './dom.js';
import { open } from './game.js';
import { moment, number } from './read.js';

const page = await open();
const summary = page.root.querySelector('[data-summary]');

try {
    const { one, other } = page.api;
    const answer = await ask(`${page.api.comparison}?${new URLSearchParams({ one, other })}`);
    const sides = [answer.one, answer.other];
    const described = sides.map(({ configuration }) => page.game.describe(configuration, page.names));
    const link = ({ id }) => el('a', { href: page.page(id) }, `#${id}`);
    summary.replaceChildren(table('The two campaigns', ['', ...sides.map(({ id }) => `Campaign #${id}`)], [
        ['Read it alone', ...sides.map(link)],
        ['Configuration', ...described.map(({ title, detail }) => [
            title, el('div', { class: 'text-body-secondary' }, detail),
        ])],
        ['Games', ...sides.map(({ games }) => number(games))],
        ['Seed', ...sides.map(({ seed }) => String(seed))],
        ['Created', ...sides.map(({ createdAt }) => moment(createdAt))],
    ]));
    page.game.showComparison(page.root.querySelector('[data-synthesis]'), answer, page.names);
} catch (error) {
    summary.replaceChildren(el('a', { class: 'btn btn-secondary', href: page.api.pages }, 'Choose two finished campaigns'));
    page.fail(error);
}

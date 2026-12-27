/* Une campagne : son état, relu tant qu'elle se joue, puis sa synthèse, dessinée une fois par le jeu. */

import { ask } from './api.js';
import { el, standingNote } from './dom.js';
import { open, repeat } from './game.js';
import { flattened, gamesOf, moment, standing } from './read.js';

const page = await open();
const url = `${page.api.campaigns}/${page.api.campaign}`;
const summary = page.root.querySelector('[data-summary]');
const synthesis = page.root.querySelector('[data-synthesis]');
let drawn = '';

await repeat(read);

async function read() {
    let campaign;
    try {
        campaign = await ask(url);
        page.fail(null);
    } catch (error) {
        page.fail(error);

        return drawn.startsWith('running');
    }
    const state = [
        campaign.status, campaign.settings !== null, campaign.progress === null ? null : campaign.progress.silent,
    ].join(' ');
    if (state !== drawn) {
        drawn = state;
        draw(campaign);
    }
    // Elle seule bouge pendant une campagne : redessiner la page refermerait ce qu'on y a déplié.
    summary.querySelector('[data-games]').textContent = gamesOf(campaign);

    return campaign.status === 'running';
}

function draw(campaign) {
    const { title, detail } = page.game.describe(campaign.configuration, page.names);
    const stand = standing(campaign);
    summary.replaceChildren(
        el('p', { class: 'mb-1' }, el('strong', {}, title)),
        el('p', { class: 'text-body-secondary' }, detail),
        el('div', { class: 'row row-cols-2 row-cols-lg-4 g-4 mb-3' },
            stat('State', campaign.status, { 'data-status': campaign.status }),
            stat('Games', gamesOf(campaign), { 'data-games': true, 'aria-live': 'off' }),
            stat('Seed', String(campaign.seed)),
            stat('Created', moment(campaign.createdAt))),
        stand === null ? '' : el('div', { class: `alert ${campaign.status === 'failed' ? 'alert-danger' : 'alert-warning'}` },
            ...standingNote(stand)),
        campaign.status === 'created' ? launcher() : '',
        el('details', { class: 'mb-3' },
            el('summary', {}, 'Configuration and engine settings, as stored'),
            el('pre', {}, JSON.stringify(campaign.configuration, null, 2)),
            el('p', {}, campaign.settings === null
                ? 'No settings yet: they are copied when a process starts it.'
                : flattened(campaign.settings).map(([key, value]) => `${key}: ${value}`).join(' · '))),
    );
    synthesis.replaceChildren();
    if (campaign.synthesis !== null) {
        page.game.showSynthesis(synthesis, campaign, page.names);
    }
}

function stat(label, value, attributes = {}) {
    return el('div', { class: 'col' }, el('div', { class: 'rb-stat' },
        el('span', { class: 'rb-stat__label' }, label),
        el('span', { class: 'fs-5', ...attributes }, value)));
}

function launcher() {
    const button = el('button', { type: 'button', class: 'btn btn-primary mb-3', 'data-launch': true }, 'Launch');
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await ask(`${url}/launch`, 'POST');
        } catch (error) {
            button.disabled = false;
            page.fail(error);

            return;
        }
        await repeat(read);
    });

    return button;
}

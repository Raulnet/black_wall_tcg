/*
 * La liste des campagnes : relue tant qu'une est en cours, redessinée seulement quand elle a changé. Une progression n'écrit que
 * sa cellule : redessinée toutes les cinq secondes, la table perdrait le focus du clavier.
 */

import { ask } from './api.js';
import { el, standingNote, table } from './dom.js';
import { open, repeat } from './game.js';
import { gamesOf, moment, standing, ticked } from './read.js';

const BADGES = {
    created: 'text-bg-secondary', running: 'text-bg-info', finished: 'text-bg-success', failed: 'text-bg-danger',
};

const page = await open();
const list = page.root.querySelector('[data-list]');
const compare = page.root.querySelector('[data-compare]');
let drawn = '';
let chosen = [];
let watching = false;

compare.addEventListener('click', () => {
    window.location.assign(page.page(`comparison?one=${chosen[0]}&other=${chosen[1]}`));
});
await watch();

async function watch() {
    if (watching) {
        return;
    }
    watching = true;
    await repeat(read);
    watching = false;
}

async function read() {
    try {
        const campaigns = await ask(page.api.campaigns);
        page.fail(null);
        const known = JSON.stringify(campaigns.map(still));
        if (known !== drawn) {
            drawn = known;
            draw(campaigns);
        }
        for (const campaign of campaigns.filter(({ progress }) => progress !== null)) {
            list.querySelector(`[data-games="${campaign.id}"]`).textContent = gamesOf(campaign);
        }

        return campaigns.some(({ status }) => status === 'running');
    } catch (error) {
        page.fail(error);

        // Une liste qui a déjà montré une campagne en cours se relit ; une page refusée d'emblée, non.
        return drawn.includes('"status":"running"');
    }
}

/** Une campagne sans ce qui bouge pendant qu'elle se joue ; une progression qui apparaît, disparaît ou se tait la redessine. */
function still({ games, progress, ...campaign }) {
    return { ...campaign, games: progress === null ? games : null, silent: progress === null ? null : progress.silent };
}

function draw(campaigns) {
    const waiting = campaigns.find(({ status, settings }) => status === 'running' && settings === null)
        ?? campaigns.find(({ status }) => status === 'running');
    const box = page.root.querySelector('[data-waiting]');
    box.hidden = waiting === undefined;
    box.replaceChildren(...(waiting ? [`Campaign #${waiting.id} — `, ...standingNote(standing(waiting))] : []));

    list.replaceChildren(campaigns.length === 0
        ? el('div', { class: 'rb-empty' },
            el('p', { class: 'rb-empty__title' }, 'No campaign yet'),
            el('p', { class: 'rb-empty__text' }, 'Create one: it plays when you launch it.'))
        : table(
            'The simulation campaigns, the most recent first',
            ['Campaign', 'Configuration', 'State', { text: 'Games', num: true }, { text: 'Seed', num: true }, 'Created', 'Results', 'Compare'],
            campaigns.map(row),
        ));
    tick();
}

function row(campaign) {
    const { title, detail } = page.game.describe(campaign.configuration, page.names);

    return [
        el('a', { class: 'rb-cell-link', href: page.page(campaign.id), 'data-campaign-id': campaign.id }, `#${campaign.id}`),
        [title, el('div', { class: 'text-body-secondary' }, detail)],
        [
            el('span', { class: `badge ${BADGES[campaign.status] ?? 'text-bg-secondary'}`, 'data-status': campaign.status },
                campaign.status),
            campaign.status === 'created' ? launcher(campaign) : null,
        ],
        el('span', { 'data-games': campaign.id }, gamesOf(campaign)),
        String(campaign.seed),
        moment(campaign.createdAt),
        campaign.status === 'finished' ? results(campaign) : '—',
        campaign.status === 'finished' ? box(campaign) : '—',
    ];
}

function launcher({ id }) {
    const button = el('button', { type: 'button', class: 'btn btn-secondary btn-sm ms-2', 'data-launch': id }, 'Launch');
    button.addEventListener('click', async () => {
        button.disabled = true;
        try {
            await ask(`${page.api.campaigns}/${id}/launch`, 'POST');
        } catch (error) {
            button.disabled = false;
            page.fail(error);

            return;
        }
        // La boucle tourne déjà si une autre est en cours ; sinon elle repart.
        await (watching ? read() : watch());
    });

    return button;
}

/** Une campagne se lit seule, contre ses propres références : la comparer à une autre est un second geste. */
function results({ id }) {
    return el('a', {
        class: 'btn btn-secondary btn-sm', href: page.page(id), 'data-results': id,
        'aria-label': `Open the results of campaign #${id}`,
    }, 'Open');
}

function box({ id }) {
    const input = el('input', {
        type: 'checkbox', class: 'form-check-input', 'data-tick': id, 'aria-label': `Compare campaign #${id}`,
    });
    input.checked = chosen.includes(id);
    input.addEventListener('change', () => {
        chosen = ticked(chosen, id, input.checked);
        tick();
    });

    return input;
}

/** Deux cochées : les autres attendent, et le bouton s'ouvre. */
function tick() {
    compare.disabled = chosen.length !== 2;
    for (const input of list.querySelectorAll('[data-tick]')) {
        input.disabled = chosen.length === 2 && !input.checked;
    }
}

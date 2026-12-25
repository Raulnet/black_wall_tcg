/* Le formulaire d'une campagne : le jeu en lit les champs, le serveur juge, chaque ligne refusée va sous le sien. */

import { ask, Refusal } from './api.js';
import { open } from './game.js';
import { ownViolations, showRefusal } from './refusals.js';

const page = await open();
const form = document.getElementById('campaign-form');

page.game.wire(form);
form.addEventListener('submit', (event) => {
    event.preventDefault();
    submit(event.submitter?.value !== 'create');
});
form.dataset.ready = 'true';

try {
    const { applied, appliedError } = await ask(page.api.settings);
    page.game.ceiling(form, applied, appliedError);
} catch (error) {
    page.game.ceiling(form, null, error.message);
}

async function submit(launch) {
    const buttons = form.querySelectorAll('[data-submit]');
    buttons.forEach((button) => { button.disabled = true; });
    try {
        const own = ownViolations(form);
        if (own.length > 0) {
            throw new Refusal('INVALID_FIELDS', 'Some fields are refused; nothing was created.', own);
        }
        const seed = form.querySelector('#campaign-seed').value;
        const { id } = await ask(page.api.campaigns, 'POST', {
            configuration: page.game.configuration(form),
            ...(seed === '' ? {} : { seed: Number(seed) }),
        });
        if (launch) {
            // Créée quoi qu'il arrive : un lancement refusé se lit et se refait sur la page de la campagne.
            await ask(`${page.api.campaigns}/${id}/launch`, 'POST').catch(() => {});
        }
        window.location.assign(page.page(id));
    } catch (error) {
        showRefusal(form, page, error);
        buttons.forEach((button) => { button.disabled = false; });
    }
}

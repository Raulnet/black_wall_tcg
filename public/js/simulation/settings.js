/* Les réglages du moteur : écrits et appliqués, une ligne par clef, et la section du jeu à réécrire. */

import { ask, Refusal } from './api.js';
import { el, note, table } from './dom.js';
import { open } from './game.js';
import { nested, sideBySide } from './read.js';
import { ownViolations, showRefusal } from './refusals.js';

const page = await open();
const form = document.getElementById('settings-form');
const host = page.root.querySelector('[data-side-by-side]');
const fields = [...form.querySelectorAll('[data-setting]')];
const button = form.querySelector('[data-submit]');

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    button.disabled = true;
    try {
        const own = ownViolations(form);
        if (own.length > 0) {
            throw new Refusal('INVALID_FIELDS', 'Some fields are refused; nothing was written.', own);
        }
        const settings = nested(fields.map(({ dataset, value }) => [dataset.setting, value === '' ? null : Number(value)]));
        draw(await ask(page.api.settings, 'PUT', { settings }), true);
        showRefusal(form, page, null);
    } catch (error) {
        showRefusal(form, page, error);
    }
    button.disabled = false;
});

try {
    draw(await ask(page.api.settings));
} catch (error) {
    host.replaceChildren();
    page.fail(error);
}

function draw({ written, applied, appliedError, applyWith }, justWritten = false) {
    page.root.querySelector('[data-apply-with]').textContent = applyWith;
    const rows = sideBySide(written, applied);
    const said = (value) => (value === undefined ? '—' : value === null ? 'none' : String(value));
    host.replaceChildren(
        table('The settings, written and applied', [
            'Setting', { text: 'Written in the file', num: true }, { text: 'Applied by the engine', num: true }, '',
        ], rows.map((row) => [
            el('code', {}, row.key), said(row.written), said(row.applied),
            row.waits ? el('span', { class: 'badge text-bg-warning', 'data-waits': row.key }, 'waits for a restart') : '',
        ])),
        justWritten
            ? el('div', { class: 'alert alert-success', role: 'status', 'data-written': true },
                'Written. It applies only after ', el('code', {}, applyWith), '.')
            : '',
        written === null ? note('The file has no section for this game: the engine uses its defaults.') : '',
        applied === null ? note(`What the engine applies is unknown — stopped, or busy with a campaign: ${appliedError}`) : '',
    );
    for (const field of fields) {
        const row = rows.find(({ key }) => key === field.dataset.setting);
        field.value = (row?.written === undefined ? row?.applied : row.written) ?? '';
    }
}

/*
 * Les lignes d'un refus, chacune sous son champ (`[data-path]`, puis son `[data-refusals]`) ; celles qu'aucun champ
 * ne porte vont en tête, avec le message.
 */

import { el } from './dom.js';
import { placed } from './read.js';

export function showRefusal(form, page, refusal) {
    const holders = new Map([...form.querySelectorAll('[data-path]')].map((holder) => [holder.dataset.path, holder]));
    const { fields, rest } = placed([...holders.keys()], refusal?.violations ?? []);
    for (const [path, holder] of holders) {
        const lines = fields.get(path);
        const inputs = holder.querySelectorAll('input.form-control, select');
        inputs.forEach((input) => input.classList.toggle('is-invalid', lines.length > 0));
        // `d-block` : `.invalid-feedback` ne se montre sinon qu'à la suite immédiate d'un champ invalide.
        holder.querySelector('[data-refusals]').replaceChildren(...lines.map(({ message }) => (
            el('p', { class: 'invalid-feedback d-block mb-0' }, message)
        )));
    }
    page.fail(refusal && {
        message: [refusal.message, ...rest.map(({ path, message }) => `${path} : ${message}`)].join(' — '),
    });
    form.querySelector('.invalid-feedback')?.scrollIntoView({ block: 'center' });
}

/** Ce que les champs eux-mêmes refusent (vide, sous le minimum, au-dessus du plafond), à la forme du serveur. */
export function ownViolations(form) {
    return [...form.querySelectorAll('input[type="number"]')]
        .filter((input) => !input.validity.valid)
        .map((input) => ({ path: input.closest('[data-path]').dataset.path, message: input.validationMessage }));
}

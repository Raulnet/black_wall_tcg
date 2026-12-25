/* Les champs d'une configuration (`templates/simulation/cyberpunk_tcg/_configuration.html.twig`) : lus, animés. */

import { number } from '../simulation/read.js';
import { composed, isImposed } from './read.js';

const variantOf = ({ dataset }) => ({
    deckHand: dataset.deckHand || null, opponentHand: dataset.opponentHand || null, first: dataset.first || null,
});

const values = (form, selector) => [...form.querySelectorAll(`${selector}:checked`)].map(({ value }) => value);

export function configuration(form) {
    const field = (id) => form.querySelector(`#${id}`).value;

    return composed({
        deck: field('campaign-deck'),
        by: form.querySelector('[name="opponents"]:checked').value,
        lists: values(form, '[data-opponent]'),
        signature: field('campaign-signature'),
        behaviours: { deck: field('behaviour-deck'), opponent: field('behaviour-opponent') },
        seeds: Number(field('campaign-seeds')),
        variants: [...form.querySelectorAll('[data-variant]:checked')].map(variantOf),
        synthesis: values(form, '[data-part]'),
        threads: Number(field('campaign-threads')),
    });
}

export function wire(form) {
    for (const button of form.querySelectorAll('[data-variants]')) {
        button.addEventListener('click', () => {
            for (const box of form.querySelectorAll('[data-variant]')) {
                box.checked = button.dataset.variants === 'imposed' && isImposed(variantOf(box));
            }
            refresh(form);
        });
    }
    form.addEventListener('input', () => refresh(form));
    refresh(form);
}

/** Le plafond que le moteur applique borne le champ ; au-dessus, il ramènerait la demande sans le dire. */
export function ceiling(form, settings, silence) {
    const most = settings?.maxThreads;
    form.querySelector('[data-ceiling]').textContent = most === undefined
        ? `The engine did not say its ceiling, and brings a higher number down to it. ${silence ?? ''}`
        : `At most ${most}, the ceiling the engine applies. The synthesis does not depend on it.`;
    if (most !== undefined) {
        form.querySelector('#campaign-threads').max = String(most);
    }
}

function refresh(form) {
    const { opponents, seeds, variants } = configuration(form);
    for (const block of form.querySelectorAll('[data-opponents]')) {
        block.hidden = !(block.dataset.opponents in opponents);
    }
    const lists = opponents.lists?.length
        ?? Number(form.querySelector('#campaign-signature').selectedOptions[0]?.dataset.lists ?? 0);
    form.querySelector('[data-total]').textContent = `${number(seeds * lists * variants.length)} games: `
        + `${number(seeds)} seeds × ${number(lists)} opponent lists × ${number(variants.length)} variants.`;
}

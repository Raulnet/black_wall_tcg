/*
 * Suppression d'un deck depuis la liste.
 *
 * Module ES parce qu'il réutilise la confirmation destructive du deck builder : une
 * suppression demande la même chose ici et là — être nommée, et être relue avant d'être
 * faite. Deux boîtes de dialogue différentes pour la même action, c'est une occasion de
 * n'en soigner qu'une.
 *
 * Le bouton n'est rendu que pour le propriétaire d'un deck non importé ; le serveur refuse
 * les autres cas de toute façon. Les deux gardes ne font pas doublon : celle du gabarit
 * évite de proposer une action vouée à l'échec, celle du serveur la rend impossible.
 */

import { confirmDestructive } from './deckbuilder/confirm.js';

const table = document.querySelector('[data-deck-list]');
if (table) {
    table.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-delete-deck]');
        if (!button) {
            return;
        }

        const id = button.dataset.deleteDeck;
        const name = button.dataset.deckName;
        const cards = Number(button.dataset.deckCards || 0);

        const accepted = await confirmDestructive({
            title: `Delete “${name}” ?`,
            message: 'The deck, its cards and its analyses are removed for good.',
            inventory: cards > 0 ? [`${cards} card(s) in total`] : [],
            confirmLabel: 'Delete for good',
        });

        if (!accepted) {
            return;
        }

        const response = await fetch(`/api/decks/${id}`, {
            method: 'DELETE',
            headers: { Accept: 'application/json' },
        });

        if (response.ok) {
            // La ligne disparaît sans recharger la page — mais les compteurs de l'en-tête,
            // eux, sont rendus côté serveur. On recharge donc, plutôt que de laisser un
            // « Decks 21 » au-dessus d'une liste qui en compte 20.
            window.location.reload();

            return;
        }

        const body = await response.json().catch(() => ({}));
        button.closest('tr')?.classList.add('rb-row--danger');
        button.title = body.error?.message || 'This deck could not be deleted.';
    });
}

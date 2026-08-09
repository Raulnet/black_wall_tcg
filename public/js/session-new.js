/*
 * L'écran de création d'une partie.
 *
 * Il ne monte rien : il assemble un payload de sièges, le poste à `POST /api/sessions` et
 * suit la redirection vers la vue de jeu. Toute la manche est montée côté serveur par le
 * service que la commande appelle aussi — un formulaire qui déciderait quoi que ce soit du
 * jeu produirait une seconde façon de commencer une partie, et les mesures cesseraient
 * d'être comparables.
 *
 * **Le tirage aléatoire d'un deck se fait ici**, et c'est assumé : c'est une commodité de
 * l'écran, pas une décision de la partie. La graine reproduit les mélanges, pas
 * l'appariement des listes — et le deck tiré est nommé dans la partie qui suit, donc rien
 * n'est caché.
 */

const form = document.getElementById('session-form');

if (form) {
    wire(form);
}

function wire(form) {
    for (const seat of form.querySelectorAll('[data-seat]')) {
        // Le champ « comportement » n'a de sens que pour un siège CPU. Le masquer plutôt que
        // le désactiver : un champ grisé se lit comme quelque chose qu'on pourrait débloquer.
        for (const radio of seat.querySelectorAll('[data-controller]')) {
            radio.addEventListener('change', () => toggleBehaviour(seat));
        }

        const behaviour = seat.querySelector('[data-behaviour]');
        behaviour?.addEventListener('change', () => describeBehaviour(seat));

        toggleBehaviour(seat);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submit(form);
    });
}

function toggleBehaviour(seat) {
    const field = seat.querySelector('[data-behaviour-field]');
    if (field) {
        field.hidden = controllerOf(seat) !== 'cpu';
    }
}

function describeBehaviour(seat) {
    const select = seat.querySelector('[data-behaviour]');
    const help = seat.querySelector('[data-behaviour-help]');
    if (select && help) {
        help.textContent = select.selectedOptions[0]?.dataset.description ?? '';
    }
}

function controllerOf(seat) {
    return seat.querySelector('[data-controller]:checked')?.value ?? 'human';
}

/**
 * Le deck d'un siège, en résolvant « random ».
 *
 * Le tirage exclut l'option elle-même, jamais le deck de l'autre siège : un miroir est une
 * partie valide, et l'écarter demanderait une règle de plus qui bloquerait un jeu à un seul
 * deck.
 */
function deckOf(seat) {
    const select = seat.querySelector('[data-deck]');
    const value = select?.value ?? 'random';
    if (value !== 'random') {
        return Number(value);
    }

    const ids = [...select.options]
        .map((option) => option.value)
        .filter((option) => option !== 'random');

    return Number(ids[Math.floor(Math.random() * ids.length)]);
}

function payloadOf(form) {
    const seats = [...form.querySelectorAll('[data-seat]')].map((seat) => {
        const controller = controllerOf(seat);
        const name = seat.querySelector('[data-name]')?.value.trim() ?? '';

        return {
            deck: deckOf(seat),
            controller,
            behaviour: controller === 'cpu' ? seat.querySelector('[data-behaviour]')?.value : null,
            name: name || null,
        };
    });

    const seed = form.querySelector('#seed')?.value.trim() ?? '';

    return seed === '' ? { seats } : { seats, seed: Number(seed) };
}

async function submit(form) {
    const button = form.querySelector('[data-submit]');
    const box = form.querySelector('[data-form-error]');

    box.hidden = true;
    // §13.3 : le bouton passe en état occupé SANS changer de largeur, sinon la barre saute.
    const width = button.offsetWidth;
    button.style.minWidth = `${width}px`;
    button.disabled = true;
    button.textContent = 'Starting…';

    try {
        const response = await fetch(form.dataset.endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(payloadOf(form)),
        });

        const body = await response.json();
        if (!response.ok || !body.success) {
            throw new Error(describeError(body));
        }

        window.location.assign(`/sessions/${body.data.sessionId}`);
        return;
    } catch (error) {
        box.textContent = error.message;
        box.hidden = false;
    }

    button.disabled = false;
    button.textContent = 'Start the game';
}

/**
 * Un refus métier arrive avec le numéro de règle qui le fonde, et l'afficher est ce qui
 * sépare « c'est interdit » de « c'est interdit par la 485.4.a, va lire ».
 */
function describeError(body) {
    const message = body?.error?.message ?? 'The server refused to start this game.';
    const rule = body?.meta?.rule;

    return rule ? `${message} (rule ${rule})` : message;
}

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
 *
 * **Le joueur n'est pas dans le payload**, et ce n'est pas un oubli : un siège humain est le
 * compte authentifié de la requête, que la route lit elle-même. Un champ que ce formulaire
 * enverrait serait un champ qu'on pourrait mentir — démarrer une partie au nom de quelqu'un
 * d'autre. `data-viewer` ne sert donc qu'à l'écrire à l'écran.
 *
 * **Le comportement d'un siège CPU se choisit ici** (ADR 0105), parmi les `<option>` que le serveur
 * sert — la liste du plugin, son défaut présélectionné, la description de chaque choix portée par
 * l'option elle-même. Ce fichier n'écrit aucun libellé : il recopie sous le champ la description
 * que l'option servie porte, et `seatPayload()` (`session-new-payload.js`) envoie la valeur.
 *
 * **Un seul siège humain**, tenu ici ET refusé par la route. La règle est celle de la route
 * (voir `Api\GameSessionController`, « un seul humain ») ; ce qu'on fait ici n'est que la
 * rendre impossible à enfreindre plutôt qu'à découvrir après l'envoi — deux sièges humains
 * demanderaient soit un hotseat, soit un multijoueur, dont aucun n'existe.
 */

import { seatPayload } from './session-new-payload.js';
import { previewImages } from './session-new-preview.js';

const form = document.getElementById('session-form');

if (form) {
    wire(form);
}

function wire(form) {
    for (const seat of form.querySelectorAll('[data-seat]')) {
        // Le champ « comportement » n'a de sens que pour un siège CPU. Le masquer plutôt que
        // le désactiver : un champ grisé se lit comme quelque chose qu'on pourrait débloquer.
        for (const radio of seat.querySelectorAll('[data-controller]')) {
            radio.addEventListener('change', () => {
                claimHumanSeat(form, seat);
                refresh(form);
            });
        }

        seat.querySelector('[data-behaviour]')?.addEventListener('change', () => describeBehaviour(seat));
        seat.querySelector('[data-deck]')?.addEventListener('change', () => describeDeck(seat));
    }

    refresh(form);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submit(form);
    });
}

/**
 * Passer un siège en Humain rend l'autre à la machine.
 *
 * Le geste vaut mieux qu'un refus : quelqu'un qui coche « Humain » sur le second siège dit
 * qu'il veut jouer CELUI-LÀ, pas qu'il veut deux humains. Déplacer le siège humain fait donc
 * ce qui a été demandé, là où une alerte ferait défaire un clic.
 */
function claimHumanSeat(form, changed) {
    if (controllerOf(changed) !== 'human') {
        return;
    }

    for (const seat of form.querySelectorAll('[data-seat]')) {
        if (seat !== changed && controllerOf(seat) === 'human') {
            seat.querySelector('[data-controller][value="cpu"]').checked = true;
        }
    }
}

function refresh(form) {
    for (const seat of form.querySelectorAll('[data-seat]')) {
        toggleBehaviour(seat);
        describeBehaviour(seat);
        describeDeck(seat);
        describeOwner(form, seat);
    }
}

/**
 * Ce que l'option de deck sélectionnée porte, sous le champ (one-piece E6/4.1) : un texte et une image que le SERVEUR
 * a écrits sur l'option (`data-preview-text`, `data-preview-image`), recopiés tels quels — le Leader d'un deck One
 * Piece aujourd'hui. Un gabarit sans `[data-deck-preview]` (le chemin par défaut) n'a rien à montrer, et rien ne
 * change pour lui.
 */
function describeDeck(seat) {
    const preview = seat.querySelector('[data-deck-preview]');
    const select = seat.querySelector('[data-deck]');
    if (!preview || !select) {
        return;
    }

    const dataset = select.selectedOptions[0]?.dataset ?? {};
    const { previewText = '', previewImage = '' } = dataset;
    preview.querySelector('[data-deck-preview-text]').textContent = previewText;
    const image = preview.querySelector('[data-deck-preview-image]');
    if (image) {
        image.hidden = previewImage === '';
        if (previewImage !== '') {
            image.src = previewImage;
        }
    }
    describeDeckImages(preview, previewImages(dataset));
    preview.hidden = previewText === '';
}

/**
 * Les vignettes d'un deck (cyberpunk E9/3.3, ADR 0791) : une `<img>` par entrée que l'option SERVIE porte
 * (`data-preview-images`), dans son ordre, sous `[data-deck-preview-images]`. Un gabarit sans ce conteneur (One Piece,
 * le chemin par défaut) n'en a aucune, et rien ne change pour lui.
 */
function describeDeckImages(preview, images) {
    const strip = preview.querySelector('[data-deck-preview-images]');
    if (!strip) {
        return;
    }

    strip.replaceChildren(...images.map(({ src, alt }) => {
        const vignette = document.createElement('img');
        vignette.className = 'rb-legend-card__thumb';
        vignette.src = src;
        vignette.alt = alt;
        vignette.loading = 'lazy';
        vignette.dataset.deckPreviewVignette = '';

        return vignette;
    }));
    strip.hidden = images.length === 0;
}

/** Le choix du comportement n'a de sens que pour un siège CPU — un humain décide lui-même. */
function toggleBehaviour(seat) {
    const field = seat.querySelector('[data-behaviour-field]');
    if (field) {
        field.hidden = controllerOf(seat) !== 'cpu';
    }
}

/**
 * La description du comportement choisi, sous le champ (§13.1) — celle que l'option SERVIE porte,
 * jamais un texte écrit ici.
 */
function describeBehaviour(seat) {
    const select = seat.querySelector('[data-behaviour]');
    const help = seat.querySelector('[data-behaviour-description]');
    if (!select || !help) {
        return;
    }

    help.textContent = select.selectedOptions[0]?.dataset.description ?? '';
}

/** Qui tient ce siège, écrit là où §13.1 veut l'aide : sous le champ, avant toute erreur. */
function describeOwner(form, seat) {
    const help = seat.querySelector('[data-seat-owner]');
    if (!help) {
        return;
    }

    const human = controllerOf(seat) === 'human';
    help.textContent = human ? `You play this seat, as ${form.dataset.viewer}.` : '';
    help.hidden = !human;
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
    const seats = [...form.querySelectorAll('[data-seat]')].map((seat) => seatPayload({
        deck: deckOf(seat),
        controller: controllerOf(seat),
        name: seat.querySelector('[data-name]')?.value ?? '',
        // `session-new-payload.js` `#le-comportement-est-choisi` : l'une des options servies, et
        // seulement pour un siège CPU.
        behaviour: seat.querySelector('[data-behaviour]')?.value ?? null,
    }));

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

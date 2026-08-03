/*
 * Les appels de mutation du deck. Aucun DOM.
 *
 * Ce fichier porte les trois mécanismes qui rendent « une écriture par clic » sûre, et
 * chacun répond à un échec observé plutôt qu'imaginé :
 *
 *  - **`If-Match`** — deux onglets sur le même deck, sinon la seconde écriture écrase la
 *    première en silence ;
 *  - **`Idempotency-Key`** — un double-clic sur `+` est le geste le plus courant de cet
 *    écran, et un rejeu réseau est indiscernable d'une seconde intention ;
 *  - **une file par carte** — sans elle, deux clics rapides sur la *même* carte partent avec
 *    la même `If-Match` et le second échoue systématiquement en `409`. C'est le cas qui
 *    casse en premier, parce qu'il est le plus fréquent.
 */

import { ApiError } from './api.js';

/** clé de carte -> promesse en cours. Sérialise les mutations d'une même carte, pas plus. */
const queues = new Map();

/**
 * Envoie une mutation, en attendant celle qui porte sur la même carte.
 *
 * Deux cartes différentes partent en parallèle : elles ne se disputent pas la même ligne,
 * et les sérialiser toutes ferait payer à chaque clic la latence du précédent.
 */
export function mutate(deckId, intent, revisionOf) {
    const key = `${intent.cardId}:${intent.group || ''}`;
    const previous = queues.get(key) || Promise.resolve();

    const run = previous
        .catch(() => {})
        .then(() => send(deckId, intent, revisionOf()));

    // La file se vide d'elle-même : sans ce nettoyage, la Map grandirait d'une entrée par
    // carte touchée pour toute la durée de la session.
    queues.set(key, run.catch(() => {}).finally(() => {
        if (queues.get(key) === run || queues.get(key)?.then) {
            queues.delete(key);
        }
    }));

    return run;
}

async function send(deckId, intent, revision) {
    let response;

    try {
        response = await fetch(`/api/decks/${deckId}/cards`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'If-Match': String(revision),
                // UUID v4 : `crypto.randomUUID` est natif partout où ce projet tourne, et
                // une clé générée côté client est la seule qui survive au rejeu, puisque
                // c'est le client qui rejoue.
                'Idempotency-Key': crypto.randomUUID(),
            },
            body: JSON.stringify(intent),
        });
    } catch (error) {
        throw new ApiError('NETWORK', 'The change could not be saved — you may be offline.', 0);
    }

    const body = await response.json().catch(() => null);
    if (body === null) {
        throw new ApiError('MALFORMED', 'The server sent something that is not JSON.', response.status);
    }

    // Un 409 n'est pas une erreur pour l'appelant : il porte l'état réel, et c'est
    // précisément ce dont il a besoin pour se resynchroniser puis rejouer son intention.
    if (response.status === 409) {
        return { conflict: true, data: body.data };
    }

    if (!response.ok || body.success !== true) {
        const failure = body.error || {};

        throw new ApiError(
            failure.code || 'UNKNOWN',
            failure.message || 'The change was refused.',
            response.status,
            failure.rule || null,
        );
    }

    return { conflict: false, data: body.data };
}

export async function fetchDeck(deckId) {
    const response = await fetch(`/api/decks/${deckId}`, { headers: { Accept: 'application/json' } });
    const body = await response.json();

    if (!response.ok || body.success !== true) {
        throw new ApiError(body.error?.code || 'UNKNOWN', body.error?.message || 'Unreadable deck.', response.status);
    }

    return body.data;
}

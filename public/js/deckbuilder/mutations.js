/*
 * L'orchestration d'une mutation : optimisme, rollback, resynchronisation, file hors ligne.
 *
 * Ce module connaît le store et le réseau, jamais le DOM — le rendu réagit au store.
 *
 * Le cycle, et ce que chaque branche répare :
 *
 *   clic +1
 *     → pending[clé] += 1 ; le compteur de groupe bouge tout de suite
 *     → POST avec If-Match et Idempotency-Key
 *         ├─ 2xx   → l'état du serveur remplace le nôtre ; pending vidé pour cette clé
 *         ├─ 409   → on adopte l'état renvoyé et on rejoue l'intention UNE fois
 *         ├─ 422   → rollback + toast persistant avec le message ET le numéro de règle
 *         └─ réseau→ rollback + mise en file ; rejeu au retour, dans l'ordre d'émission
 *
 * **Le rollback est visible.** Une carte qui apparaît puis disparaît sans explication passe
 * pour un bug ; le toast est persistant et nomme la carte.
 */

import * as analysisapi from './analysisapi.js';
import * as store from './store.js';
import * as toast from './toast.js';
import { mutate } from './deckapi.js';

/** Deux échecs réseau consécutifs suffisent à déclarer la coupure — un seul est du bruit. */
const OFFLINE_AFTER = 2;

let deckId = null;
let networkFailures = 0;

/** Les intentions perdues par le réseau, dans l'ordre d'émission. */
const queued = [];

export function configure(id) {
    deckId = id;
}

/**
 * @param {{cardId: number, group?: string, delta?: number, qty?: number, name: string}} intent
 */
export function submit(intent) {
    const key = `${intent.cardId}:${intent.group || ''}`;
    optimistic(key, intent.delta ?? 0);

    return dispatch(intent, key, false);
}

async function dispatch(intent, key, isReplay) {
    store.commit({ saving: 'saving' }, 'render');

    try {
        const result = await mutate(deckId, payload(intent), () => store.get().deck?.revision ?? 0);
        networkFailures = 0;

        if (result.conflict) {
            // On adopte l'état réel puis on rejoue **une** fois. Rejouer en boucle sur un
            // deck qu'un autre onglet modifie en continu ferait tourner les deux indéfiniment.
            adopt(result.data, key);

            if (isReplay) {
                toast.failure(`"${intent.name}" was not applied — the deck changed elsewhere.`);

                return;
            }

            return dispatch(intent, key, true);
        }

        adopt(result.data, key);
        // **L'ajout est annoncé.** Le focus reste sur le bouton `+` (§8.7), donc rien ne
        // change à l'endroit où se trouve un lecteur d'écran : sans cette phrase, ajouter
        // une carte est une action parfaitement silencieuse.
        store.commit({
            saving: 'saved',
            announcement: describe(intent, result.data),
        }, 'render');
        // Recalcul **différé** : la rafale de clics n'en déclenchera qu'un, 600 ms après le
        // dernier. Les KPI coûtent, la légalité non — d'où deux traitements différents.
        analysisapi.schedule();
    } catch (error) {
        rollback(key);
        report(intent, key, error);
    }
}

/**
 * Ce que le lecteur d'écran entend : la carte, le geste, et **le compteur du groupe qu'elle
 * vient de changer** — « Fury Rune added, Rune deck 7 ». Le compteur est le seul retour
 * visuel de l'action, donc il doit être dans l'annonce.
 */
function describe(intent, deck) {
    const verb = (intent.delta ?? 0) < 0 ? 'removed' : 'added';
    const group = deck.groups.find((candidate) => candidate.cards.some((card) => card.id === intent.cardId));

    return group
        ? `${intent.name} ${verb} — ${group.key} ${group.count}`
        : `${intent.name} ${verb}`;
}

function payload(intent) {
    const body = { cardId: intent.cardId };
    if (intent.group) {
        body.group = intent.group;
    }

    if (intent.qty !== undefined) {
        body.qty = intent.qty;
    } else {
        body.delta = intent.delta;
    }

    return body;
}

function report(intent, key, error) {
    if (error.code === 'NETWORK') {
        networkFailures += 1;
        queued.push(intent);

        if (networkFailures >= OFFLINE_AFTER) {
            store.commit({ offline: true, saving: 'failed' }, 'render');
        } else {
            store.commit({ saving: 'failed' }, 'render');
        }

        toast.failure(`"${intent.name}" was not saved.`, {
            action: { label: 'Retry', run: () => replayQueued() },
        });

        return;
    }

    // **Un refus n'est pas un échec d'enregistrement.** Le deck en base est intact et à
    // jour ; c'est l'intention qui a été rejetée, et le toast dit laquelle et pourquoi.
    // Afficher « non enregistré » ici ferait craindre une perte de données là où il n'y en
    // a aucune — et rendrait le vrai avertissement, celui de la coupure réseau, ininterprétable.
    store.commit({ saving: 'saved' }, 'render');
    // Le refus métier porte son numéro de règle : c'est ce qui le rend vérifiable.
    toast.failure(error.message, { rule: error.rule });
}

/** Rejoue les intentions mises en file, dans l'ordre où elles ont été émises. */
export async function replayQueued() {
    const pending = queued.splice(0, queued.length);

    for (const intent of pending) {
        const key = `${intent.cardId}:${intent.group || ''}`;
        optimistic(key, intent.delta ?? 0);
        // Séquentiel et non parallèle : chaque mutation lit la révision que la précédente a
        // produite, donc les envoyer ensemble les ferait toutes échouer sauf une.
        await dispatch(intent, key, false);
    }

    if (queued.length > 0) {
        return; // Le rejeu a produit de nouveaux échecs : leurs toasts sont toujours vrais.
    }

    // Tout est passé : les avertissements « non enregistré » ne décrivent plus rien.
    toast.dismissAll();

    if (store.get().offline) {
        store.commit({ offline: false }, 'render');
    }
}

function optimistic(key, delta) {
    const pending = new Map(store.get().pending);
    pending.set(key, (pending.get(key) || 0) + delta);
    store.commit({ pending }, 'render');
}

function rollback(key) {
    const pending = new Map(store.get().pending);
    pending.delete(key);
    store.commit({ pending }, 'render');
}

/** L'état du serveur **remplace** le nôtre, il ne s'y fusionne jamais. */
function adopt(deck, key) {
    const pending = new Map(store.get().pending);
    pending.delete(key);
    store.commit({ deck, pending }, 'render');
}

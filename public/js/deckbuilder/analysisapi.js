/*
 * Le déclenchement de l'analyse. Aucun DOM.
 *
 * **600 ms après la *dernière* mutation, jamais pendant.** Les KPI sont hypergéométriques
 * et coûtent ; construire un deck, c'est quarante clics rapprochés. Recalculer à chaque
 * clic ferait quarante calculs dont trente-neuf seraient périmés avant d'être affichés.
 *
 * Pendant l'attente le panneau **reste affiché**, marqué « périmé ». Il ne se vide pas et
 * ne passe pas en squelette : des chiffres légèrement anciens et signalés comme tels valent
 * mieux qu'un trou.
 */

import * as store from './store.js';

const DEBOUNCE_MS = 600;

let deckId = null;
let timer = null;
let inFlight = null;

export function configure(id) {
    deckId = id;
}

/** Le dernier calcul stocké, sans rien recalculer — pour l'ouverture de la page. */
export async function loadLatest() {
    const body = await request('GET');

    // `data: null` = jamais analysé. C'est l'état d'un deck qu'on vient de créer, pas une
    // erreur, et le panneau affiche « pas encore calculé ».
    store.commit({ analysis: body.data }, 'render');
}

/**
 * Programme un recalcul. Un appel pendant l'attente **remplace** le précédent : c'est ce
 * qui fait que la rafale ne produit qu'un calcul.
 */
export function schedule() {
    window.clearTimeout(timer);

    // La marque « périmée » apparaît dès la mutation, pas à la fin du minuteur : entre les
    // deux, les chiffres affichés sont déjà faux, et rien ne le dirait.
    markStale();

    timer = window.setTimeout(run, DEBOUNCE_MS);
}

/**
 * Recalcule **tout de suite**, sans attendre les 600 ms.
 *
 * Le différé sert à absorber une rafale de clics ; un clic sur « Recompute » n'en est pas
 * une, c'est une demande explicite, et la faire patienter n'économiserait rien.
 */
export function runNow() {
    window.clearTimeout(timer);

    return run();
}

function markStale() {
    const analysis = store.get().analysis;
    if (!analysis) {
        return;
    }

    const revision = store.get().deck?.revision ?? analysis.revision;
    store.commit({
        analysis: {
            ...analysis,
            stale: analysis.revision !== revision,
            changesSince: Math.max(0, revision - analysis.revision),
        },
    }, 'render');
}

async function run() {
    // Une seule analyse en vol : la seconde attendrait la première pour recalculer le même
    // état, et deux écritures concurrentes sur la même ligne `deck_analyse` se battraient.
    if (inFlight) {
        return;
    }

    const revision = store.get().deck?.revision;
    if (revision === undefined) {
        return;
    }

    store.commit({ analysisPending: true }, 'render');
    inFlight = revision;

    try {
        const body = await request('POST', { revision });
        store.commit({ analysis: body.data, analysisPending: false }, 'render');
    } catch (error) {
        // Un 409 dit que le deck a bougé pendant le calcul : on relance sur l'état réel
        // plutôt que d'afficher une analyse dont on sait déjà qu'elle est périmée.
        store.commit({ analysisPending: false }, 'render');

        if (error.stale && store.get().deck?.revision !== revision) {
            schedule();
        }
    } finally {
        inFlight = null;
    }
}

async function request(method, payload = null) {
    const response = await fetch(`/api/decks/${deckId}/analysis`, {
        method,
        headers: payload
            ? { 'Content-Type': 'application/json', Accept: 'application/json' }
            : { Accept: 'application/json' },
        body: payload ? JSON.stringify(payload) : undefined,
    });

    const body = await response.json();

    if (!response.ok || body.success !== true) {
        const failure = new Error(body.error?.message || 'The analysis failed.');
        failure.stale = body.error?.code === 'STALE_REVISION';

        throw failure;
    }

    return body;
}

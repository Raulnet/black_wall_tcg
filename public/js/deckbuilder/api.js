/*
 * Le seul module qui parle au serveur.
 *
 * **Ne touche jamais au DOM.** Il traduit une réponse en données ou en erreur ; ce qu'on en
 * affiche ne le regarde pas.
 *
 * Enveloppe du projet (`.agent/conventions.md`) : `{success, data, meta}` en succès,
 * `{success: false, error: {code, message}}` en échec. Le contrat est le même que celui de
 * `/api/rules`, et c'est délibéré — une seconde convention de sérialisation dans le même
 * `src/Api` est exactement ce que la spécification du deck builder interdit à son §0.3-8.
 */

/**
 * Une erreur qui porte le code du serveur, pour que l'affichage puisse le citer.
 *
 * `rule` n'est pas décoratif : un refus métier (`422`) arrive toujours avec le numéro de
 * règle qui le fonde, et l'afficher est ce qui sépare « c'est interdit » de « c'est interdit
 * par 103.2.b, va lire ».
 */
export class ApiError extends Error {
    constructor(code, message, status, rule = null) {
        super(message);
        this.name = 'ApiError';
        this.code = code;
        this.status = status;
        this.rule = rule;
    }
}

/**
 * Une requête de catalogue en annule automatiquement la précédente.
 *
 * Sans cela, taper « yasuo » lance six requêtes dont rien ne garantit l'ordre d'arrivée :
 * la réponse de « yas » peut écraser celle de « yasuo » et afficher un résultat que plus
 * personne n'a demandé (`getdesign.md` §10.3).
 */
let inFlight = null;

export async function fetchCatalog(url, filters) {
    if (inFlight) {
        inFlight.abort();
    }

    const controller = new AbortController();
    inFlight = controller;

    const target = `${url}?${toQueryString(filters)}`;

    let response;
    try {
        response = await fetch(target, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
        });
    } catch (error) {
        // Une annulation n'est pas un échec : c'est une requête que nous avons remplacée.
        // La remonter comme une erreur ferait clignoter un message à chaque frappe.
        if (error.name === 'AbortError') {
            return null;
        }

        throw new ApiError('NETWORK', 'The catalogue could not be reached.', 0);
    } finally {
        if (inFlight === controller) {
            inFlight = null;
        }
    }

    return unwrap(response);
}

async function unwrap(response) {
    let body = null;
    try {
        body = await response.json();
    } catch (error) {
        throw new ApiError('MALFORMED', 'The server sent something that is not JSON.', response.status);
    }

    if (!response.ok || body.success !== true) {
        const failure = body.error || {};

        throw new ApiError(
            failure.code || 'UNKNOWN',
            failure.message || 'The request was refused.',
            response.status,
        );
    }

    return body;
}

/**
 * Sérialise les critères : les listes en `domain[]=6&domain[]=7`, le reste en scalaire.
 *
 * `URLSearchParams` seul aplatirait un tableau en `domain=6,7`, que le serveur lirait comme
 * un identifiant unique et invalide — donc silencieusement comme « aucun filtre ».
 */
export function toQueryString(filters) {
    const params = new URLSearchParams();

    Object.keys(filters).forEach((key) => {
        const value = filters[key];
        if (value === null || value === undefined || value === '' || value === false) {
            return;
        }

        if (Array.isArray(value)) {
            value.forEach((entry) => params.append(`${key}[]`, entry));

            return;
        }

        params.append(key, value === true ? '1' : value);
    });

    return params.toString();
}

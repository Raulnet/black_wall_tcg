/*
 * The only module of the One Piece deck builder that talks to the server — `/api/onepiece/decks/{id}` (E2/4.2).
 *
 * It never touches the DOM. Every write answers with the COMPLETE state of the deck, which the screen re-renders
 * from; nothing is patched locally. The envelope is the project's (`.agent/conventions.md`): `{success, data,
 * meta}`, or `{success: false, error: {code, message, rule?}}` — a refusal keeps its rule, which the toast shows.
 *
 * The screen never REMOVES the Leader (E2/5.2.1): « Change Leader » asks the catalogue for Leaders, and choosing one
 * is a single `PUT …/leader`, which replaces the one in place. `DELETE …/leader` stays on the API, unused here.
 *
 * A pasted list (E2/5.3) is first REVIEWED (`POST …/import/review`, nothing written), then APPLIED (`POST …/import`,
 * the complete state). A refused apply keeps what the server put in `data` — the `422 LIST_NOT_APPLICABLE` carries
 * the review there, which the import zone shows again.
 *
 * The analysis (E2/5.4) is READ (`GET …/analysis`, the stored one, nothing computed) and RE-RUN on demand
 * (`POST …/analysis` with the revision it speaks of); a refused run keeps the refused view in `data`.
 *
 * The interaction graph (E8/4.1) is READ (`GET …/interactions`), computed by the server on the current list; a deck it
 * cannot read is a `422 INTERACTIONS_REFUSED`, whose message the « Interactions » tab shows.
 */

export class ApiError extends Error {
    constructor(code, message, status, rule = null, data = null) {
        super(message);
        this.name = 'ApiError';
        this.code = code;
        this.status = status;
        this.rule = rule;
        this.data = data;
    }
}

export function createApi(deckUrl) {
    let catalogueInFlight = null;

    async function call(method, path, body) {
        const init = { method, headers: { Accept: 'application/json' } };
        if (body !== undefined) {
            init.headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(body);
        }

        let response;
        try {
            response = await fetch(`${deckUrl}${path}`, init);
        } catch (error) {
            throw new ApiError('NETWORK', 'The server could not be reached.', 0);
        }

        return unwrap(response);
    }

    /** A catalogue request cancels the previous one: an older answer must never overwrite a newer one. */
    async function catalogue(query) {
        if (catalogueInFlight) {
            catalogueInFlight.abort();
        }
        const controller = new AbortController();
        catalogueInFlight = controller;

        let response;
        try {
            response = await fetch(`${deckUrl}/catalog${query ? `?${query}` : ''}`, {
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            });
        } catch (error) {
            if (error.name === 'AbortError') {
                return null;
            }
            throw new ApiError('NETWORK', 'The catalogue could not be reached.', 0);
        } finally {
            if (catalogueInFlight === controller) {
                catalogueInFlight = null;
            }
        }

        return unwrap(response);
    }

    return {
        state: () => call('GET', ''),
        setQuantity: (number, quantity) => call('PUT', `/cards/${encodeURIComponent(number)}`, { quantity }),
        setLeader: (number) => call('PUT', '/leader', { number }),
        rename: (name) => call('PATCH', '', { name }),
        reviewList: (text) => call('POST', '/import/review', { text }),
        importList: (text) => call('POST', '/import', { text }),
        analysis: () => call('GET', '/analysis'),
        runAnalysis: (revision) => call('POST', '/analysis', { revision }),
        interactions: () => call('GET', '/interactions'),
        catalogue,
    };
}

async function unwrap(response) {
    let body;
    try {
        body = await response.json();
    } catch (error) {
        throw new ApiError('MALFORMED', 'The server sent something that is not JSON.', response.status);
    }

    if (!response.ok || !body || body.success !== true) {
        const failure = (body && body.error) || {};

        throw new ApiError(
            failure.code || 'UNKNOWN',
            failure.message || 'The request was refused.',
            response.status,
            failure.rule || null,
            (body && body.data) || null,
        );
    }

    return body;
}

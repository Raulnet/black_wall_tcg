/*
 * The only module of the Cyberpunk TCG deck builder that talks to the server — `/api/cyberpunk/decks/{id}`
 * (cyberpunk E4/4.2, its routes in the task's `#routes`).
 *
 * It never touches the DOM. Every write answers with the COMPLETE state of the deck, which the screen re-renders
 * from; nothing is patched locally. The envelope is the project's (`.agent/conventions.md`): `{success, data, meta}`
 * or `{success: false, error: {code, message, rule?}}` — a refusal keeps its rule, which the toast shows.
 *
 * Every write carries the `ETag` of the last state it received as `If-Match`, and a fresh `Idempotency-Key`: a
 * `409 STALE_VERSION` answers with the current state in `data`, which the caller renders (the deck changed elsewhere),
 * and a double click replays the first answer instead of writing twice.
 */

export class ApiError extends Error {
    constructor(code, message, status, rule = null, data = null, details = null) {
        super(message);
        this.name = 'ApiError';
        this.code = code;
        this.status = status;
        this.rule = rule;
        this.data = data;
        /** The served `error` object as it came (`revision` of a `409`, `reason` and `count` of a `422`). */
        this.details = details;
    }
}

/** A key per gesture; `crypto.randomUUID` exists in every browser this screen targets, the fallback is for tests. */
export function idempotencyKey() {
    if (globalThis.crypto && typeof globalThis.crypto.randomUUID === 'function') {
        return globalThis.crypto.randomUUID();
    }

    return `k-${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}

export function createApi(deckUrl, fetcher = (...args) => globalThis.fetch(...args)) {
    let etag = null;
    let catalogueInFlight = null;

    async function unwrap(response) {
        let payload = null;
        try {
            payload = await response.json();
        } catch (error) {
            throw new ApiError('MALFORMED_RESPONSE', `The server answered ${response.status} without JSON.`, response.status);
        }
        if (payload && payload.data && typeof payload.data.etag === 'string') {
            etag = payload.data.etag;
        }
        if (!response.ok || !payload || payload.success !== true) {
            const error = (payload && payload.error) || {};
            throw new ApiError(
                error.code || 'HTTP_ERROR',
                error.message || `The server answered ${response.status}.`,
                response.status,
                error.rule || null,
                payload ? payload.data ?? null : null,
                payload && payload.error ? payload.error : null,
            );
        }

        return payload.data;
    }

    async function call(method, path, body, write = true) {
        const headers = { Accept: 'application/json' };
        const init = { method, headers };
        if (body !== undefined) {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(body);
        }
        if (write) {
            headers['Idempotency-Key'] = idempotencyKey();
            if (etag) {
                headers['If-Match'] = etag;
            }
        }
        let response;
        try {
            response = await fetcher(`${deckUrl}${path}`, init);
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
            response = await fetcher(`${deckUrl}/catalog${query ? `?${query}` : ''}`, {
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            });
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return null;
            }
            throw new ApiError('NETWORK', 'The server could not be reached.', 0);
        }
        try {
            return await unwrap(response);
        } catch (error) {
            // Cancelled while its body was read: a newer request answers instead, nothing failed.
            if (controller.signal.aborted) {
                return null;
            }
            throw error;
        }
    }

    /**
     * The drawing of the analysis (cyberpunk E6/4.1): an HTML fragment on success, the project's JSON envelope on a
     * refusal (`404 UNKNOWN_DECK`, `422 ANALYSIS_REFUSED`), which becomes the same `ApiError` as any other route.
     */
    async function drawing() {
        let response;
        try {
            response = await fetcher(`${deckUrl}/analysis/drawing`, { method: 'GET', headers: { Accept: 'text/html' } });
        } catch (error) {
            throw new ApiError('NETWORK', 'The server could not be reached.', 0);
        }
        if (response.ok) {
            return response.text();
        }

        return unwrap(response);
    }

    return {
        state: () => call('GET', '', undefined, false),
        catalogue,
        add: (cardId, section, delta) => call('POST', '/cards', { cardId, section, delta }),
        clear: (section = null) => call('POST', '/clear', section ? { section } : {}),
        rename: (name) => call('PATCH', '', { name }),
        review: (text) => call('POST', '/import', { text, dryRun: true }, false),
        apply: (text, mode) => call('POST', '/import', { text, dryRun: false, mode }),
        // The analysis (cyberpunk E5/4.3): re-run with the revision the screen holds; read as its drawing (E6/4.1).
        runAnalysis: (revision) => call('POST', '/analysis', { revision }, false),
        drawing,
        // The interaction graph (cyberpunk E5/4.4): read without an account, recomputed on the deck as it is now.
        interactions: () => call('GET', '/interactions', undefined, false),
        etag: () => etag,
    };
}

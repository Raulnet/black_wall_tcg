/*
 * L'état de l'écran, et rien d'autre.
 *
 * **Ce fichier ne touche jamais au DOM et ne fait jamais de `fetch`.** C'est la seule règle
 * d'architecture qui compte dans cette couche : elle rend l'état testable sans navigateur,
 * et elle empêche les rendus en cascade où une mutation redessine trois fois le même écran.
 *
 * Pas de framework : un objet gelé et un émetteur. `commit` remplace l'état plutôt que de le
 * modifier, donc un module de rendu qui a gardé une référence voit un objet cohérent, jamais
 * un état à moitié écrit.
 */

const listeners = new Map();

let state = Object.freeze({
    /** Critères du catalogue, tels que le serveur les a validés en dernier. */
    filters: {},
    /** La page courante du catalogue, ou null tant que rien n'a été chargé. */
    catalog: null,
    /** 'grid' | 'table' — la vue du catalogue, mémorisée dans l'url. */
    view: 'grid',
    /** Une requête est en vol : le rendu passe en `aria-busy` sans se vider. */
    loading: false,
    /** Message d'échec à afficher, ou null. */
    error: null,

    /** L'état du deck tel que le serveur l'a renvoyé en dernier — jamais une copie divergente. */
    deck: null,
    /** 'list' | 'grid' | 'text' — la vue du panneau Deck, mémorisée dans l'url. */
    deckView: 'list',
    /**
     * `Map<cardId:group, delta>` — les mutations optimistes non encore confirmées.
     *
     * C'est **la seule** chose que le client sait et que le serveur ignore, et elle est
     * temporaire par construction : elle sert au rendu (`.is-pending`, compteur optimiste)
     * et au rollback, jamais de source de vérité. Le §0.3-4 l'exige et c'est ce qui évite
     * qu'un deck existe en deux versions dont la mauvaise est celle qu'on voit.
     */
    pending: new Map(),
    /** 'saved' | 'saving' | 'failed' — ce que l'en-tête affiche. */
    saving: 'saved',
    /** Vrai après deux échecs réseau consécutifs. */
    offline: false,

    /** Le dernier calcul de KPI reçu, ou null tant qu'aucun n'existe. */
    analysis: null,
    /** Un recalcul est en vol : le panneau le dit **sans se vider**. */
    analysisPending: false,

    /**
     * La dernière phrase à annoncer dans la région `aria-live`.
     *
     * Elle vit dans l'état plutôt que d'être écrite directement, pour que `mutations.js`
     * reste sans DOM — la règle d'architecture de cette couche.
     */
    announcement: '',
});

export function get() {
    return state;
}

export function on(event, handler) {
    if (!listeners.has(event)) {
        listeners.set(event, new Set());
    }

    listeners.get(event).add(handler);

    return () => listeners.get(event).delete(handler);
}

/**
 * Applique un correctif et notifie.
 *
 * L'événement est explicite plutôt que déduit des clés modifiées : deux changements peuvent
 * toucher la même clé pour des raisons différentes (un filtre appliqué, une url relue au
 * retour arrière), et seul l'appelant sait lequel c'est.
 */
export function commit(patch, event) {
    state = Object.freeze({ ...state, ...patch });
    emit(event, state);
}

function emit(event, payload) {
    const handlers = listeners.get(event);
    if (!handlers) {
        return;
    }

    handlers.forEach((handler) => handler(payload));
}

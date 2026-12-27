/*
 * LE LECTEUR DE PAS — cyberpunk E9/5.2. Logique PURE, sans DOM : `fetch`, le jeton de pas et le rendu sont injectés,
 * pour que la boucle s'éprouve sans navigateur (`tests/js/unit/session-cyberpunk-advance.test.js`).
 *
 * `POST /api/sessions/{id}/advance` fait UN pas (`.agent/routing.md`, ADR 0089) : la décision d'un siège CPU, ou une
 * tâche que les règles imposent. Le lecteur ne sait pas quel pas vient — il ne lit que deux choses de la projection :
 *
 *   - `mayAdvance()` : il demande un pas tant que la partie n'est pas finie (`result`) et qu'aucune demande n'est posée
 *     au siège qui regarde (`awaiting.seat` = `viewer`) ; une demande posée à l'autre siège (le CPU) se résout par un
 *     pas comme une tâche imposée. Sans siège (`viewer` à `null`), il ne demande rien : la route exige un siège ;
 *   - la réponse : `data.projection`, l'état d'après, rendu tel quel (`show`) sous un JETON DE PAS (`CpAnim.step()`,
 *     guide des animations §7 bis) ouvert pour ce pas et refermé à la fin de son geste ; `skip()` fait filer le geste
 *     en cours vers son état d'après. Le pas suivant n'est demandé qu'une fois le précédent peint.
 *
 * Il s'arrête sur trois choses, et le dit : une demande au siège qui regarde ou la partie finie (`stopped`), un refus du
 * serveur, son message tel qu'il l'a écrit (`error`), et un serveur qui ne fait plus avancer la partie — le même rang
 * rendu sans demande ni fin (`stalled`), le garde-fou contre une boucle sans fin. E9/5.20 : une quatrième, un pas
 * demandé qui n'a reçu aucune réponse (`unreached`, le `fetch` qui lève) — le lecteur s'arrête sur le dernier état
 * peint et ne redemande rien de lui-même ; la page le dit et le joueur le relance. `step: null` n'est pas une erreur
 * (ADR 0089) : il arrête le lecteur, et n'est un blocage que si rien ne l'explique. E12/5.1 : une cinquième, le moteur du
 * jeu qui ne sert pas le pas (`502`, `503` ; `engine`, le message servi). Le rang a pu être écrit avant la panne : le pas
 * n'est jamais redemandé d'ici, c'est « Reprendre » qui relit `/state` d'abord.
 *
 * E9/5.16 (la concession) : la page peut RETENIR le lecteur (`hold()`) pendant que sa fenêtre de confirmation est
 * ouverte — le pas en cours se finit, le suivant n'est pas demandé — puis le relâcher (`release()`), où il reprend, ou
 * l'arrêter (`release(true)`), où la lecture en cours rend `halted` sans demander d'autre pas : la concession écrit un
 * rang, et un pas demandé au rang d'avant serait refusé (`409`).
 *
 * E9/5.21 (le tour de l'adversaire, ADR 0782) : un pas peint peut TENIR avant le suivant — `rest(model, drawn)` rend le
 * temps de la tenue (`drawn`, ce que `show()` a rendu : un geste a-t-il été nommé ?), `0` pour aucune. La tenue se joue
 * sous le jeton du pas : `busy()` reste vrai, et `skip()` la coupe comme il fait filer un geste (§7 bis).
 *
 * E15/4.2 (le siège qui cherche) : `asking(model)` est appelée quand un pas est demandé et rend de quoi finir, appelé dès que
 * la réponse arrive ou manque : la page y dit que l'adversaire cherche, le temps de la requête.
 *
 * Aucune interrogation de `/state` : chaque état vient de la réponse au pas qui l'a écrit.
 */

import { engineDown } from './board-act.js';
import { readBoard } from './board-read.js';

/**
 * Le lecteur peut-il demander un pas à partir de cet état ?
 *
 * @param {object|null} model le modèle de `readBoard()`
 */
export function mayAdvance(model) {
    if (!model || model.result || model.viewer === null) {
        return false;
    }

    return !(model.awaiting && model.awaiting.seat === model.viewer);
}

/**
 * La lecture d'une réponse de `/advance` : `{ok: true, model, stepped}` ou `{ok: false, message}`, plus `engine: true`
 * quand le moteur n'a pas servi ; un pas qui n'a reçu
 * aucune réponse ne passe pas par ici (`{ok: false, unreached: true}`, `requestStep()`).
 *
 * @param {number} status
 * @param {object|null} body
 */
export function readAdvance(status, body) {
    if (status >= 200 && status < 300 && body?.success !== false) {
        const model = readBoard({ projection: body?.data?.projection ?? null });
        if (model) {
            return { ok: true, model, stepped: body.data.step !== null && body.data.step !== undefined };
        }
    }
    const error = body?.error ?? {};

    return {
        ok: false,
        message: typeof error.message === 'string' && error.message !== '' ? error.message : `HTTP ${status}`,
        ...(engineDown(status, body) ? { engine: true } : {}),
    };
}

/**
 * Un pas demandé au rang peint ; une requête qui n'aboutit pas rend `{ok: false, unreached: true}`.
 *
 * @param {string} url l'adresse de `/advance` que le gabarit sert
 * @param {number} seq
 * @param {typeof fetch} fetchImpl
 */
export async function requestStep(url, seq, fetchImpl = fetch) {
    let response;
    try {
        response = await fetchImpl(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ seq }),
        });
    } catch {
        return { ok: false, unreached: true };
    }
    let body = null;
    try {
        body = await response.json();
    } catch {
        body = null;
    }

    return readAdvance(response.status, body);
}

/** Le jeton d'un pas : celui de la couche d'animation, ou un jeton muet quand elle n'a pas chargé. */
const MUTE = { skip() {}, end() {} };

/**
 * Le lecteur.
 *
 * @param {{url: string, show: function(object): Promise<*>, token?: function(): {skip: function, end: function},
 *          rest?: function(object, *): number, asking?: function(object): function(): void,
 *          fetchImpl?: typeof fetch, limit?: number}} options `show(model)` peint
 *        l'état d'un pas et joue son geste ; `token()` ouvre le jeton du pas ; `rest(model, drawn)` le temps que tient
 *        un pas peint (E9/5.21) ; `limit` borne le nombre de pas d'une lecture (garde-fou)
 */
export function stepReader({ url, show, token = () => MUTE, rest = () => 0, asking = () => () => {},
    fetchImpl = fetch, limit = 10000 }) {
    let open = null;
    let held = null;
    let halted = false;
    let cut = null;

    /** La tenue d'un pas peint : `ms` millisecondes, ou moins si `skip()` la coupe. */
    function pause(ms) {
        return new Promise((resolve) => {
            const timer = setTimeout(() => {
                cut = null;
                resolve();
            }, ms);
            cut = () => {
                clearTimeout(timer);
                cut = null;
                resolve();
            };
        });
    }

    /** Attend que la page relâche le lecteur ; rend `true` si elle l'a arrêté. */
    async function gate() {
        while (held) {
            await held.promise;
        }

        return halted;
    }

    /** Un pas : demandé, puis peint sous son jeton. Rend l'issue, ou le nouvel état. */
    async function once(model) {
        const answered = asking(model);
        const answer = await requestStep(url, model.sequence, fetchImpl);
        answered();
        if (answer.unreached) {
            return { model, unreached: true };
        }
        if (answer.engine) {
            return { model, engine: answer.message };
        }
        if (!answer.ok) {
            return { model, error: answer.message };
        }
        const next = answer.model;
        const moved = Number.isInteger(next.sequence) && Number.isInteger(model.sequence)
            && next.sequence > model.sequence;
        if (!moved) {
            return mayAdvance(next) ? { model, stalled: true } : { model: next, stopped: true };
        }
        open = token() ?? MUTE;
        try {
            const drawn = await show(next);
            const ms = answer.stepped ? Number(rest(next, drawn)) || 0 : 0;
            if (ms > 0) {
                await pause(ms);
            }
        } finally {
            open.end();
            open = null;
        }

        return answer.stepped ? { model: next } : { model: next, stopped: true };
    }

    return {
        /**
         * Lit les pas à partir d'un état déjà peint, jusqu'à l'arrêt.
         *
         * @param {object} start
         * @returns {Promise<{model: object, steps: number, error?: string, stalled?: boolean, unreached?: boolean,
         *     engine?: string, halted?: boolean}>}
         */
        async run(start) {
            let model = start;
            for (let steps = 0; steps < limit; steps += 1) {
                if (!mayAdvance(model)) {
                    return { model, steps };
                }
                if (await gate()) {
                    return { model, steps, halted: true };
                }
                const issue = await once(model);
                if (issue.error !== undefined || issue.stalled || issue.stopped || issue.unreached
                    || issue.engine !== undefined) {
                    return { ...issue, steps: steps + (issue.model === model ? 0 : 1) };
                }
                model = issue.model;
            }

            return { model, steps: limit, stalled: true };
        },

        /** Saute à la fin du geste en cours (§7 bis) et coupe la tenue en cours ; sans pas en cours, ne fait rien. */
        skip() {
            open?.skip();
            cut?.();
        },

        /** Retient le lecteur avant son prochain pas (E9/5.16) ; le pas en cours se finit. */
        hold() {
            halted = false;
            if (!held) {
                let open_ = null;
                const promise = new Promise((resolve) => { open_ = resolve; });
                held = { promise, open: open_ };
            }
        },

        /** Relâche le lecteur retenu : il reprend, ou, `stop` vrai, la lecture en cours s'arrête sur `halted`. */
        release(stop = false) {
            halted = stop;
            const was = held;
            held = null;
            was?.open();
        },

        /** Un pas se joue-t-il en ce moment ? */
        busy() {
            return open !== null;
        },
    };
}

/*
 * LE SEUL MODULE DES ÉCRANS DE CAMPAGNES QUI PARLE HTTP (cyberpunk E14/5.1).
 *
 * `ask()` rend `data`, ou lève un `Refusal` : le code, le message du serveur mot pour mot, et ses lignes
 * (`violations`) quand il en a. Une réponse qui n'est pas l'enveloppe de l'API — une page d'erreur, un réseau
 * coupé — est un refus comme un autre, sans ligne.
 */

export class Refusal extends Error {
    constructor(code, message, violations = []) {
        super(message);
        this.code = code;
        this.violations = violations;
    }
}

export async function ask(url, method = 'GET', body = undefined) {
    let response;
    let answer;
    try {
        response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', ...(body === undefined ? {} : { 'Content-Type': 'application/json' }) },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        answer = await response.json();
    } catch {
        throw new Refusal('NO_ANSWER', response
            ? `The server answered ${response.status} without saying why.`
            : 'The server does not answer.');
    }
    if (!response.ok || answer?.success !== true) {
        const { code = 'FAILED', message = `The server answered ${response.status}.`, violations = [] } = answer?.error ?? {};
        throw new Refusal(code, message, violations);
    }

    return answer.data;
}

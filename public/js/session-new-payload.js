/*
 * Le siège tel que `POST /api/sessions` le reçoit — la partie PURE de l'écran de création.
 *
 * Elle vit à part de `session-new.js` pour une seule raison : `node --test` l'éprouve sans DOM
 * (`tests/js/unit/session-new-payload.test.js`). Le formulaire lit ses champs et lui passe des
 * VALEURS ; elle ne décide rien que le serveur ne tranche déjà.
 *
 * <a id="le-comportement-est-choisi"></a>
 * **Un siège CPU envoie son `behaviour`** (ADR 0105) : la valeur est l'une des `<option>` que le
 * serveur a servies — la liste que le plugin offre, son défaut présélectionné —, et la route refuse
 * en `422` tout identifiant qui n'y est pas. Le client choisit parmi ce qui est servi, il n'invente
 * rien. Un siège humain n'en envoie **aucun** : la clef absente est la réponse, un humain décide
 * lui-même, et `game_session_seats.behaviour` reste `NULL`. Un siège CPU sans valeur (un écran qui
 * n'aurait servi aucune option) n'envoie rien non plus, et reçoit le défaut du plugin côté serveur.
 */

/**
 * @param {{deck: number, controller: string, name: string, behaviour?: string|null}} seat
 *
 * @returns {{deck: number, controller: string, name: string|null, behaviour?: string}}
 */
export function seatPayload({ deck, controller, name, behaviour = null }) {
    const payload = { deck, controller, name: name.trim() || null };

    if (controller === 'cpu' && typeof behaviour === 'string' && behaviour !== '') {
        payload.behaviour = behaviour;
    }

    return payload;
}

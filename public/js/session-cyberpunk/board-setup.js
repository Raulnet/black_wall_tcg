/*
 * LA MISE EN PLACE, LUE DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.1, la séquence B1 de `cp-anim-kit.html`.
 * Logique PURE, sans DOM.
 *
 * Deux lectures, et rien de décidé :
 *
 *   - `questionOf()` : la question de la mise en place posée AU SIÈGE QUI REGARDE — `awaiting.kind` `first_or_second`
 *     (7.5.2) ou `mulligan` (7.9.2), son siège celui de `projection.viewer` — et les gestes qu'il peut y faire, une par
 *     entrée de `legalActions`, DANS L'ORDRE SERVI, avec le libellé servi. L'écran n'en compose aucune : il renverra
 *     l'identifiant tel quel à `POST /action` (`{seq, actionId}`, `.agent/routing.md`), le serveur jugeant qu'il est dans l'offre ;
 *   - `gestureOf()` : le geste de B1 que nomme le pas du rang (`projection.step`, `CyberpunkStepView`) — le lancer des
 *     d20, les mélanges et la main de départ, la dépense des deux Legends après les mulligans (ADR 0674, E8/2.3.1), le
 *     début de partie ; et, pour une réponse, le choix d'ordre, la main gardée ou rendue. Un pas qu'il ne connaît pas
 *     ne nomme aucun geste : la page peint l'état, sans animer.
 *
 * Le pas d'un rang copié (`origin`, `rollback`) ne nomme rien : la copie d'un point de fixture ne garde pas le pas qui
 * y menait (nommé dans la fiche 5.1).
 */

/** Les demandes de la mise en place auxquelles l'écran sait répondre, dans le vocabulaire fermé du plugin. */
export const SETUP_QUESTIONS = ['first_or_second', 'mulligan'];

const IMPOSED = {
    roll_for_chooser: 'roll',
    shuffle_and_draw: 'deal',
    mulligan_redraw: 'redraw',
    spend_legends: 'spend',
    begin_first_turn: 'begin',
};

const ANSWERS = { go_first: 'chosen', go_second: 'chosen', keep_hand: 'kept', use_mulligan: 'returned' };

/**
 * La question de la mise en place posée au siège qui regarde, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{kind: string, rule: string|null, actions: {id: string, label: string|null, rule: string|null}[]}|null}
 */
export function questionOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || !SETUP_QUESTIONS.includes(asked.kind)) {
        return null;
    }
    if (model.viewer === null || asked.seat !== model.viewer || model.legalActions.length === 0) {
        return null;
    }

    return { kind: asked.kind, rule: asked.rule ?? null, actions: [...model.legalActions] };
}

/**
 * L'attente de la mise en place posée à L'AUTRE siège (« En attente de l'adversaire · mulligan »), ou `null`.
 *
 * @param {object} model
 * @returns {{kind: string, label: string}|null}
 */
export function waitOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || !SETUP_QUESTIONS.includes(asked.kind)) {
        return null;
    }
    if (model.viewer === null || !Number.isInteger(asked.seat) || asked.seat === model.viewer) {
        return null;
    }

    return { kind: asked.kind, label: asked.label ?? asked.kind };
}

/**
 * Le geste de B1 que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: string, seat: number|null, step: object}|null}
 */
export function gestureOf(step) {
    if (!step || typeof step !== 'object') {
        return null;
    }
    const seat = Number.isInteger(step.seat) ? step.seat : null;
    if (step.kind === 'imposed' && IMPOSED[step.step]) {
        return { name: IMPOSED[step.step], seat, step };
    }
    if (step.kind === 'answer' && ANSWERS[step.actionId]) {
        return { name: ANSWERS[step.actionId], seat, step };
    }

    return null;
}

/** Les deux d20 d'un lancer (`revealed.rolls`, siège 0 puis siège 1) et qui choisit (`null` : égalité). */
export function rollsOf(step) {
    const rolls = Array.isArray(step?.revealed?.rolls) ? step.revealed.rolls : [];
    const chooser = step?.revealed?.chooser;

    return { rolls, chooser: Number.isInteger(chooser) ? chooser : null };
}

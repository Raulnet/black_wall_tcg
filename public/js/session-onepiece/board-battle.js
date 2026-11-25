/*
 * ÊTRE ATTAQUÉ À L'ÉCRAN, sa moitié PURE — one-piece E6/4.8. Éprouvée par `tests/js/unit/session-onepiece-battle.test.js`,
 * sans DOM ; `board-battle-gesture.js` la pose sur le plateau.
 *
 * Le combat est SERVI (`state.battle`, E5/4.13 à 4.15) : son étape (`step`), l'attaquant et la cible, publics. Ce
 * module en tire ce que l'écran dessine — la flèche (`arrowOf()`), les deux Demandes du joueur attaqué — et ce qu'il
 * offre, recopié de `legalActions` :
 *
 *   - `block` (7.1.2.1) : `block:{carte}` pour chaque `[Bloqueur]` qu'il peut épuiser, `no_block` (« Don't block ») ;
 *   - `counter` (7.1.3.1) : `counter_character:{carte},{receveur}` pour chaque Personnage de la main ET chaque carte qui
 *     peut recevoir son Contre (le Leader, puis chaque Personnage), `no_counter` (« Don't counter ») ; un Événement
 *     `[Contre]` offert (`counter_event`) n'est pas posé, sa carte éteinte : son tampon n'est pas servi aux routes
 *     (`payment_not_served`, E5/4.25, question 3) — E6/4.19, écart 1.
 *
 * Il ne DÉCIDE rien (`.agent/plateau.md`) : aucune puissance comparée, aucun « ce contre suffit » ; les deux puissances
 * de la Demande « Counter? » sont celles que l'état SERT (`derived.power`), imprimées telles quelles.
 *
 * La comparaison (E6/4.9, `clashResultHtml()`) : les deux puissances que le mouvement `clash` SERT, le signe que son
 * issue servie (`won`) nomme — `≥` passée, `<` ratée — et le verdict que le lecteur de pas a lu dans le rang ; rien
 * n'y est comparé.
 */

import { escapeHtml } from './board-view.js';

export const BLOCK = 'block';
export const NO_BLOCK = 'no_block';
export const COUNTER_CHARACTER = 'counter_character';
export const NO_COUNTER = 'no_counter';

/** Les touches de la Demande (`KeyboardEvent.key`, comparé sans casse) : des identifiants, pas des textes. */
export const KEY_NO_BLOCK = 'enter';
export const KEY_NO_COUNTER = 'escape';
export const KEY_COUNTER = 'c';

/** La marque d'une carte offerte (`.fx-select`), celle de la carte de Contre choisie (`.fx-answer`). */
export const OFFERED = 'fx-select';
export const CHOSEN = 'fx-answer';

/**
 * Le combat est-il à dessiner ? Servi, et la partie pas finie : dans le rang final, `battle` reste à l'étape `end`
 * sans `expire` (E5/4.28) — l'écran ne dessine alors ni flèche ni bande (question 2 de la fiche, option A).
 */
export function battleShown(model) {
    return model?.battle !== null && model?.battle !== undefined && !model.outcome;
}

/** La flèche du combat : de l'attaquant à sa cible, toutes deux servies ; `null` sans cible ou hors combat. */
export function arrowOf(model) {
    if (!battleShown(model) || !model.battle.attacker || !model.battle.target) {
        return null;
    }

    return { attacker: model.battle.attacker, target: model.battle.target };
}

/** Les `[Bloqueur]` offerts : identité de la carte → identifiant à envoyer. */
export function blockOffers(actions) {
    return new Map((actions ?? []).filter((action) => action.kind === BLOCK && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));
}

/**
 * Les Contres de Personnage offerts : identité de la carte de la main → (identité du receveur → identifiant à envoyer),
 * dans l'ordre servi.
 *
 * @returns {Map<string, Map<string, string>>}
 */
export function counterOffers(actions) {
    const offers = new Map();
    for (const action of actions ?? []) {
        if (action.kind !== COUNTER_CHARACTER || action.designates?.length !== 2) {
            continue;
        }
        const [card, receiver] = action.designates;
        if (!offers.has(card)) {
            offers.set(card, new Map());
        }
        offers.get(card).set(receiver, action.id);
    }

    return offers;
}

/**
 * Ce qu'un clic sur une carte de Contre fait : un seul receveur offert, l'identifiant part (`send`) ; plusieurs, les
 * receveurs s'allument et un second clic choisit (`receivers`). `null` pour une carte qui n'est pas offerte.
 *
 * @returns {{send: string}|{receivers: Map<string, string>}|null}
 */
export function counterPick(offers, card) {
    const receivers = offers.get(card);
    if (!receivers || receivers.size === 0) {
        return null;
    }

    return receivers.size === 1 ? { send: [...receivers.values()][0] } : { receivers };
}

/** La marque de chaque carte de la main pendant la demande `counter` : offerte, ou éteinte (ligne 8.2). */
export function counterMarks(model, unplayable) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const offers = counterOffers(model.actions);
    const marks = {};
    for (const card of me?.hand.cards ?? []) {
        if (card.id) {
            marks[card.id] = offers.has(card.id) ? OFFERED : unplayable;
        }
    }

    return marks;
}

/** Une carte en jeu par son identité, avec son nom imprimé (le catalogue) et sa puissance SERVIE. */
function inPlay(model, catalogue, id) {
    for (const seat of model.seats) {
        const found = [seat.leader, seat.stage, ...seat.characters].find((card) => card?.id === id);
        if (found) {
            return { name: found.number ? catalogue?.[found.number]?.name ?? found.number : '—', power: found.power };
        }
    }

    return { name: '—', power: null };
}

const bold = (value) => `<b>${escapeHtml(value)}</b>`;

/** Un bouton de la Demande, l'identifiant offert porté (`data-answer`) ; rien quand il n'est pas offert. */
function button(id, key, label, kbd, t, ghost = true) {
    return id === null || id === undefined ? ''
        : `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}" data-answer="${escapeHtml(id)}"`
            + ` data-key="${key}">${t.html(label)} <kbd>${t.html(kbd)}</kbd></button>`;
}

/**
 * La Demande « Block? » (ligne 4.5, démo B7b) : la phrase qui nomme l'attaquant et la cible, puis « Don't block »
 * (`Entrée`, la touche de la démo B7b). Les `[Bloqueur]` offerts sont marqués sur le plateau.
 */
export function blockAskHtml(model, t, catalogue) {
    const attacker = inPlay(model, catalogue, model.battle?.attacker);
    const target = inPlay(model, catalogue, model.battle?.target);
    const refuse = (model.actions ?? []).find((action) => action.kind === NO_BLOCK)?.id ?? null;

    return `<p class="op-side__q">${t.html('ask.block')}</p>`
        + `<p class="op-side__why">${t.html('ask.block_why', { attacker: bold(attacker.name),
            target: bold(target.name) })}</p>`
        + `<div class="op-side__actions">${button(refuse, KEY_NO_BLOCK, 'ask.no_block', 'ask.key_confirm', t, false)}`
        + '</div>';
}

/**
 * La Demande « Counter? » (ligne 4.8, démos B5 et B7b) : les deux puissances SERVIES (l'attaquant, la cible), puis
 * « Counter… » (`C`, présent quand un Contre de Personnage est offert) et « Don't counter » (`Échap`).
 */
export function counterAskHtml(model, t, catalogue) {
    const attacker = inPlay(model, catalogue, model.battle?.attacker);
    const target = inPlay(model, catalogue, model.battle?.target);
    const power = (value) => bold(Number.isInteger(value) ? value : '—');
    const refuse = (model.actions ?? []).find((action) => action.kind === NO_COUNTER)?.id ?? null;
    const pick = counterOffers(model.actions).size > 0
        ? `<button type="button" class="op-btn" data-counter-pick data-key="${KEY_COUNTER}">`
            + `${t.html('ask.counter_pick')} <kbd>${t.html('ask.key_counter')}</kbd></button>` : '';

    return `<p class="op-side__q">${t.html('ask.counter')}</p>`
        + `<p class="op-side__why" data-counter-why>${t.html('ask.counter_why', {
            attacker: escapeHtml(attacker.name), attack: power(attacker.power),
            target: escapeHtml(target.name), defense: power(target.power) })}</p>`
        + `<div class="op-side__actions">${pick}`
        + `${button(refuse, KEY_NO_COUNTER, 'ask.no_counter', 'ask.key_cancel', t)}</div>`;
}

/** La phrase de la Demande une fois la carte de Contre choisie, ses receveurs allumés. */
export function counterReceiverHtml(name, t) {
    return t.html('ask.counter_receiver', { card: bold(name ?? '—') });
}

/**
 * Le combat compact à l'étape de Dégât (E6/4.9, ligne 4.11, démos B5, B6, B7) : les deux cartes nommées, leurs deux
 * puissances SERVIES, le signe de l'issue servie et le verdict ; `is-losing` quand l'attaque rate.
 *
 * @param {{attacker: {number: ?string}, target: {number: ?string}, attack: ?number, defense: ?number, won: ?boolean,
 *        verdict: {key: string, holes: object}}} call l'appel `clash` du lecteur de pas
 */
export function clashResultHtml(call, catalogue, t) {
    const name = (number) => (number ? catalogue?.[number]?.name ?? number : '—');
    const side = (card, role, kind, value) => `<div class="op-clash__side op-clash__side--${kind}">`
        + `<span class="op-clash__role">${t.html(role)}</span>`
        + `<span class="op-clash__name">${escapeHtml(name(card?.number))}</span>`
        + `<span class="op-clash__total">${escapeHtml(Number.isInteger(value) ? value : '—')}</span></div>`;
    const sign = call.won === true ? 'clash.won' : (call.won === false ? 'clash.lost' : 'clash.vs');

    return `<div class="op-clash${call.won === false ? ' is-losing' : ''}" role="group"`
        + ` aria-label="${t.html('clash.aria')}"`
        + ` data-clash-result data-attacker="${escapeHtml(call.attacker?.id ?? '')}" data-target="${escapeHtml(call.target?.id ?? '')}">`
        + side(call.attacker, 'clash.attacker', 'atk', call.attack)
        + `<div class="op-clash__vs"><span class="op-clash__sign">${t.html(sign)}</span>`
        + `<span class="op-clash__verdict">${t.html(call.verdict.key, call.verdict.holes)}</span></div>`
        + side(call.target, 'clash.attacked', 'def', call.defense) + '</div>';
}

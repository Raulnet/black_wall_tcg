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
 *     peut recevoir son Contre (le Leader, puis chaque Personnage), `counter_event:{carte}` pour chaque Événement
 *     `[Contre]` (E5/4.30 : son tampon est servi, ADR 0427), `no_counter` (« Don't counter »).
 *
 * LE GESTE DU CONTRE (E6/4.30, ADR 0428) : un DOUBLE CLIC sur une carte offerte, et le bonus d'un Personnage va à la
 * carte ATTAQUÉE (`battle.target`) — `counterSends()` ne retient d'un Personnage que l'offre qui nomme ce receveur ; le
 * choix d'un autre receveur, que la règle permet et que le moteur offre, n'a plus de geste. Un Événement offert envoie
 * `counter_event`, puis le tampon s'ouvre (ou les DON!! inclinées d'avance le couvrent, E6/4.29).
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

export const COUNTER_EVENT = 'counter_event';

/**
 * Les touches de la Demande (`KeyboardEvent.key`, comparé sans casse) : des identifiants, pas des textes. `Échap`
 * refuse, `Entrée` accepte, partout (ADR 0434) : « Don't block » est sur `Échap` ; `C` prend la première carte offerte
 * et `Entrée` l'envoie (`KEY_SEND`), comme le ferait son double clic.
 */
export const KEY_NO_BLOCK = 'escape';
export const KEY_NO_COUNTER = 'escape';
export const KEY_COUNTER = 'c';
export const KEY_SEND = 'enter';

/** Le nombre de clics du geste qui contre (`MouseEvent.detail`, `dblclick`) ; un clic simple n'envoie rien. */
export const COUNTER_CLICKS = 2;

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

/** Les Événements `[Contre]` offerts : identité de la carte de la main → identifiant à envoyer, dans l'ordre servi. */
export function counterEventOffers(actions) {
    return new Map((actions ?? []).filter((action) => action.kind === COUNTER_EVENT && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));
}

/**
 * Ce que le double clic sur chaque carte de la main envoie (ADR 0428) : pour un Personnage, l'offre qui donne son bonus
 * à la carte attaquée (`battle.target`) — une carte dont aucune offre ne nomme ce receveur n'a pas de geste — ; pour un
 * Événement, `counter_event`. Identité de la carte → identifiant servi.
 *
 * @returns {Map<string, string>}
 */
export function counterSends(model) {
    const target = model?.battle?.target ?? null;
    const sends = new Map();
    for (const [card, receivers] of counterOffers(model?.actions)) {
        if (target !== null && receivers.has(target)) {
            sends.set(card, receivers.get(target));
        }
    }
    for (const [card, id] of counterEventOffers(model?.actions)) {
        sends.set(card, id);
    }

    return sends;
}

/**
 * L'identifiant qu'un geste sur cette carte envoie : un double clic sur une carte offerte ; `null` pour un clic simple
 * ou une carte qui ne l'est pas.
 */
export function counterGestureOf(sends, card, clicks) {
    return clicks === COUNTER_CLICKS ? sends.get(card) ?? null : null;
}

/**
 * La marque de chaque carte de la main pendant la demande `counter` : offerte (un double clic contre), ou éteinte
 * (ligne 8.2) — un Événement `[Contre]` offert s'allume comme un Personnage (E6/4.30).
 */
export function counterMarks(model, unplayable) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const sends = counterSends(model);
    const marks = {};
    for (const card of me?.hand.cards ?? []) {
        if (card.id) {
            marks[card.id] = sends.has(card.id) ? OFFERED : unplayable;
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
 * (`Échap` — la démo B7b dit `Entrée`, l'ADR 0434 en décide autrement). Les `[Bloqueur]` offerts sont marqués sur le
 * plateau.
 */
export function blockAskHtml(model, t, catalogue) {
    const attacker = inPlay(model, catalogue, model.battle?.attacker);
    const target = inPlay(model, catalogue, model.battle?.target);
    const refuse = (model.actions ?? []).find((action) => action.kind === NO_BLOCK)?.id ?? null;

    return `<p class="op-side__q">${t.html('ask.block')}</p>`
        + `<p class="op-side__why">${t.html('ask.block_why', { attacker: bold(attacker.name),
            target: bold(target.name) })}</p>`
        + `<div class="op-side__actions">${button(refuse, KEY_NO_BLOCK, 'ask.no_block', 'ask.key_cancel', t, false)}`
        + '</div>';
}

/**
 * La Demande « Counter? » (ligne 4.8, démos B5 et B7b) : les deux puissances SERVIES (l'attaquant, la cible), le geste
 * (« Double click: counter, the bonus goes to the attacked card », ADR 0428 — la fenêtre des touches de la 4.28 n'est
 * pas branchée), les DON!! inclinées d'avance s'il y en a (E6/4.29), puis « Counter… » (`C`, présent quand une carte
 * est offerte) et « Don't counter » (`Échap`).
 *
 * @param {string} ahead la ligne des DON!! d'avance (`aheadHtml()`), vide sans elles
 */
export function counterAskHtml(model, t, catalogue, ahead = '') {
    const attacker = inPlay(model, catalogue, model.battle?.attacker);
    const target = inPlay(model, catalogue, model.battle?.target);
    const power = (value) => bold(Number.isInteger(value) ? value : '—');
    const refuse = (model.actions ?? []).find((action) => action.kind === NO_COUNTER)?.id ?? null;
    const sends = counterSends(model);
    const pick = sends.size > 0
        ? `<button type="button" class="op-btn" data-counter-pick data-key="${KEY_COUNTER}">`
            + `${t.html('ask.counter_pick')} <kbd>${t.html('ask.key_counter')}</kbd></button>` : '';

    return `<p class="op-side__q">${t.html('ask.counter')}</p>`
        + `<p class="op-side__why" data-counter-why>${t.html('ask.counter_why', {
            attacker: escapeHtml(attacker.name), attack: power(attacker.power),
            target: escapeHtml(target.name), defense: power(target.power) })}</p>`
        + (sends.size > 0 ? `<p class="op-side__why" data-counter-hint>${t.html('ask.counter_double')}</p>` : '')
        + ahead
        + `<div class="op-side__actions">${pick}`
        + `${button(refuse, KEY_NO_COUNTER, 'ask.no_counter', 'ask.key_cancel', t)}</div>`;
}

/** La phrase de la Demande une fois une carte de Contre prise au clavier (`C`) : `Entrée` l'envoie, `Échap` défait. */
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

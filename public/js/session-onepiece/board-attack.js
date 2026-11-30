/*
 * ATTAQUER À L'ÉCRAN, sa moitié PURE — one-piece E6/4.10. Éprouvée par `tests/js/unit/session-onepiece-attack.test.js`,
 * sans DOM ; `board-attack-gesture.js` la pose sur le plateau.
 *
 * L'attaque se VISE puis se VALIDE (ADR 0384) : le joueur prend un attaquant, puis sa cible ; la flèche se fixe et la
 * Demande pose « Attack X with Y? » ; rien n'est envoyé avant « Attack ». Le moteur garde ses deux actes : à la
 * validation, l'écran envoie `declare_attack:{attaquant}` (7.1.1.1), puis la réponse à la demande `attack_target`
 * (7.1.1.2) qui désigne la cible visée — les deux identifiants recopiés de l'offre, jamais composés.
 *
 * Ce module lit ce que le serveur SERT :
 *   - les attaquants : chaque `declare_attack` de `legalActions`, avec ses cibles (`targets`, E5/4.13.1) — un attaquant
 *     servi sans cible n'est pas pris ;
 *   - les cibles de la demande `attack_target` (`attack_target:{carte}`), une fois l'attaque déclarée ;
 *   - les deux puissances du cartouche et de la Demande : celles que l'état sert (`power`), imprimées telles quelles.
 *
 * Il ne DÉCIDE rien (`.agent/plateau.md`) : il ne dit ni qui peut attaquer ni qui peut être visé, il ne compare aucune
 * puissance et n'écrit aucune conséquence (« l'attaque ne passe pas ») — l'issue est celle que le combat servira.
 */

import { escapeHtml } from './board-view.js';

export const DECLARE_ATTACK = 'declare_attack';
export const ATTACK_TARGET = 'attack_target';

/** Les touches de la validation (`KeyboardEvent.key`, comparé sans casse) : des identifiants, pas des textes. */
export const KEY_ATTACK = 'enter';
export const KEY_CANCEL = 'escape';

/** La marque d'un attaquant offert, celle d'une cible offerte par la demande `attack_target` (`.fx-select`). */
export const OFFERED = 'fx-select';

/**
 * Les attaquants offerts : identité de la carte → `{actionId, targets}`, dans l'ordre servi. Un `declare_attack` sans
 * cible servie n'en est pas un ici : l'écran n'aurait rien à viser.
 *
 * @returns {Map<string, {actionId: string, targets: string[]}>}
 */
export function attackOffers(actions) {
    const offers = new Map();
    for (const action of actions ?? []) {
        if (action.kind !== DECLARE_ATTACK || action.designates?.length !== 1 || !Array.isArray(action.targets)
            || action.targets.length === 0) {
            continue;
        }
        offers.set(action.designates[0], { actionId: action.id, targets: [...action.targets] });
    }

    return offers;
}

/** Le serveur offre-t-il une attaque à la demande en cours ? */
export function offersAttack(model) {
    return attackOffers(model?.actions).size > 0;
}

/** Les cibles de la demande `attack_target` : identité de la carte → identifiant à envoyer. */
export function targetOffers(actions) {
    return new Map((actions ?? []).filter((action) => action.kind === ATTACK_TARGET && action.designates?.length === 1)
        .map((action) => [action.designates[0], action.id]));
}

/**
 * Ce que l'écran fait de la cible VISÉE une fois l'attaque déclarée, au rang que la déclaration a rendu :
 *   - `send` : la demande `attack_target` est posée au joueur et offre la cible visée — son identifiant part ;
 *   - `gone` : la demande est posée mais n'offre plus la cible visée — la bulle de refus le dit, et la demande est
 *     posée telle que servie (livrable 1) ;
 *   - `wait` : une autre question s'est ouverte entre les deux (un effet), ou la partie avance — l'écran la pose (ou
 *     s'arrête dessus) et garde la cible visée pour la demande `attack_target` qui suivra.
 *
 * @param {object} model le modèle du rang rendu par la déclaration (`readBoard()`)
 * @param {{attacker: string, target: string}} aimed l'attaque visée et validée
 * @returns {{plan: 'send', actionId: string}|{plan: 'gone'}|{plan: 'wait'}}
 */
export function afterDeclare(model, aimed) {
    if (!model?.awaiting || model.awaiting.seat !== model.viewer || model.awaiting.kind !== ATTACK_TARGET) {
        return { plan: 'wait' };
    }
    const actionId = targetOffers(model.actions).get(aimed?.target) ?? null;

    return actionId === null ? { plan: 'gone' } : { plan: 'send', actionId };
}

/** Une carte en jeu par son identité : son nom imprimé (le catalogue) et sa puissance SERVIE. */
export function inPlayCard(model, catalogue, id) {
    for (const seat of model?.seats ?? []) {
        const found = [seat.leader, seat.stage, ...(seat.characters ?? [])].find((card) => card?.id === id);
        if (found) {
            return { name: found.number ? catalogue?.[found.number]?.name ?? found.number : '—', power: found.power };
        }
    }

    return { name: '—', power: null };
}

const powerText = (value) => (Number.isInteger(value) ? String(value) : '—');

/** Le cartouche au survol d'une cible : « Attack · 5000 vs 5000 », les deux puissances servies. */
export function attackLabel(model, attacker, target, t) {
    return t.text('attack.drop_label', {
        attack: powerText(inPlayCard(model, {}, attacker).power),
        defense: powerText(inPlayCard(model, {}, target).power),
    });
}

/**
 * La Demande de validation (ligne 4.1, démo du jeu libre) : « Attack X with Y? », les deux puissances servies, puis
 * « Attack » (`Entrée`) et « Cancel » (`Échap`). Les boutons ne portent pas `data-answer` : ce n'est pas une réponse à
 * la demande `main`, rien n'est envoyé avant « Attack ».
 */
export function attackAskHtml(model, aimed, t, catalogue) {
    const attacker = inPlayCard(model, catalogue, aimed.attacker);
    const target = inPlayCard(model, catalogue, aimed.target);
    const bold = (value) => `<b>${escapeHtml(value)}</b>`;
    const button = (act, key, label, kbd, ghost) => `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}"`
        + ` data-attack="${act}" data-key="${key}">${t.html(label)} <kbd>${t.html(kbd)}</kbd></button>`;

    return `<section class="op-side__ask" data-ask-kind="attack" aria-label="${t.html('ask.aria')}">`
        + `<p class="op-side__q">${t.html('ask.attack', { target: bold(target.name), attacker: bold(attacker.name) })}`
        + '</p>'
        + `<p class="op-side__why">${t.html('ask.attack_why', { attack: bold(powerText(attacker.power)),
            defense: bold(powerText(target.power)) })}</p>`
        + `<div class="op-side__actions">${button('go', KEY_ATTACK, 'ask.attack_go', 'ask.key_confirm', false)}`
        + `${button('cancel', KEY_CANCEL, 'ask.attack_cancel', 'ask.key_cancel', true)}</div></section>`;
}

/**
 * La demande `attack_target` posée telle que servie (une page rechargée entre les deux réponses, ou la cible visée qui
 * n'est plus offerte) : l'attaquant nommé, les cibles offertes marquées sur le plateau — un clic attaque.
 */
export function targetAskHtml(model, t, catalogue) {
    const attacker = inPlayCard(model, catalogue, model.battle?.attacker);

    return `<p class="op-side__q">${t.html('ask.attack_target')}</p>`
        + `<p class="op-side__why">${t.html('ask.attack_target_why', { attacker: `<b>${escapeHtml(attacker.name)}</b>` })}`
        + '</p>';
}

/** La bulle de refus quand la cible visée n'est plus offerte une fois l'attaque déclarée. */
export function goneText(model, aimed, t, catalogue) {
    return t.text('attack.gone', { target: inPlayCard(model, catalogue, aimed.target).name });
}

/**
 * Le geste d'attaquer, aux options d'`op-dnd.js` (`canAttack`, `attackTargets`, `attackLabel`, `onAttack`,
 * `onCannotAttack`) et à celles que `board-drag.js` demande à tout geste (`claims`, `kinds`, `kindOf`, `targets`,
 * `label`, `onDrop`), écrit sur des éléments OPAQUES (`idOf` lit l'identité servie d'une carte, `cardOf` rend l'élément
 * d'une identité) : éprouvable sans DOM. Les trois chemins d'`op-dnd.js` — le clic, le glisser, le clavier — finissent
 * par le même `onAttack(carte, cible)`, donc par la même validation (`validate`).
 *
 * Glissé dans sa rangée, l'attaquant ne prend pas ce geste : `kindOf` rend `null`, et `board-drag.js` passe la main au
 * rangement des Personnages (E6/4.25, `board-arrange.js`).
 *
 * @param {object} p
 * @param {Map<string, {actionId: string, targets: string[]}>} p.offers `attackOffers()`
 * @param {function} p.idOf `idOf(element)` : l'identité servie d'une carte dessinée
 * @param {function} p.cardOf `cardOf(id)` : l'élément de la carte en jeu, ou `null`
 * @param {function} p.label `label(attacker, target)` : le cartouche, par identités
 * @param {function} p.validate `validate({attacker, target, actionId, card, element})` : la Demande de validation ;
 *        rend une promesse tenue quand elle est répondue
 */
export function attackDrag({ offers, idOf, cardOf, label, validate }) {
    const offered = (card) => offers.has(idOf(card));

    return {
        kinds: [],
        claims: offered,
        kindOf: () => null,
        targets: () => [],
        label: () => '',
        onDrop: (card, target, kind, back) => (back ? back() : null),
        canAttack: offered,
        attackTargets: (card) => (offers.get(idOf(card))?.targets ?? []).map(cardOf).filter(Boolean),
        attackLabel: (card, target) => label(idOf(card), idOf(target)),
        onCannotAttack: () => null,
        onAttack(card, target) {
            const offer = offers.get(idOf(card));
            const aimed = idOf(target);
            if (!offer || !offer.targets.includes(aimed)) {
                return null;
            }

            return validate({ attacker: idOf(card), target: aimed, actionId: offer.actionId, card, element: target });
        },
    };
}

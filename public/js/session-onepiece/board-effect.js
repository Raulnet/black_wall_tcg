/*
 * L'EFFET JOUÉ À L'ÉCRAN — one-piece E6/4.12, sa moitié PURE (lignes 4.3, 4.4, 4.7, 5.2.2, 5.2.3, 6.12, 6.13 de
 * l'épreuve, démos B2, B6, B9, B17). Éprouvé par `tests/js/unit/session-onepiece-effect.test.js`, sans DOM.
 *
 * Un mouvement `effect` (E5/4.19, `state.md#effet`) dit la carte qui agit, la fenêtre qui a ouvert son effet et son
 * issue ; ce module en fait un appel du lecteur de pas (`board-step.js`), que `board-anim.js` joue : la carte montrée
 * au panneau « En jeu » avec sa fenêtre, puis, selon l'issue servie —
 *
 *   | issue servie          | ce qui se voit                                                                  |
 *   |-----------------------|----------------------------------------------------------------------------------|
 *   | `executed`            | l'illumination (primitive 7) au mot-clef de la fenêtre ; son effet suit           |
 *   | `executed`, la ligne `effect.nothing` du rang | l'illumination, puis « Condition not met: nothing happens » (6.13) |
 *   | `not_activated`       | l'illumination, et rien ne suit                                                  |
 *   | `skipped`             | le panneau dit l'aveu du moteur, SANS illumination                               |
 *   | `null`                | la carte porte « en attente » (`.op-fx-wait`) : l'effet attend la réponse à son coût |
 *
 * L'ordre est celui du rang servi : le `[Jouée]` après l'arrivée de sa carte, le `[En cas de KO]` avant son départ —
 * le serveur les place (E5/4.19), l'écran les joue dans l'ordre. Chaque effet est un temps à lui : un seul centre
 * d'attention à la fois (§ 5).
 *
 * LES DEUX MARQUES DU RENDU DIRECT, posées aussi par l'animation : « en attente » sur la carte d'un effet en file
 * (`resolution.queue`) ou pris sans issue (`resolution.current` sans entrée dans `resolution.outcomes` : il attend son
 * coût, 8.3.1.4) ; « activable · sans effet » (`.op-void`, 6.13) sur la carte qu'une action offerte `idle` désigne, et
 * dans le bouton de la Demande qui l'envoie. Il ne décide rien : les identités, les fenêtres, les issues et `idle` sont
 * servis, recopiés.
 */

import { escapeHtml } from './board-view.js';

export const EFFECT = 'effect';

/** Les quinze fenêtres servies (`EffectWindow`, E5/4.19) ; celles d'un mot-clef imprimé entre crochets d'abord. */
export const KEYWORD_WINDOWS = ['on_play', 'when_attacking', 'on_opponents_attack', 'on_block', 'on_ko',
    'activate_main', 'main', 'counter', 'trigger', 'end_of_your_turn'];
export const WINDOWS = [...KEYWORD_WINDOWS, 'at_end_of_turn', 'at_end_of_battle', 'when', 'replacement',
    'played_by_effect'];

/** La ligne de journal d'un effet exécuté qui n'a rien changé (E5/4.19, `JournalKey`). */
export const NOTHING = 'effect.nothing';

/**
 * L'appel `effect` d'un mouvement servi : la carte par son identité et son numéro lu dans l'état reçu (`number`),
 * la fenêtre, l'issue ; `nothing` dit que la ligne neuve du rang est `effect.nothing` pour cette carte et cette
 * fenêtre — la ligne que le serveur écrit, jamais une condition relue ici.
 *
 * @param {object} move le mouvement `effect` lu par `readStep()`
 * @param {?string} number le numéro de la carte dans l'état reçu, `null` s'il n'est pas servi
 * @param {Array<object>} lines les lignes neuves du journal (`readJournal()`)
 * @param {?number} sequence le rang du pas
 */
export function effectCall(move, number, lines = [], sequence = null) {
    const nothing = move.outcome === 'executed' && number !== null && lines.some((line) => line.key === NOTHING
        && (sequence === null || line.sequence === sequence)
        && line.params?.number === number && line.params?.window === move.window);

    return { op: EFFECT, seat: move.seat, card: { id: move.card, number }, window: move.window,
        outcome: move.outcome, nothing };
}

/**
 * Ce que l'appel montre, PUR : l'étiquette du panneau (la fenêtre, entre crochets quand c'est un mot-clef imprimé),
 * le mot-clef de l'illumination (aucun pour une fenêtre qui n'en imprime pas, `at_end_of_turn`…), la ligne de calcul
 * du panneau et ce que la carte fait.
 *
 * @returns {{hint: string, keyword: ?string, calc: ?string, glow: boolean, wait: boolean}} en balisage
 */
export function effectShape(call, t) {
    const label = windowLabel(call.window, t);
    const keyword = KEYWORD_WINDOWS.includes(call.window) ? label : null;
    const hint = t.html('in_play.effect', { window: keyword ? `<span class="op-kw">${label}</span>` : label });
    if (call.outcome === 'skipped') {
        return { hint, keyword: null, calc: t.html('in_play.effect_skipped'), glow: false, wait: false };
    }
    if (call.outcome === null || call.outcome === undefined) {
        return { hint, keyword: null, calc: t.html('in_play.effect_waiting'), glow: false, wait: true };
    }
    const calc = call.nothing ? t.html('in_play.effect_nothing') : null;

    return { hint, keyword, calc, glow: true, wait: false };
}

/**
 * LE TEXTE IMPRIMÉ de la carte qui agit (E6/4.12.1, ADR 0455 point 1, démos B2, B9, B17) : celui que le catalogue de
 * la page sert (`data-cards[numéro].text`, l'anglais de la carte, ADR 0206), son `[Trigger]` compris — POSÉ TEL QUEL,
 * jamais relu, découpé ni interprété. Le serveur le sert DÉJÀ BALISÉ (E6/4.12.2, ADR 0458 point 2) : échappé, chaque
 * mot-clef du dictionnaire en pastille (`.op-kw`) — la seule frontière d'échappement de ce texte est côté serveur, le
 * JS ne relit pas les crochets et n'échappe pas une seconde fois. Ses retours à la ligne imprimés se voient par
 * `white-space`, le JS ne les touche pas. Le texte ENTIER, pas le seul effet qui joue : l'écran ne découpe rien. Une carte sans texte servi
 * rend `''`, et le panneau n'a pas de ligne vide.
 *
 * DES EFFETS ANNULÉS (5.2.17, E6/4.14) : `negated` — un effet en cours `negate` sur cette carte, servi — barre le texte
 * entier (`data-negated`) ; l'écran ne cherche pas quelle partie du texte l'annulation vise. Le texte barré garde ses
 * pastilles (E6/4.12.2) : `.op-kw` est une boîte en ligne (`inline-flex`), que le trait du texte ne traverse pas.
 *
 * @param {?object} printed l'entrée du catalogue (`data-cards`), `null` si le numéro n'y est pas
 * @param {boolean} negated les effets de la carte sont annulés
 */
export function cardTextHtml(printed, negated = false) {
    const text = printed?.text;
    if (typeof text !== 'string' || text === '') {
        return '';
    }
    const struck = negated ? ' data-negated="" style="white-space: pre-line; text-decoration: line-through"'
        : ' style="white-space: pre-line"';

    return `<span data-card-text${struck}>${text}</span>`;
}

/**
 * Le panneau « En jeu » du RENDU DIRECT pendant un effet (E6/4.12.1, livrable 3) : la carte de l'effet en cours
 * (`resolution.current.effect`, sa carte par identité et son numéro servis), son nom et son texte imprimé — ce que
 * l'animation y a écrit, pour une page rechargée pendant l'effet. `null` sans effet en cours, ou sans numéro servi.
 *
 * @param {object} model le modèle (`readBoard()`)
 * @param {?object} card la carte de l'état par son identité, `null` si le plateau ne la porte pas
 * @param {boolean} negated ses effets sont annulés (`negatedOf()`, `board-values.js`) : son texte se barre
 */
export function effectInPlayHtml(model, card, catalogue, drawCard, negated = false) {
    const current = model?.effects?.current ?? null;
    const number = card?.number ?? current?.number ?? null;
    if (!current || !number) {
        return null;
    }
    const printed = catalogue[number] ?? null;
    // Une carte hors du terrain (l'Événement au Trash, E6/4.40) n'a aucune valeur servie : ni puissance ni DON!!.
    const shown = drawCard({ ...(card ?? { id: current.card, number, power: null, don: 0 }), rested: false });
    const text = cardTextHtml(printed, negated);

    return `<div class="op-side__card" data-in-play-effect>${shown}</div>`
        + `<div class="op-side__name"><strong>${escapeHtml(printed?.name ?? number)}</strong>`
        + `<span>${escapeHtml(number)}</span></div>`
        + (text ? `<p class="op-side__text">${text}</p>` : '');
}

/** Le nom d'une fenêtre, en balisage : traduit si elle est connue, sinon imprimé tel que servi. */
export function windowLabel(window, t) {
    return WINDOWS.includes(window) ? t.html(`window.${window}`) : escapeHtml(window ?? '');
}

/**
 * Les cartes qui portent « en attente » dans un modèle (`readBoard()`) : celles d'un effet en file, et celle de
 * l'effet en cours qui n'a pas encore d'issue (il attend son coût) — par identité, sans doublon, dans l'ordre servi.
 */
export function waitingCards(model) {
    const effects = model?.effects;
    if (!effects) {
        return [];
    }
    const ids = effects.queue.map((entry) => entry.card);
    const current = effects.current;
    if (current && !effects.outcomes.some((one) => one.card === current.card && one.effect === current.effect)) {
        ids.push(current.card);
    }

    return [...new Set(ids.filter((id) => typeof id === 'string'))];
}

/** Les cartes qu'une action offerte `idle` désigne (6.13), par identité, sans doublon. */
export function idleCards(model) {
    const ids = (model?.actions ?? []).filter((action) => action.idle).map((action) => action.designates[0]);

    return [...new Set(ids.filter((id) => typeof id === 'string'))];
}

/** Les identifiants des actions offertes `idle` : le bouton de la Demande qui en envoie un porte le repère. */
export function idleActions(model) {
    return (model?.actions ?? []).filter((action) => action.idle).map((action) => action.id);
}

/** La marque « en attente » (`.op-fx-wait`, op-anim.css §17), en balisage. */
export function waitHtml(t) {
    return `<span class="op-fx-wait" data-fx-wait>${t.html('fx.waiting')}</span>`;
}

/** Le repère « activable · sans effet » (`.op-void`, 6.13), sur la carte ; `button` : sa forme courte, dans un bouton. */
export function voidHtml(t, button = false) {
    return `<span class="op-void" data-fx-void>${t.html(button ? 'fx.idle_button' : 'fx.idle')}</span>`;
}

/**
 * Le temps qui pose « en attente » à la fin d'un pas : les cartes que l'état reçu marque et que le plateau d'avant ne
 * marquait pas, hors celles qu'un `effect` du pas marque déjà (`outcome: null`) ; `null` sans carte.
 */
export function waitingCall(after, before, calls) {
    const shown = new Set(waitingCards(before));
    const marked = new Set(calls.filter((call) => call.op === EFFECT && effectWaits(call)).map((call) => call.card.id));
    const cards = waitingCards(after).filter((id) => !shown.has(id) && !marked.has(id));

    return cards.length > 0 ? { op: 'waiting', cards, index: 0 } : null;
}

function effectWaits(call) {
    return call.outcome === null || call.outcome === undefined;
}

/**
 * Le siège dont un pas résout un effet sans être la décision d'un siège (un rang imposé) : la Demande de l'autre
 * joueur dit alors « Waiting for your opponent » pendant ses gestes (§ 5) ; `null` sinon.
 */
export function effectSeatOf(step) {
    const effects = (step?.moves ?? []).filter((move) => move.kind === EFFECT);

    return effects.length > 0 && step.seat === null ? effects[0].seat : null;
}

/** La Demande pendant l'effet de l'adversaire (§ 5, démo B5) : « Waiting for your opponent », la barre `.op-wait`. */
export function theirEffectAskHtml(t) {
    return `<section class="op-side__ask is-theirs" data-ask-kind="opponent_effect" aria-label="${t.html('ask.aria')}">`
        + `<p class="op-side__q">${t.html('ask.opponent_waits')}</p>`
        + `<p class="op-side__why">${t.html('ask.opponent_effect_why')}</p>`
        + `<span class="op-wait" role="progressbar" aria-label="${t.html('ask.waiting')}"></span></section>`;
}

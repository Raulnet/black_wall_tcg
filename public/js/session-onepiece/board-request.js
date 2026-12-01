/*
 * LES DEMANDES D'EFFET À L'ÉCRAN, leur moitié PURE — one-piece E6/4.16. Éprouvée par
 * `tests/js/unit/session-onepiece-request.test.js`, sans DOM ; `board-request-gesture.js` la pose sur le plateau.
 *
 * Un effet qui demande pose `target` ou `choice` au siège interrogé (E5/4.23) : `awaiting` dit qui demande (`source`),
 * combien (`amount`) et si c'est un plafond (`upTo`) ; `legalActions` énumère les réponses une à une
 * (`choose_target:{carte}`, `choose_nothing`, `apply_effect`, `decline_effect`, `choose_option=…`,
 * `apply_replacement:…`, `decline_replacement`), `arrangements` décrit celles qui ne s'énumèrent pas — une désignation
 * de N cartes (`choose_target`, `candidates`, `sizes`, `required`). L'écran RECOPIE :
 *
 *   - CIBLER (6.1) : les cartes surlignées sont les candidates que l'offre nomme, aucune autre — du terrain des deux
 *     sièges ou de la main du joueur ; une désignation d'UNE carte part au clic (« sélection = pression », B13, B15) ;
 *     une désignation de plusieurs (`arrangements`) se sélectionne carte par carte, dans l'ordre des clics, et
 *     « Confirm » (Entrée) n'est offert que quand le compte est l'une des tailles servies (`sizes`) — l'identifiant
 *     envoyé est celui de l'action énumérée qui désigne ces cartes, sinon celui que la grammaire de l'arrangement écrit
 *     (`choose_target:{id},{id}`, `Arrangement#la-reponse`), que le serveur juge ;
 *   - NE RIEN CHOISIR (6.2) : le bouton (Échap) quand l'offre porte `choose_nothing` ;
 *   - OUI OU NON (6.3) : « Yes » (Entrée) et « No » (Échap), chacun l'identifiant servi ; un REMPLACEMENT (6.8), un
 *     bouton par remplacement offert et le refus ;
 *   - UNE OPTION OU UN NOMBRE (6.5) : les options côte à côte, en modale (`op-choice`), touches `1`, `2`, …
 *   - UN COÛT FACULTATIF (6.4, B14, E6/4.18.2) : le « oui ou non » dont `awaiting.cost` n'est pas nul se dit « Pay ①? »,
 *     « Pay ① » et « Don't pay », le coût écrit part par part par le pool (`costLabel()`) ; pendant les cartes d'un
 *     coût, « Don't pay » (`decline_cost`) et « Back » (`choose_nothing`), dans l'ordre servi.
 *
 * Toute autre forme — un rangement (`place_in_order`, 4.17), l'ordre des effets (`order`, 4.17), une candidate que le
 * plateau ne dessine pas (une carte regardée du deck, 4.17 ; le dessus du deck, une DON!! du deck DON!!, une carte
 * de la Défausse, E6/4.17.2), une défausse de sa main (`verb: trash`, la fenêtre de défausse,
 * E6/4.16.1), une réponse d'un genre que l'écran ne connaît pas — n'est PAS posée ici : `requestOf()` rend `null`, et
 * la fenêtre (`board-look.js`) la pose ou l'écran s'arrête dessus, imprimée par son genre, comme avant.
 */

import { escapeHtml } from './board-view.js';
import { windowLabel } from './board-effect.js';
import { DECLINE_COST, paidName } from './board-pay.js';

export const TARGET = 'target';
export const CHOICE = 'choice';

/** Le genre du mouvement d'une réponse qui désigne des cartes (E5/4.23). */
export const CHOOSE = 'choose';

export const CHOOSE_TARGET = 'choose_target';
export const CHOOSE_NOTHING = 'choose_nothing';
const YES = 'apply_effect';
const NO = 'decline_effect';
const REPLACE = 'apply_replacement';
const NO_REPLACE = 'decline_replacement';
const OPTIONS = ['choose_option', 'choose_value'];

/**
 * Le verbe servi d'une désignation qui défausse (`awaiting.verb`, E5/4.23.1) : sur des candidates toutes dans la main
 * du joueur, la demande se joue dans la fenêtre de défausse (ADR 0479, E6/4.16.1). Un autre verbe, ou `null` (un
 * lecteur à qui le verbe est tu), garde la forme de la main.
 */
export const TRASH = 'trash';

/** Les refus d'une désignation : ne rien choisir, et ne pas payer pendant les cartes d'un coût (E5/4.24.1). */
const REFUSALS = [CHOOSE_NOTHING, DECLINE_COST];

/**
 * Les genres de part d'un coût que l'écran sait dire (`awaiting.cost.parts[].kind`, `Cost/CostPart`) : ceux que les
 * soixante-dix parties du protocole servent (E5/4.24.1). Un autre genre lève, comme un genre de mouvement inconnu.
 */
export const COST_PARTS = ['rest_don', 'return_don', 'trash_hand', 'return_field', 'rest_this', 'reveal_hand',
    'trash_deck'];

/** Les parts payées en DON!! (le tampon) : un coût qui n'a qu'elles se dit par son symbole, « Pay ①? » (B14). */
const DON_PARTS = ['rest_don', 'return_don'];

/** Le chiffre cerclé d'un ① à épuiser (1 à 20), le nombre entre parenthèses au-delà. */
function circled(n) {
    return n >= 1 && n <= 20 ? String.fromCodePoint(0x2460 + n - 1) : `(${n})`;
}

/**
 * Le coût servi d'une demande `choice` (`awaiting.cost`, E5/4.24.1) écrit part par part — un libellé du pool par genre,
 * son `count` dedans —, jamais lu du texte de la carte. `null` sans coût ; un genre inconnu lève `unknown_cost_part:…`.
 */
export function costLabel(cost, t) {
    if (!cost || !Array.isArray(cost.parts) || cost.parts.length === 0) {
        return null;
    }

    return cost.parts.map((part) => {
        if (!COST_PARTS.includes(part.kind)) {
            throw new Error(`unknown_cost_part:${part.kind}`);
        }

        return t.html(`ask.cost_part_${part.kind}`, { n: part.kind === 'rest_don' ? circled(part.count) : part.count });
    }).join(', ');
}

/** Les touches de la Demande (`KeyboardEvent.key`, comparé sans casse), celles de l'épreuve (B13, B15, B17). */
export const KEY_CONFIRM = 'enter';
export const KEY_REFUSE = 'escape';

/** La marque d'une candidate (`.fx-select`, primitive 13), celle d'une carte sélectionnée (`.fx-answer`). */
export const OFFERED = 'fx-select';
export const CHOSEN = 'fx-answer';

/**
 * La demande telle que l'écran sait la poser, ou `null` : `{kind: 'target', picks, combos, arranged, candidates,
 * nothing, sizes, multi, required, amount, upTo, inHand}`, `{kind: 'yesno', yes, no}`, `{kind: 'replace', applies,
 * no}`, `{kind: 'options', options}`.
 */
export function requestOf(model) {
    const asked = model?.awaiting;
    if (!asked || asked.seat !== model.viewer) {
        return null;
    }
    if (asked.kind === TARGET) {
        return targetOf(model);
    }

    return asked.kind === CHOICE ? choiceOf(model.actions ?? [], model.arrangements ?? [], asked.cost ?? null) : null;
}

function targetOf(model) {
    const request = targetShape(model);
    const shown = visibleIds(model);

    // Une candidate que le plateau ne dessine pas (une carte regardée du deck) : la fenêtre (4.17, `board-look.js`) ;
    // une défausse de sa main, la fenêtre de défausse (E6/4.16.1).
    return request === null || request.discard || request.candidates.some((id) => !shown.has(id)) ? null : request;
}

/**
 * Une désignation telle que l'offre la sert — `choose_target` énumérées, « Ne rien choisir », au plus une désignation
 * de N cartes en `arrangements` —, ses candidates où qu'elles soient ; `null` pour toute autre forme. Le panneau la
 * pose quand le plateau dessine ses candidates (`requestOf()`), la fenêtre de consultation sinon (E6/4.17).
 */
export function targetShape(model) {
    const actions = model.actions ?? [];
    const arrangements = model.arrangements ?? [];
    if (arrangements.some((one) => one.kind !== CHOOSE_TARGET || one.sides)
        || actions.some((one) => one.kind !== CHOOSE_TARGET && !REFUSALS.includes(one.kind))) {
        return null;
    }
    const picks = new Map();
    const combos = new Map();
    for (const action of actions.filter((one) => one.kind === CHOOSE_TARGET && one.designates.length > 0)) {
        if (action.designates.length === 1) {
            picks.set(action.designates[0], action.id);
        }
        combos.set(action.designates.join(','), action.id);
    }
    const arranged = arrangements[0] ?? null;
    if (arrangements.length > 1) {
        return null;
    }
    const candidates = [...new Set([...picks.keys(), ...(arranged?.candidates ?? [])])];
    if (candidates.length === 0) {
        return null;
    }
    const sizes = arranged ? arranged.sizes : [...new Set(actions.filter((one) => one.kind === CHOOSE_TARGET)
        .map((one) => one.designates.length))];
    const required = arranged?.required ?? [];
    const me = (model.seats ?? []).find((seat) => seat.position === model.viewer);
    const hand = new Set((me?.hand.cards ?? []).map((card) => card.id).filter(Boolean));
    const cost = (model.payment?.kind ?? null) !== null && (model.payment?.dueCards ?? 0) > 0;

    return {
        kind: TARGET, picks, combos, arranged, candidates, required, sizes,
        nothing: actions.find((one) => one.kind === CHOOSE_NOTHING)?.id ?? null,
        // Les refus servis, dans l'ordre servi : `choose_nothing`, et `decline_cost` pendant les cartes d'un coût
        // (E5/4.24.1) — l'un revient à la question, l'autre abandonne le coût.
        refusals: actions.filter((one) => REFUSALS.includes(one.kind)).map((one) => ({ id: one.id, kind: one.kind })),
        // Une seule carte à désigner, rien d'imposé : la sélection est la pression ; sinon, sélectionner puis valider.
        multi: sizes.some((size) => size > 1) || required.length > 0,
        amount: Number.isInteger(model.awaiting.amount) ? model.awaiting.amount : Math.max(...sizes),
        upTo: model.awaiting.upTo === true,
        inHand: candidates.some((id) => hand.has(id)),
        // Les cartes d'un COÛT à choisir (E5/4.24, `payment.due.cards`, E6/4.18) : la même demande, dite comme un
        // paiement — « Don't pay » pour `decline_cost`, « Back » pour `choose_nothing`, qui y vide le tampon (E6/4.18.2).
        cost,
        // Défausser des cartes de SA main (ADR 0479) : le verbe servi, les candidates toutes dans la main, hors coût.
        discard: model.awaiting.verb === TRASH && !cost && candidates.every((id) => hand.has(id)),
    };
}

function choiceOf(actions, arrangements, cost) {
    const kinds = new Set(actions.map((one) => one.kind));
    if (arrangements.length > 0 || actions.length === 0) {
        return null;
    }
    const only = (allowed) => [...kinds].every((kind) => allowed.includes(kind));
    const of = (kind) => actions.find((one) => one.kind === kind)?.id ?? null;
    if (only([YES, NO])) {
        // Le coût qui précède l'effet facultatif (`awaiting.cost`, E5/4.24.1) : la question le nomme (E6/4.18.2).
        return { kind: 'yesno', yes: of(YES), no: of(NO), cost };
    }
    if (only([REPLACE, NO_REPLACE])) {
        return { kind: 'replace', no: of(NO_REPLACE), applies: actions.filter((one) => one.kind === REPLACE)
            .map((one) => ({ id: one.id, card: one.designates[0] ?? null })) };
    }
    if (actions.every((one) => OPTIONS.includes(one.kind) && Number.isInteger(one.value))) {
        return { kind: 'options', options: actions.map((one) => ({ id: one.id, kind: one.kind, value: one.value })) };
    }

    return null;
}

/** Les identités que le plateau dessine de face : le terrain des deux sièges, la main du joueur. */
export function visibleIds(model) {
    const ids = new Set();
    for (const seat of model.seats ?? []) {
        const cards = [seat.leader, seat.stage, ...seat.characters];
        if (seat.position === model.viewer) {
            cards.push(...seat.hand.cards);
        }
        cards.filter((card) => card?.id && card.number).forEach((card) => ids.add(card.id));
    }

    return ids;
}

/**
 * La sélection après un clic sur `id` : une candidate s'ajoute (au bout : l'ordre des clics) tant que la plus grande
 * taille servie n'est pas atteinte, une carte sélectionnée se retire ; une carte imposée (`required`) reste.
 */
export function toggled(request, selection, id) {
    if (!request.candidates.includes(id) || request.required.includes(id)) {
        return selection;
    }
    if (selection.includes(id)) {
        return selection.filter((one) => one !== id);
    }

    return selection.length < Math.max(...request.sizes) ? [...selection, id] : selection;
}

/** La sélection de départ : les cartes imposées. */
export function startSelection(request) {
    return request.kind === TARGET ? [...request.required] : [];
}

/**
 * L'identifiant qui répond par cette sélection, `null` tant qu'elle n'est pas une réponse : le compte est une taille
 * servie, les cartes imposées y sont ; l'action énumérée qui la désigne d'abord, sinon la grammaire de l'arrangement.
 */
export function answerOf(request, selection) {
    if (selection.length === 0 || !request.sizes.includes(selection.length)
        || request.required.some((id) => !selection.includes(id))) {
        return null;
    }
    const key = selection.join(',');
    if (request.combos.has(key)) {
        return request.combos.get(key);
    }

    return request.arranged ? `${CHOOSE_TARGET}:${key}` : null;
}

/** Le nom de la carte qui demande (`awaiting.source`) : lue sur le plateau ou dans l'effet en cours, sinon `—`. */
export function sourceName(model, catalogue) {
    const id = model.awaiting?.source?.card ?? model.awaiting?.about?.[0] ?? null;
    let number = model.effects?.current?.card === id ? model.effects.current.number : null;
    for (const seat of model.seats ?? []) {
        for (const card of [seat.leader, seat.stage, ...seat.characters, ...seat.hand.cards, ...seat.trash.cards]) {
            number = number ?? (card?.id === id ? card.number : null);
        }
    }

    return number ? catalogue?.[number]?.name ?? number : '—';
}

/** « Effect of X · [On Play] » : qui demande, la fenêtre de l'effet en cours quand elle est servie. */
function byHtml(model, t, catalogue) {
    const card = `<b>${escapeHtml(sourceName(model, catalogue))}</b>`;
    const window = model.effects?.current?.window ?? null;

    return window ? t.html('ask.effect_by_window', { card, window: windowLabel(window, t) })
        : t.html('ask.effect_by', { card });
}

function button(id, key, label, kbd, t, ghost, extra = '') {
    const answer = id === null ? '' : ` data-answer="${escapeHtml(id)}" data-key="${key}"`;

    return `<button type="button" class="op-btn${ghost ? ' op-btn--ghost' : ''}"${answer}${extra}>${label}`
        + ` <kbd>${t.html(kbd)}</kbd></button>`;
}

/**
 * La Demande d'une demande d'effet posée (ADR 0420, le panneau) : la question, qui demande, et ses réponses ;
 * `selection` la sélection en cours d'un ciblage à plusieurs cartes. `null` pour une demande que l'écran ne pose pas.
 */
export function requestAskHtml(model, t, catalogue, selection = null) {
    const request = requestOf(model);
    if (request === null) {
        return null;
    }
    // Qui demande : la source servie ; une demande de remplacement n'en a pas (`source: null`, E5/4.23).
    const by = model.awaiting.source ? `<p class="op-side__why" data-request-by>${byHtml(model, t, catalogue)}</p>`
        : '';
    if (request.kind === TARGET && request.cost) {
        const card = `<b>${escapeHtml(paidName(model, catalogue) ?? model.payment.card ?? '—')}</b>`;

        return targetAskHtml(request, t, selection ?? startSelection(request),
            `<p class="op-side__why" data-request-by>${t.html('ask.cost_target_why', { card })}</p>`);
    }
    if (request.kind === TARGET) {
        return targetAskHtml(request, t, selection ?? startSelection(request), by);
    }
    if (request.kind === 'yesno') {
        // Le texte servi de l'effet (`awaiting.source.text`) : son coût facultatif s'y lit, avant le paiement (6.4, B14).
        const text = model.awaiting.source?.text ?? null;
        const said = text ? `<p class="op-side__why" data-request-text>${escapeHtml(text)}</p>` : '';
        if (costLabel(request.cost, t) !== null) {
            return costAskHtml(request, t, by, said);
        }

        return `<p class="op-side__q">${t.html('ask.effect_may')}</p>${by}${said}`
            + `<p class="op-side__why">${t.html('ask.effect_may_why')}</p><div class="op-side__actions">`
            + (request.yes ? button(request.yes, KEY_CONFIRM, t.html('ask.effect_yes'), 'ask.key_confirm', t, false)
                : '')
            + (request.no ? button(request.no, KEY_REFUSE, t.html('ask.effect_no'), 'ask.key_cancel', t, true) : '')
            + '</div>';
    }
    if (request.kind === 'replace') {
        return replaceAskHtml(request, model, t, catalogue, by);
    }

    return `<p class="op-side__q">${t.html('ask.effect_option')}</p>${by}`
        + `<p class="op-side__why">${t.html('ask.effect_option_why')}</p>`;
}

/**
 * « Pay ①? » (6.4, scène B14, ADR 0487 point 3) : la question nomme le coût servi (`awaiting.cost`) — par son symbole
 * quand il ne se paie qu'en DON!! (« Pay ①? », « Pay ① »), sinon « Pay the cost? » et la ligne « Cost: … » —, puis
 * « Don't pay ». Chaque bouton porte l'identifiant servi (`apply_effect`, `decline_effect`) : l'écran ne paie rien.
 */
function costAskHtml(request, t, by, said) {
    const cost = costLabel(request.cost, t);
    const don = request.cost.parts.every((part) => DON_PARTS.includes(part.kind));
    const question = don ? t.html('ask.cost_may', { cost }) : t.html('ask.cost_may_action');
    const named = don ? '' : `<p class="op-side__why" data-request-cost>${t.html('ask.cost_is', { cost })}</p>`;
    const pay = don ? t.html('ask.cost_pay', { cost }) : t.html('ask.cost_pay_action');

    return `<p class="op-side__q" data-request-cost-q>${question}</p>${by}${named}${said}`
        + `<p class="op-side__why">${t.html('ask.cost_may_why')}</p><div class="op-side__actions">`
        + (request.yes ? button(request.yes, KEY_CONFIRM, pay, 'ask.key_confirm', t, false) : '')
        + (request.no ? button(request.no, KEY_REFUSE, t.html('ask.pay_decline'), 'ask.key_cancel', t, true) : '')
        + '</div>';
}

/**
 * Les refus d'une désignation, dans l'ordre servi. Pendant les cartes d'un coût, « Don't pay » (`decline_cost`, Échap)
 * abandonne le coût et « Back » (`choose_nothing`, sans touche) revient à la question ; sans `decline_cost`, le refus
 * ordinaire garde Échap. Ailleurs, « Choose nothing » (Échap).
 */
function refusalsHtml(request, t) {
    const decline = request.refusals.some((one) => one.kind === DECLINE_COST);

    return request.refusals.map((one) => {
        if (one.kind === DECLINE_COST) {
            return button(one.id, KEY_REFUSE, t.html('ask.pay_decline'), 'ask.key_cancel', t, true);
        }
        if (request.cost && decline) {
            return `<button type="button" class="op-btn op-btn--ghost" data-answer="${escapeHtml(one.id)}">`
                + `${t.html('ask.cost_back')}</button>`;
        }

        return button(one.id, KEY_REFUSE, t.html(request.cost ? 'ask.cost_back' : 'ask.effect_nothing'),
            'ask.key_cancel', t, true);
    }).join('');
}

function targetAskHtml(request, t, selection, by) {
    const n = request.amount;
    const asked = request.cost ? 'ask.cost_target' : 'ask.effect_target';
    const question = t.html(request.upTo && !request.cost ? 'ask.effect_target_up_to' : asked, { n });
    const hint = t.html(request.multi ? 'ask.effect_target_multi' : 'ask.effect_target_why');
    const count = request.multi ? `<p class="op-side__why" data-request-count>`
        + `${t.html('ask.effect_target_count', { count: selection.length, n })}</p>` : '';
    const answer = request.multi ? answerOf(request, selection) : null;
    const confirm = request.multi ? button(answer, KEY_CONFIRM, t.html('ask.effect_confirm'), 'ask.key_confirm', t,
        false, ` data-request-confirm${answer === null ? ' disabled' : ''}`) : '';
    const nothing = refusalsHtml(request, t);
    const actions = confirm || nothing ? `<div class="op-side__actions">${confirm}${nothing}</div>` : '';

    return `<p class="op-side__q">${question}</p>${by}<p class="op-side__why">${hint}</p>${count}${actions}`;
}

function replaceAskHtml(request, model, t, catalogue, by) {
    const single = request.applies.length === 1;
    const applies = request.applies.map((one) => {
        const name = `<b>${escapeHtml(nameOf(model, one.card, catalogue))}</b>`;

        return button(single ? one.id : null, KEY_CONFIRM, t.html('ask.effect_replace_with', { card: name }),
            'ask.key_confirm', t, false, single ? '' : ` data-answer="${escapeHtml(one.id)}"`);
    }).join('');

    return `<p class="op-side__q">${t.html('ask.effect_replace')}</p>${by}`
        + `<p class="op-side__why">${t.html('ask.effect_replace_why')}</p><div class="op-side__actions">${applies}`
        + (request.no ? button(request.no, KEY_REFUSE, t.html('ask.effect_no_replace'), 'ask.key_cancel', t, true)
            : '') + '</div>';
}

function nameOf(model, id, catalogue) {
    for (const seat of model.seats ?? []) {
        const card = [seat.leader, seat.stage, ...seat.characters, ...seat.hand.cards].find((one) => one?.id === id);
        if (card?.number) {
            return catalogue?.[card.number]?.name ?? card.number;
        }
    }

    return id ?? '—';
}

/**
 * Le texte servi de chaque option (`awaiting.options[] {id, text}`, E5/4.23.1), par identifiant de réponse : le morceau
 * anglais que l'artefact découpe (ADR 0206), ni recoupé ni complété ici. Une option sans texte n'a pas d'entrée.
 */
function optionTexts(model) {
    const served = Array.isArray(model.awaiting?.options) ? model.awaiting.options : [];

    const said = (one) => typeof one?.id === 'string' && typeof one.text === 'string' && one.text !== '';

    return new Map(served.filter(said).map((one) => [one.id, one.text]));
}

/**
 * La modale des options (6.5, `op-veil` · `op-modal--narrow` · `op-choice`) : le texte de l'effet servi
 * (`awaiting.source.text`, anglais, E5/4.23), puis une option par réponse, côte à côte, chacune l'identifiant servi et
 * sa touche (`1`, `2`, …). Le bouton porte le texte servi de son option, apparié par identifiant (ADR 0480) ; sans
 * texte, il se dit par son rang (« Option N »), ou par le nombre servi.
 */
export function optionsHtml(model, t, catalogue) {
    const request = requestOf(model);
    if (request?.kind !== 'options') {
        return '';
    }
    const text = model.awaiting?.source?.text ?? null;
    const texts = optionTexts(model);
    const options = request.options.map((one, i) => {
        const said = texts.has(one.id) ? escapeHtml(texts.get(one.id)) : null;
        const label = one.kind === 'choose_value' ? t.html('ask.effect_value', { n: one.value })
            : said ?? t.html('ask.effect_option_n', { n: i + 1 });

        return `<button type="button" class="op-choice__opt" data-answer="${escapeHtml(one.id)}" data-key="${i + 1}">`
            + `<b>${label}</b><kbd>${i + 1}</kbd></button>`;
    }).join('');

    return '<div class="op-modal op-modal--narrow" role="dialog" aria-modal="true" aria-labelledby="op-request-title">'
        + `<div class="op-modal__head"><h2 class="op-modal__title" id="op-request-title">${t.html('ask.effect_option')}`
        + `</h2></div><p class="op-modal__lead">${byHtml(model, t, catalogue)}</p>`
        + (text ? `<p class="op-modal__lead" data-request-text>${escapeHtml(text)}</p>` : '')
        + `<div class="op-choice">${options}</div></div>`;
}

/**
 * Le mouvement `choose` (E5/4.23) en appel du lecteur de pas : les cartes choisies que le plateau montre, enfoncées
 * (primitive 13) — seulement pour la réponse de l'ADVERSAIRE ; la sienne, le joueur l'a enfoncée au clic. Une carte que
 * le lecteur ne voit pas (`hidden`) n'est pas montrée.
 */
export function chooseCall(move, viewer) {
    const cards = (move.chosen ?? []).filter((one) => !one.hidden).map((one) => one.card);
    if (move.seat === viewer || cards.length === 0) {
        return null;
    }

    return { op: 'choose', seat: move.seat, cards };
}

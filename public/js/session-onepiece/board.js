/*
 * LE PLATEAU ONE PIECE — one-piece E6/4.2, E6/4.3, E6/4.6.2.
 *
 * Son premier geste est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang que
 * l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js`, la dessine par
 * `board-view.js` et `board-mid.js` — le journal léger compris (`projection.journal`) — et pose le balisage dans le
 * gabarit. C'est le RENDU DIRECT d'un état, le seul : après chaque pas animé, `board-play.js` repose le rang reçu par
 * cette même fonction — la main éteinte ou levée, la marque « Played this turn » et les DON!! engagées du
 * tampon de paiement comprises (E6/4.7), celles inclinées d'avance et leur ordre affiché aussi (E6/4.29), la flèche du
 * combat aussi (E6/4.8).
 *
 * Le journal qu'il pose est celui qu'il TIENT (`board-log.js`, E6/4.6.2) : les lignes servies fusionnées à celles déjà
 * lues, si bien qu'une pose n'en retire aucune ; les plus anciennes se demandent quand le joueur remonte en haut de la
 * liste (`board-log-pages.js`, E6/4.32) ; et la touche Espace masque ou affiche les mains (`board-hands.js`).
 *
 * Le joueur range sa main et ses Personnages au glisser ou par Alt + ← → (`board-arrange.js`, E6/4.25) : une préférence
 * d'affichage gardée par partie et par siège dans le stockage du navigateur, que ce rendu applique à chaque pose — la
 * main dans l'ordre rangé, chaque Personnage sur son emplacement. Rien n'est envoyé, l'ordre servi n'est pas touché.
 *
 * Un clic sur un Trash ouvre la fenêtre de consultation en lecture seule (`board-pile-gesture.js`, E6/4.23).
 *
 * Une partie finie se pose avec sa bannière qui reste et ses marques de fin (`board-end-gesture.js`, E6/4.22) ; le
 * bouton « Concéder » n'est montré qu'à l'écran qui joue, du premier tour à la fin.
 *
 * Il ne joue la partie (`board-play.js`) que pour le joueur qui tient un siège humain, au dernier rang : une page
 * ouverte à `?sequence=N`, ou regardée sans siège, se dessine et n'envoie rien (ADR 0365).
 *
 * Ses textes sont ceux que le gabarit sert dans la langue rendue (`data-texts`, domaine `onepiece_board`, ADR 0370),
 * lus une fois et passés aux modules de dessin (`board-text.js`) : aucun n'est écrit ici.
 */

import { readBoard } from './board-read.js';
import { halfHtml, handHtml } from './board-view.js';
import { askHtml, inPlayHtml, logHtml, midHtml, stateSentence } from './board-mid.js';
import { fillLog } from './board-log.js';
import { NO_LOG, fetchPage, holdLog, logPages } from './board-log-pages.js';
import { hands } from './board-hands.js';
import { boardText } from './board-text.js';
import { play } from './board-play.js';
import { handMarks } from './board-character.js';
import { drawArrow } from './board-battle-gesture.js';
import { battleShown } from './board-battle.js';
import { handShown } from './board-discard.js';
import { concedeOffered } from './board-end.js';
import { poseEnd, showConcede } from './board-end-gesture.js';
import { idleActions, idleCards, voidHtml, waitHtml, waitingCards } from './board-effect.js';
import { cardValuesHtml, playerValuesHtml } from './board-values.js';
import { cardDetail, closeDetail } from './board-detail.js';
import { cardMenu, closeCardMenu } from './board-card-menu.js';
import { pileLook } from './board-pile-gesture.js';
import { browserStorage, layoutKey, layoutStore, orderHand } from './board-arrange.js';
import { boardKeys } from './board-keys-gesture.js';

const root = document.querySelector('[data-op-board]');

/**
 * Le journal que le plateau tient, par plateau : ses lignes (E6/4.6.2 — une pose n'en retire aucune du haut) et le
 * curseur servi de la page d'avant (E6/4.32 — `null` : rien de plus à demander).
 */
const held = new WeakMap();

/**
 * Le rangement du joueur, par plateau (E6/4.25) : l'ordre de sa main, et les emplacements de ses Personnages —
 * identité → rang, ceux où il les a lâchés (E6/4.7, écart 5) ou rangés. Un choix d'affichage gardé par partie et par
 * siège dans le stockage du navigateur, que le rendu direct respecte (un emplacement tant qu'il est libre) ; sans
 * stockage, la page repart de l'ordre de l'état.
 */
const layouts = new WeakMap();

/** Le dernier modèle posé, par plateau : la flèche du combat se recalcule au redimensionnement (E6/4.8). */
const last = new WeakMap();

if (root) {
    // Une image absente ou en erreur s'efface : la fiche de repli, posée dessous, reste (§8.5).
    root.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement && event.target.classList.contains('op-card__art')) {
            event.target.remove();
        }
    }, true);
    const t = boardText(JSON.parse(root.dataset.texts || '{}'));
    hands(root);
    pages(root, t);
    // Le détail d'une carte au panneau « En jeu » (E6/4.33), au survol ou à `I` — en lecture seule aussi.
    cardDetail(root, { t, catalogue: JSON.parse(root.dataset.cards || '{}') });
    // Le clic droit sur une carte : un menu, dont « Details » ouvre la carte en fenêtre (E6/4.37) — en lecture seule aussi.
    cardMenu(root, { t, catalogue: JSON.parse(root.dataset.cards || '{}') });
    // Les touches du plateau (E6/4.28) : l'outil « ? », le parcours des cartes offertes — en lecture seule aussi.
    boardKeys(root, t);
    // Un clic sur un Trash le consulte en lecture seule (E6/4.23) — à tout moment, en lecture seule aussi : rien n'est envoyé.
    pileLook(root, { t, catalogue: JSON.parse(root.dataset.cards || '{}'), model: () => last.get(root) ?? null });
    window.addEventListener('resize', () => {
        if (last.has(root)) {
            drawArrow(root, last.get(root));
        }
    });
    start(root, t);
}

/**
 * Le journal chargé au défilement (E6/4.32, ADR 0426) : en haut de la liste, la page d'avant se demande au serveur et
 * se pose au-dessus. Une page regardée en lecture seule remonte aussi : lire n'écrit rien.
 */
function pages(root, t) {
    const list = root.querySelector('[data-log]');
    const section = list.closest('.op-side__sec--log');
    logPages(list, {
        t,
        get: () => held.get(root) ?? NO_LOG,
        set: (log) => keep(root, log),
        fetch: (before) => fetchPage(root.dataset.stateUrl, before),
        marks: { more: section?.querySelector('[data-log-more]'), hint: section?.querySelector('[data-log-hint]') },
    });
}

/** Le journal tenu, et sur la liste la marque qu'il remonte à l'origine (`data-log-whole`) : rien de plus à demander. */
function keep(root, log) {
    held.set(root, log);
    root.querySelector('[data-log]').toggleAttribute('data-log-whole', log.before === null);
}

async function start(root, t) {
    const sequence = new URLSearchParams(window.location.search).get('sequence');
    const ranked = sequence !== null && /^\d+$/.test(sequence);
    const viewer = viewerOf(root);
    const catalogue = JSON.parse(root.dataset.cards || '{}');
    if (viewer !== null) {
        layouts.set(root, layoutStore(browserStorage(), layoutKey(root.dataset.stateUrl, viewer)));
    }
    let data;
    try {
        data = await read(root, t, ranked ? sequence : null);
    } catch (error) {
        fail(root, error);

        return;
    }
    const live = !ranked && viewer !== null && holdsHumanSeat(data, viewer);
    render(root, data, t, catalogue, viewer, { live });
    if (!live) {
        return;
    }
    try {
        await play(root, {
            t, catalogue, viewer, data,
            render: (next, options) => render(root, next, t, catalogue, viewer, options),
            place: (id, slot) => layouts.get(root)?.place(id, slot),
            layout: layouts.get(root) ?? null,
            read: () => read(root, t, null),
        });
    } catch (error) {
        fail(root, error);
    }
}

async function read(root, t, sequence) {
    const url = new URL(root.dataset.stateUrl, window.location.origin);
    if (sequence !== null) {
        url.searchParams.set('sequence', sequence);
    }
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    const body = await response.json();
    if (!response.ok || !body.success) {
        throw new Error(body?.error?.message ?? t.text('board.error'));
    }

    return body.data;
}

function fail(root, error) {
    const box = root.querySelector('[data-state-error]');
    box.textContent = error.message;
    box.hidden = false;
}

function viewerOf(root) {
    const viewer = Number.parseInt(root.dataset.viewer ?? '', 10);

    return Number.isInteger(viewer) ? viewer : null;
}

function holdsHumanSeat(data, viewer) {
    return (data?.seats ?? []).some((seat) => seat.position === viewer && seat.controller === 'human');
}

/** Le rendu direct d'un état : tout le plateau, le journal et la Demande, depuis la réponse seule. */
export function render(root, data, t, catalogue, viewer, options = {}) {
    const model = readBoard(data, viewer);
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const them = model.seats.find((seat) => seat.position !== model.viewer);

    root.dataset.sequence = String(model.sequence ?? '');
    root.dataset.status = model.status ?? '';
    root.querySelector('[data-rank]').textContent = `#${model.sequence ?? '—'}`;
    fillHalf(root.querySelector('[data-half="top"]'), them, model, catalogue, false, t);
    fillHalf(root.querySelector('[data-half="bottom"]'), me, model, catalogue, true, t);
    const shownClash = heldClash(root.querySelector('[data-mid]'), model);
    root.querySelector('[data-mid]').innerHTML = midHtml(model, catalogue, t);
    if (shownClash) {
        root.querySelector('[data-mid] .op-clash')?.replaceWith(shownClash);
    }
    // La main éteinte ou levée (E6/4.7) ne se marque que sur l'écran qui joue : une page en lecture seule ne propose rien.
    const marks = options.live ? handMarks(model, catalogue) : {};
    // La carte payée d'un sixième Personnage est au panneau, plus dans la main dessinée (E6/4.31, ADR 0429).
    fillHand(root, handShown(them, model), catalogue, false, t);
    fillHand(root, handShown(me, model), catalogue, true, t, marks);
    const log = holdLog(held.get(root) ?? NO_LOG, model.journal, model.journalBefore);
    keep(root, log);
    fillLog(root.querySelector('[data-log]'), logHtml({ ...model, journal: log.lines }, t));
    // L'état reçu gagne le panneau (E6/4.33) : un détail ouvert se ferme avant que l'attente en cours n'y soit écrite.
    closeDetail(root);
    // Un état reçu ferme aussi le menu d'une carte et sa fenêtre (E6/4.37) : les cartes qu'ils désignaient sont redessinées.
    closeCardMenu(root);
    root.querySelector('[data-in-play]').innerHTML = inPlayHtml(model, catalogue, t);
    root.querySelector('[data-ask]').innerHTML = askHtml(model, t, { ...options, catalogue });
    markEffects(root, model, t, options.live === true);
    markValues(root, model, t, catalogue);
    root.querySelector('[data-state-sentence]').textContent = stateSentence(model, t);
    // La partie finie (E6/4.22) : la bannière qui reste, les marques de fin, le tampon du coup final — posés sans
    // animation, si bien qu'une page rechargée s'ouvre sur la même fin. « Concéder » n'est offert qu'à l'écran qui joue.
    poseEnd(root, model, t);
    showConcede(root, concedeOffered(model, options.live));
    // La flèche du combat, depuis `battle` seul (E6/4.8) : une page rechargée en plein combat la repose.
    last.set(root, model);
    drawArrow(root, model);
}

/**
 * La comparaison jouée (E6/4.9) reste affichée tant que SON combat est à l'étape de Dégât (E6/4.20) : un rang coupé par
 * une demande `trigger` se pose sans la retirer, si bien que la carte de Vie prise au rang suivant part sous les mêmes
 * totaux qu'un dégât simple. Un affichage tenu, comme le journal : aucune valeur n'y est recalculée, et une page
 * rechargée repart du combat compact.
 */
function heldClash(mid, model) {
    const shown = mid?.querySelector('.op-clash[data-clash-result]') ?? null;
    if (!shown || !battleShown(model) || model.battle.step !== 'damage'
        || shown.dataset.attacker !== model.battle.attacker || shown.dataset.target !== model.battle.target) {
        return null;
    }
    const kept = shown.cloneNode(true);
    // `data-held` : la même comparaison reposée, pas une comparaison jouée (les scénarios ne la recomptent pas).
    kept.dataset.held = '';
    [...kept.classList].filter((name) => name.startsWith('op-anim')).forEach((name) => kept.classList.remove(name));

    return kept;
}

/**
 * Les marques d'effet du rendu direct (E6/4.12) : « en attente » sur la carte d'un effet en file ou qui attend son coût
 * (6.12) ; sur l'écran qui joue, « activable · sans effet » sur la carte qu'une action offerte `idle` désigne et dans
 * le bouton de la Demande qui l'envoie (6.13). Les mêmes que l'animation pose : la pose qui la suit n'y change rien.
 */
function markEffects(root, model, t, live) {
    const cards = [...root.querySelectorAll('[data-half] .op-card[data-id], [data-hand] .op-card[data-id]')];
    const byId = (id) => cards.find((node) => node.dataset.id === id) ?? null;
    waitingCards(model).map(byId).filter(Boolean).forEach((card) => card.insertAdjacentHTML('beforeend', waitHtml(t)));
    if (!live) {
        return;
    }
    idleCards(model).map(byId).filter(Boolean).forEach((card) => card.insertAdjacentHTML('beforeend', voidHtml(t)));
    const idle = idleActions(model);
    root.querySelectorAll('[data-ask] [data-answer]').forEach((button) => {
        if (idle.includes(button.dataset.answer)) {
            button.insertAdjacentHTML('beforeend', voidHtml(t, true));
        }
    });
}

/**
 * Les valeurs, les marques et les durées du rendu direct (E6/4.14) : sur chaque carte du terrain, ses étiquettes
 * (`cardValuesHtml`) ; sur la zone du Leader de chaque joueur, les marques d'un effet sur lui (`playerValuesHtml`) —
 * les mêmes que l'animation pose, depuis `effects[]` et `resolution.activated` de l'état reçu.
 */
function markValues(root, model, t, catalogue) {
    for (const seat of model.seats) {
        const half = root.querySelector(`[data-half="${seat.position === model.viewer ? 'bottom' : 'top'}"]`);
        for (const card of [seat.leader, seat.stage, ...seat.characters].filter((one) => one?.id && one.number)) {
            const node = [...(half?.querySelectorAll('.op-card[data-id]') ?? [])]
                .find((one) => one.dataset.id === card.id);
            const html = node ? cardValuesHtml(model, card, catalogue[card.number] ?? null, t,
                [...node.children].some((one) => one.matches('[data-played]'))) : '';
            if (html) {
                node.insertAdjacentHTML('beforeend', html);
            }
        }
        const lead = half?.querySelector('[data-zone="lead"]');
        const marks = playerValuesHtml(model, seat.position, t);
        if (lead && marks) {
            lead.insertAdjacentHTML('beforeend', marks);
        }
    }
}

function fillHalf(node, seat, model, catalogue, mine, t) {
    if (!seat) {
        node.replaceChildren();
        return;
    }
    node.dataset.seat = String(seat.position);
    node.setAttribute('aria-label', t.text(mine ? 'seat.mine' : 'seat.theirs'));
    node.classList.toggle('op-bp--active', seat.position === model.activeSeat);
    // Le tour servi (la marque « Played this turn ») et les DON!! que le paiement en cours de ce siège a engagées.
    const engaged = model.payment?.seat === seat.position ? model.payment.engaged : [];
    // Les DON!! engagées au renvoi d'un coût d'effet (`DON!! −X`, E6/4.18).
    const returning = model.payment?.seat === seat.position ? model.payment.returning ?? [] : [];
    const chosen = mine ? layouts.get(node.closest('[data-op-board]'))?.chars() ?? {} : {};
    // Les DON!! redressées telles que la zone les dessinait (E6/4.29) : leur ordre affiché est gardé.
    const shown = [...node.querySelectorAll('[data-zone=cost] .op-don__card:not(.is-rested)')]
        .map((don) => ({ id: don.dataset.don ?? null,
            engaged: don.hasAttribute('data-engaged') || don.hasAttribute('data-returning') }));
    node.innerHTML = halfHtml(seat, catalogue, mine, t, { turn: model.turn, engaged, placed: chosen, shown,
        returning });
}

function fillHand(root, seat, catalogue, mine, t, marks = {}) {
    const node = root.querySelector(mine ? '[data-hand="bottom"]' : '[data-hand="top"]');
    const kept = mine ? layouts.get(root)?.hand() ?? [] : [];
    const ranged = seat && kept.length > 0
        ? { ...seat, hand: { ...seat.hand, cards: orderHand(seat.hand.cards, kept) } } : seat;
    const hand = ranged ? handHtml(ranged, catalogue, mine, t, marks) : { n: 0, html: '' };
    node.style.setProperty('--n', String(Math.max(hand.n, 1)));
    node.dataset.count = String(hand.n);
    node.setAttribute('aria-label', t.text(mine ? 'hand.mine_count' : 'hand.theirs_count', { n: hand.n }));
    node.innerHTML = hand.html;
    if (!mine) {
        root.querySelector('[data-handbar="top"]').textContent = t.text('hand.theirs_bar', { n: hand.n });
    } else {
        root.querySelector('[data-handbar="bottom"]').innerHTML = t.html('hand.mine_bar',
            { n: hand.n, key: `<kbd>${t.html('hand.key')}</kbd>` });
        // La pastille des mains abaissées pendant un ciblage (E6/4.10).
        const lowered = root.querySelector('[data-handbar="lowered"]');
        if (lowered) {
            lowered.innerHTML = t.html('hand.lowered_bar', { key: `<kbd>${t.html('hand.key')}</kbd>` });
        }
    }
}

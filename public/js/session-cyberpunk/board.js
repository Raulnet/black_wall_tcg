/*
 * LE PLATEAU CYBERPUNK — cyberpunk E9/3.1, et ses premiers envois en E9/5.1.
 *
 * Son premier geste est `GET /api/sessions/{id}/state` (`.agent/routing.md` : aucun état dans le HTML), au rang que
 * l'adresse de la page nomme (`?sequence=N`) ou au dernier. Il lit la réponse par `board-read.js` — la PROJECTION du
 * siège, jamais l'état brut —, la dessine zone par zone par les modules purs (`board-mat.js`, `board-gigs.js`,
 * `board-hand.js`, `board-turn.js`, `board-ask.js`, `board-piles.js`) et pose le balisage dans le gabarit. Rien ici
 * n'écrit un texte (le catalogue `data-texts` du gabarit), ne compte une carte ni ne compare deux valeurs : tout ce qui
 * est peint est servi.
 *
 * E9/5.1 (la mise en place, B1) : il RÉPOND aux deux questions de la mise en place posées au siège qui regarde
 * (`board-setup.js`) — un clic sur un bouton envoie son identifiant servi par `POST /action` (`board-act.js`), puis la
 * page relit `/state` et repeint ; un refus s'affiche tel que le serveur l'a écrit. Il joue le geste que le pas servi
 * nomme (`board-gesture.js`, la seule porte de `CpAnim`), ouvre la fenêtre du mulligan (`board-mulligan.js`), et ne
 * pose `data-painted` qu'une fois le geste fini — l'écran est alors celui de l'état servi.
 *
 * E9/5.2 (le lecteur de pas) : après le chargement et après chaque réponse acceptée, il fait AVANCER la partie par
 * `POST /advance`, un pas à la fois (`board-advance.js`), tant qu'aucune demande n'est posée au siège qui regarde et que
 * la partie n'est pas finie — un pas imposé comme un pas du CPU. Chaque pas servi est peint depuis la réponse (jamais
 * une relecture de `/state`), son geste joué sous le jeton `CpAnim.step()` ; un clic sur le plateau pendant un geste
 * le fait filer à sa fin (`skip()`). Un refus ou un serveur qui ne fait plus avancer la partie s'affiche tel quel.
 * Une page ouverte à un rang passé (`?sequence=N`) est une LECTURE : elle n'avance rien et n'envoie rien.
 *
 * E9/5.3 (le roll in, B2) : les pas imposés du début du tour jouent leur geste (`board-roll-in.js`) ; à la demande
 * `roll_in` posée au siège qui regarde, les dés que l'offre désigne s'entourent dans le fixer (`data-roll`, l'offre
 * servie), un clic ou Entrée sur l'un le choisit, et la boîte jaune porte alors le bouton de son offre — son libellé
 * et son identifiant servis, envoyés par `POST /action` comme toute réponse. Le Gig posé est celui que l'état d'après
 * sert, valeur comprise.
 *
 * E9/5.14 (la fin de partie, B14) : une partie finie (`state.result`) porte l'écran de fin (`board-end.js`), la bannière
 * qui reste, son vainqueur et sa cause tels que servis, et le lien de retour vers la liste des parties que le gabarit
 * sert (`data-end-back`) ; elle n'offre plus rien et le lecteur n'avance plus. Le pas qui a écrit la fin joue son geste
 * (le contrôle des sept Gigs, puis la bannière) ; une partie ouverte déjà finie montre l'écran sans rejouer le geste.
 *
 * E9/5.15 (l'overtime) : le pas qui ouvre l'overtime (`begin_overtime`) joue la bannière « OVERTIME »
 * (`board-overtime.js`), et la barre du tour porte l'état allumé tant que `state.overtime` est servi — une page ouverte
 * en plein overtime le montre sans rejouer la bannière. Le Steal qui gagne en overtime joue le vol servi (5.10) puis la
 * bannière de fin de la 5.14 (`stealWonGestureOf()`).
 *
 * E9/5.4 (le menu d'actions, M) : le clic droit (ou `Menu`, `Maj` + `F10`, `Entrée`) sur une carte, une zone désignée ou
 * le bandeau du tour ouvre le menu de ce que le serveur y offre, plus « Info » pour une carte (`board-play.js`, la seule
 * porte de `CpPlay` ; son contenu, `board-menu.js`). Une entrée choisie part par le même envoi qu'un bouton (`send`) ;
 * « Info » ouvre la fenêtre du détail (`board-detail.js`), fermée par Échap, sa croix ou un clic sur le voile.
 *
 * E9/5.5 (Sell for Turn, B4) : la réponse qui a vendu une carte joue son geste (`board-sell.js`) — la carte de la main
 * aux Eddies, face visible, le nombre d'Eddies servi.
 *
 * E9/5.7 (jouer une Unit, B3) : la réponse qui a joué une Unit joue son geste (`board-unit.js`) — la carte au centre,
 * le paiement servi, puis le field, son Lag servi.
 *
 * E9/5.6 (Call a Legend, B4) : la réponse qui a appelé une Legend joue son geste (`board-call.js`) — le paiement servi,
 * puis la Legend retournée sur place. Son menu s'ouvre sur le dos d'une Legend face cachée, désigné par sa place servie
 * (`board-legends.js`).
 *
 * E9/5.8 (jouer un Gear, B5) : la réponse qui a équipé un Gear joue son geste (`board-gear.js`) — la carte au centre,
 * le paiement servi, puis sous son porteur, la Power servie du porteur.
 *
 * E9/5.9 (attaquer une Unit, B6) : la déclaration, l'ouverture de la React Step et le Fight jouent leur geste
 * (`board-attack.js`) — la flèche, l'attaquant dépensé, les marques de l'attaque servie, le choc et l'issue servis, le
 * vaincu servi au trash. Le Fight se lit avec le modèle du rang d'avant (l'attaque qu'il servait) et ce que la page
 * peignait avant lui (`keepBefore()`), gardé avant de peindre l'état d'après.
 *
 * E9/5.10 (attaquer un Gig, B8) : la déclaration sur un Gig area, l'ouverture du Steal Step et le vol jouent leur geste
 * (`board-steal.js`) ; à la demande `steal` posée au siège qui regarde, les Gigs que l'offre désigne s'entourent dans
 * la bande des Gigs (`data-steal`, l'offre servie), un clic ou Entrée sur l'un le choisit et la boîte jaune porte le
 * bouton de son offre, envoyé par `POST /action` comme toute réponse. Le vol se lit avec la bande que la page peignait
 * avant lui (`keepSteal()`) : les dés volés y sont encore.
 *
 * E9/5.11 (la React Step) : son ouverture et sa clôture jouent leur geste (`board-react.js`) ; posée à l'autre siège,
 * la Demande porte la barre « En attente de l'adversaire · … » ; posée au siège qui regarde, l'attaque servie se lit
 * (la flèche tracée si la page ne l'a pas peinte, les marques), ce que les autres réponses désignent s'entoure, et la
 * boîte jaune porte le bouton de l'offre qui la clôt (`end_react_step`), son libellé et son identifiant servis,
 * envoyé par `POST /action` comme toute réponse. La clôture de l'adversaire se lit avec la barre que la page peignait
 * (`keepWait()`).
 *
 * E9/5.12 (passer le tour, B10) : à la demande `main_phase` posée au siège qui regarde, la boîte jaune porte le bouton
 * de l'offre `pass_turn` servie, son identifiant servi (depuis E9/5.25.1, ADR 0828 : « Terminer le tour », seul dans
 * la boîte, Espace l'envoie aussi ; `P` n'est plus lu), envoyé par `POST /action` comme toute réponse ; puis la fin du tour jouée pas à pas par le lecteur
 * (`board-pass.js`) — le tour passé, les effets de fin de tour, le Lag perdu, la vente du tour retournée, gardée
 * avant de peindre (`keepFlip()`) —, le début du tour suivant restant celui de la 5.3.
 *
 * E9/5.13 (le refus, B9) : une réponse que le serveur refuse s'affiche telle qu'il l'a écrite — son message et sa règle
 * servis, dans la ligne du refus et dans la bulle de la couche, sur la pièce qui l'a envoyée qui secoue
 * (`board-gesture.js`) —, puis la page relit `/state` et peint l'état servi : un refus n'écrit aucun rang, le lecteur
 * de pas reste sur la même demande et le joueur peut répondre à nouveau. Rien n'est filtré avant l'envoi.
 *
 * E9/5.17 (le glisser-déposer, B3b) : une carte de la main lâchée sur une destination offerte (`board-play.js`) part
 * par le même `send` que le menu, avec son point de lâcher ; le geste du pas qui répond à CETTE offre (vendre, jouer
 * une Unit, un Gear) part de ce point, d'un seul trajet, sans passer par le centre (`dragged()`). Un refus rend la carte à
 * sa place dans la main avant de la secouer.
 *
 * E9/5.20 (l'envoi qui n'aboutit pas) : un `POST /action`, un `POST /advance` ou un `GET /state` qui ne reçoit aucune
 * réponse (réseau coupé, requête avortée) se dit sur la ligne du refus par un texte du gabarit, sans règle
 * (`board-unreached.js`) ; ce que l'envoi avait éteint se rallume, la carte lâchée revient dans la main, et l'écran
 * reste celui du dernier état servi. Rien n'est rejoué : une réponse se rejoue par le même geste — si elle avait
 * abouti sans que sa réponse arrive, le serveur refuse le rang périmé (`409`) et la page relit l'état servi, le chemin de
 * la 5.13 —, une lecture arrêtée se relance par le bouton « Reprendre » que la ligne porte alors.
 *
 * E9/5.16 (la concession) : le bouton « Abandonner » de la colonne d'outils, offert sur une page en direct au siège qui
 * joue tant que la partie n'est pas finie, ouvre une fenêtre de confirmation ; seule la confirmation envoie
 * `POST /concede`, à tout moment, puis la page relit `/state` et peint l'écran de fin servi (`board-concede-flow.js`).
 *
 * E9/5.21 (le tour de l'adversaire, ADR 0739, 0782, 0789) : pendant le tour servi de l'adversaire sans demande au siège
 * qui regarde (`board-pace.js`), la Demande porte la barre « L'adversaire joue », déroulée après le geste du pas qui la
 * fait paraître (la bannière de son tour) et retirée quand une demande revient au joueur ou que son tour commence ; un
 * pas du CPU sans geste dessiné tient `--ca-t-hold` avant le suivant, rien en mouvement réduit, et le clic sur le
 * plateau qui fait filer un geste coupe aussi la tenue. Les gestes du CPU jouent à la vitesse de la page (ADR 0800).
 * Le lancer du CPU n'a pas d'annonce propre.
 *
 * E9/5.25 (la barre latérale, ADR 0825) : la barre porte, de haut en bas, VUE (« Noms des zones » et sa touche `L`, «
 * Détail des dés »), JOURNAL (sa liste vide, que la 5.24 remplit), VOS GESTES à la demande
 * `main_phase` posée au siège qui regarde (`board-acts.js` : les compteurs servis, un bouton par genre d'offre servie,
 * qui entoure ce que ses offres désignent, `board-side.js`), puis la Demande.
 *
 * E9/5.23 (les lectures ajoutées) : « Détail des dés » et sa touche `D` (`board-side.js`), EN JEU et le compte servi
 * des Gigs sur 7 (`board-inplay.js`), le gain servi d'une vente au menu et au glisser, la définition et la règle
 * servies d'un mot-clef dans « Info », la pastille d'un coût servi qui diffère de l'imprimé, la raison servie pour
 * laquelle une Unit ne peut pas attaquer au survol, le libellé servi d'une égalité des d20 dans la Demande.
 *
 * E9/5.24 (le journal) : la liste `cp-log` recopie ce que `GET /api/sessions/{id}/journal` sert au siège qui regarde
 * (`board-log.js`), relue après l'origine, une réponse ou une concession — jamais après un pas imposé ni un refus, qui
 * n'écrivent aucune ligne de décision (ADR 0834) — et montrée jusqu'au rang peint, la dernière ligne visible ; les pas
 * imposés y sont rangés depuis la projection (`journalSteps`, E9/5.24.2, ADR 0835).
 *
 * E9/5.26 (la file des effets, la fenêtre des déclenchements, ADR 0828, 0840) : la section « EN ATTENTE » recopie
 * `projection.effects` — l'effet en cours puis la file servie (`board-queue.js`) —, et sur la table la source de l'effet
 * en cours s'illumine, celles de la file portent « EN ATTENTE » (`lightEffects()`). Une demande d'effet ou de
 * réaction posée au siège qui regarde ouvre la fenêtre de B15 (`board-trigger.js`) : une entrée par offre servie,
 * envoyée par le même `send` ; elle prend le focus (l'entrée « Ne pas réagir » quand elle est offerte), le garde
 * (Tab tourne dans la fenêtre, Échap ne répond à rien), se ferme à la réponse acceptée, revient si une autre demande
 * suit, et rend le focus à ce qui l'avait quand elle ne revient pas.
 *
 * E9/5.34 (choisir un nombre, ADR 0841, 0843) : l'ajustement d'un Gig se règle dans la fenêtre — « − » et « + »
 * (`data-adjust-step`) montrent le nombre offert d'à côté (`numberStep()`, `ctx.number`) sans rien envoyer, « OK » et
 * « Annuler » envoient leur offre ; le pas qui a ajusté le Gig le fait changer de valeur sur place (`adjustGestureOf`).
 *
 * E9/5.38 (B13, {Go Solo} puis retrait du jeu) : la Legend jouée au field (`legendGestureOf()`) part d'où la page la
 * peignait (`keepLegend()`), paie, va au field avec ses marques servies ; les vaincus d'un effet (`defeatGestureOf()`)
 * sont reposés le temps du tampon puis envoyés à leur trash ou au Removed from game (`keepDefeat()`).
 *
 * E15/4.2 (le siège qui cherche) : tant qu'un pas demandé à un siège `mcts` n'a pas répondu, la Demande dit qu'il cherche
 * (`board-search.js`), et la page reste libre ; une recherche que le serveur coupe est la panne de moteur de l'E12/5.1.
 *
 * Ce qu'il ne fait pas encore, et que les fiches suivantes de E9 apportent : les autres gestes du tour (un pas sans geste
 * dessiné se peint par le simple repeint de l'état servi), les fenêtres du trash, du détail, des touches.
 */

import { readBoard, seatAt } from './board-read.js';
import { matHtml } from './board-mat.js';
import { gigsBandHtml } from './board-gigs.js';
import { bottomHandHtml, topHandHtml } from './board-hand.js';
import { removedToolHtml } from './board-piles.js';
import { turnbarHtml } from './board-turn.js';
import { askHtml } from './board-ask.js';
import { fit } from './board-fit.js';
import { plain, say } from './board-html.js';
import { mulliganHtml } from './board-mulligan.js';
import { gestureOf, questionOf } from './board-setup.js';
import { bubbles, closeModal, closeMulligan, keepOpponentBar, lightEffects, offerDice, offerReact, offerSteal,
    openModal, openMulligan, pickDie, playGesture, playOpponentWait, refuse, restMs, returnHand, stepToken }
    from './board-gesture.js';
import { restOf } from './board-pace.js';
import { effectChosenHtml, effectChosenOf } from './board-effect-wait.js';
import { clearEffectChosen, keepEffectBar, playEffectAnnounce } from './board-gesture.js';
import { rollInOf, turnGestureOf } from './board-roll-in.js';
import { engineDown, refusalHtml, sendAction } from './board-act.js';
import { disarm, rearm, sayEngine, sayLine, sayUnreached } from './board-unreached.js';
import { stepReader } from './board-advance.js';
import { endGestureOf, endHtml } from './board-end.js';
import { overtimeGestureOf, stealWonGestureOf } from './board-overtime.js';
import { sellGestureOf } from './board-sell.js';
import { unitGestureOf } from './board-unit.js';
import { callGestureOf } from './board-call.js';
import { gearGestureOf } from './board-gear.js';
import { programGestureOf, programTrashGestureOf } from './board-program.js';
import { activateGestureOf } from './board-activate.js';
import { attackGestureOf, fightGestureOf, reactGestureOf } from './board-attack.js';
import { keepBefore } from './board-gesture-attack.js';
import { stealGestureOf, stealOf, stealOpenGestureOf } from './board-steal.js';
import { keepSteal } from './board-gesture-steal.js';
import { reactEndGestureOf, reactOf } from './board-react.js';
import { keepWait } from './board-gesture-react.js';
import { endTurnGestureOf, isEndTurnKey } from './board-pass.js';
import { keepFlip } from './board-gesture-end.js';
import { instanceOf } from './board-menu.js';
import { bindMenu, released } from './board-play.js';
import { detailHtml } from './board-detail.js';
import { concedeToolHtml } from './board-concede.js';
import { bindConcede } from './board-concede-flow.js';
import { actsHtml } from './board-acts.js';
import { bindSide } from './board-side.js';
import { inplayHtml } from './board-inplay.js';
import { journalReader, logHtml, mergedLines, stepLinesOf } from './board-log.js';
import { logPanel } from './board-log-panel.js';
import { queueHtml, queueOf } from './board-queue.js';
import { triggerHtml, triggerOf } from './board-trigger.js';
import { numberStep } from './board-trigger-number.js';
import { adjustGestureOf } from './board-gesture-adjust.js';
import { blockGestureOf } from './board-block.js';
import { keepBlock } from './board-gesture-block.js';
import { defeatGestureOf, legendGestureOf } from './board-legend.js';
import { keepDefeat, keepLegend } from './board-gesture-legend.js';
import { announceSearch, searchingOf } from './board-search.js';
import { lookHtml } from './board-trigger-look.js';
import { lookGestureOf } from './board-look.js';
import { keepLook } from './board-gesture-look.js';

const root = document.querySelector('[data-cyberpunk-board]');

function json(value, fallback) {
    try {
        return JSON.parse(value ?? '');
    } catch {
        return fallback;
    }
}

function set(selector, html) {
    const node = root.querySelector(selector);
    if (node) {
        node.innerHTML = html;
    }

    return node;
}

/** Pose un état lu sur le plateau : le rendu direct, le seul. */
export function paint(model, base) {
    // L'attaque en cours que l'état sert : ses marques se peignent sur l'attaquant et la cible (E9/5.9).
    const ctx = { ...base, attack: model.attack ?? null };
    const top = seatAt(model, 'p2');
    const bottom = seatAt(model, 'p1');
    if (!top || !bottom) {
        return;
    }
    set('[data-k="turnbar"]', turnbarHtml(model, ctx.t));
    set('[data-mat="p2"]', matHtml(top, 'p2', ctx));
    set('[data-mat="p1"]', matHtml(bottom, 'p1', ctx));
    set('[data-gigs-band]', gigsBandHtml(model, top, bottom, ctx.t));
    set('[data-removed-tools]', removedToolHtml(top, 'p2', ctx) + removedToolHtml(bottom, 'p1', ctx)
        + concedeToolHtml(model, ctx) + `<span class="cp-bd__tools-label">${say(ctx.t, 'tools.label')}</span>`);
    const theirs = topHandHtml(top, ctx);
    set('[data-k="p2-hand"]', theirs.list)?.setAttribute('data-cp-n', String(theirs.n));
    set('[data-handbar="p2"]', theirs.bar);
    const mine = bottomHandHtml(model, bottom, ctx);
    const hand = set('[data-k="p1-hand"]', mine.list);
    hand?.setAttribute('data-cp-n', String(mine.n));
    hand?.setAttribute('aria-label', mine.label);
    set('[data-handbar="p1"]', mine.bar);
    set('[data-ask]', askHtml(model, ctx.t, null, ctx.cards, ctx.live !== false));
    const acts = actsHtml(model, ctx, ctx.live !== false);
    set('[data-acts]', acts)?.toggleAttribute('hidden', acts === '');
    const inplay = inplayHtml(model, ctx.t);
    set('[data-inplay]', inplay)?.toggleAttribute('hidden', inplay === '');
    const queue = queueHtml(model, ctx);
    set('[data-queue]', queue)?.toggleAttribute('hidden', queue === '');
    set('[data-trigger]', ctx.live !== false ? triggerHtml(model, ctx) : '');
    // E9/5.36 : les cartes qu'un effet montre, posées sur la table quand la fenêtre des déclenchements ne les montre pas.
    set('[data-look-slot]', lookHtml(model, ctx, ctx.live !== false && triggerOf(model, ctx.cards) !== null));
    set('[data-mull]', mulliganHtml(model, ctx));
    // ADR 0785 : la bannière de fin fermée d'un clic ne se repeint plus ; le panneau garde le résultat écrit.
    set('[data-end]', ctx.endClosed ? '' : endHtml(model, ctx.t));
    root.querySelector('[data-end-back]')?.toggleAttribute('hidden', !model.result);
    root.dataset.sequence = String(model.sequence ?? '');
    // ADR 0786 : la React Step posée au joueur grise les cartes de la main qui ne peuvent pas répondre (le kit,
    // `.cp-game[data-ask="react"] .cp-hcard:not([data-hl~="react"])`) ; `data-hl` est posé par `bottomHandHtml()`.
    if (ctx.live !== false && reactOf(model)) {
        root.dataset.ask = 'react';
    } else {
        delete root.dataset.ask;
    }
}

const ctx = { cards: json(root?.dataset.cards, {}), t: json(root?.dataset.texts, {}) };
const live = new URLSearchParams(window.location.search).get('sequence') === null;
ctx.live = live;
// E15/4.2 : les sièges dont le comportement cherche, nommés par le gabarit.
const searching = json(root?.dataset.searching, []);
let current = null;
let sending = false;
let picked = null;
let drop = null;
let concede = null;
let side = null;
// E9/5.24 : les lignes du journal servies au siège qui regarde, montrées jusqu'au rang peint (`board-log.js`).
let journal = [];

// E9/5.24.1 (ADR 0832) : la liste qui défile, son bouton « ↓ N nouveaux » et l'entrée d'une ligne neuve.
let panel = null;

/**
 * Pose le journal tenu sur la liste `cp-log`, au rang que l'écran a peint, les pas imposés que la projection sert
 * (`journalSteps`, ADR 0835) entre ses lignes.
 */
function paintLog() {
    const lines = mergedLines(journal, stepLinesOf(current));
    panel ??= logPanel(root.querySelector('[data-k="log"]'),
        { t: ctx.t, jump: root.querySelector('[data-log-jump]') });
    panel.paint(logHtml(lines, current, ctx.t));
}

const logReader = journalReader({
    url: root?.dataset.journalUrl ?? '',
    apply: (lines) => {
        journal = lines;
        paintLog();
    },
});

async function read() {
    const sequence = new URLSearchParams(window.location.search).get('sequence');
    const url = root.dataset.stateUrl + (sequence === null ? '' : `?sequence=${encodeURIComponent(sequence)}`);
    let response;
    try {
        response = await fetch(url, { headers: { Accept: 'application/json' } });
    } catch {
        throw Object.assign(new Error('unreached'), { unreached: true });
    }
    const body = await response.json();
    const model = response.ok ? readBoard(body.data) : null;
    if (!model) {
        throw Object.assign(new Error(body?.error?.message ?? ctx.t['board.error'] ?? 'board.error'),
            { engine: engineDown(response.status, body) });
    }

    return model;
}

/**
 * Le geste d'un pas qui répond à l'offre lâchée sur sa destination (E9/5.17) : il part du point de lâcher (`from`).
 * Tout autre pas garde le chemin montré.
 */
function dragged(gesture, step) {
    const own = gesture && drop?.from && step?.actionId === drop.actionId;

    return own ? { ...gesture, from: drop.from } : gesture;
}

/**
 * Peint un état et joue le geste que son pas nomme (un pas sans geste dessiné : le repeint seul). Rend `true` si un
 * geste a été nommé — le lecteur de pas en tire la tenue d'un pas du CPU sans geste (E9/5.21).
 */
async function show(model) {
    const before = current;
    const step = model.step;
    const named = gestureOf(step) ?? stealWonGestureOf(step) ?? endGestureOf(step) ?? overtimeGestureOf(step)
        ?? turnGestureOf(step)
        ?? sellGestureOf(step)
        ?? unitGestureOf(step, ctx.cards) ?? callGestureOf(step) ?? gearGestureOf(step) ?? attackGestureOf(step)
        ?? programGestureOf(step, ctx.cards) ?? programTrashGestureOf(step) ?? activateGestureOf(step)
        ?? reactGestureOf(step) ?? fightGestureOf(step) ?? stealOpenGestureOf(step) ?? stealGestureOf(step)
        ?? blockGestureOf(step)
        ?? reactEndGestureOf(step) ?? endTurnGestureOf(step) ?? adjustGestureOf(step)
        ?? legendGestureOf(step, ctx.cards) ?? defeatGestureOf(step)
        ?? lookGestureOf(step);
    const gesture = dragged(named, step);
    const still = drop?.still ?? null;
    drop = null;
    const kept = keepBefore(root, gesture, model, ctx) ?? keepSteal(root, gesture, before) ?? keepWait(root, gesture)
        ?? keepBlock(root, gesture)
        ?? keepFlip(root, gesture, model)
        ?? keepLegend(root, gesture) ?? keepDefeat(root, gesture)
        ?? keepLook(root, gesture);
    const bar = keepOpponentBar(root);
    // E9/5.40 : la barre d'attente d'un effet posé à l'adversaire avant ce pas, et les marques « CIBLE » du précédent.
    const effectBar = keepEffectBar(root);
    const cleared = clearEffectChosen();
    current = model;
    picked = null;
    paint(current, ctx);
    root.querySelector('[data-ask]')?.insertAdjacentHTML('afterbegin', effectChosenHtml(current, ctx));
    paintLog();
    // Une réponse, une concession, l'origine ou une reprise peuvent porter une ligne ; un pas imposé n'en a jamais. La
    // première lecture de la page lit toujours le journal (E9/5.24.2) : une page rechargée à un rang qu'un pas imposé
    // a écrit le montrerait sinon sans ses décisions.
    if (step?.kind !== 'imposed' || before === null) {
        logReader.reload();
    }
    root.dataset.gesture = gesture?.name ?? '';
    // La carte lâchée restait où elle l'a été (ADR 0742) : le geste en part maintenant, sa copie se retire.
    still?.remove();
    const played = playGesture(gesture, root, current, ctx, kept);
    const chosen = effectChosenOf(current, ctx)?.chosen ?? [];
    await Promise.all([played, playOpponentWait(root, bar, played), cleared,
        playEffectAnnounce(root, effectBar, chosen, ctx.t)]);
    // E9/5.40 : la source de l'effet en cours s'illumine au pas qui l'ouvre, celui de l'adversaire compris.
    await lightEffects(root, queueOf(current, ctx.cards), ctx.t);

    return Boolean(gesture);
}

const reader = stepReader({
    url: root?.dataset.advanceUrl ?? '',
    show,
    token: () => stepToken(root),
    rest: (model, drawn) => (restOf(model, drawn, live) ? restMs(root) : 0),
    asking: (model) => (searchingOf(model, searching) ? announceSearch(root, ctx.t) : () => {}),
});

function failed(message) {
    const error = root.querySelector('[data-state-error]');
    if (error) {
        error.textContent = message;
        error.hidden = false;
    }
}

/** Les pas que la partie fait seule, lus jusqu'à la prochaine demande au siège qui regarde. */
async function advance() {
    if (!live) {
        return;
    }
    root.dataset.reading = 'true';
    const issue = await reader.run(current);
    root.dataset.reading = 'false';
    current = issue.model;
    if (issue.unreached) {
        sayUnreached(root, ctx.t, true);
    } else if (issue.engine !== undefined) {
        sayEngine(root, ctx.t, issue.engine);
    } else if (issue.error !== undefined) {
        failed(issue.error);
    } else if (issue.stalled) {
        failed(plain(ctx.t, 'board.stalled', { sequence: String(current.sequence ?? '') }));
    }
}

/**
 * Lit `/state`, peint, joue le geste que le pas servi nomme, lit les pas que la partie fait seule, puis ouvre la
 * fenêtre du mulligan s'il est demandé. Rend `false` si l'état n'a pas pu être lu (l'écran garde le dernier peint).
 */
async function refresh() {
    try {
        await show(await read());
        await advance();
        if (questionOf(current)?.kind === 'mulligan') {
            await openMulligan(root);
        }
        const roll = live ? rollInOf(current) : null;
        if (roll) {
            await offerDice(root, markOffers(roll), ctx);
        }
        const steal = live ? stealOf(current) : null;
        if (steal) {
            await offerSteal(root, markSteal(steal), ctx);
        }
        // E9/5.26 : l'étape et la flèche de la React Step (5.11), la source de l'effet en cours, puis la fenêtre.
        if (live && reactOf(current)) {
            await offerReact(root, current, [], ctx);
        }
        await lightEffects(root, queueOf(current, ctx.cards), ctx.t);
        await syncTrigger();
        root.dataset.painted = 'true';

        return true;
    } catch (failure) {
        if (failure.unreached) {
            sayUnreached(root, ctx.t, true);
        } else if (failure.engine) {
            sayEngine(root, ctx.t, failure.message);
        } else {
            failed(failure.message);
        }

        return false;
    }
}

/**
 * Les dés que l'offre du roll in désigne, marqués dans le fixer du siège qui regarde : l'identifiant servi de leur
 * offre (`data-roll`), et de quoi les choisir au clavier. Rendus dans l'ordre servi.
 */
function markOffers(roll) {
    const fixer = root.querySelector('[data-k="p1-fixer"]');

    return roll.offers.map((offer) => {
        const die = fixer?.querySelector(`.cp-die[data-die="${CSS.escape(offer.die)}"]`) ?? null;
        if (die) {
            die.dataset.roll = offer.id;
            die.setAttribute('role', 'button');
            die.setAttribute('tabindex', '0');
            die.setAttribute('aria-label', plain(ctx.t, 'die.offer', { d: `d${die.dataset.d}`,
                label: offer.label ?? offer.id }));
        }

        return die;
    }).filter(Boolean);
}

/**
 * Les Gigs que l'offre du Steal désigne, marqués dans la bande des Gigs : l'identifiant servi de leur offre
 * (`data-steal`) posé sur le Gig (`cp-gig`, la pièce que l'épreuve entoure), et de quoi les choisir au clavier.
 */
function markSteal(steal) {
    const band = root.querySelector('[data-gigs-band]');

    return steal.offers.map((offer) => {
        const die = band?.querySelector(`.cp-die[data-die="${CSS.escape(offer.die)}"]`) ?? null;
        const gig = die?.closest('.cp-gig') ?? null;
        if (gig) {
            gig.dataset.steal = offer.id;
            gig.setAttribute('role', 'button');
            gig.setAttribute('tabindex', '0');
            gig.setAttribute('aria-label', plain(ctx.t, 'die.offer', { d: `d${die.dataset.d}`,
                label: offer.label ?? offer.id }));
        }

        return gig;
    }).filter(Boolean);
}

// E9/5.26 : ce qui avait le focus quand la fenêtre des déclenchements s'est ouverte, rendu quand elle ne revient pas.
let triggerFrom = null;

/** Le focus dans la fenêtre : l'entrée « Ne pas réagir » quand elle est offerte (ADR 0840), sinon la première. */
function focusTrigger() {
    const box = root.querySelector('[data-trigger]');
    (box?.querySelector('[data-trigger-last]') ?? box?.querySelector('[data-trigger-entry]:not([disabled])'))
        ?.focus({ preventScroll: true });
}

/**
 * La fenêtre suit la demande servie (ADR 0828) : ouverte quand une demande d'effet ou de réaction est posée au siège
 * qui regarde, fermée sinon ; à sa fermeture, le focus revient à ce qui l'avait, ou au bouton de la Demande.
 */
async function syncTrigger() {
    const open = root.dataset.modal === 'react';
    if (live && triggerOf(current, ctx.cards)) {
        if (!open) {
            triggerFrom = triggerFrom ?? document.activeElement;
            await openModal(root, 'react');
        }
        focusTrigger();

        return;
    }
    if (open) {
        await closeModal(root, 'react');
    }
    if (triggerFrom !== null) {
        const back = triggerFrom?.isConnected && triggerFrom !== document.body ? triggerFrom
            : root.querySelector('[data-ask] [data-action], [data-k="turnbar"]');
        triggerFrom = null;
        back?.focus({ preventScroll: true });
    }
}

/**
 * Le clavier dans la fenêtre des déclenchements : Tab et Maj+Tab tournent entre ses entrées, Échap ne répond à rien
 * (on y répond, ADR 0840) ; rend `true` si la touche est prise.
 */
function trapTrigger(event) {
    if (event.key === 'Escape') {
        event.preventDefault();

        return true;
    }
    if (event.key !== 'Tab') {
        return false;
    }
    const entries = [...root.querySelectorAll('[data-trigger] button:not([disabled])')];
    if (entries.length === 0) {
        return false;
    }
    const at = entries.indexOf(document.activeElement);
    const next = at === -1 ? 0 : (at + (event.shiftKey ? -1 : 1) + entries.length) % entries.length;
    event.preventDefault();
    entries[next].focus({ preventScroll: true });

    return true;
}

/**
 * « − » ou « + » de la fenêtre d'ajustement (E9/5.34) : le nombre offert d'à côté est montré, la fenêtre repeinte, le
 * focus rendu au bouton pressé (à « OK » quand il s'éteint à la borne). Rien n'est envoyé.
 */
function stepNumber(button) {
    const dir = Number(button.dataset.adjustStep);
    const question = current ? triggerOf(current, ctx.cards) : null;
    const next = question ? numberStep(question, { ...ctx, model: current }, dir) : null;
    if (sending || !next) {
        return;
    }
    ctx.number = { sequence: current.sequence, id: next.id };
    set('[data-trigger]', triggerHtml(current, ctx));
    const box = root.querySelector('[data-trigger]');
    (box?.querySelector(`[data-adjust-step="${dir}"]:not([disabled])`) ?? box?.querySelector('[data-adjust-ok]'))
        ?.focus({ preventScroll: true });
}

/** Un dé offert choisi : il passe au jaune, la boîte porte le bouton de son offre, qui prend le focus. */
async function choose(die) {
    if (sending || reader.busy() || !current) {
        return;
    }
    picked = die.dataset.roll ?? die.dataset.steal;
    set('[data-ask]', askHtml(current, ctx.t, picked, ctx.cards, live));
    root.querySelector('[data-ask] [data-action]')?.focus({ preventScroll: true });
    await pickDie(root, die);
}

/**
 * Un refus (B9) : la ligne du refus porte le message servi et sa règle servie, la pièce qui a envoyé secoue sous la
 * bulle qui les redit ; la page relit ensuite l'état servi (`send`), le refus n'en ayant écrit aucun.
 */
async function refused(result, source) {
    const html = refusalHtml(result);
    // ADR 0787 : la ligne reste jusqu'au prochain envoi ; la bulle annonce le refus, la ligne seulement sans bulle.
    sayLine(root, html, { bubbled: bubbles(source) });
    await refuse(source, html);
}

/**
 * Une réponse : un identifiant servi (un bouton, une entrée du menu, une destination du glisser), envoyé tel quel au
 * rang peint ; puis la page relit l'état et le lecteur de pas reprend. `source` est ce qui l'a envoyée, où un refus se
 * dit ; `held`, pour un dépôt, la carte de la main masquée et son point de lâcher. Un envoi qui n'aboutit pas, ou une
 * relecture qui n'aboutit pas après lui, rend la main sur l'écran peint (E9/5.20) ; un moteur qui ne sert pas aussi
 * (E12/5.1) : aucune règle n'a refusé, la pièce ne secoue pas.
 */
async function send(actionId, source, held = null) {
    if (sending || !current || !live || concede?.busy()) {
        released(held);

        return;
    }
    sending = true;
    drop = held ? { actionId, from: held.from, still: held.still } : null;
    const lit = disarm(root);
    hideLine();
    const result = await sendAction(root.dataset.actionUrl, current.sequence, actionId);
    if (result.unreached || result.engine) {
        drop = null;
        released(held);
        if (result.engine) {
            sayEngine(root, ctx.t, result.message);
        } else {
            sayUnreached(root, ctx.t, false);
        }
        rearm(lit);
        sending = false;

        return;
    }
    if (!result.ok) {
        drop = null;
        released(held);
        await refused(result, source);
    } else if (root.dataset.modal === 'react') {
        // E9/5.26 : la réponse acceptée ferme la fenêtre ; elle revient si une autre demande suit (`syncTrigger()`).
        await closeModal(root, 'react');
    } else if (root.dataset.modal === 'mull') {
        await closeMulligan(root);
        if (actionId === 'use_mulligan') {
            await returnHand(root);
        }
    }
    root.dataset.painted = 'false';
    if (!await refresh()) {
        drop = null;
        released(held);
        rearm(lit);
    }
    sending = false;
}

/** La ligne du refus retirée, au départ d'un envoi ou d'une relecture. */
function hideLine() {
    const line = root.querySelector('[data-refused]');
    if (line) {
        line.hidden = true;
        delete line.dataset.unreached;
    }
}

/** « Reprendre » (E9/5.20) : le joueur relance la lecture qu'une panne a arrêtée — `/state`, puis le lecteur de pas. */
async function resume() {
    if (sending || reader.busy()) {
        return;
    }
    sending = true;
    hideLine();
    root.dataset.painted = 'false';
    await refresh();
    sending = false;
}

/** Un bouton de réponse. */
function answer(button) {
    return send(button.dataset.action, button);
}

/** La bannière de fin fermée (ADR 0785) : le plateau figé se lit, le résultat reste écrit dans le panneau. */
function closeEnd() {
    ctx.endClosed = true;
    set('[data-end]', '');
}

let detailFrom = null;

/** « Info » : la carte que le menu concerne, en grand dans la fenêtre du détail. */
async function info(el) {
    const found = current ? instanceOf(current, el.dataset.id) : null;
    const html = found ? detailHtml(found.card, ctx, found.seat.bodies[found.card.id]?.power ?? null,
        current.cards?.[found.card.card] ?? null) : '';
    if (html === '') {
        return;
    }
    detailFrom = el;
    set('[data-detail]', html);
    await openModal(root, 'detail');
    root.querySelector('[data-detail-close]')?.focus({ preventScroll: true });
}

async function closeInfo() {
    await closeModal(root, 'detail');
    set('[data-detail]', '');
    if (detailFrom?.isConnected) {
        detailFrom.focus({ preventScroll: true });
    }
    detailFrom = null;
}

if (root) {
    // §7 bis : un clic sur le plateau pendant le geste d'un pas le fait filer à son état d'après.
    root.addEventListener('pointerdown', () => {
        if (reader.busy()) {
            reader.skip();
        }
    });
    // E9/5.26 : la fenêtre des déclenchements ouverte, un clic hors de ses entrées ne lui prend pas le focus.
    root.addEventListener('mousedown', (event) => {
        if (root.dataset.modal === 'react' && !event.target.closest('[data-trigger] button:not([disabled])')) {
            event.preventDefault();
        }
    });
    root.addEventListener('click', (event) => {
        if (root.dataset.modal === 'detail') {
            if (event.target.closest('[data-detail-close]') || event.target.matches('[data-detail]')) {
                closeInfo();
            }

            return;
        }
        if (concede.click(event) || side.click(event)) {
            return;
        }
        if (event.target.closest('[data-end-close]')) {
            closeEnd();

            return;
        }
        if (event.target.closest('[data-resume]')) {
            resume();

            return;
        }
        const stepper = event.target.closest('[data-adjust-step]');
        if (stepper && root.contains(stepper)) {
            if (!stepper.disabled) {
                stepNumber(stepper);
            }

            return;
        }
        const button = event.target.closest('[data-action]');
        if (button && root.contains(button) && !button.disabled) {
            answer(button);

            return;
        }
        const die = event.target.closest('[data-roll], [data-steal]');
        if (die && root.contains(die)) {
            choose(die);
        }
    });
    // La fenêtre du détail se ferme à Échap où que soit le focus (le kit écoute le document) ; Espace presse le bouton
    // « Terminer le tour » quand la boîte le porte (E9/5.12, E9/5.25.1).
    document.addEventListener('keydown', (event) => {
        if (concede.key(event)) {
            return;
        }
        if (root.dataset.modal === 'react' && trapTrigger(event)) {
            return;
        }
        if (event.key === 'Escape' && !root.dataset.modal && root.querySelector('[data-end-close]')) {
            event.preventDefault();
            closeEnd();

            return;
        }
        if (root.dataset.modal === 'detail' && event.key === 'Escape') {
            event.preventDefault();
            closeInfo();

            return;
        }
        if (side.key(event)) {
            return;
        }
        // Espace termine le tour (ADR 0828) : seulement quand la boîte porte le bouton de l'offre `pass_turn` servie au
        // siège qui regarde, jamais pendant une saisie, une fenêtre ouverte ou sur un contrôle que la touche presse
        // déjà (un bouton, un lien, un dé) ; l'ancienne touche `P` n'est plus lue.
        const pass = root.querySelector('[data-pass-ask] [data-pass]');
        const busy = event.target.closest?.('input, textarea, select, [contenteditable], button, a[href], [role="button"],'
            + ' [data-roll], [data-steal], dialog, [aria-modal="true"]');
        if (isEndTurnKey(event) && pass && !pass.disabled && !busy && !root.dataset.modal && !event.repeat
            && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey) {
            event.preventDefault();
            answer(pass);
        }
    });
    root.addEventListener('keydown', (event) => {
        const die = event.target.closest?.('[data-roll], [data-steal]');
        if (die && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            choose(die);
        }
    });
    concede = bindConcede(root, {
        t: ctx.t,
        reader,
        model: () => current,
        busy: () => sending || root.dataset.reading === 'true',
        refused,
        refresh,
    });
    side = bindSide(root, {
        model: () => current,
        send,
        enabled: () => !sending && !reader.busy() && current !== null && !root.dataset.modal,
    });
    bindMenu(root, {
        model: () => current,
        ctx,
        live,
        enabled: () => !sending && !reader.busy() && current !== null && !root.dataset.modal,
        send,
        info,
    });
    fit(root);
    refresh();
}

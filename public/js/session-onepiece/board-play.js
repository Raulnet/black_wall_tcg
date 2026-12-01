/*
 * LE PLATEAU ONE PIECE JOUE LA PARTIE — one-piece E6/4.3, E6/4.5, E6/4.6, E6/4.6.1, E6/4.7, E6/4.8, E6/4.10, E6/4.11,
 * E6/4.12, E6/4.16, E6/4.17, E6/4.18, E6/4.19, E6/4.20, E6/4.23, E6/4.24, E6/4.29, E6/4.30, E6/4.31.
 * Le seul module qui ENVOIE : `POST /advance` tant que la
 * projection le demande, `POST /action` quand la partie attend le joueur, chacun `{seq, …}` au rang qu'il a lu
 * (`.agent/routing.md`) — rien d'autre.
 *
 * Un tour de boucle :
 *   1. la partie est finie, ou attend le joueur d'une question que l'écran ne sait pas encore poser : il s'arrête,
 *      la Demande imprimant `awaiting.kind` (fiche 4.2) ;
 *   2. la partie attend le joueur (`awaiting.seat` = le siège en bas) : « premier ou second » dans la Demande (deux
 *      boutons, touches `1` et `2`), le mulligan dans la fenêtre `OpLook` en lecture seule (« Keep », Entrée ;
 *      « Redraw », `R`) ; l'identifiant envoyé est composé depuis `awaiting.kind` (`ANSWERS`, `board-mid.js`) et le
 *      serveur le vérifie. La demande `main` (E6/4.5) : le bouton « End turn » (touche `F`), qui envoie
 *      l'identifiant que `legalActions` offre, et — offert lui aussi — le don de DON!! au clic, au glisser et au
 *      clavier (E6/4.6, E6/4.6.1, `board-gesture.js`, branché sur le glisser-déposer de `board-drag.js`, posé une
 *      fois pour la partie), et jouer un Personnage au clic ou au glisser (E6/4.7, `board-character-gesture.js`) ; le
 *      premier des gestes répond. La demande `pay` (le tampon de paiement, E6/4.7) : un clic sur une DON!! l'engage ou
 *      la reprend, « Confirm » (Entrée) paie, « Cancel » (Échap) renonce — chaque geste rend le MÊME rang, sa
 *      projection à jour, qui est posé sans pas joué. Les demandes du joueur attaqué (E6/4.8, `board-battle-gesture.js`) :
 *      `block` — un clic sur un `[Bloqueur]` offert, « Don't block » (Échap, ADR 0434) — et `counter` — un double clic
 *      sur une carte de Contre offerte, Personnage ou Événement, le bonus allant à la carte attaquée (E6/4.30, ADR 0428)
 *      ; « Counter… » (`C`, puis Entrée), « Don't counter » (Échap) ; un Événement ouvre le tampon de la 4.7, que
 *      « Cancel » annule par `decline_cost`, et les DON!! s'y inclinent d'avance comme pendant `main`. Rien
 *      d'offert, l'écran s'arrête. ATTAQUER (E6/4.10, `board-attack-gesture.js`) : pendant `main`, l'attaquant et sa
 *      cible se visent, puis se valident ; à « Attack », `declare_attack` part, puis — au rang qu'il rend — la réponse à
 *      la demande `attack_target` qui désigne la cible visée, et les deux pas se jouent une fois les deux réponses
 *      reçues (ADR 0384, 0423). Si une autre question s'ouvre entre les deux (un effet), l'écran la pose — ou s'arrête
 *      dessus, imprimée par son genre, la flèche de visée reposée — et garde la cible visée (`game.aimed`) pour la
 *      demande `attack_target` qui suivra ; si la cible visée n'est plus offerte, la bulle de refus le dit et la demande
 *      est posée telle que servie (ses cibles marquées, un clic attaque). Un LIEU se joue comme un Personnage, par les
 *      mêmes gestes et le même tampon (E6/4.11) ; la demande `discard_character` du sixième Personnage
 *      (`board-discard-gesture.js`) : les Personnages offerts marqués, un clic défausse, la carte payée se posant à
 *      l'emplacement libéré — entre les deux rangs, la carte payée attend au panneau « En jeu », chez le joueur comme chez
 *      l'adversaire (E6/4.31) ; la demande `trigger` (E6/4.20, `board-trigger.js`) : la carte de Vie au panneau,
 *      « Activate » (Entrée) et « Don't activate — keep it » (Échap), les deux identifiants servis ; un ÉVÉNEMENT offert
 *      se joue comme un Personnage (E6/4.19), au clic ou glissé sur le panneau « En jeu », par le même tampon ; une
 *      DON!! s'incline d'avance au double clic et se reprend d'un clic (E6/4.29, `board-engage-gesture.js`) — le même
 *      rang revient, sa projection à jour —, et la carte jouée ensuite se pose sans tampon si elles la couvrent ; les
 *      demandes d'effet `target` et `choice` (E6/4.16, `board-request-gesture.js`) : les cartes que l'offre nomme
 *      surlignées, un clic désigne, « Confirm » (Entrée) valide une désignation de plusieurs, « Choose nothing »,
 *      « Yes » / « No » (Entrée, Échap) dans la Demande, les options en modale ; regarder les cartes du deck et en
 *      garder, ranger (`place_in_order`) et l'ordre de ses effets (`order`) dans la fenêtre de consultation `OpLook`
 *      (E6/4.17, `board-look-gesture.js`), « Valider » (Entrée) envoyant la répartition une fois ; ACTIVER UN EFFET
 *      (E6/4.18, E6/4.18.1, `board-activate-gesture.js`) : pendant `main`, une entrée « Activate » par activation offerte
 *      au menu contextuel de sa carte, et la carte activable qui n'attaque pas marquée, son clic ouvrant ce menu ; un
 *      bouton « Activate X » par activation dans la Demande, gardé tant que le toucher n'ouvre pas le menu d'un
 *      attaquant ; le tampon de la 4.7 s'ouvre sur
 *      ce que le coût doit (`due.rest`, `due.return`), « Don't pay » envoyant `decline_cost`, et les cartes d'un coût
 *      se désignent comme une demande `target` (4.16) ;
 *   3. sinon, si `projection.advance` est vrai : un pas, `POST /advance`.
 * CONCÉDER (E6/4.22, E5/4.35) : à tout moment d'une partie en cours, le bouton des outils ouvre sa confirmation
 * (`board-end-gesture.js`) ; confirmée, `POST /concede` part, sans corps ni `seq` (`concedeRequest()`, la SEULE
 * fonction qui connaît la route). Acceptée, sa réponse est celle de `/action` : la boucle lâche ce qu'elle attendait
 * (la question en cours est retirée, une réponse d'avance reçue après coup n'est pas jouée), puis joue le pas de la
 * concession — `game_over`, la bannière — et s'arrête ; si la boucle était déjà arrêtée, le pas se joue aussitôt. Un
 * refus se dit par la bulle de la règle sur le bouton, mot pour mot, et rien d'autre ne change.
 * REPRENDRE (E6/4.27) : l'outil « Reprendre » (touche `R`, `board-rewind-gesture.js`) envoie `POST /rollback` ; accepté,
 * l'état repris remplace ce que la boucle attendait — elle lâche la question en cours, comme pour la concession, et le
 * pose par le rendu direct, sans pas joué ; arrêtée (une partie finie), elle repart de lui.
 * Chaque réponse acceptée porte le rang neuf : son pas est joué (`board-step.js`, `board-anim.js`), ses lignes neuves
 * de journal écrites, puis l'état posé par le rendu de la 4.2 — sous un jeton de pas (`board-skip.js`, E6/4.24) :
 * « Skip » ou un clic sur le plateau saute à la fin du pas, un geste de l'adversaire se rejoue à `--op-speed: 1.5`.
 * Un refus (`409`, `422`) se rend par la primitive
 * `refuse`, le message du serveur tel quel, puis l'état est relu par `GET /state`.
 *
 * Il ne joue que pour le joueur qui tient un siège humain, au dernier rang : une page ouverte à `?sequence=N`, ou
 * regardée par quelqu'un qui n'a pas de siège, ne rejoue rien et n'envoie rien (ADR 0365).
 */

import { readBoard, readJournal, readRefusal, readStep, withProjection } from './board-read.js';
import { ANSWERS, END_TURN, askHtml } from './board-mid.js';
import { offersGive } from './board-give.js';
import { giveGesture } from './board-gesture.js';
import { offersPlay } from './board-character.js';
import { characterGesture } from './board-character-gesture.js';
import { payGesture } from './board-pay-gesture.js';
import { engageGesture } from './board-engage-gesture.js';
import { offersActivate } from './board-activate.js';
import { activateGesture } from './board-activate-gesture.js';
import { blockGesture, counterGesture } from './board-battle-gesture.js';
import { ATTACK_TARGET, afterDeclare, goneText, offersAttack } from './board-attack.js';
import { aimArrow, attackGesture, targetGesture } from './board-attack-gesture.js';
import { DISCARD_CHARACTER } from './board-discard.js';
import { discardGesture } from './board-discard-gesture.js';
import { TRIGGER } from './board-trigger.js';
import { CHOICE, TARGET, requestOf } from './board-request.js';
import { requestGesture } from './board-request-gesture.js';
import { ORDER, lookOf } from './board-look.js';
import { lookGesture } from './board-look-gesture.js';
import { pileClosed } from './board-pile-gesture.js';
import { dragBoard } from './board-drag.js';
import { playStep } from './board-step.js';
import { primitives, refusalHtml } from './board-anim.js';
import { concedeTool } from './board-end-gesture.js';
import { rewindTool } from './board-rewind-gesture.js';
import { effectSeatOf, theirEffectAskHtml } from './board-effect.js';
import { holdDetail } from './board-detail.js';
import { closeCardMenu } from './board-card-menu.js';
import { stepSkipper } from './board-skip.js';
import { arrangeBoard } from './board-arrange.js';

/** Ce que l'écran sait poser au joueur ; toute autre demande l'arrête. */
const ASKED = [...Object.keys(ANSWERS), 'main', 'pay', 'block', 'counter', ATTACK_TARGET, DISCARD_CHARACTER, TRIGGER,
    TARGET, CHOICE, ORDER];

/** Les genres de pas qui ne sont la décision d'aucun siège. */
const NOBODY = ['imposed', 'origin', 'rollback'];

/**
 * Le temps où la Demande dit « l'adversaire décide » avant que sa réponse ne se joue : la tenue du kit
 * (`--op-t-hold`, 900 ms multipliés par `--op-speed`), le temps que l'épreuve B12 donne à la même attente.
 */
const DECIDING = '--op-t-hold';

/**
 * @param {HTMLElement} root le plateau
 * @param {{t: object, catalogue: object, data: object, render: function, read: function}} context `render(data,
 *        options)` pose un état ; `read()` relit `GET /state` au dernier rang
 */
export async function play(root, context) {
    // `landing` : le Personnage en cours de paiement et l'emplacement où il a été lâché (E6/4.7), gardés jusqu'au rang
    // payé ; `paying` : le tampon est déjà ouvert à l'écran (ses DON!! ne s'offrent en mouvement qu'à l'ouverture).
    // `conceded` : la réponse acceptée de `/concede`, jouée par `finish()` ; `interrupt` : lâche la question en cours.
    // `rewound` : l'état repris par un retour arrière accepté (E6/4.27), posé par la boucle à son prochain tour.
    const game = { ...context, root, current: context.data, seen: new Set(readJournal(context.data).map(idOf)),
        picked: [], drag: dragBoard(root), landing: null, paying: false, aimed: null, conceded: null,
        finished: false, running: false, interrupt: null, rewound: null, skipper: stepSkipper(root, window.OpAnim) };
    concedeTool(root, () => concede(game));
    rewindTool(root, { t: context.t, viewer: context.viewer }, (data) => rewind(game, data));
    // Ranger sa main et ses Personnages (E6/4.25) : branché une fois, vivant seulement quand l'écran attend le joueur.
    if (context.layout) {
        game.drag.arrange(arrangeBoard(root, context.layout, context.t));
    }
    await run(game);
}

/** La boucle jouée jusqu'à son arrêt, puis la fin concédée s'il y en a une ; relancée par un retour arrière. */
async function run(game) {
    game.running = true;
    try {
        await loop(game);
    } finally {
        game.running = false;
    }
    if (game.conceded) {
        await finish(game);
    }
    // L'écran s'est arrêté : plus aucun pas ne se joue, le joueur range à loisir.
    game.drag.rest(true);
}

async function loop(game) {
    const { root } = game;
    for (let guard = 0; guard < 10000; guard += 1) {
        if (game.rewound) {
            rewoundTo(game, game.rewound);
        }
        if (game.conceded) {
            return;
        }
        const model = readBoard(game.current, game.viewer);
        if (model.outcome) {
            return;
        }
        if (model.awaiting && model.awaiting.seat === model.viewer) {
            if (!ASKED.includes(model.awaiting.kind) || !(await answer(game, model))) {
                // Une attaque visée attend sa demande `attack_target` derrière une question que l'écran ne pose pas
                // (E6/4.10) : la flèche de visée reste, la cible n'est pas perdue.
                aimArrow(root, game.aimed);

                return;
            }
        } else if (!model.advance || !(await advance(game, model))) {
            return;
        }
    }
}

function idOf(line) {
    return line.id;
}

/** Un pas du moteur. Rend `false` quand il n'y a plus rien à avancer, ou que le serveur refuse. */
async function advance(game, model) {
    const response = await send(game.root.dataset.advanceUrl, { seq: model.sequence });
    if (game.conceded || game.rewound) {
        // La partie a été concédée pendant la requête : sa fin se joue, pas ce pas-ci.
        return true;
    }
    if (!response.ok) {
        await refused(game, game.root.querySelector('[data-ask] .op-side__ask'), response.body);

        // Périmé (`409`) : quelqu'un a avancé la partie ailleurs, l'état relu reprend la boucle ; tout autre refus
        // l'arrête, son message affiché.
        return response.status === 409;
    }
    const next = withProjection(game.current, response.body.data.projection);
    if (response.body.data.step === null) {
        pose(game, next);

        return false;
    }
    await stepTo(game, next);

    return true;
}

/**
 * Le temps où l'écran attend le joueur, et lui seul : le rangement (E6/4.25) n'y vit que là — jamais pendant un pas,
 * dont le pointeur saute la fin (E6/4.24).
 */
async function resting(game, wait) {
    game.drag.rest(true);
    try {
        return await wait();
    } finally {
        game.drag.rest(false);
    }
}

/** La réponse du joueur à la question servie, par le geste qui la pose. */
async function ask(game, model, look) {
    const aimed = model.awaiting.kind === ATTACK_TARGET ? await aimedTarget(game, model) : null;
    if (aimed) {
        return aimed;
    }
    if (look) {
        return lookGesture(game, model, look);
    }
    if (model.awaiting.kind === 'mulligan') {
        return mulligan(game);
    }

    return buttons(game, gestureOf(game, model));
}

/** Une question au joueur : sa réponse, l'envoi, puis le pas qu'elle a écrit ou le refus. */
async function answer(game, model) {
    const main = model.awaiting.kind === 'main';
    if (main && !model.actions.some((action) => action.kind === END_TURN) && !offersGive(model.actions)
        && !offersPlay(model, game.catalogue) && !offersAttack(model) && !offersActivate(model)) {
        // La demande `main` sans réponse que l'écran sache poser : il s'arrête (E6/4.5, E6/4.6, E6/4.7, E6/4.10, E6/4.18).
        return false;
    }
    // Regarder, ranger, l'ordre de ses effets : la fenêtre de consultation (E6/4.17).
    const look = lookOf(model);
    if ([TARGET, CHOICE, ORDER].includes(model.awaiting.kind) && requestOf(model) === null && look === null) {
        // Une demande d'effet que l'écran ne pose ni au panneau ni en fenêtre : il s'arrête dessus.
        return false;
    }
    const asked = await resting(game, () => ask(game, model, look));
    if (asked.interrupted || game.conceded || game.rewound) {
        // La question lâchée par la concession (E6/4.22) : rien n'est envoyé.
        return true;
    }
    const [response] = await Promise.all([
        send(game.root.dataset.actionUrl, { seq: model.sequence, actionId: asked.actionId }),
        asked.settled,
    ]);
    if (game.conceded || game.rewound) {
        return true;
    }
    if (!response.ok) {
        // La DON!! glissée revient à sa place (`back`, E6/4.6.1), puis la bulle ; la sélection de DON!! est gardée
        // (`game.picked`) : la demande reposée la repeint. Une attaque refusée : la flèche se rétracte (E6/4.10).
        await asked.back?.();
        await refused(game, asked.pressed, response.body);

        return true;
    }
    game.picked.splice(0);
    const next = withProjection(game.current, response.body.data);
    if (asked.attack) {
        await attack(game, next, asked);

        return true;
    }
    if (asked.played) {
        game.landing = { id: asked.played.id, slot: asked.played.slot };
    }
    if (next.sequence === model.sequence) {
        // Un geste du tampon (E5/4.11) : le même rang, sa projection à jour — aucun pas à jouer. La carte lâchée revient
        // en main, levée, et l'écran pose la demande servie (le tampon, ou `main` après « Cancel »).
        await asked.back?.();
        unheld(game.root);
        settle(game, next);

        return true;
    }
    const played = asked.played?.card ? asked.played : game.landing;
    if (Number.isInteger(played?.slot)) {
        // L'emplacement choisi au glisser, gardé par l'affichage : la pose ne remet pas la carte au premier libre.
        game.place?.(played.id, played.slot);
    }
    await stepTo(game, next, asked.chosen ?? [], played);
    game.landing = null;
    game.paying = false;

    return true;
}

/**
 * Le geste qui répond à la même question que les boutons de la Demande : pendant `main`, le don de DON!! (E6/4.6),
 * jouer un Personnage (E6/4.7), attaquer (E6/4.10) et incliner une DON!! d'avance (E6/4.29), le premier qui répond
 * retirant les autres ; pendant `pay`, le clic sur une DON!! du tampon.
 */
function gestureOf(game, model) {
    if (model.awaiting.kind === 'main') {
        return (done) => {
            const closers = [
                giveGesture(game.root, model, game.picked, game.t, done, game.drag),
                characterGesture(game.root, model, game.catalogue, game.t, done, game.drag),
                attackGesture(game.root, model, game.catalogue, game.t, done, game.drag),
                // Incliner une DON!! d'avance, ou la reprendre (E6/4.29) : après le don, dont il rend la marque.
                engageGesture(game.root, model, done, game.drag),
                // Activer un effet (E6/4.18.1) : une entrée du menu de la carte ; son clic l'ouvre si elle n'attaque pas.
                activateGesture(game.root, model, game, done),
            ];

            return () => closers.forEach((close) => close());
        };
    }
    if (model.awaiting.kind === 'pay') {
        const opening = !game.paying;
        game.paying = true;

        return (done) => payGesture(game.root, model, done, opening, game.t);
    }
    if (model.awaiting.kind === 'block') {
        return (done) => blockGesture(game.root, model, done);
    }
    if (model.awaiting.kind === 'counter') {
        // Le double clic d'une carte de Contre (E6/4.30), et les DON!! inclinées d'avance pendant la demande, quand le
        // serveur les offre (E5/4.30, ADR 0450) : le geste de la 4.29, le premier qui répond retirant l'autre.
        return (done) => {
            const closers = [
                counterGesture(game.root, model, game.catalogue, game.t, done),
                engageGesture(game.root, model, done, game.drag),
            ];

            return () => closers.forEach((close) => close());
        };
    }
    if (model.awaiting.kind === ATTACK_TARGET) {
        return (done) => targetGesture(game.root, model, done);
    }
    if (model.awaiting.kind === DISCARD_CHARACTER) {
        return (done) => discardGesture(game.root, model, done);
    }
    if ([TARGET, CHOICE].includes(model.awaiting.kind)) {
        // Cibler, une option (E6/4.16) : les cartes que l'offre nomme, la modale ; les boutons de la Demande à côté.
        return (done) => requestGesture(game.root, model, game, done);
    }

    return null;
}

/**
 * La déclaration acceptée (E6/4.10) : au rang qu'elle rend, la réponse à la demande `attack_target` part aussitôt si
 * elle offre la cible visée ; les deux pas se jouent ensuite, l'un après l'autre. Sinon le pas de la déclaration se
 * joue, et la boucle pose ce que le rang demande — la cible visée gardée (`game.aimed`) pour la demande qui suivra.
 */
async function attack(game, declared, asked) {
    const model = readBoard(declared, game.viewer);
    const next = afterDeclare(model, asked.attack);
    game.aimed = next.plan === 'send' ? null : asked.attack;
    if (next.plan !== 'send') {
        await stepTo(game, declared);

        return;
    }
    const response = await send(game.root.dataset.actionUrl, { seq: model.sequence, actionId: next.actionId });
    await stepTo(game, declared);
    if (!response.ok) {
        await refused(game, targetOf(game.root, asked.attack.target), response.body);

        return;
    }
    await stepTo(game, withProjection(declared, response.body.data));
}

/**
 * La demande `attack_target` avec une cible visée en attente (E6/4.10) : sa réponse si elle est offerte ; sinon la
 * bulle de refus le dit, la cible visée est oubliée, et `null` laisse poser la demande telle que servie.
 */
async function aimedTarget(game, model) {
    const aimed = game.aimed;
    game.aimed = null;
    if (!aimed) {
        return null;
    }
    const next = afterDeclare(model, aimed);
    if (next.plan === 'send') {
        return { actionId: next.actionId, pressed: targetOf(game.root, aimed.target), settled: Promise.resolve() };
    }
    const element = targetOf(game.root, aimed.target) ?? game.root;
    await window.OpAnim.refuse(element, refusalHtml(goneText(model, aimed, game.t, game.catalogue)),
        game.root.querySelector('.op-side'));

    return null;
}

/** Une carte en jeu par son identité (attributs sans guillemets : un sélecteur). */
function targetOf(root, id) {
    return [...root.querySelectorAll('.op-bd [data-half] .op-card[data-id]')].find((node) => node.dataset.id === id)
        ?? null;
}

/** Un rang inchangé posé : le tampon fermé sans paiement oublie la carte et son emplacement. */
function settle(game, data) {
    pose(game, data);
    if (readBoard(data, game.viewer).payment === null) {
        game.landing = null;
        game.paying = false;
    }
}

/**
 * Une réponse posée en boutons dans la Demande — « premier ou second » (touches `1` et `2`, E6/4.3), « End turn »
 * (touche `F`, E6/4.5) : un clic, ou la touche que le bouton affiche (`data-key`). Le bouton s'enfonce (`press`).
 * `also(done)` pose un autre geste qui répond à la même question (le don de DON!!, E6/4.6) et rend son retrait : le
 * premier des deux qui répond retire l'autre.
 */
function buttons(game, also = null) {
    const box = game.root.querySelector('[data-ask]');

    return new Promise((resolve) => {
        let other = () => {};
        const done = (asked) => {
            box.removeEventListener('click', onClick);
            document.removeEventListener('keydown', onKey);
            other();
            game.interrupt = null;
            resolve(asked);
        };
        // La concession acceptée (E6/4.22) lâche la question : ses gestes sont retirés, rien n'est envoyé.
        game.interrupt = () => done({ interrupted: true, settled: Promise.resolve() });
        const choose = (button) => {
            if (!button) {
                return;
            }
            done({ actionId: button.dataset.answer, pressed: button, settled: window.OpAnim.press(button) });
        };
        const onClick = (event) => choose(event.target.closest('[data-answer]'));
        // Une lettre (`1`, `2`, `F`) ou une touche nommée (`Enter`, `Escape` : « Confirm », « Cancel », E6/4.7) ; un
        // bouton seul la porte, et la touche n'a d'effet que s'il est dans la Demande.
        const onKey = (event) => {
            if (event.altKey || event.ctrlKey || event.metaKey || event.repeat || typeof event.key !== 'string') {
                return;
            }
            const key = event.key.toLowerCase();
            const button = [...box.querySelectorAll('[data-answer][data-key]')].find((n) => n.dataset.key === key);
            if (button) {
                event.preventDefault();
                choose(button);
            }
        };
        box.addEventListener('click', onClick);
        document.addEventListener('keydown', onKey);
        if (also) {
            other = also(done);
        }
    });
}

/**
 * Le mulligan : la fenêtre `OpLook` en lecture seule, les cinq cartes de la main venues à plat, « Keep » et
 * « Redraw ». Aucune carte n'y est cliquable. La réponse donnée, les cartes reviennent à la main en éventail et la
 * fenêtre se ferme ; le pas que le serveur rend (rien pour « garder », les retours, le mélange et les pioches pour
 * « repiocher ») part de là.
 */
async function mulligan(game) {
    const { root, t } = game;
    const hand = root.querySelector('[data-hand="bottom"]');
    const cards = [...hand.children].filter((node) => node.classList.contains('op-card'));
    const box = root.querySelector('[data-ask] .op-side__ask');
    const look = await window.OpLook.open(root.querySelector('.op-table'), {
        title: t.html('look.mulligan_title'),
        source: t.html('look.mulligan_source'),
        lead: t.html('look.mulligan_lead'),
        move: true,
        readonly: true,
        cards,
        // La clef de la case est le modificateur de CETTE fenêtre (E6/4.34) : `op-look.js` la pose en `data-zone`, et
        // `op-app.css` agrandit les cartes de la fenêtre qui la porte, aucune autre.
        zones: [{ key: 'mulligan', tag: t.html('look.mulligan_zone'), rule: t.html('look.mulligan_rule'), ranked: false }],
        actions: [
            { key: 'keep', label: t.html('look.keep'), kbd: t.html('look.key_keep') },
            { key: 'redraw', label: t.html('look.redraw'), kbd: t.html('look.key_redraw') },
        ],
    });
    const back = look.zones.mulligan.map((item) => item.querySelector('.op-card')).filter(Boolean);
    const returning = window.OpAnim.batch(back, (card, i) => window.OpAnim.move(card, hand, { index: i }));

    return {
        actionId: ANSWERS.mulligan[look.action] ?? ANSWERS.mulligan.keep,
        pressed: box,
        settled: Promise.all([returning, look.close()]),
    };
}

/**
 * Joue le pas du rang reçu sur le plateau du rang d'avant, puis pose le rang reçu. `chosen` : les DON!! que le joueur
 * a sélectionnées pour le don qu'il vient d'envoyer (E6/4.6) — ce sont elles qui partent. `played` : le Personnage
 * qu'il vient de jouer et l'emplacement où il l'a lâché (E6/4.7).
 */
async function stepTo(game, next, chosen = [], played = null) {
    // Un Trash consulté (E6/4.23) : le pas attend que sa fenêtre se ferme — elle fait attendre la partie, sans la couper.
    await pileClosed(game.root);
    const after = readBoard(next, game.viewer);
    const step = readStep(next);
    // Un geste de l'adversaire : rejoué à la vitesse de l'épreuve (E6/4.24, ligne 8.6), sa tenue « il décide » comprise.
    const theirs = Boolean(step && !NOBODY.includes(step.kind) && step.seat !== null && step.seat !== after.viewer);
    // Un jeton par pas (E6/4.24, § 7 bis) : « Skip » ou un clic sur le plateau saute à la fin de CE pas, pose comprise ;
    // il est fermé avant que la boucle ne pose la question suivante.
    await game.skipper.step(theirs, () => replay(game, { next, after, step, theirs, chosen, played }));
}

async function replay(game, { next, after, step, theirs, chosen, played }) {
    // Le plateau posé avant ce rang (E6/4.20) : une bande déjà montrée ne se rejoue pas, un combat levé la referme.
    const before = readBoard(game.current, game.viewer);
    if (theirs) {
        game.root.querySelector('[data-ask]').innerHTML = askHtml(before, game.t, { live: true, deciding: true, catalogue: game.catalogue });
        await game.skipper.wait(window.OpAnim.t(game.root, DECIDING));
    }
    const acting = effectSeatOf(step);
    if (acting !== null && acting !== after.viewer) {
        // L'effet de l'adversaire dans un rang imposé (E6/4.12, § 5) : la Demande dit qu'on l'attend, la barre défile.
        game.root.querySelector('[data-ask]').innerHTML = theirEffectAskHtml(game.t);
    }
    const lines = readJournal(next).filter((line) => !game.seen.has(line.id));
    lines.forEach((line) => game.seen.add(line.id));
    const prims = primitives(game.root, {
        t: game.t, catalogue: game.catalogue, viewer: after.viewer, pose: () => pose(game, next), chosen, played,
        model: after,
    });
    // Le pas animé tient le panneau (E6/4.33) : aucun détail de carte ne s'y ouvre avant la pose.
    holdDetail(game.root, true);
    // Un pas du serveur ferme le menu d'une carte et sa fenêtre (E6/4.37) : la partie gagne l'écran.
    closeCardMenu(game.root);
    try {
        await playStep(step, after, after.viewer, lines, prims, before);
    } finally {
        holdDetail(game.root, false);
    }
    unheld(game.root);
}

/**
 * Ce que le calque du glisser (`.op-drag-layer`, `op-dnd.js`) tiendrait encore une fois le rang posé : une carte lâchée
 * que le pas joué n'a pas reprise. Le rendu direct ne la dessine plus ; elle ne doit pas rester au-dessus du plateau.
 */
function unheld(root) {
    // Sans `>` : le garde des textes du plateau lit un chevron comme du balisage (fiche 4.6, mesures).
    root.querySelectorAll('.op-drag-layer .op-dragged').forEach((card) => card.remove());
}

function pose(game, data) {
    game.current = data;
    game.render(data, { live: true });
}

/** Un refus : la primitive `refuse` sur ce qui l'a provoqué, le message du serveur tel quel, puis l'état relu. */
async function refused(game, element, body) {
    const { message } = readRefusal(body);
    await window.OpAnim.refuse(element ?? game.root, refusalHtml(message), game.root.querySelector('.op-side'));
    const data = await game.read();
    readJournal(data).forEach((line) => game.seen.add(line.id));
    pose(game, data);
    unheld(game.root);
}

/**
 * Concéder (E5/4.35) : l'envoi, puis — acceptée — la boucle lâche ce qu'elle attendait, ou la fin se joue si elle est
 * déjà arrêtée ; refusée, la bulle de la règle sur le bouton.
 */
async function concede(game) {
    const response = await concedeRequest(game.root.dataset.concedeUrl);
    if (!response.ok) {
        const { message } = readRefusal(response.body);
        await window.OpAnim.refuse(game.root.querySelector('[data-tool="concede"]') ?? game.root,
            refusalHtml(message ?? game.t.html('board.error')), game.root.querySelector('.op-table'));

        return;
    }
    game.conceded = response.body.data;
    if (game.running) {
        game.interrupt?.();

        return;
    }
    await finish(game);
}

/**
 * LA requête de concession, isolée (E5/4.35, option A de ses questions encore ouvertes) : `POST`, sans corps ni `seq`.
 * Si Raulnet tranche autrement (un `seq`, une ligne de journal du refus), c'est ici, et nulle part ailleurs.
 */
export function concedeRequest(url) {
    return send(url, null);
}

/**
 * Un retour arrière accepté (E6/4.27, `POST /rollback`) : l'état repris remplace tout ce que la boucle attendait. Elle
 * tourne : la question en cours est lâchée, la boucle le pose à son prochain tour ; elle est arrêtée (une partie
 * finie, une question que l'écran ne pose pas) : il est posé, et la boucle repart.
 */
async function rewind(game, data) {
    const next = withProjection(game.current, data.projection);
    if (game.running) {
        game.rewound = next;
        game.interrupt?.();

        return;
    }
    rewoundTo(game, next);
    await run(game);
}

/**
 * L'état repris, posé par le rendu direct, sans pas joué : la concession, la visée, la carte en cours de paiement et
 * les DON!! choisies sont oubliées ; ses lignes de journal sont déjà lues.
 */
function rewoundTo(game, next) {
    Object.assign(game, { rewound: null, conceded: null, finished: false, aimed: null, landing: null, paying: false });
    game.picked.splice(0);
    readJournal(next).forEach((line) => game.seen.add(line.id));
    pose(game, next);
    unheld(game.root);
}

/** La fin concédée jouée, une seule fois : le pas de la concession sur le plateau posé, puis sa pose. */
async function finish(game) {
    if (game.finished || !game.conceded) {
        return;
    }
    game.finished = true;
    await stepTo(game, withProjection(game.current, game.conceded));
}

async function send(url, payload) {
    const response = await fetch(url, payload === null ? { method: 'post', headers: { Accept: 'application/json' } } : {
        method: 'post',
        headers: { Accept: 'application/json', 'content-type': 'application/json' },
        body: JSON.stringify(payload),
    });
    const body = await response.json().catch(() => ({}));

    return { ok: response.ok && body?.success === true, status: response.status, body };
}

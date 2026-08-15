/*
 * La vue de jeu — le plateau de §12.9.
 *
 * Le HTML servi est un plateau **vide** : le premier geste de ce module est d'appeler
 * `GET /api/sessions/{id}/state`, et c'est le seul chemin par lequel un état atteint
 * l'écran — y compris à l'ouverture. Rendre l'état dans le HTML puis le rafraîchir en JSON
 * donnerait deux sérialisations du même plateau, dont une seule serait éprouvée.
 *
 * Ce module ne décide rien du jeu. Il lit ce qu'on lui sert et pose des cartes ; toute
 * question qui demanderait une règle (« cette carte en base est-elle une rune ? ») est
 * répondue par le SERVEUR, jamais ici — voir CE QUE LE SNAPSHOT NE DIT PAS.
 *
 * **Deux sources, et la frontière est celle de `.agent/roadmap.md`.** `state` est le snapshot
 * brut, `projection` est ce que le siège qui regarde a le droit de voir *et* ce que le plugin
 * a su interpréter. Tout ce qui demande de savoir ce qu'est une carte vient de `projection` ;
 * le reste vient encore de `state`, et doit finir par le quitter.
 *
 * **DEUX CONTRATS TIENNENT TOUTE LA BOUCLE**, et ils sont écrits ailleurs pour qu'on puisse les
 * lire sans traverser mille lignes de peinture de plateau :
 *
 *  - `session-command.js` — le **cycle d'une Command**. Tout ce qui part vers le moteur y passe :
 *    envoi, garde du double envoi, et quatre réponses possibles (`accepted`, `refused`, `stale`,
 *    `failed`). Ce fichier ne fait plus que réagir à laquelle est revenue.
 *  - `session-ux.js` — l'**état de présentation**. Il traduit `awaiting.kind` en mode
 *    d'interaction et ne juge aucune légalité. Il dit dans quoi l'écran est, jamais ce qui est
 *    jouable — ça, c'est `legalActions`, et rien d'autre.
 *
 * Ce qui en découle et qu'il ne faut pas défaire : **un refus ne recharge pas l'état** (un `422`
 * n'a rien écrit — on revient à la projection qu'on a déjà, avec la phrase du code), tandis qu'un
 * **conflit le recharge en silence** (un `409` veut dire que la partie a bougé sans nous, ce qui
 * n'est pas une faute du joueur et n'a donc pas à lui être annoncé).
 *
 * CE QUE LE SNAPSHOT NE DIT PAS, et qui manque au plateau :
 *
 *  1. **Rune ou permanent — RÉSOLU, et pas dans ce fichier.** 107.1.c met les deux dans la
 *     Base, et un `CardInstance` porte un `cardId` et une `zone`, pas un type : l'état seul
 *     ne permet toujours pas de trancher. C'est `RiftboundSessionProjection` qui résout la
 *     classification `rune` du corpus et sert `runes` et `permanents` séparément — donc le
 *     plugin, qui a le droit de savoir ce qu'est une rune. Un `filter()` écrit ici aurait été
 *     une seconde définition de la carte, hors de portée des tests.
 *  2. **Les unités à un champ de bataille.** `Battlefield` porte `card`, `controllerIndex`,
 *     `contested` et `facedownZone` — aucune liste d'unités. Le modèle de jeu ne sait pas
 *     encore où se tient une unité engagée, donc les deux bandes restent vides. Ce n'est pas
 *     un trou de rendu : c'est `src/Plugin/Riftbound/Game/Battlefield.php` qui n'a pas le
 *     champ.
 *
 * Les deux se voient à l'écran plutôt que d'être comblés par une supposition, et le résumé
 * accessible les dit en toutes lettres.
 */

import { PlayerHand } from './hand.js';
import { bindKey } from './keys.js';
import { CommandChannel, Outcome, phraseFor } from './session-command.js';
import { closeMulligan, renderMulligan } from './session-mulligan.js';
import { clear as clearTurn, renderControl, renderResume, renderStep } from './session-turn.js';
import { refreshJournal } from './session-journal.js';
import {
    playableInstances,
    reflectDraggable,
    reflectPaymentSources,
    reflectPlayable,
    reflectSelection,
    reflectTurnState,
} from './session-highlight.js';
import { bindDragAndDrop } from './session-drag.js';
import { bindTrash, renderTrash } from './session-trash.js';
import { renderChain, summariseChain } from './session-chain.js';
import { bindRollback } from './session-tools.js';
import { UxMachine, UxState } from './session-ux.js';

const CARD_IMAGE = '/images/game/riftbound/cards/';

/*
 * Le temps qu'un pas reste à l'écran avant qu'on demande le suivant.
 *
 * Il n'est PAS là pour imiter une machine qui réfléchit — rien ne réfléchit, `advance()` calcule
 * dans la requête. Il est là parce que cinq états défilent entre l'Awaken Phase et la Main Phase
 * (315.1 à 315.4) et qu'un plateau qui les traverse en trois cents millisecondes ne montre rien.
 * C'est un réglage d'affichage, et le seul de ce fichier.
 */
const STEP_PAUSE = 700;

/*
 * La borne de la boucle de pas. Un tour en compte huit positions et s'arrête de lui-même à la
 * 317.3 (`endsTurn`) ; cette borne existe pour que le jour où un pas cesse de faire avancer le
 * tour, l'écran s'arrête au lieu de marteler le serveur.
 */
const MAX_STEPS = 20;

const board = document.getElementById('board');

/*
 * Les deux mains. `PlayerHand` ne sait pas ce qu'est une carte Riftbound : il reçoit ici la
 * fonction qui en rend une, et celle-ci réutilise `.rb-bd__face` — le même composant que le
 * plateau, pas un second rendu de carte qui divergerait au premier ajustement.
 *
 * Seule la main du bas est interactive : on ne manipule pas celle d'en face. Et son éventail
 * est inversé, pour qu'il se lise comme tenu par quelqu'un qui nous fait face.
 */
const hands = {
    p1: new PlayerHand(document.querySelector('[data-hand="p1"]'), {
        renderCard: (card) => handCard(card),
    }),
    p2: new PlayerHand(document.querySelector('[data-hand="p2"]'), {
        renderCard: (card) => handCard(card),
        inverted: true,
    }),
};

/**
 * LA SÉLECTION — une carte désignée, et rien d'envoyé.
 *
 * C'est le SELECT de UX §95, dont le COMMIT est le bouton `Play` de la zone d'action principale.
 * Il vit ici plutôt que dans un module parce qu'il n'a de sens qu'entre deux choses que ce fichier
 * possède déjà : la dernière projection autoritaire (d'où l'action se lit) et le cycle de Command
 * (par où le commit part).
 *
 * **Elle ne survit à rien qu'elle n'ait le droit de survivre** : chaque projection la revalide
 * contre `legalActions`, et une carte que le moteur n'offre plus cesse d'être sélectionnée. Sans
 * cette revalidation, un `Play` resterait affiché sur une carte déjà jouée — le genre de promesse
 * qu'un `422` viendrait démentir une seconde plus tard.
 *
 * `card` peut être là **sans** `action` : consulter une carte injouable est un droit (UX §14) et
 * n'envoie aucune Command. La zone d'action n'offre alors que « Détails » et « Cancel ».
 */
let selection = null;

/**
 * 444 — le rang de la solution de paiement retenue.
 *
 * Il vaut 0 par défaut, ce qui **est** la pré-sélection que UX §35 demande : `PaymentSolver` rend
 * ses solutions dans un ordre stable, et la première est sa proposition. Le joueur peut en choisir
 * une autre, et c'est l'autre moitié de §35.
 */
let solution = 0;

/**
 * Le dernier `GET /state` rendu — **la dernière projection autoritaire**, au sens du cycle de
 * Command : c'est elle qu'on ré-affiche quand une Command est refusée, et c'est d'elle que les
 * gestes tirent les identifiants d'action qu'ils rejouent.
 *
 * Son `meta` est gardé à côté, et pas par confort : `renderMulligan` s'en sert pour refuser de
 * décider depuis un état antérieur (`seq !== latestSequence`). Re-présenter sans lui rouvrirait
 * la modale sur une décision déjà prise.
 *
 * Déclarés AVANT les branchements ci-dessous et pas à côté de `render()` : un `let` reste dans sa
 * zone morte jusqu'à son exécution, et un gestionnaire qui la lirait trop tôt lèverait plutôt que
 * de valoir `null`.
 */
let latest = null;
let latestMeta = null;

/**
 * Le canal des Commands et l'état de présentation — un seul de chacun pour toute la page.
 *
 * Un canal par module aurait laissé le bandeau et la modale poster en même temps, ce qui est
 * précisément ce que le garde du double envoi existe pour empêcher.
 */
const channel = new CommandChannel();
const ux = new UxMachine();

/**
 * La boucle de pas tourne-t-elle déjà ?
 *
 * Distinct de `ux` à dessein : l'état UX dit ce que le JOUEUR peut faire, ce drapeau dit ce que
 * l'ÉCRAN est en train de faire tout seul. Sans lui, un double-clic sur « Tour suivant »
 * lancerait deux boucles qui dérouleraient la partie deux fois plus vite, chacune croyant animer
 * ce qu'elle a demandé.
 */
let driving = false;

bindRuneSort();
bindBoardGestures();
bindHandGestures();
// 355.2 — poser une carte là où elle doit entrer. Le drop passe par `play()`, c'est-à-dire par la
// MÊME Command que le bouton `Play` : un second chemin d'envoi aurait deux fois les trois gardes
// d'`act()`, et un seul d'entre eux aurait fini par manquer.
bindDragAndDrop({ board, hands: [hands.p1.root, hands.p2.root] }, legalActions, play);
bindTrash(board, openTrash);

/*
 * La colonne d'outils. Elle rend la fonction qui rallume son bouton, appelée après chaque
 * projection : sans elle, une page ouverte au premier tour garderait un retour arrière éteint pour
 * toute la partie, alors que le premier tour joué lui donne une cible.
 */
const refreshTools = bindRollback(document.querySelector('[data-tools]'), {
    sequence: () => latest?.projection?.seq ?? null,
    rollback: (target) => rollbackTo(target),
});

/*
 * Espace range TOUT ce qui recouvre le plateau : les deux mains et le bandeau du tour.
 *
 * Un appui range, un autre rend — pas de maintien : on veut regarder le plateau le temps
 * qu'on veut, pas le temps d'un doigt.
 *
 * **Un seul geste et pas un par overlay**, parce que la question que le joueur se pose est
 * « montre-moi le plateau », pas « montre-moi le plateau sauf ce coin ». Deux touches à
 * retenir pour un même besoin, c'est déjà une de trop.
 *
 * Le bandeau est désigné par son sélecteur et non par une référence gardée : c'est le même
 * élément pendant toute la vie de la page, et le JS ne le remplace jamais — il en remplace
 * le CONTENU. `is-hidden` survit donc à un repeint, ce qui est voulu : un bandeau rangé ne
 * doit pas revenir tout seul au pas suivant.
 */
bindKey('Space', () => {
    const overlays = [...Object.values(hands).map((hand) => hand.root), turnHost()];
    for (const overlay of overlays) {
        overlay?.classList.toggle('is-hidden');
    }
});

/*
 * F10 range le bandeau. La classe ne fait que remettre `--app-chrome` à zéro : le bandeau se
 * referme, le plateau récupère la hauteur et la main d'en face remonte, sans que rien d'autre
 * ait à être averti.
 *
 * Sans garde de saisie, contrairement à Espace : F10 n'est pas une touche imprimable, elle ne
 * veut jamais dire autre chose dans un champ. Le `preventDefault` reste, lui, indispensable —
 * c'est la touche du menu du navigateur.
 *
 * Les mains sont mesurées en px à partir de leurs variables CSS : quand la hauteur du chrome
 * change, il faut les replacer. Le `transitionend` du bandeau est le bon moment — avant, la
 * largeur disponible est encore celle d'hier.
 */
bindKey('F10', () => {
    document.body.classList.toggle('is-chrome-hidden');
}, { guardTyping: false });

/*
 * H ouvre le détail de la carte SURVOLÉE — la même modale que la fiche de deck, pas une
 * seconde. Le pointeur désigne, le clavier confirme : sur un plateau où tout est cliquable
 * demain, ouvrir un aperçu au simple survol serait un piège, et au clic volerait le geste de
 * jeu.
 *
 * La carte est désignée par son identifiant de corpus, le seul que le snapshot porte —
 * d'où `app_card_preview_by_origin`. Une carte face cachée n'a pas de `data-card-id` : la
 * main adverse n'est donc pas prévisualisable, ce qui est la règle (108.7, 128) et non une
 * limite du code.
 */
let hovered = null;

document.addEventListener('pointerover', (event) => {
    hovered = event.target.closest('[data-card-id]');
});

document.addEventListener('pointerout', (event) => {
    if (hovered && !hovered.contains(event.relatedTarget)) {
        hovered = null;
    }
});

bindKey('KeyH', () => {
    const preview = window.rbCardPreview;
    if (!preview) {
        return;
    }

    /* H referme ce que H a ouvert. Le test passe AVANT celui de la carte survolée, et pas
       après : une fois la modale ouverte elle couvre le plateau, donc le pointeur n'est plus
       sur aucune carte et `hovered` est nul. Dans l'autre ordre, la touche n'aurait plus
       jamais rien fermé. Échap continue de fonctionner, c'est Bootstrap. */
    if (preview.isOpen()) {
        preview.close();

        return;
    }

    if (!hovered) {
        return;
    }

    // Ni nom ni lien : le snapshot ne porte que l'identifiant de corpus. Le fragment les
    // apporte et la modale corrige son titre et son pied à l'arrivée.
    window.rbCardPreview.open({
        url: `/cards/origin/${encodeURIComponent(hovered.dataset.cardId)}/preview`,
    });
});

document.querySelector('.rb-play-chrome')?.addEventListener('transitionend', (event) => {
    if (event.propertyName === 'height') {
        for (const hand of Object.values(hands)) {
            hand.layout();
        }
    }
});

/**
 * Une carte de main. Face visible : l'illustration. Face cachée : le dos de deck principal
 * du thème — le MÊME que la pioche du plateau, parce que c'est le même dos physique.
 *
 * **Ce n'est plus la POSITION qui décide de ce qu'on voit, c'est la DONNÉE.** La main du bas était
 * rendue face visible et celle du haut face cachée, ce qui était juste tant que les deux venaient
 * du snapshot brut — et faux dès qu'un humain tient le siège 1 : il aurait vu sa propre main en
 * dos et celle d'en face en clair. La projection ne décrit que la main de celui qui regarde
 * (108.7, 128) ; une carte sans `cardId` est donc une carte qu'on n'a pas le droit de voir, et le
 * dos est la conséquence du masquage plutôt qu'une décision de mise en page.
 */
function handCard(card) {
    const node = document.createElement('div');
    const face = document.createElement('div');

    if (card.cardId) {
        face.className = 'rb-bd__face rb-bd__face--img';
        // L'instance : c'est elle que `legalActions` nomme, donc elle que le surlignage et le
        // geste de sélection cherchent. Une carte en dos n'en porte pas — rien n'y est jouable.
        face.dataset.instanceId = card.instanceId;
        face.append(image(card.cardId));
    } else {
        face.className = 'rb-bd__face rb-bd__face--down rb-bd__face--main-deck';
    }

    node.append(face);

    return node;
}

if (board) {
    drive();
}

document.getElementById('journal')?.addEventListener('show.bs.offcanvas', () => journal(true));

document.getElementById('board-summary')?.addEventListener('change', (event) => {
    document.getElementById('board-state').classList.toggle('is-visible', event.target.checked);
});

/*
 * `GET /state` — le seul chemin par lequel un état atteint l'écran.
 *
 * Ce n'est PAS une Command : rien n'est écrit, donc rien à garder contre un double envoi et aucun
 * `seq` à faire vieillir. Elle emprunte tout de même la table de phrases du cycle, parce qu'un
 * `NO_SNAPSHOT` est un code fermé comme les autres et que deux tables donneraient deux français
 * pour un même refus.
 *
 * Un chargement réussi **efface la boîte** : le message qui y était décrivait un état qu'on vient
 * de remplacer. C'est ce qui fait qu'une phrase de refus disparaît au coup suivant sans que
 * personne n'ait à la ranger.
 */
async function load(board) {
    try {
        const response = await fetch(board.dataset.stateUrl, {
            headers: { Accept: 'application/json' },
        });
        const body = await response.json();

        if (!response.ok || !body.success) {
            throw new Error(phraseFor(body?.error));
        }

        notice(null);
        render(body.data, body.meta);
        // Après le plateau, jamais avant : la modale se pose par-dessus un état déjà rendu, de
        // sorte que refuser une décision laisse quelque chose de lisible derrière elle.
        awaiting(body.data, body.meta);
        journal();
        // La colonne d'outils : un tour joué lui donne une cible, donc son bouton s'allume. Ici et
        // pas au montage, sinon il resterait éteint toute la partie sur une page ouverte au tour 1.
        refreshTools?.();

        return body.data;
    } catch (error) {
        notice(error.message);
        ux.to(UxState.Blocked);

        return null;
    }
}

/*
 * LA BOUCLE DE PAS — ce fichier demande le rythme, le moteur donne le contenu.
 *
 * Cinq tâches se déroulent entre l'Awaken Phase et la Main Phase sans que personne ne décide rien
 * (315.1 à 315.4), et le serveur n'en fait **qu'une par requête**. C'est délibéré, et c'est ce qui
 * rend cette boucle possible : le navigateur voit chaque état, l'affiche, puis demande le suivant.
 * Une réponse qui aurait enchaîné les cinq ne laisserait à animer que leur résultat.
 *
 * Trois choses qu'elle ne fait pas, et qu'il ne faut pas lui ajouter :
 *
 * 1. **Elle ne décide pas s'il reste un pas.** `projection.advance` le dit — « le moteur a une
 *    tâche, ou le siège attendu répondra tout seul ». Le déduire de `awaiting.kind === 'none'`
 *    serait faux : une partie finie n'attend personne non plus.
 * 2. **Elle ne repeint pas depuis la réponse du pas.** `GET /state` reste le seul chemin par
 *    lequel un état atteint l'écran. La réponse d'`advance` porte bien une projection ; s'en
 *    servir donnerait deux sérialisations du même plateau, dont une seule serait éprouvée.
 * 3. **Elle ne traverse pas la fin d'un tour.** `endsTurn` l'arrête (317.3), et reprendre est un
 *    geste — sans quoi l'écran enchaînerait les tours indéfiniment, une partie sans combat ne se
 *    terminant que par épuisement des decks.
 */
async function drive() {
    if (driving) {
        // Une boucle tourne déjà : la relancer déroulerait la partie deux fois de front. Le geste
        // tombe sans message — il n'y a rien à annoncer, ce qu'il demandait est en cours.
        return;
    }

    driving = true;

    try {
        await run();
    } finally {
        // Dans un `finally` : une boucle qui lèverait laisserait sinon l'écran définitivement
        // incapable de redemander un pas, sans que rien ne dise pourquoi.
        driving = false;
    }
}

async function run() {
    for (let guard = 0; guard < MAX_STEPS; guard++) {
        const data = await load(board);
        if (ux.is(UxState.Blocked) || !data?.projection?.advance) {
            // Bloqué : l'écran ne sait pas rendre ce qu'on lui sert, et continuer à demander des
            // pas martèlerait le serveur en aggravant ce qu'il ne sait déjà pas montrer.
            return;
        }

        ux.to(UxState.WaitingServer);
        const result = await advance(data.projection.seq);

        if (result.outcome === Outcome.Stale) {
            await resync();

            return;
        }

        if (result.outcome !== Outcome.Accepted) {
            // Un refus de règle (un siège CPU sans comportement, par exemple) ou une panne : la
            // boucle s'arrête et le dit. `dropped` passe par ici aussi — une autre Command est en
            // vol, et c'est elle qui rendra la main, donc rien à annoncer.
            stop(result);

            return;
        }

        const step = result.data.step;
        if (!step) {
            // `projection.advance` disait qu'il en restait un et le moteur n'avait rien à faire :
            // l'écran était en retard d'un état. On s'arrête plutôt que de boucler à vide.
            ux.restore();

            return;
        }

        ux.to(UxState.Animating);
        renderStep(turnHost(), step);

        if (step.endsTurn) {
            await load(board);
            renderResume(turnHost(), drive);

            return;
        }

        await pause(STEP_PAUSE);
    }

    // La borne est atteinte : un tour en compte huit positions, donc on n'arrive ici que si un pas
    // a cessé de faire avancer le tour. On rend l'écran au joueur plutôt que de le laisser figé sur
    // `animating` — un plateau inerte sans raison serait un second défaut par-dessus le premier.
    ux.restore();
}

/*
 * Un pas, demandé au moteur — une Command, donc le canal et rien d'autre.
 *
 * `seq` vient de la projection qu'on a sous les yeux, jamais d'un compteur local : deux onglets
 * ouverts sur la même partie recevraient sinon deux boucles qui la dérouleraient deux fois plus
 * vite. Un numéro périmé reçoit un `409`, que l'appelant traite en resynchronisant — l'écran est
 * en retard, ce n'est pas une faute du joueur et ça n'a pas à lui être annoncé.
 */
function advance(seq) {
    return channel.send(turnHost().dataset.advanceUrl, { seq });
}

/*
 * LE RETOUR ARRIÈRE — une Command comme les autres, et c'est ce qui compte.
 *
 * Elle passe par le canal, donc par le garde du double envoi et par le `seq` : un retour décidé
 * depuis un écran en retard viserait un tour que le joueur n'a plus sous les yeux, et le `409` le
 * refuse comme il refuse le reste.
 *
 * **Elle enchaîne sur `drive()` et sur rien d'autre.** L'état repris est souvent un début de tour,
 * donc six tâches attendent le moteur ; les reprendre par la boucle normale est ce qui fait que
 * l'écran montre le retour comme il montre n'importe quel pas. Un chemin de rendu parallèle aurait
 * donné deux façons d'afficher un plateau, dont une seule serait éprouvée.
 */
async function rollbackTo(target) {
    const host = document.querySelector('[data-tools]');
    if (!host || latest === null) {
        return;
    }

    ux.to(UxState.WaitingServer);
    const result = await channel.send(host.dataset.rollbackUrl, {
        seq: latest.projection.seq,
        target,
    });

    if (result.outcome === Outcome.Accepted) {
        await drive();

        return;
    }

    if (result.outcome === Outcome.Stale) {
        await resync();

        return;
    }

    // Un refus de reprise n'a rien écrit — la cible n'existait pas, ou c'était déjà l'état courant.
    // On le dit et on rend l'écran tel qu'il était, comme pour un refus de règle.
    notice(result.message);
    ux.restore();
    represent();
}

/*
 * La fin d'une boucle qui n'a pas abouti.
 *
 * `dropped` n'est pas une panne — une autre Command est en vol — donc il ne laisse ni message ni
 * état bloqué : l'écran revient à ce que la projection disait et attend la réponse de l'autre.
 */
function stop(result) {
    if (result.outcome === Outcome.Dropped) {
        ux.restore();

        return;
    }

    notice(result.message);
    ux.to(UxState.Blocked);
}

/*
 * `409` — la partie a bougé sans nous.
 *
 * **Silencieux, et c'est le point** : ce n'est pas un refus, c'est un écran en retard d'un état.
 * L'annoncer ferait porter au joueur une concurrence qu'il n'a pas provoquée — un second onglet,
 * ou le moteur qui a avancé pendant qu'il lisait. On relit, on re-présente, et on ne reprend pas
 * la boucle : si quelqu'un d'autre déroule cette partie, deux boucles la dérouleraient à deux.
 */
async function resync() {
    notice(null);
    await load(board);
}

/*
 * Le bandeau du tour.
 *
 * `[data-turn-actions]` et non `[data-turn]` : ce dernier appartient DÉJÀ à l'indicateur de tour
 * du thème (§29, le « T1 » du bandeau du haut). Les deux ont coexisté le temps d'une ouverture de
 * page, et `querySelector` rendait le premier — donc un élément sans `data-advance-url`, donc un
 * `fetch(undefined)`. Un attribut est un nom : deux composants n'en partagent pas un.
 */
function turnHost() {
    return document.querySelector('[data-turn-actions]');
}

function pause(milliseconds) {
    return new Promise((resolve) => { setTimeout(resolve, milliseconds); });
}

/*
 * Ce que la partie attend — le seul champ que cet écran consulte pour savoir quoi demander.
 *
 * **L'aiguillage est ici, et il est fermé.** Chaque `kind` du vocabulaire a une entrée ou n'en a
 * pas ; un `kind` sans entrée lève, et l'erreur s'affiche. C'est la règle des vocabulaires fermés
 * (§12.12) : un repli silencieux sur « plateau en lecture seule » masquerait un blocage de partie
 * au lieu de le signaler. Le regrouper ici plutôt que dans chaque module évite qu'une valeur
 * nouvelle trouve deux réponses différentes selon lequel a été appelé le premier.
 *
 * **Cinq entrées sur neuf**, exactement les cinq que `AwaitingKind::producers()` rend depuis la
 * task-04. Les quatre autres supposent les cibles, les modes et le combat, et le jour où l'une
 * arrive, on doit le voir.
 *
 * `pay` et `reaction` sont neuves de la task-11, et leur absence n'était pas cosmétique : le moteur
 * les produisait déjà, donc jouer un sort ou une carte à coût composé **bloquait l'écran** sur le
 * refus bruyant de cette table. C'est le refus qui a fait son travail — il a nommé le manque au
 * lieu de laisser un plateau inerte.
 */
const AWAITING = {
    // **Le bandeau du tour n'est PAS effacé ici.** Quand la partie n'attend personne, ce qu'il
    // porte est le dernier pas accompli, et c'est `drive()` qui en est propriétaire : l'effacer à
    // chaque `GET /state` le ferait clignoter une fois par pas, puisque la boucle recharge l'état
    // entre deux. Il est repris par les autres entrées, qui ont quelque chose à mettre à sa
    // place, et par le gestionnaire d'erreur, qui n'a plus rien de vrai à y laisser.
    none: {
        state: UxState.Idle,
        render: (hosts) => closeMulligan(hosts.mulligan),
    },
    mulligan: {
        state: UxState.ChoosingMulligan,
        render: (hosts, data, meta, act) => {
            clearTurn(hosts.turn);
            renderMulligan(hosts.mulligan, data, meta, (id) => act(hosts.mulligan, data, id));
        },
    },
    discretionary: {
        state: UxState.ChoosingAction,
        render: (hosts, data) => control(hosts, data, 'discretionary'),
    },
    // 444 — la carte est déjà sur la Chain (354.2) et son contrôleur doit dire comment il paie.
    // Ce n'est PAS une fenêtre : personne d'autre ne peut agir, et c'est pour ça que la zone
    // n'offre pas de `Cancel` (voir `session-turn.js` `#cancel`).
    pay: {
        state: UxState.ChoosingPayment,
        render: (hosts, data) => control(hosts, data, 'pay'),
    },
    // 359.3.c — un sort attend, la fenêtre est ouverte. RFT-UX-008 : ça doit se voir tout de suite.
    reaction: {
        state: UxState.Reacting,
        render: (hosts, data) => control(hosts, data, 'reaction'),
    },
};

/**
 * La zone d'action principale, servie avec ce dont elle a besoin — et rien de plus.
 *
 * Elle reçoit `legalActions`, `awaiting` et `chain` tels que le serveur les a écrits, plus les deux
 * états de présentation que ce fichier possède (la sélection et le rang de solution retenu). Elle
 * ne reçoit ni `state`, ni les sièges, ni le plateau : une zone d'action qui lirait le plateau
 * finirait par en déduire quelque chose.
 */
function control(hosts, data, kind) {
    closeMulligan(hosts.mulligan);

    const projection = data.projection;

    // **La partie attend quelqu'un d'autre.** On ne décide pas à la place d'un autre siège, et une
    // zone d'action qui afficherait « votre phase principale » pendant le tour d'en face serait un
    // mensonge que rien d'autre ne démentirait. Le plateau, lui, reste lisible — c'est la
    // différence entre ne pas pouvoir agir et ne pas pouvoir regarder.
    if (projection.awaiting?.seat !== projection.viewerSeat) {
        return clearTurn(hosts.turn);
    }

    renderControl(hosts.turn, {
        kind,
        awaiting: projection.awaiting,
        legalActions: projection.legalActions ?? [],
        chain: projection.chain ?? null,
        // La main du siège qui regarde — la seule que la projection décrive (108.7, 128). Elle sert
        // à NOMMER une carte qu'une action désigne, jamais à décider qu'elle est jouable : la
        // fenêtre de Reactions offre plusieurs `play:{id}` côte à côte et un identifiant brut ne
        // les distingue pas à l'œil. Le nom vient du corpus par le serveur (task-09).
        hand: viewerHand(),
        selection,
        solution,
    }, {
        submit: (actionId) => play(actionId),
        // Annuler ne parle à personne : aucune Command n'était partie (RFT-UX-014).
        cancel: () => { selection = null; represent(); },
        details: (cardId) => openPreview(cardId),
        chooseSolution: (index) => { solution = index; represent(); },
    });
}

function awaiting(data, meta) {
    const hosts = {
        mulligan: document.querySelector('[data-mulligan]'),
        turn: turnHost(),
    };
    if (!hosts.mulligan || !hosts.turn) { return; }

    const projection = data.projection ?? null;
    const kind = projection?.awaiting?.kind ?? 'none';

    // AVANT le rendu, et pas après : la zone d'action lit `selection`, donc une sélection périmée
    // s'afficherait un instant avec un bouton `Play` que le moteur n'offre plus.
    revalidateSelection(projection);
    highlight(projection);

    try {
        // `Object.hasOwn` : un `kind` qui s'appellerait `constructor` trouverait sinon une valeur
        // héritée d'`Object.prototype` et passerait pour une entrée connue. Une table fermée doit
        // l'être jusqu'au bout, sans quoi le refus bruyant se contourne par un nom bien choisi.
        const entry = Object.hasOwn(AWAITING, kind) ? AWAITING[kind] : null;
        if (!entry) {
            throw new Error(
                `Le moteur attend « ${kind} », que cet écran ne sait pas rendre. `
                + 'Un repli silencieux masquerait un blocage de partie.',
            );
        }

        // **La traduction, et rien de plus** : une attente adressée à un AUTRE siège laisse
        // l'écran au repos. Ce n'est pas une légalité qu'on calcule — le moteur a déjà vidé
        // `legalActions` pour qui n'est pas attendu, et les deux modules de décision referment
        // d'eux-mêmes. C'est le mode d'interaction qu'on en tire, pas la permission.
        ux.rest(addressed(projection) ? entry.state : UxState.Idle);
        // De PASSAGE et jamais de repos : `restore()`, après un refus, doit ramener à ce que la
        // projection dit — pas à une sélection que le joueur n'a pas refaite. Elle est réinstallée
        // ici tant qu'elle tient, ce qui la fait survivre à un refus sans jamais lui survivre.
        if (selection !== null) {
            ux.to(UxState.CardSelected);
        }
        entry.render(hosts, data, meta, act);
    } catch (error) {
        close(hosts);
        notice(error.message);
        ux.to(UxState.Blocked);
    }
}

/** L'attente nous est-elle adressée ? `viewerSeat` est servi par le serveur, jamais déduit. */
function addressed(projection) {
    const awaited = projection?.awaiting ?? null;

    return awaited !== null && awaited.seat === projection.viewerSeat;
}

/*
 * LE SURLIGNAGE — les trois marques de UX §94, posées d'un seul endroit.
 *
 * `[data-playable]` et `data-state` sont posés **ensemble**, ce qui est la contrainte que
 * `.agent/roadmap.md` avait écrite avant qu'aucune des deux n'existe : le sélecteur du thème
 * atténue tout `.rb-bd__face` sans la marque, donc l'état sans la marque grise le plateau entier.
 * Les tenir dans une seule fonction rend l'exigence structurelle plutôt que verbale.
 *
 * Les deux mains sont dans la portée : une carte jouable de la main doit se distinguer autant
 * qu'une rune du plateau, et c'est même le cas le plus utile (§15 : « les cartes jouables
 * communiquées par le moteur doivent être distinguables »).
 */
function highlight(projection) {
    const scopes = [board, hands.p1.root, hands.p2.root];
    const actions = projection?.legalActions ?? [];

    reflectTurnState(board, projection?.state ?? null);
    reflectPlayable(scopes, playableInstances(actions));
    // 355.2 — la quatrième marque, posée ici avec les autres pour qu'elles ne puissent pas se
    // désaccorder : ce qui se saisit est un sous-ensemble de ce qui est jouable, par construction.
    reflectDraggable([hands.p1.root, hands.p2.root], actions);
    reflectSelection(scopes, selection?.card?.instanceId ?? null);

    // 444 — pendant un paiement, les runes que la solution retenue va dépenser s'expliquent. Hors
    // paiement, l'appel efface les marques précédentes, ce qui est la moitié qu'on oublie.
    const spends = projection?.awaiting?.kind === 'pay'
        ? (actions[solution] ?? actions[0])?.spends ?? []
        : [];
    reflectPaymentSources(board, spends.map((spend) => spend.instanceId));
}

/**
 * Une sélection ne survit qu'à ce qu'elle a le droit de survivre.
 *
 * Deux sorts possibles, et le second est celui qui compte : soit le moteur offre toujours l'action,
 * et elle est **rafraîchie** depuis la nouvelle liste (l'identifiant est stable, l'entrée non) ;
 * soit il ne l'offre plus, et la sélection tombe. Rien n'est deviné — c'est la liste du serveur qui
 * tranche, comme partout ailleurs sur cet écran.
 *
 * Une carte sélectionnée **sans** action reste sélectionnée : c'est une consultation (UX §14), et
 * rien dans `legalActions` ne la concerne.
 */
function revalidateSelection(projection) {
    // 444 — le rang retenu appartient à UN paiement. Le garder d'une attente à la suivante
    // ferait pré-sélectionner la troisième solution d'un coût qui n'en offre qu'une, et la
    // proposition du moteur (§35) est toujours le rang 0.
    if (projection?.awaiting?.kind !== 'pay') {
        solution = 0;
    }

    if (selection === null) {
        return;
    }

    const instanceId = selection.card?.instanceId;
    const hand = projection?.seats?.find((seat) => Array.isArray(seat.hand))?.hand ?? [];

    // Partie de la main — jouée, écartée, défaussée : il n'y a plus rien à sélectionner.
    if (!hand.some((card) => card.instanceId === instanceId)) {
        selection = null;

        return;
    }

    // Les actions sont RE-CHERCHÉES et non conservées : l'identifiant est stable, l'entrée non, et
    // une carte peut redevenir jouable (un Power ajouté entre-temps) comme cesser de l'être. Les
    // reprendre à chaque projection est ce qui empêche un bouton `Play` de promettre un `422`.
    selection = { ...selection, actions: playsFor(projection?.legalActions, instanceId) };
}

/**
 * **355.2 — les façons de jouer CETTE carte, une par Location valide.**
 *
 * Une liste et plus une entrée unique : depuis que la 355.2.a a un producteur, une unité est
 * offerte une fois par Location (`play:{instance}:base`, `play:{instance}:battlefield:0`, …) et un
 * `find()` n'en aurait montré que la première — le joueur aurait vu un seul bouton `Play` là où le
 * moteur en offrait deux, sans que rien ne le dise. C'est le défaut que `.agent/roadmap.md` avait
 * nommé pour `move:` et qui serait arrivé ici à l'identique.
 *
 * Vide pour une carte injouable, ce qui est un cas NORMAL : consulter est un droit de toute carte
 * (UX §14).
 */
function playsFor(actions, instanceId) {
    return (actions ?? [])
        .filter((candidate) => candidate.id?.startsWith('play:') && candidate.instanceId === instanceId);
}

/*
 * LE GESTE SUR UNE CARTE DE LA MAIN — désigner, jamais envoyer.
 *
 * C'est la seule interaction de cet écran qui soit en deux temps, et la raison est une règle : le
 * coût composé de la 444 peut ouvrir une seconde question, donc un clic qui enverrait
 * immédiatement ferait commencer un geste que le joueur n'a pas fini de décider (UX §95). Le clic
 * sur une carte du PLATEAU reste en un temps — `exhaust` / `ready` / `recycle` n'ouvrent aucune
 * question, et UX §96 refuse de demander une décision qui n'existe pas.
 *
 * **Une carte injouable se sélectionne aussi.** §14 : consulter ne doit envoyer aucune Command, ne
 * modifier aucun état, ne faire perdre aucune Priority. Une main dont seules les cartes jouables
 * répondraient au clic ferait de la consultation un privilège.
 */
function bindHandGestures() {
    for (const hand of Object.values(hands)) {
        hand.root.addEventListener('click', (event) => {
            const face = event.target.closest('[data-instance-id]');
            if (face) {
                selectInHand(face.dataset.instanceId);
            }
        });
    }
}

function selectInHand(instanceId) {
    const card = viewerHand().find((candidate) => candidate.instanceId === instanceId);
    if (!card) {
        return;
    }

    // Un second clic sur la même carte la désélectionne : c'est le geste qu'on tente, et il évite
    // d'avoir à viser « Cancel » pour défaire ce qu'un clic a fait.
    if (selection?.card?.instanceId === instanceId) {
        selection = null;
        represent();

        return;
    }

    // Cherchées et jamais construites : le préfixe est celui que `RiftboundTurnActions` publie, et
    // l'instance est servie À CÔTÉ de l'identifiant parce qu'un identifiant d'instance contient
    // lui-même des deux-points. Plusieurs, parce que la 355.2 en offre une par Location.
    selection = { card, actions: playsFor(legalActions(), instanceId) };
    reportUnplayable(card);
    represent();
}

/*
 * POURQUOI CETTE CARTE-LÀ N'EST PAS JOUABLE — dans la console, et nulle part ailleurs.
 *
 * Demande de Raulnet (2026-08-16, née de sa session 20 : « je ne peux pas jouer Overzealous Fan et
 * rien ne me dit pourquoi »). Une carte grise ne disait rien : `[data-playable]` marque ce qui EST
 * jouable, et l'absence d'une marque n'est pas une raison.
 *
 * **C'est un outil de mise au point, pas une interface**, et la frontière est nette : aucun pixel,
 * aucune classe, aucun composant. Le thème n'a rien pour dire « voici pourquoi celle-ci est grise »
 * (`.agent/roadmap.md`, indicateur de tour — la marque positive elle-même est encore en CSS custom
 * et doit remonter au design), et l'inventer dans `app.css` serait exactement ce que
 * `.agent/frontend.md` interdit. L'affichage viendra avec le design ; la donnée existe d'abord.
 *
 * **Rien n'est composé ici.** Le message imprime `reason`, `detail`, `layer` et `rule` tels que le
 * serveur les sert — `unemitted_event (gains_defender_designation)` est le mot exact de
 * `riftbound:effects:coverage` et de la roadmap, donc un joueur qui le lit peut le chercher.
 * Traduire, ou pire composer une phrase à partir du coût et de la phase, remettrait les règles dans
 * le navigateur (§12.12).
 *
 * **Le clic couvre les deux gestes**, et il n'y a pas de `dragstart` à câbler : une carte non
 * offerte perd son attribut `draggable` (`session-highlight.js` `#draggable`), donc le navigateur
 * n'émet jamais l'événement pour elle — une tentative de glissé se termine en `click`.
 */
function reportUnplayable(card) {
    const why = card?.unplayable;
    if (!why) {
        return;
    }

    const detail = why.detail ? ` (${why.detail})` : '';

    console.info(
        `[riftbound] ${card.name} (${card.cardId}) injouable : ${why.reason}${detail} [${why.layer}, ${why.rule}]`,
    );
}

/** La main décrite pour le siège qui regarde — la seule que la projection décrive (108.7, 128). */
function viewerHand() {
    const seats = latest?.projection?.seats ?? [];

    return seats.find((seat) => Array.isArray(seat.hand))?.hand ?? [];
}

function legalActions() {
    return latest?.projection?.legalActions ?? [];
}

/**
 * La fiche d'une carte — la MÊME modale que la fiche de deck, pas une seconde (§12.1).
 *
 * Aucune Command, aucun état changé : c'est l'exigence entière de UX §14. La touche `H` ouvre la
 * même chose sur la carte survolée ; ce bouton-ci est son équivalent au clic, pour que consulter ne
 * dépende pas d'un raccourci qu'il faut connaître.
 */
function openPreview(cardId) {
    window.rbCardPreview?.open({
        url: `/cards/origin/${encodeURIComponent(cardId)}/preview`,
    });
}

/*
 * LE TIROIR DU TRASH (108.2.d, UX §67).
 *
 * Le contenu vient de `projection.seats[].trash` — donc du serveur, qui a lu le corpus. Le nom
 * d'une carte n'est pas quelque chose que le navigateur assemble (task-09).
 */
function openTrash(side) {
    const drawer = document.getElementById('trash');
    if (!drawer || !latest) {
        return;
    }

    const index = side === 'p1' ? 0 : 1;
    const seat = latest.projection?.seats?.find((candidate) => candidate.index === index);

    renderTrash(
        drawer.querySelector('[data-trash]'),
        drawer.querySelector('[data-trash-title]'),
        nameOf(latest, index),
        seat?.trash ?? [],
    );

    window.bootstrap?.Offcanvas.getOrCreateInstance(drawer).show();
}

function close(hosts) {
    closeMulligan(hosts.mulligan);
    clearTurn(hosts.turn);
}

/*
 * Le journal, rafraîchi à chaque chargement d'état — donc après chaque décision, la sienne comme
 * celle de la machine.
 *
 * Il se recharge même tiroir fermé : c'est un `fetch` par action, et l'ouvrir devrait montrer ce
 * qui vient de se passer plutôt que déclencher un aller-retour de plus. Le module ne repeint que
 * si le nombre de lignes a bougé.
 */
function journal(force = false) {
    const drawer = document.getElementById('journal');
    if (!drawer) { return; }

    refreshJournal(drawer.querySelector('[data-journal]'), drawer.dataset.journalUrl, force);
}

/*
 * LE CYCLE D'UNE COMMAND, côté écran — le seul endroit d'où une action de joueur part.
 *
 * ```
 * geste → Command envoyée → WAITING_SERVER (double envoi impossible)
 *    → 2xx : appliquer la nouvelle projection, montrer ce qui suit
 *    → 422 : revenir à la dernière projection autoritaire + la phrase du code
 *    → 409 : re-fetch silencieux, puis re-présentation
 * ```
 *
 * **TROIS GARDES POUR TROIS QUESTIONS**, et ce n'est pas une redondance :
 *
 *  1. `ux.accepts()` — l'écran attend-il le joueur ? Un clic pendant l'animation d'un pas ou
 *     pendant qu'une Command est en vol ne fait rien, et **ne dit rien** : un rejet d'interaction
 *     annulable ne mérite pas de dialogue (UX §22).
 *  2. `CommandChannel` — une Command est-elle déjà partie ? C'est le garde dur, celui qui tient
 *     même si l'écran se trompe, et il est dans le canal parce que la boucle de pas y passe aussi.
 *  3. `seq` — l'état d'où part le geste est-il encore le dernier ? C'est le serveur qui répond,
 *     par un `409`, et c'est le seul des trois qui sache dire non à deux onglets.
 *
 * Les boutons désactivés ne sont **aucun** de ces gardes : ils en sont la moitié visible.
 *
 * **Un refus ne recharge plus l'état**, contrairement à ce que faisait la version précédente. Un
 * `422` n'a rien écrit : la projection qu'on a sous les yeux EST la dernière autoritaire, et la
 * relire coûterait un aller-retour pour recevoir ce qu'on a déjà. Le rechargement était là pour le
 * `409`, qui a désormais son propre chemin.
 */
async function act(host, data, actionId) {
    if (!ux.accepts()) {
        return;
    }

    ux.to(UxState.WaitingServer);
    freeze(host);

    const result = await channel.send(host.dataset.actionUrl, {
        seq: data.projection.seq,
        actionId,
    });

    if (result.outcome === Outcome.Accepted) {
        // `drive` et non `load` : une action humaine débloque en général ce que le moteur doit
        // faire ensuite — le mulligan de la machine, ou les cinq tâches du tour suivant.
        // Recharger sans enchaîner laisserait l'écran sur un état que rien ne ferait avancer, et
        // obligerait le joueur à recharger la page pour que la partie reprenne.
        await drive();

        return;
    }

    if (result.outcome === Outcome.Stale) {
        await resync();

        return;
    }

    if (result.outcome === Outcome.Refused) {
        // La phrase du code, jamais le message du serveur : celui-ci est un texte de règle en
        // anglais, destiné au journal. Puis on redonne l'écran tel qu'il était — rien n'a bougé
        // côté moteur, donc les mêmes actions sont toujours offertes.
        notice(result.message);
        ux.restore();
        represent();

        return;
    }

    stop(result);
}

/*
 * Re-présenter depuis la dernière projection autoritaire, **sans aller-retour**.
 *
 * C'est ce qui rend un refus vivable : les boutons gelés par l'envoi reviennent, la modale se
 * repeint avec la sélection telle que le joueur l'avait faite, et il peut corriger. Le plateau,
 * lui, n'est pas repeint — il n'a pas changé, et le repeindre ferait clignoter soixante nœuds pour
 * annoncer que rien ne s'est passé.
 */
function represent() {
    if (latest) {
        awaiting(latest, latestMeta);
    }
}

/** La moitié visible de WAITING_SERVER : ce qui a été cliqué ne peut plus l'être. */
function freeze(host) {
    host.querySelectorAll('button').forEach((button) => { button.disabled = true; });
}

/*
 * Le seul endroit qui écrit dans la boîte d'erreur.
 *
 * **Un refus de règle et un écran cassé la partagent aujourd'hui**, et c'est un compromis assumé
 * plutôt qu'un oubli : les distinguer demanderait un second composant de retour visuel, donc un
 * pixel, donc la task-11. Ce qui les sépare déjà, c'est la durée — une phrase de refus s'efface au
 * premier chargement d'état réussi, un écran bloqué reste bloqué.
 */
function notice(message) {
    const box = board.parentElement.querySelector('[data-board-error]');

    box.textContent = message ?? '';
    box.hidden = !message;
}

function render(data, meta) {
    const state = data.state;

    // Le dernier état servi, gardé pour les gestes du plateau : un clic doit pouvoir chercher
    // son action dans `legalActions` sans redemander l'état, et surtout sans en fabriquer une.
    // Son `meta` l'accompagne, parce que re-présenter après un refus en a besoin — c'est lui qui
    // dit si l'état affiché est bien le dernier.
    latest = data;
    latestMeta = meta;

    header(data, meta);

    // Le nombre de champs de bataille est une donnée de la partie, pas une constante du
    // gabarit : le thème masque le troisième sur `data-battlefields="2"`.
    board.dataset.battlefields = String(state.battlefields.length);

    // 194.3 — le seuil vient de la PROJECTION depuis la task-11. Il vit aussi dans le snapshot,
    // et c'est justement pour ça : ce que la projection sait dire, l'écran ne le lit plus dans
    // `state` (`.agent/roadmap.md`, « le masquage s'arrête à projection »).
    buildRail(data.projection?.victoryScore ?? 8, state.players);
    buildBattlefields(state.battlefields);

    // 327-331 — la Chain, quand elle existe (330). Elle vient ENTIÈREMENT de `projection.chain` :
    // le statut Pending/Finalized est servi et jamais déduit (UX §38), et un `[Add]` n'y pose
    // aucun item (429.2), donc la surimpression ne peut pas s'ouvrir sur un ajout de ressources.
    renderChain(
        { chain: board.querySelector('[data-chain]'), veil: board.querySelector('[data-chain-veil]') },
        data.projection ?? null,
    );

    // Le siège 0 est celui qu'on tient : il descend en bas, l'adversaire monte. C'est
    // l'ordre de lecture d'une table de jeu, et il fixe quelle moitié est `--bottom`.
    for (const player of state.players) {
        seat(player.index === 0 ? 'p1' : 'p2', player, data);
    }

    // **Quelle moitié est celle du joueur**, et ce n'est PAS la moitié basse : la ligne ci-dessus
    // range le siège 0 en bas quel que soit le siège qu'on tient (`.agent/roadmap.md`). Le
    // drag-and-drop a besoin de la Base de CELUI QUI REGARDE (355.2.a — « *the **controller's**
    // Base* »), donc l'écran l'écrit une fois ici plutôt que de la redériver au milieu d'un geste.
    board.dataset.viewerSide = (data.projection?.viewerSeat ?? 0) === 0 ? 'p1' : 'p2';

    hand(data);
    summarise(data, meta);
}

function header(data, meta) {
    text('[data-status]', data.status);
    text('[data-turn]', `T${data.turn}`);
    // Un écran qui regarde le passé doit le dire : sans ce rang, une partie reprise depuis
    // un état ancien serait indistinguable de la partie en cours.
    text('[data-sequence]', `snapshot ${data.sequence} of ${meta.latestSequence}`);

    turnPlayer(data);
    phases(data);
    turnState(data);
}

/*
 * Rule 315+ — à qui le tour, avec la couleur de son siège.
 *
 * ATTENTION à ce que ce repère dit vraiment : `turnPlayerIndex` est posé à la construction et ne
 * bouge que par `Boardgame::advanceToNextTurn()`, que RIEN n'appelle. Il est donc exact et
 * immobile — il désigne le premier joueur (115) tant que le moteur de tour n'existe pas. Ne pas
 * en conclure que le plateau suit les tours.
 */
function turnPlayer(data) {
    const node = document.querySelector('[data-turn-player]');
    if (!node) { return; }

    const index = data.state.turnPlayerIndex;
    node.hidden = false;
    node.className = `rb-turnbar__who rb-turnbar__who--${index === 0 ? 'p1' : 'p2'}`;
    node.textContent = nameOf(data, index);
}

/*
 * La séquence de phases vient du moteur (`turn.phases`), jamais d'une liste écrite ici : `Phase`
 * est un vocabulaire fermé du plugin, et une seconde copie divergerait le jour où il bouge.
 *
 * Elle en compte **six**, là où l'épreuve de design en montre sept : `Cleanup` (318) n'est pas un
 * `case` de l'enum. On rend ce que le moteur connaît, pas ce que la maquette dessine — inventer
 * la septième donnerait une phase que rien ne peut jamais allumer.
 *
 * LES PHASES D'AVANT LA MAIN S'ÉCRIVENT PAR LEUR INITIALE — A, B, C, D (décision Raulnet,
 * 2026-08-16, à remonter au design). Le thème le demandait déjà sans le faire : sa section 29
 * porte en commentaire « étiquetage sélectif — sept phases toutes lisibles, c'est sept fois rien
 * de lisible » (§12.4), et rendait pourtant les six en toutes lettres. Les quatre abrégées sont
 * exactement les enfants du groupe « Start of Turn » que le docblock de `Phase` décrit — des
 * tâches imposées qu'on traverse — et leurs initiales se trouvent être distinctes. Main et Ending
 * gardent leur nom : la première est la seule position du tour qui attende un joueur, la seconde
 * le ferme.
 *
 * La frontière est LUE et jamais recopiée, comme la liste elle-même : c'est le rang de `main`
 * dans ce que le moteur sert, donc une phase insérée avant elle s'abrège sans qu'une ligne bouge
 * ici. Une liste qui ne nommerait plus `main` rend `-1`, et tout se réécrit alors en toutes
 * lettres — l'affichage d'avant cette décision, jamais une lettre fausse.
 *
 * **L'abrégé ne retire rien à personne** : `title` donne le nom complet au survol et `aria-label`
 * le donne au lecteur d'écran, et le résumé textuel du plateau (§15.4) continue par ailleurs
 * d'annoncer « phase awaken » en entier. L'initiale est un raccourci d'écran, pas une troncature
 * de l'information.
 */
function phases(data) {
    const host = document.querySelector('[data-phases]');
    const list = data.projection?.turn?.phases;
    if (!host || !list) { return; }

    const current = list.indexOf(data.projection.turn.phase);
    // Le rang à partir duquel une phase garde son nom. `-1` (pas de Main servie) = toutes.
    const named = list.indexOf('main');

    host.replaceChildren(...list.map((phase, index) => {
        // Le vocabulaire est servi en minuscules ; le thème met en capitales, mais `title` et
        // `aria-label` sont de la prose et liraient `awaken` comme un identifiant qui a fui.
        const label = phase.charAt(0).toUpperCase() + phase.slice(1);
        const node = document.createElement('span');
        node.className = `rb-phase${index < current ? ' is-done' : ''}${index === current ? ' is-current' : ''}`;
        node.textContent = index < named ? label.charAt(0) : label;
        node.title = label;
        node.setAttribute('aria-label', label);

        return node;
    }));
}

/*
 * Rule 310 — la bande d'état, montrée seulement hors Neutral Open.
 *
 * `showdown` vaut `null` et non `false` : ce moteur n'a ni showdown ni combat, donc il ne sait
 * pas répondre. Le test de vérité traite les deux pareil — la bande se tait — mais la nuance
 * compte pour qui lira le payload plutôt que l'écran.
 */
function turnState(data) {
    const node = document.querySelector('[data-turn-state]');
    const state = data.projection?.state;
    if (!node) { return; }

    const closed = state?.closed === true;
    const showdown = state?.showdown === true;

    node.className = 'rb-turnbar__state'
        + (showdown ? ' rb-turnbar__state--showdown' : '')
        + (closed ? ' rb-turnbar__state--closed' : '');
    // 309.1.a : en Closed State, seules les Reaction sont jouables — le plus restrictif l'emporte.
    node.textContent = closed ? 'reaction seulement' : (showdown ? 'showdown' : '');
}

/* ---- Piste de score ---------------------------------------------------------
 * Sa longueur est le Victory Score du snapshot : 194.3 le pose à 8 par défaut et 194.3.a le
 * laisse altérer, donc l'écrire en dur ferait mentir la piste d'un mode qui le change.
 */
function buildRail(victory, players) {
    const rail = board.querySelector('[data-rail]');
    const score = { p1: pointsOf(players, 0), p2: pointsOf(players, 1) };
    rail.textContent = '';

    for (let n = 0; n < victory; n++) {
        rail.append(tick('p2', n, score.p2));
    }

    const goal = document.createElement('div');
    goal.className = 'rb-bd__goal';
    goal.title = `Victory Score — ${victory} (194.3), altérable (194.3.a)`;
    goal.append(span('rb-bd__goal-n', String(victory)), span('rb-bd__goal-end', 'fin'));

    /* 194.2 : gagner demande le seuil ET strictement plus de points que tout adversaire.
       `.is-won-*` s'excluent, donc l'égalité au seuil ne se dessine pas — et c'est le trou
       que §12.9 nomme : 194.2.b fait CONTINUER la partie dans ce cas, si bien que le mot
       « fin » annoncerait une fin qui n'a pas lieu. On n'invente pas de troisième état ;
       le résumé le dit en toutes lettres. */
    if (score.p1 >= victory && score.p1 > score.p2) { goal.classList.add('is-won-p1'); }
    if (score.p2 >= victory && score.p2 > score.p1) { goal.classList.add('is-won-p2'); }
    rail.append(goal);

    for (let n = victory - 1; n >= 0; n--) {
        rail.append(tick('p1', n, score.p1));
    }
}

function tick(side, n, score) {
    const node = document.createElement('div');
    node.className = `rb-bd__tick rb-bd__tick--${side}`;
    // Un score est un CUMUL : à 3 points on a aussi franchi 0, 1 et 2. Un jeton unique
    // dirait « le joueur est ici », ce qui est faux d'un compteur.
    if (n <= score) { node.classList.add('is-reached'); }
    if (n === score) { node.classList.add('is-head'); }
    if (n === 0 || n === score) { node.classList.add('is-labelled'); }
    node.append(span('', String(n)));

    return node;
}

/* ---- Champs de bataille -----------------------------------------------------
 * La carte du lieu occupe le bout extérieur de sa moitié de plateau : première pour le
 * premier champ, dernière pour le dernier, de sorte que les deux soient symétriques par
 * rapport au centre. Celui du milieu prend la sienne en premier, par convention — aucun de
 * ses bouts n'y est « l'extérieur ».
 */
/**
 * Les Battlefields, et **les unités qui s'y trouvent**.
 *
 * <a id="unites-au-battlefield"></a>
 * **Les bandes étaient rendues VIDES**, et ça se voyait depuis que le Standard Move existe : une
 * unité qui marchait sur un battlefield disparaissait de l'écran, alors que le moteur la rangeait
 * bel et bien dans `Battlefield::$units` (schéma 1.12, task-06). Poser une carte à un Battlefield
 * par la 355.2 aurait eu le même effet, en pire — le joueur aurait vu sa carte s'évaporer au bout
 * du geste qu'il venait de faire.
 *
 * **Le côté vient du contrôleur de l'unité et jamais de sa position dans la liste** : la 141.1.a.1
 * met les unités des deux joueurs au même Battlefield, et c'est `controllerIndex` qui dit à qui
 * chacune appartient. Une convention de position aurait été juste jusqu'au premier battlefield
 * partagé, c'est-à-dire jusqu'au premier Combat.
 *
 * **`data-battlefield` porte l'INDEX**, celui-là même que `PlayLocation` écrit (`battlefield:2`) :
 * c'est ce qui permet au drag-and-drop de relier une action du serveur à la case qu'il dessine,
 * sans découper une chaîne ni compter des enfants.
 */
function buildBattlefields(battlefields) {
    const host = board.querySelector('[data-battlefields-host]');
    host.textContent = '';

    battlefields.forEach((battlefield, index) => {
        const last = index === battlefields.length - 1;
        const node = document.createElement('div');
        node.className = `rb-bd__bf rb-bd__bf--${last ? 'end' : 'start'}`;
        node.dataset.gab = '*';
        node.dataset.battlefield = String(index);
        if (index === 2) { node.classList.add('rb-bd__bf--optional'); }

        const card = document.createElement('span');
        card.className = 'rb-bd__bfcard';
        card.append(image(battlefield.card.cardId));

        const units = battlefield.units?.cards ?? [];
        const top = strip('p2', units.filter((unit) => unit.controllerIndex !== 0));
        const bottom = strip('p1', units.filter((unit) => unit.controllerIndex === 0));
        node.append(last ? top : card, last ? bottom : top, last ? card : bottom);
        host.append(node);
    });
}

function strip(side, units = []) {
    const node = document.createElement('div');
    node.className = `rb-bd__strip rb-bd__strip--${side}`;
    fill(node, units);

    return node;
}

/* ---- Un siège ------------------------------------------------------------ */
function seat(side, player, data) {
    const info = data.seats.find((candidate) => candidate.position === player.index);

    pile(side, 'main-deck', player.mainDeck?.cards ?? []);
    pile(side, 'rune-deck', player.runeDeck?.cards ?? []);
    pile(side, 'trash', player.trash?.cards ?? []);
    single(side, 'legend', player.legendZone?.cards?.[0]);
    single(side, 'champion', player.championZone?.cards?.[0]);

    // La Base, séparée par le serveur : `runes` d'un côté, `permanents` de l'autre. C'est la
    // seule chose du plateau qui vienne de `projection` et non de `state`, parce que c'est la
    // seule qui demande de savoir ce qu'est une carte (voir l'en-tête).
    const view = data.projection?.seats?.find((candidate) => candidate.index === player.index);
    flow(`[data-base="${side}"]`, view?.permanents ?? []);
    setRunes(side, view);

    // Le Rune Pool : Energy et Power (166.2), vidés à chaque Cleanup (316.3). Il affiche
    // alors 0 et jamais « — » : un tiret dirait « inconnu » là où la valeur vaut zéro.
    const power = Object.values(player.powerPool ?? {}).reduce((total, n) => total + n, 0);
    resource(side, 'energy', player.energy ?? 0);
    resource(side, 'power', power);

    const section = board.querySelector(`[data-seat="${side}"]`);
    section.setAttribute('aria-label', describe(info, player, data));

    /* Rule 315+ — le tour : un liseré ambiant au bord extérieur, il change une fois par tour.
       Rule 312 — la main : des crochets d'angle, nets, parce qu'elle change plusieurs fois par
       tour et commande l'action. Deux repères et pas un, parce que 312.2.d fait passer la
       priorité au joueur suivant dès qu'une chaîne existe : l'adversaire peut avoir la main
       PENDANT votre tour, et un indicateur unique serait alors faux.

       CE QUI SERT DE PRIORITÉ ICI : `awaiting.seat`, c'est-à-dire le siège à qui le moteur
       demande quelque chose. Rule 312 n'est modélisée nulle part — `Boardgame` n'a pas de
       priorité — et « à qui on demande » est ce qui s'en approche sans rien inventer. Le jour où
       la priorité existe, elle remplace cette source et rien d'autre ne bouge ici. */
    const awaiting = data.projection?.awaiting ?? {};
    const hasPriority = awaiting.seat === player.index;
    const offTurn = hasPriority && player.index !== data.state.turnPlayerIndex;

    section.classList.toggle('is-turn', player.index === data.state.turnPlayerIndex);
    section.classList.toggle('has-priority', hasPriority);
    section.classList.toggle('is-offturn', offTurn);
    handPill(section, hasPriority, offTurn);
}

/*
 * Le nom d'un siège — une seule définition, parce que trois endroits le demandent : le bandeau,
 * l'étiquette accessible du siège et le résumé. L'ordre est celui de `GameSessionSeat::label()`,
 * et le deck vient en dernier : dans un miroir, il donne deux fois le même libellé.
 */
function nameOf(data, index) {
    const info = data.seats.find((candidate) => candidate.position === index);
    const player = data.state.players.find((candidate) => candidate.index === index);

    return info?.name ?? player?.displayName ?? `siège ${index}`;
}

/*
 * La puce de main, au bord extérieur du siège — jamais au centre, où elle couvrirait des cartes.
 *
 * Elle porte le mot, le liseré porte la couleur : §17 interdit que la couleur soit seule à dire
 * quelque chose, et « hors tour » est précisément le cas que l'indicateur existe pour rendre
 * lisible (312.2.d). Il doit se dire, pas se déduire d'une absence de liseré.
 */
function handPill(section, hasPriority, offTurn) {
    section.querySelector('.rb-bd__hand')?.remove();
    if (!hasPriority) { return; }

    const pill = document.createElement('span');
    pill.className = `rb-bd__hand${offTurn ? ' rb-bd__hand--offturn' : ''}`;
    pill.textContent = offTurn ? 'la main · hors tour' : 'la main';
    section.append(pill);
}

function describe(info, player, data) {
    const name = nameOf(data, player.index);
    const parts = [name];

    if (info) {
        parts.push(info.controller === 'cpu' ? `CPU — ${info.behaviour}` : 'Human');
        // Le deck seulement s'il n'est pas déjà le nom : un siège sans nom saisi prend celui de
        // sa liste, et l'ajouter à nouveau donnait « Annie Proving Grounds · CPU · Annie Proving
        // Grounds ». C'est le cas que l'ordre de `GameSessionSeat::label()` annonce.
        if (info.deck && info.deck !== name) { parts.push(info.deck); }
    }
    if (data.state.firstPlayerIndex === player.index) { parts.push('joue en premier'); }
    if (data.state.turnPlayerIndex === player.index) { parts.push('à son tour'); }
    if (data.projection?.awaiting?.seat === player.index) { parts.push('a la main'); }

    return parts.join(' · ');
}

/* Une pile n'affiche un dos QUE si son compte est > 0 ; à zéro la case reste et se voit
   vide. Les deux pioches sont Secret Information (108.4.d, 108.5.d) — un compte et un dos,
   jamais un contenu. La défausse est publique (108.2.d) et montre sa carte du dessus. */
function pile(side, kind, cards) {
    const slot = board.querySelector(`[data-pile="${kind}"][data-side="${side}"]`);
    slot.querySelectorAll('.rb-bd__face').forEach((face) => face.remove());
    slot.classList.toggle('is-empty', cards.length === 0);
    // A6 du livrable `public/design/card-fx.html` : la profondeur dit qu'il y a une PILE, et le
    // compteur au centre dit combien. Les deux fantômes ne comptent donc pas les cartes — c'est
    // le livrable qui le pose, « au-delà, l'empilement ne se compte plus et le chiffre reste seul
    // juge » — d'où le seuil à deux et pas un dégradé de profondeurs.
    slot.classList.toggle('fx-pile', cards.length > 1);
    if (cards.length === 0) { return; }

    const face = document.createElement('div');
    const count = span('rb-bd__count', String(cards.length));

    if (kind === 'trash') {
        face.className = 'rb-bd__face rb-bd__face--img';
        face.append(image(cards[cards.length - 1].cardId));
        count.classList.add('rb-bd__count--corner');
    } else {
        face.className = `rb-bd__face rb-bd__face--down rb-bd__face--${kind}`;
    }

    face.append(count);
    slot.append(face);
}

function single(side, zone, card) {
    const slot = board.querySelector(`[data-zone="${zone}"][data-side="${side}"]`);
    slot.querySelectorAll('.rb-bd__face').forEach((face) => face.remove());
    slot.classList.toggle('is-empty', !card);
    if (!card) { return; }

    const face = document.createElement('div');
    face.className = `rb-bd__face rb-bd__face--img rb-bd__face--${zone === 'legend' ? 'legend' : 'champ'}`;
    face.append(image(card.cardId));
    slot.append(face);
}

function flow(selector, cards) {
    const host = board.querySelector(selector);

    fill(host, cards);
    layout(host);
}

/**
 * Les cartes d'une zone `*`, posées dans leur hôte.
 *
 * Extraite de `flow()` quand les Battlefields ont eu des unités à montrer (355.2, 144) : les deux
 * zones dessinent la MÊME carte de plateau, et deux fabriques auraient fini par diverger sur le
 * repère d'épuisement ou sur le `data-instance-id` dont dépend tout le surlignage.
 */
function fill(host, cards) {
    host.textContent = '';

    for (const card of cards) {
        const face = document.createElement('div');
        face.className = 'rb-bd__face rb-bd__face--fill rb-bd__face--img';
        // 415.1.a : ready, c'est « rotate the card 90 degrees opposite of Exhausting ».
        // Une carte épuisée est donc COUCHÉE, et son état se lit sans couleur.
        //
        // **Un second repère à côté de la rotation** (UX §30 : « ajouter également un indicateur
        // visuel secondaire afin que l'état ne repose pas uniquement sur la rotation »). Une carte
        // couchée dans une ligne qui en compte huit se distingue mal d'une carte simplement
        // décalée, et le repère porte un MOT au survol plutôt qu'une teinte — §17.
        if (card.exhausted) {
            face.classList.add('rb-bd__rune--exhausted');
            face.dataset.exhausted = '';
            face.title = 'Exhausted (415.1.a)';
        }
        // L'instance et non la carte : deux runes du même domaine sont deux objets distincts, et
        // c'est l'instance que les actions du serveur nomment.
        if (card.instanceId) { face.dataset.instanceId = card.instanceId; }
        face.append(image(card.cardId));
        host.append(face);
    }
}

/* Le pas d'un flux : la gouttière normale tant que ça rentre, sinon la valeur négative qui
   fait tenir la ligne — chaque carte passant par-dessus la précédente. Borné à 60 % de la
   carte : en deçà, une ligne ne dit plus ce qu'elle contient. C'est la seule réponse au
   débordement qui ne cache rien : un défilement masquerait de l'information publique
   (107.1.d), et réduire la taille de carte déplacerait tout le plateau. */
function layout(host) {
    host.style.removeProperty('--flow-step');
    const cards = [...host.children];
    if (cards.length < 2) { return; }

    const styles = getComputedStyle(host);
    const gap = Number.parseFloat(getComputedStyle(cards[1]).marginLeft) || 0;
    const available = host.clientWidth
        - Number.parseFloat(styles.paddingLeft)
        - Number.parseFloat(styles.paddingRight);
    const total = cards.reduce((sum, card) => sum + card.getBoundingClientRect().width, 0);
    if (total + gap * (cards.length - 1) <= available) { return; }

    const floor = -0.6 * cards[0].getBoundingClientRect().width;
    const step = Math.max(floor, (available - total) / (cards.length - 1));
    host.style.setProperty('--flow-step', `${step}px`);
}

/* ---- Les runes et leur colonne de lecture ---------------------------------
 * Trois choses dans la case voisine de celle des runes (`_slot_rune_counters`, sortie de la
 * zone le 2026-08-16) : les runes couchées sur le total (415.1.a), les runes recyclées de ce
 * tour (416 — le compteur expire avec le tour), et le tri par domaine.
 *
 * **Aucune ligne de CODE n'a bougé pour ce déplacement** — ce commentaire-ci l'a fait, et rien
 * d'autre. C'est le renseignement à en garder : tout est atteint ici par `data-*` depuis
 * `#board`, jamais par une imbrication, et les gestes de plateau sont eux-mêmes délégués sur
 * `#board` (`bindBoardGestures`) — donc l'icône de domaine reste cliquable où qu'on la range.
 *
 * **Le tri est un geste de LECTURE, jamais un ordre de jeu.** Il ne réordonne que le DOM :
 * l'ordre de la zone reste celui du channel (430.1), il vit dans le snapshot et personne ici
 * ne le touche. C'est aussi pour ça que l'état du tri est gardé dans ce module et non demandé
 * au serveur — un serveur qui trierait déciderait de la lecture d'un joueur.
 *
 * Il SURVIT à un repeint, et c'est le point délicat : la partie avance toute seule, chaque pas
 * repeint le plateau, et un tri qui retomberait à chaque pas serait inutilisable. D'où un état
 * par côté plutôt qu'une classe posée sur le DOM.
 */
const runeSort = {
    /* Deux états et non trois : un clic trie, un second inverse. L'ordre de channel n'est donc
       plus atteignable après le premier clic — c'est ce qui a été demandé, et il reste lisible
       autrement (la dernière rune channelée est celle que le dernier pas a nommée).

       CHEVRONS ET NON FLÈCHES HAUT/BAS, et ce n'est pas qu'une préférence de glyphe : la zone
       des runes est une LIGNE, pas une colonne. Le chevron pointe donc du côté où les domaines
       croissent — vers la droite en croissant, vers la gauche en décroissant — là où une flèche
       verticale décrirait un tri de tableau qui n'existe pas ici. En ASCII plutôt qu'en `‹ ›`
       typographiques : la police du plateau n'a pas à garantir un glyphe rare pour que le sens
       du tri reste lisible. */
    none: { next: 'asc', glyph: '—', label: 'Trier les runes par domaine' },
    asc: { next: 'desc', glyph: '>', label: 'Runes triées par domaine, croissant — inverser' },
    desc: { next: 'asc', glyph: '<', label: 'Runes triées par domaine, décroissant — inverser' },
};

/**
 * Les domaines qui ont un tracé dans le sprite — la même liste que `card/_domains.html.twig`,
 * et pour la même raison : `colorless` est « no domain » (163.1.a), aucune icône officielle
 * n'existe, et lui en fabriquer une inventerait un septième domaine. Il tombe donc sur son
 * initiale, qui porte seule l'information — ce que §17.2 admet puisqu'il n'y a aucune couleur
 * à doubler.
 */
const SYMBOLISED = ['fury', 'calm', 'mind', 'body', 'order', 'chaos'];

/** Ce qu'un côté du plateau sait de ses runes, entre deux repeints. */
const runes = {
    p1: { cards: [], recycled: [], floating: [], sort: 'none' },
    p2: { cards: [], recycled: [], floating: [], sort: 'none' },
};

/*
 * LES GESTES SUR UNE CARTE DU PLATEAU — la première interaction de jeu de cet écran.
 *
 * | Geste | Ce qu'il joue |
 * |---|---|
 * | clic gauche sur une carte | 429.2 — l'épuiser pour ce qu'elle ajoute, ou la redresser |
 * | clic droit sur une rune | 164.2.b — la recycler |
 * | clic sur une icône de domaine recyclé | reprendre la flottante de CE domaine |
 * | clic droit sur le deck de runes | reprendre la dernière rune flottante |
 *
 * **Le front ne décide d'aucune légalité, ici moins qu'ailleurs.** Un geste ne construit pas
 * d'identifiant : il en CHERCHE un dans `legalActions`, que le serveur vient de servir. S'il n'y
 * en a pas — pas notre tour, pas notre siège, rune déjà partie, Power déjà dépensé — il ne se
 * passe rien. C'est ce qui fait que le plateau adverse n'est pas cliquable sans qu'une seule
 * ligne ne parle de l'adversaire.
 *
 * **Un seul clic gauche pour deux actions**, et ce n'est pas le navigateur qui choisit : le
 * serveur n'ouvre jamais `exhaust` et `ready` sur la même carte, puisqu'elle est prête ou
 * épuisée. Le geste cherche les deux et joue celui qui existe.
 *
 * **Ni la rune ni le clic droit ne sont un cas particulier de carte.** Le clic droit ne trouvera
 * jamais de `recycle` sur un Gear, parce que le serveur n'en liste pas : 164.2.b est une capacité
 * que la règle donne aux runes de base, et à rien d'autre.
 *
 * `preventDefault()` sur le menu contextuel, mais **seulement quand un geste s'applique** :
 * couper le clic droit partout sur la page prendrait à l'utilisateur son inspecteur et ses
 * raccourcis pour rien.
 *
 * **Un geste de plateau n'a pas de bouton à désactiver**, et c'est pourquoi le garde du double
 * envoi ne pouvait pas vivre dans l'interface : deux clics rapides sur la même rune sont deux
 * Commands identiques, dont la seconde partirait avec un `seq` déjà consommé. Ils s'arrêtent en
 * amont — `act()` refuse tant que l'écran n'attend pas le joueur, et le canal refuse tant qu'une
 * Command est en vol. Dans les deux cas, **rien ne s'affiche** : un clic sans effet sur une carte
 * n'est pas une erreur du joueur, et lui ouvrir un dialogue le serait (UX §22).
 */
function bindBoardGestures() {
    board.addEventListener('click', (event) => {
        const chip = event.target.closest('[data-takeback-domain]');
        if (chip) {
            takebackOfDomain(chip.dataset.takebackDomain, chip.dataset.side);

            return;
        }

        const card = cardUnder(event);
        if (card) { playOn(['exhaust', 'ready'], card); }
    });

    board.addEventListener('contextmenu', (event) => {
        const card = cardUnder(event);
        if (card) {
            event.preventDefault();
            playOn(['recycle'], card);

            return;
        }

        const deck = event.target.closest('[data-pile="rune-deck"]');
        if (!deck) { return; }

        // La DERNIÈRE recyclée, comme une annulation le fait : on défait le dernier geste, pas
        // un geste choisi au hasard dans l'historique.
        const takeback = legalRuneActions('takeback').at(-1);
        if (takeback) {
            event.preventDefault();
            play(takeback.id);
        }
    });
}

/*
 * L'instance de carte sous le pointeur, ou `null`.
 *
 * **Aucune zone n'est privilégiée**, et c'est la correction que les Seals imposent : un `Seal of
 * Discord` est un **Gear**, il se pose dans la Base et pas dans la rangée des runes, et un
 * gestionnaire qui n'aurait regardé que `[data-runes]` l'aurait rendu inerte. La légalité, elle,
 * ne change pas de main : si le serveur n'a pas listé d'action pour cette instance, rien ne se
 * passe — c'est ce qui garde le plateau adverse inerte sans qu'une ligne parle de l'adversaire.
 */
function cardUnder(event) {
    return event.target.closest('[data-instance-id]')?.dataset.instanceId ?? null;
}

function playOn(verbs, instanceId) {
    for (const verb of verbs) {
        const action = legalRuneActions(verb).find((candidate) => candidate.instanceId === instanceId);
        if (action) {
            play(action.id);

            return;
        }
    }
}

/*
 * La reprise par l'icône de domaine : la flottante de CE domaine, pas la dernière en date.
 * Le serveur nomme les instances ; l'icône ne connaît qu'un domaine — le pont est la liste
 * des flottantes de la projection, qui porte les deux.
 */
function takebackOfDomain(domain, side) {
    const rune = runes[side]?.floating.find((candidate) => candidate.domains?.[0] === domain);
    if (!rune) { return; }

    const action = legalRuneActions('takeback').find((candidate) => candidate.instanceId === rune.instanceId);
    if (action) { play(action.id); }
}

/** Les actions de rune que le SERVEUR a listées pour ce verbe, dans son ordre. */
function legalRuneActions(verb) {
    const actions = latest?.projection?.legalActions ?? [];

    return actions.filter((action) => action.id?.startsWith(`add:${verb}:`));
}

function play(actionId) {
    const host = turnHost();
    if (host && latest) { act(host, latest, actionId); }
}

/** Le tri, branché une fois : les trois éléments sont dans le HTML servi, pas construits ici. */
function bindRuneSort() {
    for (const button of document.querySelectorAll('[data-runes-sort]')) {
        button.addEventListener('click', () => {
            const side = button.dataset.runesSort;
            runes[side].sort = runeSort[runes[side].sort].next;
            renderRunes(side);
        });
    }
}

function setRunes(side, view) {
    runes[side].cards = view?.runes ?? [];
    runes[side].recycled = view?.recycledRunes ?? [];
    runes[side].floating = view?.floating ?? [];
    renderRunes(side);
}

function renderRunes(side) {
    const { cards, recycled, floating, sort } = runes[side];

    flow(`[data-runes="${side}"]`, sorted(cards, sort));

    /* 415.1.a — couchées sur le total. Ce n'est PAS le Rune Pool (166.2), qui est de l'Energy et
       du Power et s'affiche dans `.rb-bd__res`.

       **Les flottantes comptent des DEUX côtés de la barre.** Elles ne sont plus sur le plateau —
       un Recycle les a mises au fond du Rune Deck (416.1.b) — mais elles peuvent revenir, donc les
       décompter ferait clignoter le total à chaque clic droit et laisserait croire qu'une rune est
       perdue alors qu'elle est reprenable. Le mot n'est pas du règlement : voir `Boardgame`.

       Le numérateur les comptait déjà, et c'était le défaut relevé en jouant (Raulnet, 2026-08-14) :
       il ne lisait que le plateau, donc recycler une rune DÉJÀ épuisée la retirait des deux termes
       et le compteur retombait à zéro alors que son Energy était toujours dans le pool. Une rune
       flottante porte l'état dans lequel elle a quitté le plateau — servi par la projection, jamais
       relu sur l'instance (`RiftboundBaseView::describeFloating()`) — donc recycler ne déplace plus
       ce compteur, ni dans un sens ni dans l'autre. C'est bien ce qu'il annonce : ce que ce siège a
       déjà couché, sur ce qu'il a. */
    const exhausted = [...cards, ...floating].filter((card) => card.exhausted).length;
    stat(`[data-runes-exhausted="${side}"]`, `${exhausted}/${cards.length + floating.length}`);

    // Le deck de runes est l'endroit où l'on reprend une flottante : il doit se voir quand il y
    // en a une, sinon le geste est un secret. La classe allume le liseré (app.css) et le title
    // nomme le geste — un clic droit ne se devine pas, il se lit au survol.
    const runeDeck = board.querySelector(`[data-pile="rune-deck"][data-side="${side}"]`);
    runeDeck?.classList.toggle('has-floating', floating.length > 0);
    if (floating.length > 0) {
        runeDeck?.setAttribute('title', 'Clic droit : reprendre la dernière rune recyclée');
    } else {
        runeDeck?.removeAttribute('title');
    }

    // 416 — un compte par domaine, servis par la projection dans l'ordre de l'identité de
    // domaine (103.1.b.2). Le JS ne choisit ni les domaines ni leur ordre : il les dessine.
    // Une icône dont une flottante porte le domaine devient le bouton de SA reprise — c'est
    // le geste que les joueurs tentent en premier, avant le clic droit sur le deck.
    const takebackable = new Set(floating.map((rune) => rune.domains?.[0]).filter(Boolean));
    board.querySelector(`[data-runes-recycled="${side}"] [data-pair]`)
        .replaceChildren(...recycled.map((pair) => tallyOfDomain(pair, side, takebackable.has(pair.domain))));

    const button = board.querySelector(`[data-runes-sort="${side}"]`);
    button.classList.toggle('is-sorted', sort !== 'none');
    button.querySelector('[data-dir]').textContent = runeSort[sort].glyph;
    button.setAttribute('aria-label', runeSort[sort].label);
}

/*
 * Le tri par domaine, sur une COPIE : la liste servie par la projection est l'ordre de la zone,
 * et la trier sur place ferait qu'un second clic trierait un ordre déjà trié.
 *
 * Le domaine est celui de la carte (103.3.a.1) et une rune n'en porte qu'un ; une carte que le
 * corpus ne connaît pas n'en porte aucun et va au bout, dans les deux sens — mieux vaut la voir
 * en bout de ligne que la voir prendre la place d'un domaine qu'elle n'a pas.
 */
function sorted(cards, sort) {
    if (sort === 'none') {
        return cards;
    }

    const way = sort === 'asc' ? 1 : -1;

    return [...cards].sort((a, b) => way * (
        domainOf(a).localeCompare(domainOf(b)) || (a.name ?? '').localeCompare(b.name ?? '')
    ));
}

function domainOf(card) {
    // `￿` trie après toute lettre : c'est la place d'une carte sans domaine connu.
    return card.domains?.[0] ?? '￿';
}

/*
 * Un domaine et son compte : le symbole, puis le nombre.
 *
 * Le symbole vient du sprite que `base.html.twig` inline — `<use>` exige que le `<symbol>`
 * soit dans le MÊME document, ce qui est déjà le cas pour la modale de carte. Aucun tracé
 * n'est écrit ici.
 *
 * `aria-label` porte le nom du domaine sur l'ENSEMBLE, et le SVG reste `aria-hidden` : à la
 * différence du badge de `card/_domains.html.twig`, aucun libellé écrit ne suit le symbole,
 * donc rien ne nommerait le domaine à voix haute.
 */
function tallyOfDomain({ domain, count }, side, actionable) {
    const node = document.createElement('span');
    node.className = `rb-runes__dom rb-domain--${domain}`;
    node.setAttribute('aria-label', `${domain} : ${count} recyclée(s)`);

    // Actionnable seulement tant qu'une flottante de ce domaine existe : après (Power dépensé,
    // rune enfouie), l'icône redevient un pur compteur — cliquer dessus ne trouve aucune action
    // légale et ne doit pas le laisser croire.
    if (actionable) {
        node.classList.add('is-takebackable');
        node.dataset.takebackDomain = domain;
        node.dataset.side = side;
        node.setAttribute('role', 'button');
        node.setAttribute('title', 'Reprendre la rune recyclée de ce domaine');
    }

    node.append(SYMBOLISED.includes(domain) ? symbol(domain) : initial(domain), span('rb-runes__n', String(count)));

    return node;
}

function symbol(domain) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'rb-sym rb-sym--sm');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');

    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', `#rb-domain-${domain}`);
    svg.append(use);

    return svg;
}

/** `colorless` et tout domaine sans tracé : son initiale, et pas une icône inventée. */
function initial(domain) {
    return span('rb-runes__initial', (domain[0] ?? '?').toUpperCase());
}

function stat(selector, value) {
    const node = board.querySelector(`${selector} .rb-runes__n`);
    if (node) {
        node.textContent = value;
    }
}

function resource(side, kind, value) {
    const node = board.querySelector(`[data-res="${side}"] [data-${kind}]`);
    node.textContent = String(value);
    node.closest('.rb-bd__res-item').classList.toggle('is-zero', value === 0);
}

/* ---- Main et résumé ------------------------------------------------------ */
/**
 * Les deux mains, servies par la PROJECTION et plus par le snapshot.
 *
 * C'est le changement de source que `.agent/roadmap.md` demande depuis la Base : le snapshot porte
 * les deux mains en clair, la projection ne décrit que celle de celui qui regarde et sert un
 * **compte** pour l'autre (108.7.c, 128 — le contenu est privé, le nombre est public). L'écran
 * lisait le snapshot et s'en tirait par une convention de position, ce qui marchait tant que le
 * siège humain était le 0 ; un humain assis en 1 aurait vu la main d'en face.
 *
 * L'interactivité suit la même donnée : la main qu'on peut manipuler est celle qui est décrite, pas
 * celle qui est en bas. On ne manipule pas celle d'en face — et il n'y a rien à manipuler dans un
 * éventail de dos.
 */
function hand(data) {
    for (const [side, index] of [['p1', 0], ['p2', 1]]) {
        const seat = data.projection?.seats?.find((candidate) => candidate.index === index);
        const described = seat?.hand ?? null;

        hands[side].root.classList.toggle('rb-bd-hand--interactive', described !== null);
        hands[side].setCards(described ?? backs(seat?.handCount ?? 0));
    }
}

/**
 * Un dos par carte — le COMPTE est public, l'identité non.
 *
 * Un objet vide et pas un `null` : `handCard()` lit `cardId` pour décider ce qu'il dessine, et une
 * carte sans `cardId` est exactement ce qu'est une carte qu'on n'a pas le droit de voir.
 */
function backs(count) {
    return Array.from({ length: count }, () => ({}));
}

function summarise(data, meta) {
    const state = data.state;
    const victory = data.projection?.victoryScore ?? 8;
    const [p1, p2] = [pointsOf(state.players, 0), pointsOf(state.players, 1)];
    const diff = p1 - p2;

    const standing = diff !== 0
        ? `${diff > 0 ? 'joueur 1' : 'joueur 2'} mène de ${Math.abs(diff)}`
        : (p1 >= victory
            ? 'les deux au seuil, personne ne gagne, la partie continue (194.2.b)'
            : 'égalité');

    const seats = state.players.map((player) => {
        const piles = ['mainDeck', 'runeDeck', 'trash', 'base', 'hand']
            .map((zone) => `${zone} ${player[zone]?.cards?.length ?? 0}`)
            .join(', ');

        return `${player.displayName ?? `siège ${player.index}`} : ${pointsOf(state.players, player.index)} point(s), ${piles}.`;
    }).join(' ');

    const fields = state.battlefields
        .map((battlefield) => battlefield.card.cardId)
        .join(', ');

    // La Chain en toutes lettres — la surimpression n'annonce rien d'elle-même, et c'est délibéré :
    // ce résumé est le SEUL point d'annonce du plateau (`aria-live="polite"`), et une pile qui se
    // relirait à chaque pas par-dessus lui doublerait tout ce qu'il dit. La phrase vient du module
    // de la chaîne pour que l'ordre et les mots n'aient qu'une définition.
    const chainSentence = summariseChain(data.projection ?? null);

    document.getElementById('board-state').textContent = [
        `Tour ${data.turn}, phase ${data.phase ?? '—'}, snapshot ${data.sequence} sur ${meta.latestSequence}.`,
        `Au tour de ${nameOf(data, state.turnPlayerIndex)}.`,
        `Seuil de victoire ${victory} — ${standing}.`,
        seats,
        `Champs de bataille : ${fields}.`,
        // Vide quand aucune Chain n'existe (330) : le résumé n'annonce alors rien plutôt que
        // « Chain : aucune », qui ferait croire à un repère permanent.
        ...(chainSentence === '' ? [] : [`${chainSentence}.`]),
        // La séparation runes / permanents n'y est plus : la projection la sert. Reste ce que
        // le modèle de jeu ne porte toujours pas, et le résumé ne doit annoncer que ce qui
        // manque VRAIMENT — une limite périmée est aussi trompeuse qu'une limite tue.
        'Les unités engagées à un champ de bataille ne sont pas dans le snapshot.',
    ].join(' ');
}

/* ---- Utilitaires --------------------------------------------------------- */
function pointsOf(players, index) {
    return players.find((player) => player.index === index)?.points ?? 0;
}

/*
 * `data-card-id` porte l'identifiant de corpus, et c'est LUI que la touche H cherche sous le
 * pointeur. Il est posé sur l'image et non sur la case : une case vide ne désigne aucune
 * carte, et une carte face cachée n'a pas d'image — donc pas d'aperçu, ce qui est la règle.
 *
 * <a id="draggable-false"></a>
 * ## `draggable="false"` — une carte NON jouable ne produit AUCUN fantôme
 *
 * **Une `<img>` est nativement glissable**, sans que rien du dépôt ne l'ait demandé : c'est le
 * défaut du navigateur, hérité du geste « faire glisser une image vers un autre onglet ». Saisir
 * une carte que le moteur n'offre pas démarrait donc le drag NATIF de l'image — fantôme qui suit
 * la souris, curseur d'interdiction — alors qu'aucun gestionnaire de `session-drag.js` ne tournait :
 * le module écoute `dragstart` sur `[data-instance-id][draggable="true"]`, et une carte injouable
 * ne porte pas cette marque (`session-highlight.js` `#draggable`). Deux gestes se ressemblaient à
 * l'écran et un seul était le nôtre. Diagnostiqué en navigateur par Raulnet le 2026-08-16 sur le
 * D&D de la 355.2, livré la veille.
 *
 * **Le drag JOUABLE n'en souffre pas, et c'est le comportement HTML5 qui le garantit** : le drag
 * source est l'ancêtre glissable le plus proche du nœud saisi. Une image `draggable="false"` dans
 * une face `draggable="true"` n'est donc pas une source, la face l'est, et le geste sur
 * l'illustration remonte au parent — ce qui est exactement ce qu'on veut, la face étant ce que
 * `legalActions` désigne.
 *
 * **Posé ici et pas sur les seules cartes de main**, parce que cette fabrique est la SEULE de
 * l'écran : main, garnisons de Battlefield, illustration d'un champ, Trash, Legend et Chosen
 * Champion en sortent tous. Toutes ces images produisaient le même faux geste, et aucune n'est
 * jamais la source d'un vrai — le glissé part de la face, jamais de l'illustration.
 */
function image(cardId) {
    const node = document.createElement('img');
    node.className = 'rb-bd__img';
    node.src = `${CARD_IMAGE}${cardId}.png`;
    node.alt = cardId;
    node.loading = 'lazy';
    node.draggable = false;
    node.dataset.cardId = cardId;

    return node;
}

function span(className, content) {
    const node = document.createElement('span');
    if (className) { node.className = className; }
    node.textContent = content;

    return node;
}

function text(selector, content) {
    const node = document.querySelector(selector);
    if (node) { node.textContent = content; }
}

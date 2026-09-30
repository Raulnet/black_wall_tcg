/*
 * LE MENU CONTEXTUEL DU PLATEAU — « que puis-je faire de cette carte ? » (task-32, ⚖️ n°1 option C,
 * Raulnet 2026-08-25).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module est celui qui met cette phrase le plus à l'épreuve, parce qu'il
 * *énumère* — et énumérer est exactement ce qu'un front qui ne dérive aucune légalité ne peut pas
 * faire tout seul. Il ne l'invente donc pas : il lit `gestures`, servi par carte décrite, qui est
 * une **projection de l'offre** que `POST /action` vérifie (`RiftboundSeatGestures` `#pourquoi`).
 *
 * <a id="une-seconde-porte-jamais-un-remplacement"></a>
 * ## Une SECONDE porte vers les mêmes identifiants, jamais un remplacement
 *
 * C'est la précision de Raulnet du 2026-08-25, et c'est la borne de tout le fichier : le glissé de
 * la 5.2 (main → Location), celui de la tranche 6 (unité → Location) et celui de la 7b (main →
 * Trash) **continuent de fonctionner tels quels**. Le menu compose le même `play:`, le même `move:`
 * et le même `choice:` qu'eux ; deux chemins arrivent au même geste, et le journal ne peut pas les
 * distinguer — ce qui est la preuve qu'il s'agit bien du même.
 *
 * Ce qui disparaît n'est pas un geste mais **un geste IMPLICITE** : le clic droit ne faisait
 * jusqu'ici quelque chose que sur une rune (recycler, 164.2.b) et sur la carte Pending (armer une
 * reprise, 444.2.a), partout ailleurs il ouvrait le menu du navigateur. Ces deux-là deviennent des
 * **entrées** — un seul composant, une seule lecture, et le recyclage cesse d'être un geste que
 * rien à l'écran n'annonçait.
 *
 * <a id="ce-quil-najoute-pas"></a>
 * ## Ce que le menu ne propose PAS, et pourquoi ce n'est pas un oubli
 *
 * Il ne propose que ce que le serveur offre ou refuse **nommément**. « Bannir », « sacrifier » et
 * tout geste sans producteur n'y figurent pas : une entrée grisée sans motif serait une promesse
 * que rien ne tient, et une entrée active sans offre serait un `422` au clic. Un geste dont la
 * nature est possible mais dont le moteur n'a produit aucun verdict est **absent** plutôt que
 * fabriqué (`RiftboundSeatGestures` `#jamais-un-verdict-invente`).
 *
 * **Info** est la seule entrée qui ne vienne pas du serveur, et c'est parce qu'elle n'est pas un
 * geste de jeu : elle ouvre le détail que la touche `I` ouvre déjà (UX §14). Elle est toujours là,
 * même quand la carte n'offre rien — c'est ce qui fait qu'un clic droit ne tombe jamais sur un menu
 * vide.
 *
 * <a id="deux-sources-parce-que-deux-masquages"></a>
 * ## La défausse ne vient PAS de `gestures`, et l'asymétrie n'est pas la nôtre
 *
 * Les candidates d'une question de la 422.1.a sont la **main** du choisissant (108.7), donc elles
 * voyagent par `awaiting.detail`, **masqué par siège**, et jamais par une offre que les deux sièges
 * liraient. Le menu lit donc cette entrée-là où le serveur la sert réellement — la même source que
 * `discard.js`. Deux sources parce qu'il y a deux masquages, pas par commodité.
 *
 * <a id="la-question-ouverte-gagne-le-noeud"></a>
 * ## Le menu ne prend aucun nœud, donc il ne dispute rien
 *
 * La discipline posée par la 7a et appliquée trois fois depuis — « la question ouverte gagne le
 * nœud » — n'a rien à arbitrer ici : ce module ne pose **aucune** marque `data-*-gesture` et ne
 * retire celle de personne. Il écoute un `contextmenu`, un bouton que les autres n'emploient pas,
 * et lit `gestures` que le serveur a déjà filtré par la fenêtre en cours. Sous une attente `target`
 * ou `choice`, l'offre ne contient que ce que cette attente autorise, donc le menu propose
 * exactement ça — sans qu'une ligne de ce fichier connaisse le mot « attente ».
 */

import { cardIdUnder } from './preview.js';
import { Outcome } from './api.js';
import { playActionId } from './drag.js';
import { moveActionId } from './move.js';
import { unplayActionId } from './chain.js';
import { runeActionId } from './runes.js';
import { targetActionId } from './target.js';
import { choiceActionId } from './discard.js';
import { hideActionId } from './hidden.js';
import { baseCostActionId } from './answers.js';
import { remainingCostLine } from './translate.js';

/** Les libellés, en français, dans le style des `HINT` des autres modules — jamais une traduction
 *  d'identifiant de moteur (`translate.js` : « le client imprime l'identifiant »), mais le nom du
 *  GESTE, qui est une décision d'écran. */
export const LABELS = {
    play: 'Jouer',
    move: 'Déplacer',
    // 421 — la carte part FACE CACHÉE à un Battlefield (811.1.b) ; ce n'est pas un `play`
    // (811.1.c.1), donc pas le même mot.
    hide: 'Cacher',
    activate: 'Activer',
    // 444.2.a et 164.2.b portent tous deux le mot « reprendre » et ne reprennent pas la même chose.
    // Les distinguer est le minimum : l'un défait une pose, l'autre ramène une rune recyclée.
    unplay: 'Reprendre la carte',
    takeback: 'Reprendre la rune',
    exhaust: 'Épuiser',
    ready: 'Redresser',
    recycle: 'Recycler',
    target: 'Viser',
    // Une candidate de `choice` n'est pas toujours défaussée (un coût qui tue, un lot regardé, un
    // Trash recyclé) : le menu dit le GESTE de la question, désigner, comme `designate.js`.
    discard: 'Désigner',
    info: 'Détail de la carte',
    // 383.3.a / 419.3 — payer le coût de base d'une capacité qui JOUE cette carte : le serveur ne
    // sert l'entrée que dans ce cas (`#payer-cest-jouer`), donc « Jouer » est ce qu'il nomme.
    basecost: 'Jouer — payer',
};

/** La règle de chaque geste composé par l'écran, quand `gestures` ne la sert pas (Info, défausse). */
export const RULES = { discard: '422.1.a', info: null };

/**
 * <a id="avec-accelerate"></a>
 * **L'identifiant du coût additionnel de la 805, et le suffixe que le menu affiche.**
 *
 * Le premier est du **vocabulaire du moteur** (`AdditionalCost::Accelerate`), recopié tel quel dans
 * l'action ; le second est une décision d'ÉCRAN, comme les `LABELS` juste au-dessus. Le mot-clef
 * est gardé entre crochets parce que c'est ainsi qu'il est **imprimé sur la carte** — le traduire
 * ferait chercher au joueur un mot qui n'est écrit nulle part.
 *
 * **Pourquoi une entrée de plus et non une case à cocher** : la 805.2 fait de ce coût un
 * *optionnel*, donc les deux formes sont deux coups légaux que le serveur offre côte à côte. Le
 * menu ÉNUMÈRE ce que `gestures` porte (`#pourquoi`) — inventer un contrôle qui compose une
 * troisième forme serait exactement la légalité dérivée que ce module refuse.
 */
const ACCELERATE_SUFFIX = ' avec [Accelerate]';

/**
 * <a id="les-couts-declares"></a>
 * **Chaque coût additionnel que `gestures` sert a son entrée — et l'écran n'en tient aucune liste
 * pour COMPOSER** (task-174). Le serveur sert la clef du coût par PRÉSENCE (`accelerate`, `repeat`,
 * `additional`, `RiftboundSeatGestures` `#troisieme-segment`) : la seule valeur `true` d'une entrée
 * est donc le coût déclaré, recopié tel quel dans l'identifiant. Un quatrième coût se compose sans
 * une ligne d'ici.
 *
 * Le SUFFIXE, lui, est une décision d'écran : `[Accelerate]` (805) et `[Repeat]` (820) entre
 * crochets parce que la carte les imprime ainsi ; le coût qu'une carte écrit elle-même (356.2.b)
 * n'a aucun mot-clef, et l'entrée le dit sans inventer ce qu'il coûte — le montant n'est pas servi,
 * et la règle de l'entrée est dans sa bulle. Un coût inconnu garde sa clef, jamais un silence.
 */
const COST_SUFFIXES = {
    accelerate: ACCELERATE_SUFFIX,
    repeat: ' avec [Repeat]',
    additional: ' en payant son coût additionnel',
};

/**
 * La clef du coût additionnel qu'une entrée DÉCLARE, ou `null` pour la forme nue
 * (`#les-couts-declares`).
 *
 * @param {?object} gesture
 * @returns {?string}
 */
export function declaredCost(gesture) {
    for (const [key, value] of Object.entries(gesture ?? {})) {
        if (value === true) {
            return key;
        }
    }

    return null;
}

/**
 * <a id="payer-cest-jouer"></a>
 * **Le PRIX servi d'une entrée « Jouer — payer »** (task-178) : `gesture.cost` est le coût de base de
 * la capacité (383.3.b), `{energy, power}` dans la forme de `awaiting.detail`, et il est écrit comme
 * le panneau de paiement l'écrit (`translate.js remainingCostLine()`) — « 1 Fury », jamais un calcul.
 * Une entrée sans `cost` n'a pas de suffixe.
 *
 * @param {?object} gesture
 * @returns {string}
 */
export function priceSuffix(gesture) {
    const cost = gesture?.cost ?? null;
    if (cost === null || typeof cost !== 'object') {
        return '';
    }

    const parts = remainingCostLine(cost).parts.map((part) => part.text);

    return parts.length === 0 ? ' 0' : ` ${parts.join(' · ')}`;
}

/** Ce que l'entrée dit du coût déclaré — `#les-couts-declares`. */
export function costSuffix(cost) {
    if (cost === null) {
        return '';
    }

    return COST_SUFFIXES[cost] ?? ` avec le coût « ${cost} »`;
}

/**
 * <a id="composer"></a>
 * **L'identifiant canonique d'un geste — composé, jamais reçu.**
 *
 * C'est le contrat de la 5.5 : le serveur sert de quoi composer (`kind`, `destination`,
 * `abilityIndex`, `stepIndex`) et jamais l'`id` tout fait, sinon `legalActions` reviendrait sous un
 * autre nom. Rien n'est échappé — un `instanceId` porte lui-même des `:` (`p0:main-3:0`), et le
 * serveur découpe par la droite ou par un rang de tête selon la grammaire.
 *
 * @param {{kind: string, destination?: string, abilityIndex?: number, stepIndex?: number}} gesture
 * @param {string} instanceId
 * @param {?number} openStepIndex le rang de l'instruction pendante (`awaiting.detail`), pour la
 *                                seule défausse — voir `#deux-sources-parce-que-deux-masquages`
 * @returns {?string} `null` quand le geste n'est pas envoyable (Info, ou un rang manquant)
 */
export function actionIdFor(gesture, instanceId, openStepIndex = null) {
    const kind = gesture?.kind ?? null;

    // **Aucune grammaire n'est réécrite ici.** Chaque verbe a déjà sa fonction, dans le module qui
    // porte son geste, et c'est elle qu'on appelle : `play:` vient de `drag.js`, `move:` de
    // `move.js`, `unplay:` de `chain.js`, `add:*` de `runes.js`, `target:` et `choice:` des deux
    // modules de question. Les recopier ici en ferait une SECONDE écriture de la grammaire du
    // moteur — celle qui diverge le jour où l'une des six change, et dans le seul endroit qui les
    // rassemble toutes. Le menu est une seconde PORTE, pas un second vocabulaire.
    if (kind === 'play') {
        // 356.2.b.1 — la forme DÉCLARÉE quand le serveur en sert une seconde (`#avec-accelerate`).
        // Le drapeau est servi par PRÉSENCE, donc `!== true` couvre l'absence et le `false` qu'on
        // ne sert pas — un `??` aurait fait passer une chaîne vide pour une déclaration.
        return playActionId(instanceId, gesture.destination ?? null, declaredCost(gesture));
    }
    if (kind === 'move') {
        // 144.4 — la destination est OBLIGATOIRE, la seule différence de grammaire avec `play:`.
        return gesture.destination ? moveActionId(instanceId, gesture.destination) : null;
    }
    if (kind === 'hide') {
        // 421 / 811.1.b — la destination SERVIE, toujours un `battlefield:{n}` (107.3.a).
        return hideActionId(instanceId, gesture.destination ?? null);
    }
    if (kind === 'activate') {
        // 477.2 — une capacité EMPRUNTÉE se désigne par la carte qui l'imprime (`#emprunter`).
        return typeof gesture.abilityIndex === 'number'
            ? activateActionId(instanceId, gesture.abilityIndex, borrowedOf(gesture))
            : null;
    }
    if (kind === 'unplay') {
        return unplayActionId(instanceId);
    }
    if (kind === 'target') {
        return typeof gesture.stepIndex === 'number' ? targetActionId(gesture.stepIndex, instanceId) : null;
    }
    if (kind === 'discard') {
        return typeof openStepIndex === 'number' ? choiceActionId(openStepIndex, instanceId) : null;
    }
    if (['exhaust', 'ready', 'recycle', 'takeback'].includes(kind)) {
        return runeActionId(kind, instanceId);
    }
    if (kind === 'basecost') {
        // `#payer-cest-jouer` — la seconde porte du `pay` du panneau des réponses (`answers.js`).
        return baseCostActionId('pay', instanceId);
    }
    if (kind === 'info') {
        return null;
    }

    // Un `kind` que le serveur sert et que cet écran ne sait pas composer est une ERREUR BRUYANTE et
    // jamais un silence : c'est la stance d'`awaitingLine()` devant un `kind` inconnu, et celle du
    // `match` qui lève côté moteur. Une entrée muette dans un menu se lirait « ce geste n'existe
    // pas », ce qui est la seule chose qu'un menu ne doit pas faire croire.
    throw new TypeError(`Geste inconnu du menu contextuel : ${String(kind)} (defaut de session/context-menu.js).`);
}

/**
 * **377 — le seul verbe que ce module invente, parce qu'aucun autre ne le portait.**
 *
 * `activate:` n'avait jusqu'ici aucune porte à l'écran (task-32, le fait qui ouvre la task) : il
 * n'y a donc pas de module d'où l'importer, et sa grammaire naît ici. Elle suit celle de `move:` —
 * le rang en queue —, et le serveur la découpe **par la droite** parce qu'un `instanceId` porte
 * lui-même des `:` (`RiftboundTurnActions::parseActivate()` `#decoupe`).
 *
 * @param {string} instanceId
 * @param {number} abilityIndex 377.1 — laquelle des capacités du carton
 */
export function activateActionId(instanceId, abilityIndex, borrowedCardId = null) {
    return borrowedCardId === null
        ? `activate:${instanceId}:${abilityIndex}`
        : `activate:${instanceId}:borrowed:${borrowedCardId}:${abilityIndex}`;
}

/**
 * <a id="emprunter"></a>
 * **477.2 — la carte PRÊTEUSE d'une capacité empruntée, ou `null`** (task-174).
 *
 * `Heimerdinger, Inventor` active une capacité qu'une AUTRE carte imprime : l'offre porte
 * `borrowedCardId` à côté d'`abilityIndex`, et l'identifiant devient
 * `activate:{instance}:borrowed:{cardId}:{rang}` (`RiftboundTurnActions::activateActionId()`). Sans
 * cette clef, le menu envoyait le rang d'une capacité que la source n'imprime pas, et `POST /action`
 * refusait (`action_not_offered`). L'entrée se NOMME par la carte prêteuse, telle que le plateau la
 * décrit (`borrowedLabel()`) : deux prêteurs qui portent une capacité de même rang donnent deux
 * entrées distinctes, et aucun libellé n'est inventé.
 *
 * @param {?object} gesture
 * @returns {?string}
 */
export function borrowedOf(gesture) {
    return typeof gesture?.borrowedCardId === 'string' && gesture.borrowedCardId !== '' ? gesture.borrowedCardId : null;
}

/**
 * Ce que l'entrée d'une capacité empruntée dit après son verbe : le NOM servi de la carte prêteuse,
 * ou son identifiant de corpus quand aucune carte décrite ne le porte — jamais une phrase inventée.
 *
 * @param {string} cardId
 * @param {Map<string, string>} cardNames identifiant de corpus → nom servi
 */
export function borrowedLabel(cardId, cardNames = new Map()) {
    return ` — capacité de ${cardNames.get(cardId) ?? cardId}`;
}

/**
 * Ce que l'entrée dit après son verbe — « à la Base », « vers *Ionia* ».
 *
 * Le nom d'un Battlefield est **servi** (`projection.battlefields[].card.name`) et jamais composé :
 * c'est la troisième fois que cette discipline paie (`.agent/plateau.md`, la surimpression qui
 * nomme une capacité). Une case dont le corpus ne connaît pas la carte garde son rang seul plutôt
 * qu'un identifiant recopié en guise de nom.
 *
 * @param {string} destination `base` ou `battlefield:{N}`
 * @param {Map<number, string>} names index de Battlefield → nom servi
 */
export function destinationLabel(destination, names = new Map()) {
    if (destination === 'base') {
        return 'à la Base';
    }

    const match = /^battlefield:(\d+)$/.exec(destination ?? '');
    if (match === null) {
        return destination ?? '';
    }

    const index = Number(match[1]);
    const name = names.get(index) ?? null;

    // Le rang est écrit à côté du nom et ce n'est pas une redondance : c'est LUI que `move:` porte,
    // donc un joueur qui lit un refus doit pouvoir relier la phrase à l'identifiant.
    return name === null
        ? `vers Battlefield ${index + 1}`
        : `vers ${name} (Battlefield ${index + 1})`;
}

/**
 * <a id="entrees"></a>
 * **Les entrées d'une carte — la fonction PURE que `make js-test` éprouve.**
 *
 * Tout ce qui décide de ce qu'un joueur voit est ici, sans DOM et sans horloge : c'est ce qui rend
 * le module vérifiable sans navigateur, comme `Arming` l'était pour la reprise. La classe
 * en dessous ne fait que dessiner ce que celle-ci rend.
 *
 * @param {Array<object>} gestures ce que le serveur sert pour cette carte
 * @param {{names?: Map<number, string>, stepIndex?: ?number}} context
 * @returns {Array<{kind: string, label: string, rule: ?string, actionId: ?string, disabled: boolean, reason: ?string}>}
 */
export function entriesFor(gestures, context = {}) {
    const names = context.names ?? new Map();
    const stepIndex = context.stepIndex ?? null;

    const entries = (gestures ?? []).map((gesture) => {
        const verdict = gesture.unavailable ?? null;
        const label = LABELS[gesture.kind] ?? gesture.kind;
        const suffix = gesture.destination ? ` ${destinationLabel(gesture.destination, names)}` : '';
        // 805 — APRÈS la destination, parce que l'entrée se lit « Jouer *où*, *comment* » : deux
        // entrées d'une même carte ne diffèrent que par ce dernier mot, donc le mettre au milieu
        // les rendrait indistinguables au premier coup d'œil.
        const declared = costSuffix(declaredCost(gesture)) + priceSuffix(gesture);
        const borrowed = borrowedOf(gesture);
        const lender = borrowed === null ? '' : borrowedLabel(borrowed, context.cardNames ?? new Map());

        return {
            kind: gesture.kind,
            label: `${label}${lender}${suffix}${declared}`,
            rule: gesture.rule ?? null,
            actionId: verdict === null ? actionIdFor(gesture, context.instanceId, stepIndex) : null,
            // Un verdict GRISE l'entrée au lieu de la retirer : une liste ne dit jamais pourquoi
            // quelque chose n'y figure pas (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`), un menu si.
            disabled: verdict !== null,
            // Le motif est un identifiant du moteur, imprimé et jamais traduit — un joueur qui lit
            // `cost_not_payable` peut le chercher, ce qu'une phrase inventée ici lui retirerait.
            reason: verdict === null ? null : `${verdict.reason} (${verdict.rule})`,
        };
    });

    // Toujours en DERNIER, et toujours présente : c'est la seule entrée qui ne soit pas un geste de
    // jeu, donc la seule qui ne puisse jamais être refusée. La mettre en tête ferait du menu une
    // fiche de carte qui propose accessoirement de jouer.
    entries.push({
        kind: 'info',
        label: LABELS.info,
        rule: RULES.info,
        actionId: null,
        disabled: false,
        reason: null,
    });

    return entries;
}

/**
 * Le menu lui-même — un `dropdown-menu` de Bootstrap ouvert à la position du pointeur.
 */
export class ContextMenu {
    /**
     * @param {HTMLElement} board `#board`
     * @param {{channel: object, actionUrl: string, resume: Function, notice: Function, preview: object}} deps
     */
    constructor(board, { channel, actionUrl, resume, notice, preview }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        this.preview = preview ?? null;

        this.seq = null;
        this.stepIndex = null;
        /** @type {Map<string, Array<object>>} instanceId → gestes servis */
        this.gestures = new Map();
        /** @type {Map<number, string>} index de Battlefield → nom servi */
        this.names = new Map();
        /** @type {Map<string, string>} identifiant de corpus → nom servi (`#emprunter`) */
        this.cardNames = new Map();
        this.menu = null;
    }

    /**
     * <a id="il-ferme-a-chaque-etat"></a>
     * **Un état neuf referme le menu**, et c'est la même raison que le désarmement de `chain.js` :
     * le `seq` a bougé, donc la question n'est peut-être plus la même. Laisser un menu ouvert
     * par-dessus un plateau qui vient de changer proposerait des gestes que le serveur n'offre
     * plus — un `422` par entrée, exactement ce que `gestures` existe pour éviter.
     */
    render(data) {
        const projection = data?.projection ?? null;
        this.seq = projection?.seq ?? null;
        this.close();

        this.gestures = new Map();
        this.names = new Map();
        this.cardNames = new Map();

        for (const field of projection?.battlefields ?? []) {
            if (typeof field.index === 'number' && typeof field.card?.name === 'string') {
                this.names.set(field.index, field.card.name);
            }
        }

        this.collect(projection?.seats ?? []);
        this.collect(projection?.battlefields ?? []);
        this.collect(projection?.chain ? [projection.chain] : []);

        // 422.1.a — le rang de l'instruction qui demande, servi au seul siège attendu. C'est la
        // moitié que `gestures` ne porte pas (`#deux-sources-parce-que-deux-masquages`).
        const awaiting = projection?.awaiting ?? null;
        this.stepIndex = awaiting?.kind === 'choice' && typeof awaiting?.detail?.stepIndex === 'number'
            ? awaiting.detail.stepIndex
            : null;

        this.claimDiscards(awaiting);
    }

    /** Descend le payload et retient tout `gestures` rencontré, par instance. */
    collect(nodes) {
        for (const node of nodes ?? []) {
            if (node === null || typeof node !== 'object') {
                continue;
            }

            // Le nom d'une carte décrite, pour nommer la PRÊTEUSE d'une capacité empruntée (477.2) —
            // lu là où le plateau la décrit, jamais composé.
            if (typeof node.cardId === 'string' && typeof node.name === 'string') {
                this.cardNames.set(node.cardId, node.name);
            }
            if (typeof node.instanceId === 'string' && Array.isArray(node.gestures)) {
                this.gestures.set(node.instanceId, node.gestures);
            }

            for (const value of Object.values(node)) {
                if (Array.isArray(value)) {
                    this.collect(value);
                } else if (value !== null && typeof value === 'object') {
                    this.collect([value]);
                }
            }
        }
    }

    /**
     * Ajoute « Défausser » aux candidates de la 422.1.a — la seule entrée que `gestures` ne sert
     * pas, pour la raison du masquage (`#deux-sources-parce-que-deux-masquages`).
     */
    claimDiscards(awaiting) {
        if (awaiting?.kind !== 'choice') {
            return;
        }

        for (const candidate of awaiting?.detail?.candidates ?? []) {
            if (typeof candidate.instanceId !== 'string') {
                continue;
            }

            const existing = this.gestures.get(candidate.instanceId) ?? [];
            this.gestures.set(candidate.instanceId, [
                ...existing,
                { kind: 'discard', rule: awaiting?.rule ?? RULES.discard, unavailable: null },
            ]);
        }
    }

    /**
     * Les écoutes — sur `document` et non sur `#board`, et c'est nécessaire : **les deux mains sont
     * des overlays `position: fixed` hors du cadre** (`preview.js` le fait déjà pour la même
     * raison). Un `contextmenu` posé sur `#board` ne verrait jamais une carte de main, c'est-à-dire
     * précisément la zone où « laquelle puis-je jouer ? » se pose (UX §15).
     */
    bind() {
        document.addEventListener('contextmenu', (event) => this.onContextMenu(event));
        document.addEventListener('keydown', (event) => this.onKeyDown(event));
        // Tout clic gauche referme, comme il désarmait la reprise. `mousedown` et non `click` :
        // un clic sur une entrée du menu doit pouvoir l'atteindre avant que le menu ne parte.
        document.addEventListener('mousedown', (event) => this.onMouseDown(event));
    }

    onContextMenu(event) {
        const node = event.target?.closest?.('[data-instance-id]') ?? null;
        if (node === null) {
            return;
        }

        // Le menu du navigateur n'est coupé que sur une CARTE — le couper partout prendrait à
        // l'utilisateur son inspecteur et ses raccourcis pour rien, sur un écran où l'immense
        // majorité des pixels n'a aucun geste. C'est le raisonnement de `runes.js`, élargi à la
        // seule chose qui porte des gestes.
        event.preventDefault();
        this.open(node, event.clientX, event.clientY);
    }

    /**
     * `Menu` / `Maj+F10` — le clic droit au clavier, sur la carte focalisée.
     *
     * `bindKey()` ne sait pas l'exprimer : il compare `event.code` et **ne connaît aucun
     * modificateur** (`keys.js`). L'idiome vivait recopié dans `runes.js` et `chain.js` ; il vit
     * désormais ici, une fois, puisque les deux gestes qui l'employaient sont devenus des entrées
     * de ce menu.
     */
    onKeyDown(event) {
        if (event.key === 'Escape') {
            this.close();
            return;
        }

        if (event.key !== 'ContextMenu' && !(event.shiftKey && event.key === 'F10')) {
            return;
        }

        const node = event.target?.closest?.('[data-instance-id]') ?? null;
        if (node === null) {
            return;
        }

        event.preventDefault();

        const box = node.getBoundingClientRect();
        this.open(node, box.left, box.bottom);
    }

    onMouseDown(event) {
        // Fermer SAUF dans le menu — un `closest` qui ne trouve rien rend `null`, et une cible qui
        // n'est pas un élément n'a pas la méthode du tout. Les deux veulent dire « dehors ».
        if (this.menu !== null && (event.target?.closest?.('[data-context-menu]') ?? null) === null) {
            this.close();
        }
    }

    /** Dessine le menu d'une carte. Une carte sans geste garde son entrée Info. */
    open(node, x, y) {
        this.close();

        const instanceId = node.dataset.instanceId ?? null;
        if (instanceId === null) {
            return;
        }

        const entries = entriesFor(this.gestures.get(instanceId) ?? [], {
            names: this.names,
            cardNames: this.cardNames,
            stepIndex: this.stepIndex,
            instanceId,
        });

        const menu = document.createElement('div');
        menu.className = 'dropdown-menu rb-bd-menu show';
        menu.setAttribute('data-context-menu', '');
        menu.setAttribute('role', 'menu');
        menu.style.left = `${Math.round(x)}px`;
        menu.style.top = `${Math.round(y)}px`;

        for (const entry of entries) {
            menu.append(this.item(entry, node, instanceId));
        }

        // <a id="dans-le-tiroir"></a>
        // Une carte d'un TIROIR ouvert (le Trash, `trash.js`) garde son menu DANS le tiroir : un
        // `offcanvas` de Bootstrap piège le focus (`focustrap`), donc une entrée posée hors de lui ne
        // recevrait jamais le focus et `Entrée` n'y enverrait rien — mesuré au premier passage e2e
        // de la task-178. Partout ailleurs, le `body`.
        (node.closest('.offcanvas.show') ?? document.body).append(menu);
        this.menu = menu;
        this.keepInView(menu, x, y);
        menu.querySelector('button:not(:disabled)')?.focus();
    }

    /**
     * <a id="au-bord-de-lecran"></a>
     * **Le menu se replie plutôt que de déborder — et c'est la MAIN qui l'a imposé.**
     *
     * Mesuré au premier passage e2e : une carte de main du siège du bas occupe `y ≈ 741` sur une
     * fenêtre de 1080, donc un menu ouvert à ce point-là descend sous le pli et ses entrées basses
     * deviennent **inatteignables**. Ce n'est pas un cas de bord : la main est précisément la zone
     * où « que puis-je faire de cette carte ? » se pose le plus souvent (UX §15).
     *
     * Le repli est celui qu'un menu contextuel de système fait — il s'ouvre vers le haut quand il
     * n'y a pas la place en bas, vers la gauche quand il n'y en a pas à droite — et il est calculé
     * **après** l'insertion, parce que la hauteur dépend du nombre d'entrées, qui dépend de
     * `gestures`. Aucun nombre n'est choisi : les deux bornes sont celles de la fenêtre.
     */
    keepInView(menu, x, y) {
        const box = menu.getBoundingClientRect();
        const room = { width: globalThis.innerWidth, height: globalThis.innerHeight };

        if (y + box.height > room.height) {
            menu.style.top = `${Math.round(Math.max(0, y - box.height))}px`;
        }
        if (x + box.width > room.width) {
            menu.style.left = `${Math.round(Math.max(0, x - box.width))}px`;
        }
    }

    /** Une entrée — un `dropdown-item` du thème, jamais une classe inventée. */
    item(entry, node, instanceId) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dropdown-item';
        button.setAttribute('role', 'menuitem');
        button.dataset.menuKind = entry.kind;
        button.textContent = entry.label;

        if (entry.rule !== null) {
            // La règle qui autorise CE clic, comme la puce `.rb-ruleref` du bouton unique.
            button.title = `Règle ${entry.rule}`;
            button.setAttribute('aria-label', `${entry.label} — règle ${entry.rule}`);
        }

        if (entry.disabled) {
            button.disabled = true;
            button.classList.add('disabled');
            button.title = entry.reason ?? '';
            button.setAttribute('aria-label', `${entry.label} — ${entry.reason ?? 'indisponible'}`);
            return button;
        }

        button.addEventListener('click', () => {
            this.close();

            if (entry.kind === 'info') {
                this.showDetail(node);
                return;
            }

            void this.send(entry.actionId);
        });

        return button;
    }

    /** Le détail passe par la modale partagée, celle que `I` ouvre — jamais une seconde. */
    showDetail(node) {
        const cardId = cardIdUnder(node);
        const template = this.board?.dataset.previewUrl ?? null;
        const preview = globalThis.rbCardPreview;

        if (cardId === null || template === null || !preview) {
            return;
        }

        preview.open({ url: template.replace('__ORIGIN__', encodeURIComponent(cardId)) });
    }

    close() {
        this.menu?.remove();
        this.menu = null;
    }

    /** Le patron d'envoi partagé par tous les modules de geste — voir `runes.js`. */
    async send(actionId) {
        if (actionId === null || actionId === undefined || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            return this.resume();
        }
        if (result.outcome !== Outcome.Dropped) {
            this.notify(result);
        }

        return undefined;
    }
}

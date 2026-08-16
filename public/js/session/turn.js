/*
 * FINIR SON TOUR (305) — le premier geste de JEU que ce dossier envoie, et il n'y en a qu'un.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** La tranche 2 avait ouvert la voie avec le Mulligan, qui est une décision de mise
 * en place ; celle-ci est la première du TOUR, et c'est aussi la plus petite qu'on puisse écrire —
 * un bouton, un identifiant, aucune donnée à composer.
 *
 * <a id="un-seul-geste"></a>
 * ## « Passer » et « finir le tour » sont le MÊME mot (décision Raulnet)
 *
 * 305 : passer termine « the current phase or step of the turn ». Or dans ce moteur la Main Phase
 * est la **seule** position du tour qui attende un joueur (410.1, `.agent/roadmap.md` — les sept
 * autres portent une tâche imposée), donc la passer finit le tour pour de bon : ce qui suit —
 * l'Ending Phase, puis la main qui change (316.5) — se déroule sans que personne soit consulté.
 * Il n'y a donc pas deux gestes à offrir, et en offrir deux ferait chercher la différence entre
 * eux.
 *
 * <a id="trois-passes"></a>
 * ## Ce bouton n'envoie QUE la 305 — il y a trois passes dans ce moteur
 *
 * `RiftboundTurnActions` les nomme et prévient : `pass` finit une phase (305),
 * `chain:pass_priority` rend la parole sur la Chain (339), `showdown:pass_focus` fait tourner le
 * Focus (347.2). Les confondre serait une **faute de règle** — une passe de Priority pendant un
 * Showdown ne ferme pas le Showdown. Les deux autres viendront avec les tranches qui les servent
 * (5 et 6) ; ici, une attente `reaction` ou `showdown` **éteint** ce bouton et n'offre rien
 * d'autre, ce qui est exact : ce moment-là n'a pas encore de geste dans cet écran.
 *
 * <a id="eteindre-nest-pas-decider"></a>
 * ## Éteindre le bouton n'est pas décider d'une légalité
 *
 * C'est le seul point de cette tranche qui mérite qu'on s'arrête. Un bouton désactivé pourrait
 * ressembler à une légalité calculée à l'écran — c'est exactement l'inverse : la condition n'est
 * pas « ce geste est-il légal ? » mais « **le serveur dit-il qu'il attend ce siège ?** ». Elle se
 * lit dans `projection.awaiting`, mot pour mot, et le front n'ouvre ni le coût, ni la phase, ni la
 * Chain pour la former. Rendre `awaiting` est ce que la tranche 1 fait déjà en toutes lettres dans
 * la ligne d'attente ; ce bouton le rend une seconde fois, sous la forme d'une affordance.
 *
 * Et le refus reste atteignable par le chemin qui compte : le moteur est le seul à dire non. Si
 * l'attente et l'offre venaient à diverger — le serveur annonce `discretionary` sur un siège dont
 * la 305 n'est plus offerte — le clic part, le `422` revient avec son `RefusalCode` et son numéro
 * de règle, et il s'affiche. Rien ici ne le devine.
 *
 * <a id="composer-nest-pas-decider"></a>
 * ## L'identifiant est COMPOSÉ, comme celui du Mulligan
 *
 * `pass`, sans suffixe — `RiftboundTurnEngine::PASS`, servi par `forMainPhase()` en tête de sa
 * liste. **Il n'est pas cherché dans `legalActions`** : pas une ligne de ce dossier ne nomme ce
 * champ, et `mulligan.js` a déjà écrit pourquoi (`#composer-nest-pas-decider`) — chercher, c'est
 * filtrer, et un bouton qui s'éteint parce qu'il n'a rien trouvé applique la règle dans le
 * navigateur par la bande, sans jamais laisser le moteur la dire.
 *
 * La prudence de l'ancien module tient dans une phrase, et elle reste vraie : la grammaire est
 * celle du moteur, pas une invention d'ici. Un humain produit donc **la même trace qu'une
 * machine** — `session_decisions.action_id` porte `pass` que le siège soit tenu par un joueur ou
 * par `FirstPlayThenFirstMovePolicy`, ce qui est tout l'intérêt : une partie mesurée doit pouvoir
 * se comparer à une autre.
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne repeint pas le plateau.** La réponse de `POST /action` porte une projection complète ;
 *    s'en servir donnerait deux sérialisations du même plateau dont une seule serait éprouvée.
 *    `GET /state` reste le seul chemin, et c'est `resume()` qui l'emprunte ;
 *  - **il ne porte pas de puce `.rb-ruleref`.** Décision de Raulnet reprise de l'ancien bandeau :
 *    la puce reste là où le MOMENT se discute, et « quand ai-je le droit de finir mon tour ? » est
 *    une question que le libellé ferme. Le numéro reste au survol ;
 *  - **il n'écrit aucun `keydown`.** C'est un `<button>` : Entrée et Espace l'activent déjà, et un
 *    gestionnaire par-dessus ferait partir le geste **deux fois** sur Entrée.
 */

import { Outcome } from './api.js';
import { awaitingLine, seatName } from './translate.js';

/**
 * L'identifiant de la 305 — `RiftboundTurnEngine::PASS`.
 *
 * Exporté pour que le test unitaire le lise plutôt que de le recopier : une constante recopiée dans
 * son propre test ne prouve que sa propre existence.
 */
export const END_TURN = 'pass';

/**
 * Le libellé, en FRANÇAIS, et c'est un écart assumé par rapport à l'ancien bandeau.
 *
 * Il écrivait `End Turn` au nom de RFT-UX-015 — « les termes du jeu en anglais, la phrase qui les
 * entoure en français ». La règle vaut toujours, et elle ne s'applique pas ici : le règlement ne
 * connaît pas de terme « End Turn », il dit *pass* (305). « Fin de tour » ne remplace donc aucun
 * terme de jeu par du vocabulaire de moteur — c'est la phrase qui entoure, et le reste du chrome
 * repris est déjà en français (« Tour suivant », « Garder cette main »).
 */
const LABEL = 'Fin de tour';

/**
 * Ce que le bouton dit quand il est offert.
 *
 * Il cite sa règle **au survol** et non dans une puce (voir l'en-tête), et il annonce la
 * conséquence plutôt que le geste : finir sa phase principale, c'est finir son tour, et c'est la
 * seule chose qu'un joueur ait besoin de savoir avant de cliquer.
 */
const TITLE = '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.';

/**
 * Le bouton est-il offert, et que dit-il sinon ?
 *
 * **Deux conditions, et la seconde n'est pas déductible** — c'est le même contrat que
 * `mulliganTarget()` : le `kind` dit *quoi*, `awaiting.seat` dit *à qui*, et `viewerSeat` dit qui
 * regarde. Il est **servi** par le serveur plutôt que deviné, parce qu'une déduction qui marche par
 * coïncidence (« le joueur du tour ») casse au premier moment où la Priority passe à l'adversaire
 * pendant votre tour (312.2.d) — et c'est précisément ce que la ligne d'attente existe pour rendre
 * lisible.
 *
 * Le titre du bouton éteint est **la ligne d'attente elle-même**, avec sa règle entre parenthèses :
 * « attend siège 1 — mulligan (117) ». Deux formulations du même fait se contrediraient un jour, et
 * un joueur qui survole un bouton mort mérite la phrase exacte que l'écran affiche déjà juste à
 * côté — pas une paraphrase.
 *
 * Le signalement d'un `kind` inconnu est **muet ici**, et par calcul : `awaitingLine()` le crie
 * déjà pour le même état depuis le chrome, et le hurler une seconde fois par état ferait deux
 * lignes de console pour un seul défaut.
 *
 * @param   {?object} projection la projection de `GET /state`
 * @returns {{enabled: boolean, title: string}}
 */
export function endTurnControl(projection) {
    const awaiting = projection?.awaiting ?? null;
    const enabled = awaiting?.kind === 'discretionary'
        && typeof awaiting.seat === 'number'
        && awaiting.seat === projection.viewerSeat;

    if (enabled) {
        return { enabled: true, title: TITLE };
    }

    const line = awaitingLine(awaiting, (index) => seatName(projection?.seats, index), { warn: () => {} });

    return { enabled: false, title: line.rule ? `${line.text} (${line.rule})` : line.text };
}

/**
 * La zone d'action principale du bandeau — pour l'instant, un bouton et un seul.
 *
 * UX §41 fixe sa place : toujours au même endroit, « pour éviter au Player de rechercher
 * constamment l'action permettant de continuer ». Il est donc **toujours présent** et jamais
 * retiré : un bouton qui disparaîtrait ferait chercher où il est passé, là qu'un bouton éteint dit
 * *pourquoi* il ne peut rien — c'est ce que porte son `title`.
 */
export class TurnControl {
    /**
     * @param {HTMLElement} host    `[data-turn-actions]`, qui porte `data-action-url` — une route se
     *                              construit avec `path()`, jamais en concaténant côté navigateur
     * @param {object}   options
     * @param {object}   options.channel le canal de Commands d'`api.js` : **le seul chemin HTTP** de
     *                                   cet écran, donc le seul endroit où vit le garde du double envoi
     * @param {Function} options.resume  ce que l'écran fait d'une décision acceptée — redemander des
     *                                   pas, ce qui relit l'état et redessine tout au passage
     * @param {Function} options.notice  ce qu'il fait d'un refus : le chrome l'affiche, et lui seul
     *                                   possède la boîte d'erreur
     */
    constructor(host, { channel, resume, notice }) {
        this.host = host;
        this.channel = channel;
        this.resume = resume;
        this.notify = notice;
        /* Le nœud, créé UNE FOIS et ré-attaché. `Chrome.awaiting()` remplace les enfants du bandeau
           à chaque état ; recréer le bouton à chaque fois en ferait un nœud neuf sous le curseur,
           ce que le correctif de la main a déjà appris à éviter. */
        this.button = null;
        /* Le rang de l'état qu'on a sous les yeux. Il part avec la Command, et c'est lui qui rend un
           `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
        /* La dernière projection rendue — relue après un refus, qui ne change aucun état et n'a donc
           rien à faire relire au serveur. */
        this.last = null;
    }

    /**
     * Rendre le bouton d'après le dernier état, et rien d'autre.
     *
     * Appelée à **chaque** état, comme le plateau, le chrome et la modale : une seule source, un
     * seul moment. Elle est appelée **après** `Chrome.awaiting()`, qui remplace les enfants du
     * bandeau — d'où la ré-attache, qui est aussi ce qui rend cette méthode idempotente.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;

        this.last = projection;
        this.seq = projection?.seq ?? null;

        if (this.button === null) {
            this.button = this.create();
        }

        if (this.button.parentNode !== this.host) {
            this.host.append(this.button);
            this.host.hidden = false;
        }

        this.apply();
    }

    /** L'état du bouton d'après la projection retenue — offert ou éteint, et ce qu'il en dit. */
    apply() {
        const { enabled, title } = endTurnControl(this.last);

        this.button.disabled = !enabled;
        this.button.title = title;
    }

    create() {
        const node = document.createElement('button');
        node.type = 'button';
        // Les classes de l'ancien bandeau : `.rb-bd-turn` habille déjà ses boutons, et le thème
        // fait de `--rb-primary` l'accent d'ACTION. Aucun CSS neuf pour cette tranche.
        node.className = 'btn btn-primary btn-sm';
        node.dataset.endTurn = '';
        node.textContent = LABEL;
        node.addEventListener('click', () => this.submit());

        return node;
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId: 'pass'}`, et les quatre conduites
     * d'`api.js`.
     *
     * **Le bouton s'éteint avant l'envoi**, et ce n'est pas une règle : c'est le rendu d'un envoi en
     * cours. Le garde qui compte vit dans `api.js` — un bouton désactivé est une conséquence
     * visible, jamais une garantie — mais l'éteindre est ce qui empêche un double clic de produire
     * un `Dropped` silencieux là où le joueur attend une réponse.
     *
     * Il se rallume par le chemin qui a du sens dans chaque cas : un état neuf après une acceptation
     * (c'est `render()` qui le redessine), la projection sous les yeux après un refus — qui n'a rien
     * changé, donc qui n'a rien à faire relire.
     */
    async submit() {
        this.button.disabled = true;

        const result = await this.channel.action(this.host.dataset.actionUrl, this.seq, END_TURN);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme dans la boucle de pas et
            // dans la modale : ce n'est pas un refus, et `resume()` relit.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : le chrome l'affiche, avec le code fermé et la règle. La boîte du
            // gabarit est atteignable ici — contrairement au Mulligan, aucune modale ne la recouvre.
            this.notify(result);
        }

        return this.apply();
    }
}

/*
 * LA ZONE D'ACTION PRINCIPALE — un seul contrôle, dont le VERBE suit l'attente.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** La tranche 3 avait livré ce module avec un seul geste, la 305 (« Fin de tour ») ;
 * la sous-tranche 5.4 lui en donne un second, la passe de Priority de la fenêtre de Réactions
 * (338.1.b, 339), **sur le même nœud bouton**.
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
 * <a id="un-seul-bouton"></a>
 * ## Un SECOND verbe, et surtout pas un second bouton (UX §41)
 *
 * UX §41 fixe la place de la zone d'action principale : « toujours au même endroit, pour éviter au
 * Player de rechercher constamment l'action permettant de continuer ». La fenêtre de Réactions
 * n'a donc pas son bouton à elle — c'est **celui-ci** qui change de libellé et d'identifiant quand
 * l'attente change, et `turnAction()` est la fonction pure qui décide lequel.
 *
 * **Un clic à cheval sur deux états ne peut pas se tromper de passe**, et c'est ce qui rend le
 * contrôle unique sûr : l'action part avec le `seq` du rendu, donc un état intercalé la périme —
 * `409`, muet, `resume()`. La garde existait avant ce second verbe (`api.js` `#quatre-reponses`).
 *
 * <a id="trois-passes"></a>
 * ## Il y a TROIS passes dans ce moteur, et les TROIS passent par ici
 *
 * `RiftboundTurnActions` les nomme et prévient : `pass` finit une phase (305),
 * `chain:pass_priority` rend la parole sur la Chain (339), `showdown:pass_focus` fait tourner le
 * Focus (347.2). Les confondre serait une **faute de règle** — une passe de Priority pendant un
 * Showdown ne ferme pas le Showdown, et c'est `showdown:pass_focus` qui l'y ferme : la 347.2.a
 * compte les passes de **Focus**, et elles seules.
 *
 * La troisième est arrivée avec la **tranche 6**, et elle tranche le « si elle le lui donne » que
 * la tranche 3 avait laissé ouvert : elle le lui donne. C'est la doctrine de la 5.4 poussée d'un
 * cran — un seul contrôle, dont le VERBE suit `awaiting` (UX §41), jamais un bouton de plus par
 * fenêtre. Trois verbes, trois identifiants, un nœud.
 *
 * <a id="eteindre-nest-pas-decider"></a>
 * ## Éteindre le bouton n'est pas décider d'une légalité
 *
 * C'est le seul point de ce module qui mérite qu'on s'arrête. Un bouton désactivé pourrait
 * ressembler à une légalité calculée à l'écran — c'est exactement l'inverse : la condition n'est
 * pas « ce geste est-il légal ? » mais « **le serveur dit-il qu'il attend ce siège ?** ». Elle se
 * lit dans `projection.awaiting`, mot pour mot, et le front n'ouvre ni le coût, ni la phase, ni la
 * Chain pour la former. Rendre `awaiting` est ce que la tranche 1 fait déjà en toutes lettres dans
 * la ligne d'attente ; ce bouton le rend une seconde fois, sous la forme d'une affordance.
 *
 * **La même phrase vaut pour la fenêtre de Réactions, et elle y compte davantage** : le front ne
 * regarde JAMAIS la main pour savoir si la fenêtre s'ouvre. C'est le **Smart Pass** (task-12,
 * UX §45-46) qui en décide, côté moteur — un siège humain sans Reaction payable ne reçoit jamais
 * l'attente, le moteur passe pour lui. Voir un bandeau ici veut donc dire « tu as une réponse »,
 * et cette information vient du serveur entière.
 *
 * Et le refus reste atteignable par le chemin qui compte : le moteur est le seul à dire non. Si
 * l'attente et l'offre venaient à diverger — le serveur annonce `discretionary` sur un siège dont
 * la 305 n'est plus offerte — le clic part, le `422` revient avec son `RefusalCode` et son numéro
 * de règle, et il s'affiche. Rien ici ne le devine.
 *
 * <a id="composer-nest-pas-decider"></a>
 * ## L'identifiant est COMPOSÉ, comme celui du Mulligan
 *
 * `pass` (`RiftboundTurnEngine::PASS`) et `chain:pass_priority` (`ChainProcess::PASS_PRIORITY`),
 * tous deux sans paramètre. **Ils ne sont pas cherchés dans `legalActions`** : pas une ligne de ce
 * dossier ne nomme ce champ, et `mulligan.js` a déjà écrit pourquoi
 * (`#composer-nest-pas-decider`) — chercher, c'est filtrer, et un bouton qui s'éteint parce qu'il
 * n'a rien trouvé applique la règle dans le navigateur par la bande, sans jamais laisser le moteur
 * la dire.
 *
 * La prudence de l'ancien module tient dans une phrase, et elle reste vraie : la grammaire est
 * celle du moteur, pas une invention d'ici. Un humain produit donc **la même trace qu'une
 * machine** — `session_decisions.action_id` porte `chain:pass_priority` que le siège soit tenu par
 * un joueur ou par `PassAlwaysPolicy`, ce qui est tout l'intérêt : une partie mesurée doit pouvoir
 * se comparer à une autre.
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne passe jamais tout seul.** Aucun « passer automatiquement si rien n'est jouable » : ce
 *    serait le Smart Pass réécrit dans le navigateur, là où c'est une règle (338.1.b) ;
 *  - **il ne repeint pas le plateau.** La réponse de `POST /action` porte une projection complète ;
 *    s'en servir donnerait deux sérialisations du même plateau dont une seule serait éprouvée.
 *    `GET /state` reste le seul chemin, et c'est `resume()` qui l'emprunte ;
 *  - **le BOUTON ne porte pas de puce `.rb-ruleref`.** Décision de Raulnet reprise de l'ancien
 *    bandeau : la puce reste là où le MOMENT se discute, et « quand ai-je le droit de finir mon
 *    tour ? » est une question que le libellé ferme. Le numéro reste au survol. Le **bandeau**, lui,
 *    en porte une : c'est précisément un moment qui se discute (309.1.a) ;
 *  - **il n'écrit aucun `keydown`.** C'est un `<button>` : Entrée et Espace l'activent déjà, et un
 *    gestionnaire par-dessus ferait partir le geste **deux fois** sur Entrée.
 */

import { Outcome } from './api.js';
import { awaitingLine, seatName } from './translate.js';
import { span } from './cards.js';

/**
 * L'identifiant de la 305 — `RiftboundTurnEngine::PASS`.
 *
 * Exporté pour que le test unitaire le lise plutôt que de le recopier : une constante recopiée dans
 * son propre test ne prouve que sa propre existence.
 */
export const END_TURN = 'pass';

/**
 * L'identifiant de la passe de Priority — `ChainProcess::PASS_PRIORITY`, sous-tranche 5.4.
 *
 * **Distinct de `END_TURN` et il doit le rester** : 339 rend la parole sur la Chain, 305 finit une
 * phase. Les confondre ferait finir un tour au milieu d'une fenêtre de Réactions, ou rendrait la
 * 305 illégale en Main Phase — c'est le défaut que le test des trois identifiants attrape.
 */
export const PASS_PRIORITY = 'chain:pass_priority';

/**
 * L'identifiant de la passe de **Focus** — `RiftboundTurnActions::PASS_FOCUS`, tranche 6.
 *
 * **Distinct des deux autres et il doit le rester** : la 347.2 fait tourner le Focus et la 347.2.a
 * compte ses tours pour fermer la fenêtre du Showdown. Envoyer `chain:pass_priority` à sa place
 * rendrait la parole sans jamais fermer le Showdown — un moteur qui tourne et un joueur qui
 * recommence. C'est le défaut que le test des trois identifiants attrape.
 */
export const PASS_FOCUS = 'showdown:pass_focus';

/**
 * Ce que le bandeau d'alerte annonce quand la fenêtre s'ouvre sur le spectateur.
 *
 * UX §39 et RFT-UX-008 : « impossible à rater ». Le composant est `.rb-bd-turn__alert`, écrit par
 * la **task-12** dans `rb-bd-chain.css` et resté sans producteur depuis la suppression du JS — 5.4
 * est ce producteur. Une seule ligne de CSS lui manquait, constatée en le rendant : son conteneur
 * n'avait pas `flex-wrap`, donc « sa propre ligne, pleine largeur » n'était vrai contre aucun
 * bandeau (`rb-bd-chain.css`).
 */
export const ALERT = 'Vous pouvez réagir';

/**
 * Les trois verbes, clefés par le `kind` de l'attente — et **fermés**, comme tout vocabulaire de ce
 * dossier. Un genre absent de cette table éteint le bouton plutôt que d'inventer un geste.
 *
 * Le `title` cite la règle du GESTE et non celle de l'attente, et les deux diffèrent dans la
 * fenêtre : le serveur sert `309.1.a` (« pourquoi on te demande ») quand ce que le bouton fait est
 * la 339 (« ce que passer produit »). Le bandeau porte la première, ce bouton la seconde.
 *
 * <a id="les-libelles"></a>
 * **Les deux libellés sont en FRANÇAIS, et c'est un écart assumé** repris de l'ancien bandeau, qui
 * écrivait `End Turn` au nom de RFT-UX-015 — « les termes du jeu en anglais, la phrase qui les
 * entoure en français ». La règle vaut toujours et ne s'applique ni à l'un ni à l'autre : le
 * règlement ne connaît ni « End Turn » ni « Pass Priority », il dit *pass* (305) et *pass Priority*
 * (339). Aucun terme de jeu n'est donc remplacé par du vocabulaire de moteur — c'est la phrase qui
 * entoure, et le reste du chrome est déjà en français (« Tour suivant », « Garder cette main »).
 */
const VERBS = {
    /**
     * 410.1 — la Main Phase attend le joueur actif. Le titre annonce la CONSÉQUENCE plutôt que le
     * geste : finir sa phase principale, c'est finir son tour, et c'est la seule chose qu'un joueur
     * ait besoin de savoir avant de cliquer.
     */
    discretionary: {
        actionId: END_TURN,
        label: 'Fin de tour',
        title: '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.',
    },
    /**
     * 309.1.a — la fenêtre de la 359.3.c. « Passer » et pas « Ne rien faire » : la 338.1.b est un
     * geste, il se consigne (`session_decisions`), et il fait avancer la 339.1 d'une passe.
     *
     * `alert` est ici et pas dans un `if` de `turnAction()` : le bandeau appartient au **moment**,
     * donc il se déclare avec le verbe de ce moment. Un genre qui l'obtiendrait un jour l'obtiendra
     * en posant ce drapeau, sans qu'aucune condition n'ait à nommer un `kind` une seconde fois.
     */
    reaction: {
        actionId: PASS_PRIORITY,
        label: 'Passer',
        title: '339 — passer Priority : rendre la parole sans rien jouer. Quand tous ont passé, la Chain résout.',
        alert: true,
    },
    /**
     * 347 — le Showdown attend le siège qui détient le **Focus** (308.1.a). Le libellé le nomme
     * plutôt que de dire « Passer » tout court : c'est le mot que la 347.2 emploie, et c'est ce qui
     * distingue ce geste des deux autres pour un joueur qui vient d'en voir un des deux.
     *
     * **Aucun bandeau**, à la différence de la fenêtre de Réactions : `.rb-bd-turn__alert` annonce
     * « tu as une réponse » (309.1.a), et le thème a déjà pour ce moment-ci son propre repère —
     * `data-state="showdown …"` sur le plateau et la bande du bandeau (`translate.js`
     * `stateBand()`). En poser un second dirait deux fois la même chose.
     */
    showdown: {
        actionId: PASS_FOCUS,
        label: 'Passer le Focus',
        title: '347.2 — passer le Focus : le rendre sans rien jouer. Quand tous l’ont passé, le Showdown se ferme.',
    },
};

/** Le libellé du bouton ÉTEINT — celui de la 305, qui est ce qu'il redeviendra le plus souvent. */
const IDLE_LABEL = VERBS.discretionary.label;

/**
 * Le bouton est-il offert, que dit-il, et le bandeau s'allume-t-il ?
 *
 * **Deux conditions, et la seconde n'est pas déductible** — c'est le même contrat que
 * `mulliganTarget()` : le `kind` dit *quoi*, `awaiting.seat` dit *à qui*, et `viewerSeat` dit qui
 * regarde. Il est **servi** par le serveur plutôt que deviné, parce qu'une déduction qui marche par
 * coïncidence (« le joueur du tour ») casse au premier moment où la Priority passe à l'adversaire
 * pendant votre tour (312.2.d) — et c'est précisément ce que la ligne d'attente existe pour rendre
 * lisible. La fenêtre de Réactions est ce moment-là, désormais atteignable.
 *
 * Le titre du bouton éteint est **la ligne d'attente elle-même**, avec sa règle entre parenthèses :
 * « attend siège 1 — mulligan (117) ». Deux formulations du même fait se contrediraient un jour, et
 * un joueur qui survole un bouton mort mérite la phrase exacte que l'écran affiche déjà juste à
 * côté — pas une paraphrase.
 *
 * **`alert` n'est posé que pour le siège attendu**, jamais pour l'adversaire de la fenêtre : son
 * information à lui est « qui a Priority », et la ligne d'attente la porte déjà. Sa règle vient de
 * `awaiting.rule` et n'est pas une constante d'ici — c'est le serveur qui dit de quoi il parle.
 *
 * Le signalement d'un `kind` inconnu est **muet ici**, et par calcul : `awaitingLine()` le crie
 * déjà pour le même état depuis le chrome, et le hurler une seconde fois par état ferait deux
 * lignes de console pour un seul défaut.
 *
 * @param   {?object} projection la projection de `GET /state`
 * @returns {{enabled: boolean, actionId: ?string, label: string, title: string, alert: ?{text: string, rule: ?string}}}
 */
export function turnAction(projection) {
    const awaiting = projection?.awaiting ?? null;
    const mine = typeof awaiting?.seat === 'number' && awaiting.seat === projection?.viewerSeat;
    // `Object.hasOwn` et pas un `??` : `VERBS['constructor']` rendrait une fonction, donc un `kind`
    // servi sous ce nom offrirait un bouton sans identifiant. Le vocabulaire est fermé (`AwaitingKind`).
    const verb = mine && typeof awaiting.kind === 'string' && Object.hasOwn(VERBS, awaiting.kind)
        ? VERBS[awaiting.kind]
        : null;

    if (verb !== null) {
        return {
            enabled: true,
            actionId: verb.actionId,
            label: verb.label,
            title: verb.title,
            alert: verb.alert === true ? { text: ALERT, rule: awaiting.rule ?? null } : null,
        };
    }

    const line = awaitingLine(awaiting, (index) => seatName(projection?.seats, index), { warn: () => {} });

    return {
        enabled: false,
        actionId: null,
        label: IDLE_LABEL,
        title: line.rule ? `${line.text} (${line.rule})` : line.text,
        alert: null,
    };
}

/**
 * La zone d'action principale du bandeau — un bouton, et le bandeau d'alerte au-dessus de lui.
 *
 * UX §41 fixe sa place : toujours au même endroit, « pour éviter au Player de rechercher
 * constamment l'action permettant de continuer ». Il est donc **toujours présent** et jamais
 * retiré : un bouton qui disparaîtrait ferait chercher où il est passé, là qu'un bouton éteint dit
 * *pourquoi* il ne peut rien — c'est ce que porte son `title`. Le bandeau, lui, **apparaît et
 * disparaît** : il annonce un moment, et un moment qui ne dure plus n'a rien à annoncer.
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
     * @param {Function} options.notice  ce qu'il fait d'un refus : la pile de toasts l'affiche, et
     *                                   elle seule (§14.2, `toast.js`)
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
        /* Le bandeau d'alerte, créé une fois lui aussi et attaché seulement quand il a quelque chose
           à dire — son contenu change (la règle vient du serveur), donc il est réécrit à chaque
           rendu où il est posé. */
        this.alert = null;
        /* L'identifiant que le clic enverra, retenu au rendu : le bouton a deux verbes, donc
           l'action ne peut plus être une constante lue à l'envoi. */
        this.action = null;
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

    /**
     * L'état du bouton d'après la projection retenue — offert ou éteint, avec quel verbe, et le
     * bandeau au-dessus si la fenêtre est ouverte sur ce siège.
     */
    apply() {
        const { enabled, actionId, label, title, alert } = turnAction(this.last);

        this.action = actionId;
        this.button.disabled = !enabled;
        this.button.title = title;
        this.button.textContent = label;

        this.banner(alert);
    }

    /**
     * Le bandeau `.rb-bd-turn__alert` — posé **avant** le bouton, donc au-dessus de lui.
     *
     * Il est retiré plutôt que masqué : `hidden` sur un enfant de flex laisserait le `gap` du
     * bandeau, donc un blanc que rien n'explique. Et il est réécrit à chaque pose parce que sa puce
     * porte la règle **servie** (`awaiting.rule`), qui n'est pas une constante de ce module.
     *
     * @param {?{text: string, rule: ?string}} alert
     */
    banner(alert) {
        if (alert === null) {
            this.alert?.remove();

            return;
        }

        if (this.alert === null) {
            this.alert = document.createElement('p');
            // `<p>` et non `<div>` : `rb-bd-chain.css` lève pour lui la borne à 32ch que
            // `rb-bd-turn.css` pose sur les paragraphes du bandeau (`max-width: none`).
            this.alert.className = 'rb-bd-turn__alert mb-0';
            this.alert.dataset.reactionAlert = '';
        }

        this.alert.replaceChildren(alert.text);
        if (alert.rule) {
            this.alert.append(' ', span('rb-ruleref', alert.rule));
        }

        this.host.insertBefore(this.alert, this.button);
    }

    create() {
        const node = document.createElement('button');
        node.type = 'button';
        // Les classes de l'ancien bandeau : `.rb-bd-turn` habille déjà ses boutons, et le thème
        // fait de `--rb-primary` l'accent d'ACTION. Aucun CSS neuf pour cette tranche.
        node.className = 'btn btn-primary btn-sm';
        // Le crochet garde son nom de la tranche 3, et c'est délibéré : c'est celui du CONTRÔLE
        // unique de la zone d'action principale, que quatre parcours nomment déjà. Le renommer
        // ferait cinq fichiers touchés pour un nœud qui n'a pas changé de place ni de rôle — seul
        // son verbe change, et `turnAction()` est ce qui le dit.
        node.dataset.endTurn = '';
        node.textContent = IDLE_LABEL;
        node.addEventListener('click', () => this.submit());

        return node;
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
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
        if (this.action === null) {
            return undefined;
        }

        this.button.disabled = true;

        const result = await this.channel.action(this.host.dataset.actionUrl, this.seq, this.action);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme dans la boucle de pas et
            // dans la modale : ce n'est pas un refus, et `resume()` relit.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : la pile de toasts l'affiche, avec le code fermé et la règle. Elle
            // est atteignable ici — contrairement au Mulligan, aucune modale ne la recouvre.
            this.notify(result);
        }

        return this.apply();
    }
}

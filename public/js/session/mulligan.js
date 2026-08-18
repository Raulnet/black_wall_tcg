/*
 * LE MULLIGAN (117) — la première décision d'une partie, et le premier GESTE que ce dossier envoie.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** La tranche 1 ne faisait que la première moitié ; celle-ci ouvre la seconde, et
 * c'est précisément l'endroit où l'ancien écran avait dérapé. Ce module :
 *
 *  - **ne lit pas `legalActions`** — pas une ligne d'ici ne le nomme. L'ancien module y *cherchait*
 *    l'action correspondant à sa sélection, ce qui était une bonne intention avec une conséquence
 *    fâcheuse : le bouton se désactivait tout seul dès que la sélection sortait de l'énumération,
 *    donc le refus du moteur n'était jamais atteint et le joueur ne lisait jamais **pourquoi** ;
 *  - **n'applique AUCUN plafond.** 117.1 dit « up to two cards » et c'est une règle, donc c'est au
 *    moteur de la tenir. Marquer trois cartes est possible ici, l'envoi est possible, et le `422`
 *    qui revient s'affiche **dans la modale** avec son code fermé et son numéro de règle. L'ancien
 *    module refusait la troisième carte **en silence** (`if (aside.size < MAX_SET_ASIDE)`) : une
 *    règle du jeu recopiée dans le navigateur, et un geste qui ne fait rien sans dire pourquoi ;
 *  - **ne cherche pas d'identifiant : il en COMPOSE un**, dans la grammaire canonique du moteur
 *    (`declaredId()`). Ce n'est pas un revirement du point précédent — voir son docblock.
 *
 * <a id="ce-quon-affiche-vient-du-serveur"></a>
 * ## Le plafond est AFFICHÉ, et il est SERVI
 *
 * `projection.awaiting` porte `min` et `max` quand le `kind` vaut `mulligan` — le moteur les sert
 * depuis que la 117 a un producteur, et aucun écran ne les avait jamais lus. Le compteur
 * « n / 2 » vient donc de là, et jamais d'une constante de ce fichier : imprimer le nombre que le
 * moteur annonce n'est pas appliquer la règle, c'est la citer. Un `max` absent fait tomber le
 * compteur sur le seul compte — un aveu, pas un `2` inventé.
 *
 * ## Ce qu'il ne rend pas non plus
 *
 * Pas de `data-card-preview` sur les quatre cartes : l'attribut ouvrirait la fiche au clic
 * (`card-modal.js` délègue depuis `document`), c'est-à-dire au clic même qui écarte une carte. Deux
 * réponses à un geste, dont une seule est voulue.
 *
 * Aucun gestionnaire de touche non plus, et c'est un choix : ce sont des `<button>`, donc Entrée et
 * Espace les activent déjà. Écrire un `keydown` par-dessus ferait partir le geste **deux fois** sur
 * Entrée. L'état d'une carte se lit dans `aria-pressed`, jamais dans sa seule apparence (§17).
 */

import { Outcome } from './api.js';
import { image, span } from './cards.js';

/**
 * Le rail d'étapes de §12.11 — la mise en place, chaque étape avec **son** numéro de règle.
 *
 * Il est **constant et non dérivé**, ce qui n'est pas une entorse au principe : cette modale ne
 * s'ouvre que sur la 117, et un montage s'arrête toujours à la 116 (`RiftboundGameSetup`). Les sept
 * premières lignes décrivent donc ce qui vient d'avoir lieu, la huitième ce qui suivra, et aucune
 * ne prétend lire l'état — il n'y a rien à en dériver et donc rien qui puisse diverger.
 *
 * Une mise en place qui ne dit pas d'où vient chaque étape est une mise en place qu'on ne peut pas
 * vérifier, et c'est le moment précis où une erreur se fige pour toute la partie.
 */
const STEPS = [
    { rule: '101', label: 'Légalité' },
    { rule: '111-112', label: 'Legend' },
    { rule: '485.5', label: 'Battlefield' },
    { rule: '114', label: 'Mélanges' },
    { rule: '115', label: 'Ordre' },
    { rule: '116', label: 'Pioche 4' },
    { rule: '117', label: 'Mulligan', choice: true },
    { rule: '118', label: 'Début' },
];

/**
 * L'identifiant canonique d'une mise à l'écart — `declared:none`, `declared:0`, `declared:1,3`.
 *
 * <a id="composer-nest-pas-decider"></a>
 * ## Composer n'est pas décider, et la nuance a une conséquence visible
 *
 * L'ancien module **cherchait** l'action dans `legalActions` plutôt que de la construire, sous une
 * raison qui se tient : construire `declared:0,2` à la main est une forme d'accord avec le serveur,
 * et un accord peut se rompre. Mais chercher, c'est **filtrer** : une sélection hors de
 * l'énumération ne trouvait rien, le bouton s'éteignait, et 117.1 finissait appliquée dans le
 * navigateur par la bande. Le nouveau contrat inverse la charge — le front compose et envoie, le
 * moteur accepte ou refuse en nommant sa règle.
 *
 * Ce qui reste vrai de l'ancienne prudence tient dans une phrase : la grammaire est celle du
 * moteur, pas une invention d'ici. `RiftboundMulliganActions::idFor()` délègue à
 * `DeclaredMulliganPolicy::name()`, qui écrit `declared:` puis les positions jointes par des
 * virgules, ou `declared:none` quand il n'y en a aucune. Un humain produit donc **la même trace
 * qu'une machine**, ce qui est tout l'intérêt : une partie mesurée doit pouvoir nommer la stratégie
 * qui l'a jouée.
 *
 * ## Trois choses que cette fonction fait, et qui ne sont pas des règles
 *
 *  1. **elle trie par ordre croissant** — `[3,1]` rend `declared:1,3`. `forHandSize()` énumère dans
 *     cet ordre-là, donc `declared:3,1` désignerait la même main sans jamais figurer dans la liste :
 *     un refus qui ne parlerait que de l'ordre des clics ;
 *  2. **elle dédoublonne** — la sélection est un `Set`, donc le cas ne se produit pas depuis
 *     l'écran ; le tenir ici est ce qui empêche `declared:1,1` d'exister par un autre appelant ;
 *  3. **elle REFUSE ce qui n'est pas un entier**, bruyamment. Ce n'est pas 117.1 appliquée par la
 *     petite porte : « une position est un entier » est la grammaire de l'identifiant, pas une
 *     borne du jeu. Une valeur non entière ne peut venir que d'un défaut de ce fichier — jamais d'un
 *     joueur — et composer `declared:NaN` l'enverrait au serveur sous la forme d'un refus dont
 *     personne ne saurait qu'il vient d'ici.
 *
 * @param   {Iterable<number>} positions les positions en main, dans n'importe quel ordre
 * @returns {string}
 */
export function declaredId(positions) {
    const sorted = [...new Set(positions)].sort((a, b) => a - b);

    for (const position of sorted) {
        if (!Number.isInteger(position) || position < 0) {
            throw new TypeError(`Position de main invalide : ${String(position)} (defaut de session/mulligan.js).`);
        }
    }

    return sorted.length === 0 ? 'declared:none' : `declared:${sorted.join(',')}`;
}

/**
 * À qui cette modale s'adresse — ou `null` quand elle n'a rien à faire à l'écran.
 *
 * Elle est branchée sur `awaiting`, et sur rien d'autre. C'est §12.12 pris au mot : un écran qui
 * déduirait « le mulligan est en cours » de « les deux mains font quatre cartes » se tromperait dès
 * le premier tour, la 117.2 remettant la main à quatre.
 *
 * **Deux conditions, et la seconde n'est pas déductible.** Le `kind` dit *quoi*, `awaiting.seat` dit
 * *à qui*, et `viewerSeat` dit qui regarde — servi par le serveur plutôt que deviné, parce qu'une
 * déduction qui marche par coïncidence (« le seul siège dont `hand` n'est pas nul ») casse quand le
 * masquage bouge. Un spectateur, l'adversaire, ou une partie CPU contre CPU passent donc tous par
 * `null` : on ne décide pas à la place d'un autre siège, et le moteur refuserait de toute façon.
 *
 * **Une main manquante LÈVE**, plutôt que d'ouvrir une modale vide. Le siège attendu est le nôtre :
 * la projection décrit sa main par contrat (108.7, 128 — `RiftboundSessionProjection::seat()`), donc
 * son absence est une incohérence de masquage et pas un cas de bord. Le dire fort vaut mieux qu'un
 * panneau sans cartes, que personne ne saurait relier à sa cause.
 *
 * @param   {?object} projection
 * @returns {?{seat: object, max: ?number}}
 */
export function mulliganTarget(projection) {
    const awaiting = projection?.awaiting ?? null;
    if (awaiting?.kind !== 'mulligan' || typeof awaiting.seat !== 'number') {
        return null;
    }

    if (awaiting.seat !== projection.viewerSeat) {
        return null;
    }

    const seat = (projection.seats ?? []).find((candidate) => candidate.index === awaiting.seat) ?? null;
    if (!Array.isArray(seat?.hand)) {
        throw new Error('Le siège attendu est le vôtre, mais sa main n’est pas dans la projection.');
    }

    return { seat, max: typeof awaiting.max === 'number' ? awaiting.max : null };
}

export class MulliganModal {
    /**
     * @param {HTMLElement} host   `[data-mulligan]`, servi vide par le gabarit, avec sa
     *                             `data-action-url` — une route se construit avec `path()`, jamais
     *                             en concaténant une chaîne côté navigateur
     * @param {object}      channel le canal de Commands d'`api.js` : **le seul chemin HTTP** de cet
     *                             écran, donc le seul endroit où vit le garde du double envoi
     * @param {Function}    resume  ce que l'écran fait d'une décision acceptée — relire l'état et
     *                             redemander des pas. Ce module ne repeint pas le plateau : la
     *                             réponse de `POST /action` porte bien une projection, et s'en
     *                             servir donnerait deux sérialisations du même plateau dont une
     *                             seule serait éprouvée
     */
    constructor(host, { channel, resume }) {
        this.host = host;
        this.channel = channel;
        this.resume = resume;
        /* La sélection, par position en main. Un `Set` : deux clics sur la même carte l'ajoutent
           puis la retirent, et rien ne peut la compter deux fois. */
        this.aside = new Set();
        /* Le rang et le siège de la décision en cours. Sans lui, un mulligan enchaîné garderait les
           positions cochées du précédent — qui désignent d'autres cartes. */
        this.key = null;
        /* Le rang de l'état qu'on a sous les yeux, retenu au rendu. Il part avec la Command, et
           c'est lui qui rend un `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
    }

    /**
     * Ouvrir, refermer, ou redessiner — d'après la projection du dernier état, et rien d'autre.
     *
     * Appelée à **chaque** état rendu, comme le plateau et le chrome : une seule source, un seul
     * moment. Un module qui s'ouvrirait sur un événement à lui finirait par montrer une décision
     * que l'état ne demande plus.
     *
     * @param {{seed?: number, projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const target = mulliganTarget(projection);

        if (target === null) {
            return this.close();
        }

        const key = `${projection.seq}:${target.seat.index}`;
        if (this.key !== key) {
            this.key = key;
            this.aside = new Set();
        }
        this.seq = projection.seq;

        this.host.hidden = false;
        this.host.replaceChildren(this.panel(data, target));
        // Le focus entre dans la modale : au clavier, la décision doit être atteignable sans avoir
        // à parcourir tout le plateau qu'elle recouvre.
        this.host.querySelector('.rb-hand__card')?.focus();
    }

    /** Refermer, et **oublier** — la sélection d'une décision passée ne désigne plus rien. */
    close() {
        this.host.hidden = true;
        this.host.replaceChildren();
        this.key = null;
        this.seq = null;
        this.aside = new Set();
    }

    /* ---- Le panneau ---------------------------------------------------------- */

    panel(data, target) {
        const overlay = document.createElement('div');
        overlay.className = 'rb-setup';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Mulligan');

        const panel = document.createElement('div');
        panel.className = 'rb-setup__panel';
        panel.append(steps(), head(), lead(), this.hand(target), seed(data), this.foot(target), notice());
        overlay.append(panel);

        return overlay;
    }

    hand(target) {
        const node = document.createElement('div');
        node.className = 'rb-hand mb-4';
        node.append(...target.seat.hand.map((card) => this.cardButton(card, target)));

        return node;
    }

    /**
     * Une carte de la main, **cliquable et rien de plus**.
     *
     * `aria-pressed` porte l'état — c'est un bouton à bascule, pas une case à cocher : on marque ce
     * qu'on écarte, la carte reste sur la table (117.1 dit *set aside*, jamais *discard*).
     *
     * Le redessin est **ciblé** et non un repaint du panneau : réécrire la modale à chaque clic
     * perdrait le focus sur la carte qu'on vient de marquer, ce qui rend la sélection au clavier
     * inutilisable au deuxième geste.
     */
    cardButton(card, target) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rb-hand__card';
        button.dataset.position = String(card.position);
        button.dataset.cardId = card.cardId;
        button.setAttribute('aria-pressed', 'false');

        // La MÊME fabrique que le plateau : `draggable = false` y est posé une fois pour tout
        // l'écran (`cards.js` `#draggable-false`). Sans elle, saisir une carte démarre le drag
        // NATIF de son illustration — un fantôme sous la souris pour un geste que personne
        // n'écoute, ce que Raulnet a diagnostiqué en navigateur le 2026-08-16.
        button.append(image(card.cardId), span('rb-draw__cap d-block mt-1', card.name ?? card.cardId));

        button.addEventListener('click', () => {
            if (this.aside.has(card.position)) {
                this.aside.delete(card.position);
            } else {
                // AUCUN plafond. 117.1 est une règle, donc elle est au moteur — voir l'en-tête.
                this.aside.add(card.position);
            }

            const picked = this.aside.has(card.position);
            button.classList.toggle('is-set-aside', picked);
            button.setAttribute('aria-pressed', String(picked));
            this.refreshFoot(target);
        });

        return button;
    }

    /**
     * Les deux gestes de la 117, et le compteur.
     *
     * **Deux boutons parce que ce sont deux réponses**, pas un bouton et une nuance : garder sa main
     * est une décision (`declared:none`), pas une abstention — 117.1 dit « up to two », donc zéro
     * est une réponse, et c'est ce que `awaiting.min` sert à 0.
     *
     * Le second est éteint tant que rien n'est marqué, et **ce n'est pas une légalité** : à
     * sélection vide il enverrait exactement ce qu'envoie le premier, et offrir la même Command sous
     * deux noms est un mensonge d'interface. Dès qu'une carte est marquée il est offert, y compris à
     * trois — c'est là que le refus du moteur devient lisible.
     */
    foot(target) {
        const node = document.createElement('div');
        node.className = 'rb-setup__foot';
        node.dataset.mulliganFoot = '';

        const keep = document.createElement('button');
        keep.type = 'button';
        keep.className = 'btn btn-outline-light';
        keep.dataset.mulliganKeep = '';
        keep.textContent = 'Garder cette main';
        keep.addEventListener('click', () => this.submit(declaredId([])));

        const mulligan = document.createElement('button');
        mulligan.type = 'button';
        mulligan.className = 'btn btn-primary';
        mulligan.dataset.mulliganSend = '';
        mulligan.addEventListener('click', () => this.submit(declaredId(this.aside)));

        node.append(keep, mulligan, span('rb-mull__count', ''));
        this.refreshFoot(target, node);

        return node;
    }

    /** Le libellé, l'extinction et le compteur — les trois choses qu'un clic sur une carte change. */
    refreshFoot(target, host = null) {
        const foot = host ?? this.host.querySelector('[data-mulligan-foot]');
        if (foot === null) {
            return;
        }

        const count = this.aside.size;
        const send = foot.querySelector('[data-mulligan-send]');
        if (send !== null) {
            // Le bouton dit ce qui va se passer, jamais « Valider ».
            send.textContent = count === 0 ? 'Mulligan' : `Mulligan de ${count}`;
            send.disabled = count === 0;
        }

        const counter = foot.querySelector('.rb-mull__count');
        if (counter !== null) {
            // Le plafond vient d'`awaiting.max`, servi par le moteur — voir
            // « [ce qu'on affiche vient du serveur](#ce-quon-affiche-vient-du-serveur) ». Il est
            // affiché, jamais appliqué : le compteur passe donc bel et bien à `3 / 2`, et c'est ce
            // qui rend le refus qui suit compréhensible plutôt que surprenant.
            counter.textContent = target.max === null
                ? `${count} écartée${count > 1 ? 's' : ''}`
                : `${count} / ${target.max} écartée${count > 1 ? 's' : ''}`;
            counter.classList.toggle('is-max', target.max !== null && count >= target.max);
        }
    }

    /* ---- L'envoi ------------------------------------------------------------- */

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * **Le refus s'affiche DANS la modale**, et ce n'est pas un choix de confort : `.rb-setup` est un
     * `position: fixed; inset: 0; z-index: 1080` qui recouvre la page entière. La boîte du gabarit
     * (`[data-board-error]`, dans le flux) était derrière l'overlay, et un `422` écrit là était un
     * refus que personne ne pouvait lire — constaté en montant la tranche.
     *
     * **Le passage aux toasts (§14.2, 2026-08-19) N'A RIEN CHANGÉ ICI, et c'est une décision.** La
     * pile est en `z-index: 1090`, donc elle passerait au-dessus de l'overlay ; ce n'est pas la
     * raison qui compte. Une modale est une décision de FORME (117) et le refus s'affiche là où on
     * le corrige — le même raisonnement que « validation sur le champ, pas en toast » de §14.2.
     *
     * La modale **reste ouverte et garde ses marques** : un refus ne change aucun état, donc
     * `seq` n'a pas bougé, la clef non plus, et rien n'est redessiné. C'est ce qui permet de
     * corriger sa sélection au lieu de la refaire.
     */
    async submit(actionId) {
        const result = await this.channel.action(this.host.dataset.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted) {
            // Ni fermeture ni repeinture ici : `resume()` relit l'état, et c'est `render()` qui
            // referme parce que la projection n'attend plus ce siège. Une modale qu'on fermerait à
            // la main pourrait se fermer sur une partie qui la redemande.
            return this.resume();
        }

        if (result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme dans la boucle de pas :
            // ce n'est pas un refus. `resume()` relit, et la modale se rouvre sur la bonne décision
            // avec une sélection vide, puisque la clef a changé.
            return this.resume();
        }

        if (result.outcome === Outcome.Dropped) {
            // Une Command est déjà en vol : c'est elle qui rendra la main.
            return undefined;
        }

        return this.notice(result);
    }

    /**
     * Le refus, avec son code fermé et sa règle **à côté** de la phrase.
     *
     * Le code est ce qu'on cherche (dans `RefusalCode`, dans la roadmap), la phrase ce qu'on lit,
     * et le numéro dit *qui* a refusé. Les trois ensemble, comme le toast du plateau.
     */
    notice(result) {
        const box = this.host.querySelector('[data-mulligan-error]');
        if (box === null) {
            return;
        }

        const children = [document.createTextNode(result.message ?? '')];
        if (result.code) {
            children.push(' ', span('rb-label text-body-secondary', `[${result.code}]`));
        }
        if (result.rule) {
            children.push(' ', span('rb-ruleref', result.rule));
        }

        box.replaceChildren(...children);
        box.hidden = false;
    }
}

/* ---- Les morceaux de panneau qui ne dépendent que d'eux-mêmes ---------------- */

function steps() {
    const rail = document.createElement('div');
    rail.className = 'rb-steps';

    // Le rang de la 117 est LU dans la table plutôt que compté à la main : ajouter une étape au
    // rail ne doit pas obliger à retrouver quel indice bascule de « fait » à « en cours ».
    const at = STEPS.findIndex((step) => step.rule === '117');

    for (const [index, step] of STEPS.entries()) {
        const current = index === at;
        const done = index < at;
        const node = document.createElement('div');
        node.className = `rb-step${done ? ' is-done' : ''}${current ? ' is-current' : ''}${step.choice ? ' is-choice' : ''}`;
        node.append(span('rb-step__n', step.rule), span('rb-step__l', step.label));
        rail.append(node);
    }

    return rail;
}

function head() {
    const node = document.createElement('div');
    node.className = 'rb-setup__head';
    const title = document.createElement('h2');
    title.className = 'rb-setup__title';
    title.textContent = 'Mulligan';
    node.append(title);

    return node;
}

/**
 * « Écartée » n'est pas « défaussée », et le texte doit le dire.
 *
 * 117.1 dit *set aside*, 117.3 *Recycle*, et 416.1 met une carte recyclée **au fond du deck**
 * (416.5 : dans un ordre aléatoire quand il y en a deux). Un libellé « défaussées » ferait croire à
 * une perte et changerait la décision — c'est le seul endroit de cet écran où une phrase française
 * porte une règle plutôt qu'un identifiant, et c'est parce qu'elle décrit une **conséquence** que
 * rien à l'écran ne montrera.
 */
function lead() {
    const node = document.createElement('p');
    node.className = 'rb-setup__lead';
    const strong = (content) => {
        const em = document.createElement('strong');
        em.textContent = content;

        return em;
    };

    node.append(
        document.createTextNode('Écartez des cartes de votre main : vous en repiochez autant, puis les écartées sont '),
        strong('Recyclées'),
        document.createTextNode(' — rendues au fond de votre deck, pas défaussées. '),
        span('rb-ruleref', '117.1'),
        document.createTextNode(' '),
        span('rb-ruleref', '117.3'),
        document.createTextNode(' '),
        span('rb-ruleref', '416.5'),
    );

    return node;
}

/**
 * La graine, et elle seule.
 *
 * §12.11 : l'afficher est la promesse de déterminisme du projet **montrée** plutôt qu'affirmée.
 * Aucun compteur global de tirages à côté — `Boardgame` dérive son hasard par opération nommée
 * (`randomizerFor()`), donc un total en republierait un que rien ne calcule.
 */
function seed(data) {
    const node = document.createElement('div');
    node.className = 'rb-seed';
    node.append(
        span('rb-seed__k', 'rngSeed'),
        span('rb-seed__v', String(data?.seed ?? '—')),
        span('', '— la partie est rejouable à l’identique'),
    );

    return node;
}

/** La boîte de refus, servie vide et masquée : elle ne parle que quand le moteur a dit non. */
function notice() {
    const node = document.createElement('div');
    node.className = 'alert alert-danger mt-3 mb-0';
    node.setAttribute('role', 'alert');
    node.dataset.mulliganError = '';
    node.hidden = true;

    return node;
}

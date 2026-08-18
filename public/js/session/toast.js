/*
 * LES TOASTS — le seul composant de cet écran qui PARLE SANS QU'ON LUI DEMANDE.
 *
 * Tout le reste de la vue de partie s'affiche parce qu'on a ouvert un écran ou parce qu'on a fait
 * un geste. Celui-ci s'ouvre tout seul, et c'est de là que découle tout ce qui suit (§14.2).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module ne décide ni d'une légalité ni d'une phrase — la phrase vient d'`api.js`
 * (`REFUSALS`, `TRANSPORT`), le code et la règle viennent du moteur. Il décide **du niveau**, et
 * uniquement d'après la NATURE du résultat : un refus de règle et une panne de transport sont deux
 * erreurs, un `409` n'est rien. Jamais d'après le `RefusalCode`, qui ferait du navigateur un juge.
 *
 * <a id="pourquoi-un-toast"></a>
 * ## Pourquoi ce composant a remplacé la boîte du gabarit
 *
 * Le refus s'affichait dans un `<div class="alert alert-danger m-3" data-board-error>` posé **dans
 * le flux**, sous le bandeau : il ne se superposait à rien, le thème ne lui donnait aucun style, et
 * on le confondait avec la barre de navigation (constaté par Raulnet en partie). Le design a livré
 * le composant le 2026-08-19 — §14.2 et la section 31 du thème. Ce module le **consomme**, il
 * n'invente rien : pas une classe, pas une couleur, pas une règle de style.
 *
 * <a id="persistant"></a>
 * ## Une erreur reste jusqu'à ce qu'on la ferme, et elle survit au rafraîchissement
 *
 * `chrome.notice(null)` effaçait le message au coup suivant, au motif qu'« il décrivait un état
 * qu'on vient de remplacer ». §14.2 décide l'inverse pour une erreur — WCAG 2.1 critère **2.2.1
 * (*Timing Adjustable*)**, « une erreur qui disparaît toute seule est une erreur non lue » — et
 * c'est la spec qui gagne : le message nomme un **refus**, pas un état, et rien ne l'invalide parce
 * que le plateau a bougé. Il n'y a donc aucun effacement automatique dans ce fichier, et il ne doit
 * pas en apparaître un. La fusion `×n` est ce qui empêche la pile de grossir : un joueur qui bute
 * trois fois sur la même règle voit `×3` et non trois lignes.
 *
 * <a id="deux-parties"></a>
 * ## Deux parties, et la frontière est le DOM
 *
 * `LEVELS`, `ICONS`, `levelSpec()`, `toastFor()` et `ToastStack` sont **purs** : aucun accès à
 * `document`, ni à l'import ni à l'appel. C'est ce qui les rend éprouvables par `node:test` sans
 * jsdom (`tests/js/unit/session-toast.test.js`), et ce qui garde les décisions — vocabulaire fermé,
 * fusion, plafond, niveau d'un résultat — hors du placement de nœuds. `Toasts` est la seule classe
 * qui touche au DOM, et elle ne décide de rien : elle rend ce que la pile a décidé.
 */

import { Outcome } from './api.js';

/**
 * Les quatre niveaux : un mot, une durée, un rôle. **Vocabulaire FERMÉ** — un niveau inconnu lève,
 * il ne retombe pas sur `info` (même principe que le `awaiting.kind` de §12.12).
 *
 * La durée n'est pas un réglage de confort : ce qui demande une action à l'utilisateur ne part pas
 * tout seul (WCAG 2.2.1). Un avertissement que personne n'a lu ne se distingue pas d'un
 * avertissement absent, d'où sa persistance à lui aussi. Un succès et une info confirment ou
 * situent : l'utilisateur le sait déjà.
 *
 * `assertive` sur les deux premiers, `polite` sur les deux autres : §12.9 pose que le résumé du
 * plateau est `polite` parce qu'une partie produit beaucoup d'événements. Cette règle n'interdit
 * pas d'interrompre pour un **rejet serveur** — c'est une interruption légitime —, elle interdit de
 * le faire pour ce que le plateau rend déjà.
 */
export const LEVELS = Object.freeze({
    error: Object.freeze({ word: 'Erreur', delay: 0, role: 'alert', live: 'assertive' }),
    warning: Object.freeze({ word: 'Avertissement', delay: 0, role: 'alert', live: 'assertive' }),
    success: Object.freeze({ word: 'Succès', delay: 5000, role: 'status', live: 'polite' }),
    info: Object.freeze({ word: 'Info', delay: 5000, role: 'status', live: 'polite' }),
});

/**
 * Les quatre signes, tracés en un seul chemin, viewBox 24, `currentColor` (§2.4bis).
 *
 * **Quatre silhouettes distinctes et non quatre variantes du même triangle** : le signe doit se
 * reconnaître à 18 px, en balayant la pile, sans lire le mot. Le premier jet de l'épreuve donnait à
 * l'erreur et à l'avertissement le même triangle à point d'exclamation, ce qui annulait exactement
 * le service qu'ils rendent — et le couple rouge/orange est celui qui fusionne en deutéranopie.
 * Toutes angulaires : §5.1 ne tolère aucun arrondi, donc pas de disque.
 */
export const ICONS = Object.freeze({
    error: 'M5 5l14 14M19 5 5 19',                 /* une croix, rien d'autre */
    warning: 'M12 3 2 21h20L12 3Zm0 6v5m0 3v.5',   /* triangle + point d'exclamation */
    success: 'M4 13l5 5L20 6',                     /* coche */
    info: 'M6 4h12M12 4v16M6 20h12',               /* un I capital à empattements */
});

/**
 * Le plafond de la pile.
 *
 * Au-delà de trois, la pile devient un mur qu'on balaie sans lire. C'est le **plus ancien** qui
 * saute — jamais le plus récent, le seul dont l'utilisateur ignore encore le contenu (§14.2).
 */
export const MAX_STACKED = 3;

/**
 * Les propriétés d'un niveau, ou une erreur bruyante.
 *
 * `Object.hasOwn` et pas un simple accès : sans lui, un niveau nommé `constructor` ou `toString`
 * trouverait une valeur héritée d'`Object.prototype` et la table cesserait d'être fermée pour de
 * bon. Le même garde qu'`api.js` pose sur sa table de refus.
 *
 * @param   {string} level
 * @returns {{word: string, delay: number, role: string, live: string}}
 */
export function levelSpec(level) {
    if (typeof level !== 'string' || !Object.hasOwn(LEVELS, level)) {
        throw new Error(`niveau de toast inconnu : ${level}`);
    }

    return LEVELS[level];
}

/**
 * Ce qu'un résultat d'`api.js` doit produire — un toast, ou **rien**.
 *
 * C'est la seule décision de ce module, et elle porte sur l'`outcome` seul : deux des cinq réponses
 * du canal parlent, trois se taisent.
 *
 * | `outcome` | Ce qui s'affiche | Pourquoi |
 * |---|---|---|
 * | `refused` (`422`) | **error** | UX §79 : le rejet serveur d'une action est « le seul cas de jeu qui en mérite un » |
 * | `failed` (`401`, `403`, `404`, `5xx`, réseau) | **error** | quelque chose a échoué, il y a une décision à prendre |
 * | `stale` (`409`) | *rien* | l'écran était en retard, l'état qu'il voit est déjà le bon |
 * | `accepted` | *rien* | c'est le plateau qui rend ce qui vient de se passer |
 * | `dropped` | *rien* | rien n'a été tenté : c'est le garde du double envoi |
 *
 * **Le `409` est le cas à ne pas défaire.** Lui afficher une erreur, c'est signaler un problème qui
 * n'existe pas — et c'est ainsi qu'on apprend à quelqu'un à ignorer les toasts, après quoi celui
 * qui comptait vraiment passera inaperçu (§14.2).
 *
 * Un `outcome` hors du vocabulaire d'`api.js` **lève** : un sixième qui passerait ici sans conduite
 * ferait disparaître un refus en silence, ce qui est le seul défaut que ce composant ne doit jamais
 * avoir.
 *
 * @param   {{outcome: string, code?: ?string, rule?: ?string, message?: string}} result
 * @returns {?{level: string, msg: string, meta: ?string}}
 */
export function toastFor(result) {
    // Les cinq valeurs viennent d'`api.js` et ne sont pas recopiées : deux vocabulaires fermés qui
    // se répondent doivent avoir une seule source, sinon l'un des deux prend du retard en silence.
    const outcome = result?.outcome ?? null;

    if (outcome === Outcome.Accepted || outcome === Outcome.Stale || outcome === Outcome.Dropped) {
        return null;
    }

    if (outcome !== Outcome.Refused && outcome !== Outcome.Failed) {
        throw new Error(`outcome inconnu : ${outcome}`);
    }

    return {
        // Le niveau vient de la NATURE du résultat, jamais du `RefusalCode` : le front ne juge
        // aucune règle, et un refus de règle comme une panne de transport demandent tous deux une
        // décision de la part du joueur.
        level: 'error',
        msg: result.message ?? '',
        meta: metaOf(result),
    };
}

/**
 * La ligne de détail — `[not_in_hand] · 419.1.a`.
 *
 * Le code fermé est affiché **à côté** de la phrase et jamais à sa place : le code est ce qu'on
 * cherche (dans `RefusalCode`, dans la roadmap, dans `riftbound:effects:coverage`), la règle est ce
 * qui a refusé, la phrase est ce qu'on lit. C'est exactement ce que la boîte du gabarit affichait
 * déjà, et la seule chose de son contenu qui avait à survivre.
 *
 * Du texte et non la puce `.rb-ruleref` : `.rb-toast__meta` est la place que le thème donne à « un
 * détail technique (code d'erreur, route, `seq`) », en mono et en retrait, et c'est la forme que
 * l'épreuve emploie. Une puce dans une ligne mono ajouterait un composant là où le thème en a déjà
 * posé un.
 *
 * `null` quand il n'y a ni code ni règle — une panne réseau n'en a aucun, et `[null] · null` serait
 * pire que rien.
 */
function metaOf(result) {
    const parts = [];

    if (result.code) {
        parts.push(`[${result.code}]`);
    }
    if (result.rule) {
        parts.push(result.rule);
    }

    return parts.length === 0 ? null : parts.join(' · ');
}

/**
 * La pile, **sans un nœud du DOM** : ce qu'elle porte est ce qui se décide.
 *
 * Elle existe séparément de `Toasts` pour que la fusion et le plafond — les deux seules règles de
 * ce composant qui ne se voient pas dans le CSS — soient éprouvables sans navigateur.
 */
export class ToastStack {
    constructor(max = MAX_STACKED) {
        this.max = max;
        /** @type {Array<{level: string, msg: string, meta: ?string, count: number}>} */
        this.entries = [];
    }

    /**
     * Ajoute — ou **fusionne**.
     *
     * La fusion se fait sur `niveau + texte identiques` : cinq toasts qui disent la même chose
     * disent moins qu'un seul qui dit `×5`. Deux règles différentes produisent deux phrases
     * différentes, donc deux lignes — le compteur ne rassemble jamais des refus distincts.
     *
     * @param   {string}  level
     * @param   {string}  msg
     * @param   {?string} meta
     * @returns {{entry: object, merged: boolean, evicted: Array<object>}}
     */
    push(level, msg, meta = null) {
        levelSpec(level);

        const twin = this.entries.find((entry) => entry.level === level && entry.msg === msg);
        if (twin) {
            twin.count += 1;

            // Une fusion n'ajoute aucune ligne, donc elle ne peut rien faire sortir : le plafond
            // n'est même pas consulté.
            return { entry: twin, merged: true, evicted: [] };
        }

        const entry = { level, msg, meta, count: 1 };
        this.entries.push(entry);

        const evicted = [];
        while (this.entries.length > this.max) {
            evicted.push(this.entries.shift());
        }

        return { entry, merged: false, evicted };
    }

    /**
     * Retire une entrée. `false` si elle n'y était plus — le clic sur la croix et l'expiration du
     * minuteur peuvent tomber ensemble, et le second ne doit pas emporter le voisin.
     */
    remove(entry) {
        const index = this.entries.indexOf(entry);
        if (index === -1) {
            return false;
        }

        this.entries.splice(index, 1);

        return true;
    }
}

/**
 * La pile RENDUE — la seule classe de ce fichier qui touche au DOM.
 *
 * Elle est liée à l'hôte `[data-toasts]` du gabarit et construit le balisage de l'épreuve
 * `/design/toast.html` **à la lettre**. Elle ne trie jamais : le plus récent est en bas parce que
 * le thème pose `flex-direction: column-reverse` sur `.rb-toasts`, donc ce module **ajoute** et
 * laisse le CSS ordonner.
 */
export class Toasts {
    /**
     * @param {?HTMLElement} host `[data-toasts]`. `null` est toléré — un écran qui n'aurait pas
     *        l'hôte ne doit pas casser le geste qu'il porte, il doit se taire.
     */
    constructor(host) {
        this.host = host ?? null;
        this.stack = new ToastStack();
        /** @type {Map<object, HTMLElement>} */
        this.nodes = new Map();
        /** @type {Map<object, number>} */
        this.timers = new Map();
    }

    /** Le seul niveau que ce correctif branche : le rejet serveur d'une action (UX §79). */
    error(message, meta = null) {
        return this.show('error', message, meta);
    }

    /*
     * Les trois autres sont ÉCRITS ET SANS PRODUCTEUR aujourd'hui, comme les `AwaitingKind` que le
     * moteur ne sert pas encore : le vocabulaire est fermé et complet côté design, les écrire coûte
     * trois lignes, et un producteur futur les trouvera. Aucun n'est appelé — pas de « tour joué »
     * en succès, pas de « la partie est finie » en info : ce sont des événements de jeu, et le
     * plateau comme le journal les rendent déjà (§14.2, « ce qui n'est PAS un toast »).
     */
    warning(message, meta = null) {
        return this.show('warning', message, meta);
    }

    success(message, meta = null) {
        return this.show('success', message, meta);
    }

    info(message, meta = null) {
        return this.show('info', message, meta);
    }

    /**
     * Ce qu'un résultat d'`api.js` produit — souvent rien. C'est le seul point d'entrée que les
     * crochets de `main.js` emploient.
     *
     * @param   {{outcome: string}} result
     * @returns {?HTMLElement}
     */
    fromResult(result) {
        const toast = toastFor(result);

        return toast === null ? null : this.show(toast.level, toast.msg, toast.meta);
    }

    /**
     * @param   {string}  level
     * @param   {string}  message
     * @param   {?string} meta
     * @returns {?HTMLElement}
     */
    show(level, message, meta = null) {
        if (this.host === null) {
            // Le vocabulaire reste vérifié même sans hôte : un niveau inconnu doit lever ici comme
            // ailleurs, sinon un écran sans pile deviendrait celui où l'on peut écrire n'importe
            // quoi.
            levelSpec(level);

            return null;
        }

        const { entry, merged, evicted } = this.stack.push(level, message, meta);

        for (const gone of evicted) {
            this.detach(gone);
        }

        if (merged) {
            this.recount(entry);

            return this.nodes.get(entry) ?? null;
        }

        const node = this.build(entry);
        this.nodes.set(entry, node);
        this.host.appendChild(node);
        this.arm(entry, levelSpec(level).delay);

        return node;
    }

    /** Ferme un toast : le minuteur s'arrête avec lui, sinon il rappellerait un nœud détaché. */
    dismiss(entry) {
        if (!this.stack.remove(entry)) {
            return;
        }

        this.detach(entry);
    }

    detach(entry) {
        window.clearTimeout(this.timers.get(entry));
        this.timers.delete(entry);
        this.nodes.get(entry)?.remove();
        this.nodes.delete(entry);
    }

    /**
     * Le compteur `×n`, posé **avant la croix** — il appartient à la ligne de titre, comme dans
     * l'épreuve. Il n'apparaît qu'à partir de deux : `×1` serait du bruit.
     */
    recount(entry) {
        const node = this.nodes.get(entry);
        if (!node) {
            return;
        }

        let count = node.querySelector('.rb-toast__count');
        if (!count) {
            count = document.createElement('span');
            count.className = 'rb-toast__count';
            node.querySelector('.rb-toast__close').before(count);
        }

        count.dataset.n = String(entry.count);
        count.textContent = `×${entry.count}`;
    }

    /**
     * Le minuteur SUIT la barre : suspendu au survol et au focus, repris ensuite.
     *
     * Le thème met déjà l'animation en `paused` sur `:hover` et `:focus-within`. Sans la même pause
     * côté JS, **la barre promettrait un délai que le minuteur ne tient pas** : elle se figerait à
     * mi-course pendant que le toast disparaît. §14.2 le dit dans ces termes — sans quoi cinq
     * secondes suffisent pour un message court et pas pour un message long, et la longueur du
     * message déciderait de qui a le droit de le lire.
     *
     * Un niveau sans durée (`error`, `warning`) n'arme rien : il attend qu'on le ferme
     * (`#persistant`).
     */
    arm(entry, delay) {
        if (!delay) {
            return;
        }

        const node = this.nodes.get(entry);
        let left = delay;
        let start = Date.now();

        const go = () => this.timers.set(entry, window.setTimeout(() => this.dismiss(entry), left));
        const pause = () => {
            window.clearTimeout(this.timers.get(entry));
            left -= Date.now() - start;
        };
        const resume = () => {
            start = Date.now();
            go();
        };

        node.addEventListener('mouseenter', pause);
        node.addEventListener('focusin', pause);
        node.addEventListener('mouseleave', resume);
        node.addEventListener('focusout', resume);

        go();
    }

    /**
     * Le balisage de l'épreuve, nœud par nœud.
     *
     * `document.createElement` et pas une chaîne : une phrase de refus vient du serveur, et un
     * `innerHTML` concaténé en ferait du balisage. C'est aussi ce que le reste de ce dossier fait
     * (`cards.js`, `chrome.js`, `mulligan.js`), donc le lecteur n'a pas deux styles à tenir.
     */
    build(entry) {
        const spec = levelSpec(entry.level);

        const node = document.createElement('div');
        node.className = `rb-toast rb-toast--${entry.level}`;
        node.setAttribute('role', spec.role);
        node.setAttribute('aria-live', spec.live);
        // Les deux `data-*` de l'épreuve : ils portent l'identité du toast dans le DOM, ce qu'un
        // parcours e2e lit et ce qui rend la pile inspectable sans ouvrir ce fichier.
        node.dataset.level = entry.level;
        node.dataset.msg = entry.msg;

        const band = document.createElement('span');
        band.className = 'rb-toast__band';

        const title = document.createElement('span');
        title.className = 'rb-toast__title';
        title.textContent = spec.word;

        const close = document.createElement('button');
        close.className = 'rb-toast__close';
        close.setAttribute('aria-label', 'Fermer');
        close.textContent = '×';
        close.addEventListener('click', () => this.dismiss(entry));

        const head = document.createElement('div');
        head.className = 'rb-toast__head';
        head.append(icon(entry.level), title, close);

        const message = document.createElement('p');
        message.className = 'rb-toast__msg';
        message.textContent = entry.msg;

        const body = document.createElement('div');
        body.className = 'rb-toast__body';
        body.append(message);

        if (entry.meta) {
            const meta = document.createElement('span');
            meta.className = 'rb-toast__meta';
            meta.textContent = entry.meta;
            body.append(meta);
        }

        node.append(band, head, body);

        // La barre de décompte n'est pas décorative : elle EST la différence visible entre les deux
        // comportements — un toast qui en porte une va partir, un toast qui n'en porte pas attend
        // qu'on le ferme. Elle n'existe donc que pour les niveaux à durée.
        if (spec.delay) {
            const timer = document.createElement('span');
            timer.className = 'rb-toast__timer';
            timer.style.setProperty('--rb-toast-delay', `${spec.delay}ms`);
            node.append(timer);
        }

        return node;
    }
}

/* Le signe, en SVG : `createElementNS` et pas `createElement`, sans quoi le nœud serait un élément
   HTML nommé « svg » que le navigateur ne dessine pas. */
function icon(level) {
    const NS = 'http://www.w3.org/2000/svg';

    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('class', 'rb-toast__icon');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'square');
    // Il double le mot, il ne le remplace pas : le lecteur d'écran lit « Erreur », pas deux fois.
    svg.setAttribute('aria-hidden', 'true');

    const path = document.createElementNS(NS, 'path');
    path.setAttribute('d', ICONS[level]);
    svg.append(path);

    return svg;
}

/*
 * REPRENDRE LA PARTIE PLUS TÔT — le seul geste d'ÉCRITURE de la tranche 8 (task-19).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ici, il n'énumère même pas : `GET /api/sessions/{id}/rollback` rend les points de
 * reprise — le premier état de chaque tour, le courant exclu —, et ce module les affiche.
 *
 * <a id="il-najoute-quun-etat"></a>
 * ## Il n'efface rien, il AJOUTE — et c'est ce que la modale dit en toutes lettres
 *
 * « Revenir au début du tour 4 » n'est pas une suppression des états 5 à 27 : c'est un **28e état**
 * dont le contenu est la copie du quatrième (`.agent/database.md`, décision task-08 « ne rien
 * élaguer »). Le gabarit porte déjà la phrase — « **Rien n'est supprimé** » — et ce module ne la
 * réécrit pas : un joueur qui croirait effacer douze tours n'oserait pas s'en servir, et c'est
 * l'inverse de ce qu'un outil de mise au point doit inspirer.
 *
 * <a id="une-fois-allume"></a>
 * ## Le bouton s'allume une fois, et il ne s'éteint plus
 *
 * Le gabarit sert la commande **éteinte** — « une commande éteinte dit *pas encore*, une commande
 * absente dirait *jamais* » —, donc quelque chose doit l'allumer. Ce module **sonde** la route tant
 * qu'elle ne rend rien, et **cesse** de sonder au premier point trouvé. C'est exact plutôt
 * qu'économe : un point de reprise ne disparaît jamais, puisque rien n'élague les snapshots — la
 * liste ne peut que grandir. Mesuré sur une partie neuve : deux sondages, parce que la route exclut
 * l'état courant et n'a donc rien à rendre tant qu'un second snapshot n'est pas écrit.
 *
 * Ce qui n'est **pas** dérivé ici, et qui aurait été le raccourci tentant : « il y a un point de
 * reprise si `sequence > 0` ». C'est une règle de la route (un `GROUP BY` sur `turn_number`, l'état
 * courant exclu) et la recopier dans le navigateur en ferait une seconde définition — celle qui se
 * trompe le jour où la route change d'avis.
 *
 * <a id="la-liste-a-louverture"></a>
 * ## La liste se relit à CHAQUE ouverture, comme le journal
 *
 * Même doctrine que `journal.js` `#a-louverture` : la fraîcheur ne compte qu'au moment où on
 * regarde, et rafraîchir dans la boucle d'état ferait une requête par pas de moteur. La modale
 * écoute donc `show.bs.modal`, et ce qu'elle montre est ce que la route dit à cet instant.
 *
 * <a id="apres-la-reprise"></a>
 * ## Après la reprise, l'écran RECHARGE — il n'anime rien
 *
 * `POST /rollback` rend le rang qu'on quitte, celui qu'on reprend, le rang neuf et une projection.
 * Ce module n'en lit **aucun** : il appelle `resume()`, c'est-à-dire la même boucle que tous les
 * autres gestes de ce dossier. Un retour n'a rien à animer — c'est un état de plus, et `GET /state`
 * reste le seul chemin par lequel un état atteint l'écran.
 *
 * **Rejouer les mêmes gestes après un retour redonne les mêmes tirages** (`randomizerFor()` dérive
 * son flux de `(graine, opération, occurrence)` et le compteur voyage *dans* le payload) : c'est ce
 * qui rend l'outil utile plutôt que curieux, et c'est du moteur, pas d'ici.
 */

import { Outcome, readRollbackTargets } from './api.js';

/** Le nom du groupe de boutons radio — un seul point de reprise à la fois. */
const RADIO = 'rollback-target';

/**
 * Ce qu'un point de reprise dit en plus de son tour — vocabulaire **fermé**, servi par la route.
 *
 * `setup` (le rang 0, avant le Mulligan) et `current` (le tour où l'on est) sont deux booléens du
 * payload : ce module les imprime, il ne les déduit pas. « Avant le mulligan » est le seul point
 * dont la reprise change le **statut** de la partie (`rewind_to_setup`), et le dire est ce qui évite
 * qu'on le choisisse par surprise.
 */
const NOTES = [
    { key: 'setup', word: 'avant le mulligan' },
    { key: 'current', word: 'tour courant' },
];

/**
 * La note d'un point de reprise — pure et exportée, parce que c'est du vocabulaire et pas du rendu.
 *
 * @param   {?{setup?: boolean, current?: boolean}} target
 * @returns {string} vide quand il n'y a rien à ajouter au numéro de tour
 */
export function noteFor(target) {
    return NOTES.filter((note) => target?.[note.key] === true).map((note) => note.word).join(' · ');
}

/**
 * Le libellé d'un point de reprise — « Tour 4 », et le rang à côté.
 *
 * Le tour est ce qu'un joueur reconnaît ; le rang de snapshot est ce que la Command envoie. Les
 * deux sont affichés parce que le second est ce qu'un journal cite, et qu'un outil de mise au point
 * doit permettre de rapprocher les deux.
 *
 * @param   {?{turn?: number}} target
 * @returns {string}
 */
export function labelFor(target) {
    return typeof target?.turn === 'number' ? `Tour ${target.turn}` : 'Tour ?';
}

export class Rollback {
    /**
     * @param {?HTMLElement} tools    `[data-tools]`, la colonne d'outils — porte les DEUX routes,
     *                                écrites par `path()` côté serveur
     * @param {?HTMLElement} modal    `#rollback-modal`, la confirmation conservée du gabarit
     * @param {object}   options
     * @param {object}   options.channel le canal de Commands d'`api.js` — **le seul chemin HTTP**,
     *                                   donc le seul garde du double envoi
     * @param {Function} options.resume  ce que l'écran fait d'une reprise acceptée : relire l'état
     * @param {Function} options.notice  ce qu'il fait d'un refus : la pile de toasts (§14.2)
     */
    constructor(tools, modal, { channel, resume, notice }) {
        this.tools = tools ?? null;
        this.modal = modal ?? null;
        this.button = this.tools?.querySelector('[data-rollback-open]') ?? null;
        this.list = this.modal?.querySelector('[data-rollback-list]') ?? null;
        this.summary = this.modal?.querySelector('[data-rollback-summary]') ?? null;
        this.confirm = this.modal?.querySelector('[data-rollback-confirm]') ?? null;
        this.targetsUrl = this.tools?.dataset.targetsUrl ?? null;
        this.rollbackUrl = this.tools?.dataset.rollbackUrl ?? null;
        this.channel = channel;
        this.resume = resume;
        this.notify = notice;
        /* Le rang de l'état qu'on a sous les yeux : il part avec la Command, et c'est lui qui rend
           un `409` possible. Un compteur local ne vieillirait jamais. */
        this.seq = null;
        /* Le point choisi dans la modale, ou `null` — SELECT et COMMIT sont deux temps (UX §95). */
        this.chosen = null;
        /* La route a-t-elle déjà rendu un point ? Voir `#une-fois-allume`. */
        this.armed = false;
    }

    /** Les deux écoutes, posées une seule fois. */
    bind() {
        this.button?.addEventListener('click', () => this.openModal());
        this.modal?.addEventListener('show.bs.modal', () => this.loadTargets());
        this.confirm?.addEventListener('click', () => this.send());
    }

    /**
     * Ce que la boucle d'état lui donne : le rang courant, et un sondage tant que le bouton dort.
     *
     * @param {?{projection?: {seq?: number}}} data
     */
    render(data) {
        this.seq = data?.projection?.seq ?? null;

        if (!this.armed && this.seq !== null) {
            void this.probe();
        }
    }

    /** Un sondage, et un seul de plus tant que la route ne rend rien — voir `#une-fois-allume`. */
    async probe() {
        const targets = await this.targets();

        if (targets.length > 0) {
            this.armed = true;
            if (this.button !== null) {
                this.button.disabled = false;
            }
        }
    }

    /** Bootstrap ouvre la modale ; `show.bs.modal` déclenche la lecture, donc rien à charger ici. */
    openModal() {
        globalThis.bootstrap?.Modal?.getOrCreateInstance(this.modal)?.show();
    }

    /**
     * `GET /rollback` — la liste, ou une liste vide.
     *
     * Un échec passe par la pile de toasts et rend `[]` : le tiroir montre alors « aucun point de
     * reprise », ce qui est faux **et dit à côté** par le message d'erreur. L'inverse — se taire —
     * ferait croire à une partie sans historique.
     */
    async targets() {
        if (this.targetsUrl === null) {
            return [];
        }

        const result = await readRollbackTargets(this.targetsUrl);

        if (result.outcome !== Outcome.Accepted) {
            this.notify(result);

            return [];
        }

        return Array.isArray(result.data?.targets) ? result.data.targets : [];
    }

    /** La liste de la modale, relue à chaque ouverture — voir `#la-liste-a-louverture`. */
    async loadTargets() {
        if (this.list === null) {
            return;
        }

        this.choose(null);

        const targets = await this.targets();

        this.list.replaceChildren(...targets.map((target) => this.entry(target)));

        if (this.summary !== null) {
            this.summary.textContent = targets.length === 0
                ? 'Aucun point de reprise : la partie n’a pas encore franchi un tour.'
                : `${targets.length} point${targets.length > 1 ? 's' : ''} de reprise.`;
        }
    }

    /**
     * Un point : un `<label>` et son bouton radio.
     *
     * Un `<label>` par point plutôt qu'une liste de boutons, et c'est le commentaire que
     * `rb-bd-tools.css` porte déjà sur `.rb-rollback__list` : **choisir n'est pas encore agir**, et
     * la confirmation est le bouton de la modale — le découpage SELECT / COMMIT de UX §95.
     */
    entry(target) {
        const node = document.createElement('label');
        node.className = 'rb-rollback__item';

        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = RADIO;
        radio.value = String(target?.sequence ?? '');
        radio.addEventListener('change', () => this.choose(target?.sequence ?? null));

        node.append(
            radio,
            text('rb-rollback__seq', `#${target?.sequence ?? '?'}`),
            text('rb-rollback__label', labelFor(target)),
        );

        const note = noteFor(target);
        if (note !== '') {
            node.append(text('rb-rollback__note', note));
        }

        return node;
    }

    /** SELECT — le bouton de confirmation s'allume avec le choix, et s'éteint avec lui. */
    choose(sequence) {
        this.chosen = typeof sequence === 'number' ? sequence : null;

        if (this.confirm !== null) {
            this.confirm.disabled = this.chosen === null;
        }
    }

    /**
     * COMMIT — `POST /rollback` avec `{seq, target}`, et les quatre conduites d'`api.js`.
     *
     * Le `409` y a **deux** visages depuis cette route (`api.js` `#trois-409`) : `STALE_SEQUENCE`
     * relit en silence, `ALREADY_AT_TARGET` et `LIFECYCLE_REFUSED` s'affichent. C'est ce module qui
     * a rendu la distinction nécessaire — sans elle, le bouton n'aurait rien fait, sans un mot.
     */
    async send() {
        if (this.chosen === null || this.seq === null || this.rollbackUrl === null) {
            return;
        }

        const result = await this.channel.rollback(this.rollbackUrl, this.seq, this.chosen);

        if (result.outcome === Outcome.Dropped) {
            return;
        }

        if (result.outcome !== Outcome.Accepted && result.outcome !== Outcome.Stale) {
            this.notify(result);

            return;
        }

        globalThis.bootstrap?.Modal?.getOrCreateInstance(this.modal)?.hide();
        // Voir `#apres-la-reprise` : rien de la réponse n'est lu, on relit l'état.
        await this.resume();
    }
}

function text(className, content) {
    const node = document.createElement('span');
    node.className = className;
    node.textContent = content;

    return node;
}

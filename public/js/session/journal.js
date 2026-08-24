/*
 * LE TIROIR DE JOURNAL — ce qui a décidé, et par quoi (tranche 8 de la task-19).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci n'envoie même rien — il lit `GET /api/sessions/{id}/journal` et l'imprime.
 *
 * <a id="il-imprime-il-ne-traduit-pas"></a>
 * ## Il IMPRIME les identifiants, il n'en traduit aucun
 *
 * `kind`, `rule`, `actionId`, `decidedBy`, `refusedCode` sont le vocabulaire **fermé** du plugin, et
 * cet écran les affiche mot pour mot. C'est la doctrine d'`unplayable` (`.agent/routing.md`) : un
 * outil de mise au point doit montrer le mot que `session_decisions` porte, sans quoi un joueur qui
 * cherche `keeps_for:chain_distance:event:move_completed:d0` dans le dépôt ne le trouverait nulle
 * part. `refusedReason`, lui, est **déjà une phrase** — servie telle quelle, en anglais, parce que
 * c'est le message de la règle et non un texte d'écran.
 *
 * C'est aussi ce qui distingue ce tiroir de la pile de toasts : `api.js` traduit un refus **en
 * vol**, pour un joueur qui vient de faire un geste ; ici on relit une partie, et le mot exact vaut
 * mieux qu'une phrase.
 *
 * <a id="a-louverture"></a>
 * ## Il se charge à l'OUVERTURE, jamais dans la boucle d'état
 *
 * Un journal n'est pas un état : §12.12 réserve la boucle à ce que le plateau montre, et rafraîchir
 * une liste que personne ne regarde ferait une requête par pas de moteur — soit ~600 sur une partie
 * complète. Le tiroir écoute donc `show.bs.offcanvas` et relit à **chaque** ouverture, ce qui est le
 * seul moment où sa fraîcheur compte.
 *
 * La boucle d'état, elle, ne lui donne qu'une chose : **les plans courants des sièges**
 * (`projection.seats[i].plan`), et c'est le sujet de la section suivante.
 *
 * <a id="la-derive-du-plan"></a>
 * ## La dérive du plan — deux chaînes servies, comparées
 *
 * `.agent/plan-de-deck.md` réclame ce lecteur depuis la task-15, mot pour mot : une ligne de
 * mulligan doit pouvoir lire « a écarté 2, sous le plan *X* version *V* » — **et signaler une
 * version qui n'est plus celle du fichier**. C'est le temps 3 du cycle du plan, et c'est la première
 * fois qu'un écran le rend.
 *
 * Les deux moitiés viennent du serveur et **aucune n'est dérivée ici** :
 *
 *  - `detail.plan = {slug, version}` — le plan qui a **décidé**, écrit dans la décision (task-15) ;
 *  - `projection.seats[i].plan = {slug, version}` — ce que le dépôt **dérive aujourd'hui**
 *    (⚖️ n°1 de la tranche 8, `RiftboundSeatPlanView`).
 *
 * Le tiroir compare **l'égalité de deux chaînes**, ce qui est une composition et non une
 * dérivation — le précédent du surlignage, « ne comparer que des identifiants », appliqué une fois
 * de plus. Il ne lit aucun `.playbook.json`, ne recalcule aucune empreinte, et ne juge pas laquelle
 * des deux versions est la bonne : il dit qu'elles diffèrent, et `plan-de-deck.md` dit que l'écart
 * **rouvre l'étude**.
 */

import { Outcome, readJournal } from './api.js';
import { span } from './cards.js';

/** L'issue d'une décision — vocabulaire fermé, miroir de `DecisionOutcome`. */
const REFUSED = 'refused';

/**
 * Ce qu'une comparaison de versions peut dire — vocabulaire **fermé**, trois valeurs et pas quatre.
 *
 * `null` n'en fait pas partie et se rend **avant** l'appel : une décision sans bloc `plan` n'a pas
 * de version à comparer, et l'absence est l'information (`.agent/database.md` : « un `plan` vide se
 * lirait comme un plan sans nom »).
 */
export const Drift = {
    /** Les deux versions existent et sont la même : ce plan est encore celui du dépôt. */
    Aligned: 'aligned',
    /** Elles diffèrent, ou le siège ne dérive plus ce plan du tout — l'écart rouvre l'étude. */
    Drifted: 'drifted',
    /** L'une des deux ne se nomme pas : rien n'a dérivé, et personne ne sait de quoi. */
    Unknown: 'unknown',
};

/**
 * La version consignée contre la version courante — voir « [la dérive du plan](#la-derive-du-plan) ».
 *
 * Pure et exportée : c'est **la seule décision** de ce module, et elle mérite d'être éprouvée sans
 * DOM. Quatre cas, dans cet ordre :
 *
 *  1. **le siège ne suit plus aucun plan** (clef absente de la projection) — `Drifted` : une
 *     décision citait un plan que ce siège ne dérive plus, ce qui est exactement l'écart que le
 *     temps 3 cherche. C'est arrivé au corpus : le bornage du ⚖️ n°1 de la task-14 a fait perdre
 *     leur chaîne à quatre decks ;
 *  2. **les slugs diffèrent** — `Drifted` sans regarder les versions : ce n'est plus le même plan ;
 *  3. **une version manque** — `Unknown` : un playbook antérieur à la task-15 n'a pas d'empreinte,
 *     et comparer une absence à une chaîne affirmerait un écart que rien ne montre ;
 *  4. sinon, l'égalité des deux chaînes.
 *
 * @param   {?{slug?: ?string, version?: ?string}} decided  `detail.plan` de la décision
 * @param   {?{slug?: ?string, version?: ?string}} current  `seats[i].plan` de la projection
 * @returns {string} une valeur de `Drift`
 */
export function driftOf(decided, current) {
    if (!current || typeof current.slug !== 'string') {
        return Drift.Drifted;
    }

    if (decided?.slug !== current.slug) {
        return Drift.Drifted;
    }

    if (typeof decided?.version !== 'string' || typeof current.version !== 'string') {
        return Drift.Unknown;
    }

    return decided.version === current.version ? Drift.Aligned : Drift.Drifted;
}

/**
 * Les plans courants, par siège — `{0: {slug, version}}`, les sièges sans plan **absents**.
 *
 * Une table et non la liste des sièges : la comparaison se fait par index, et la reconstruire à
 * chaque ligne du journal relirait la projection une fois par décision.
 *
 * @param   {?{seats?: Array<{index?: number, plan?: object}>}} projection
 * @returns {Map<number, object>}
 */
export function plansOf(projection) {
    const plans = new Map();

    for (const seat of projection?.seats ?? []) {
        if (typeof seat?.index === 'number' && seat.plan) {
            plans.set(seat.index, seat.plan);
        }
    }

    return plans;
}

/**
 * Les clefs de `detail` que ce tiroir sait NOMMER — vocabulaire fermé, dans l'ordre d'affichage.
 *
 * Elles viennent des producteurs réels de `session_decisions.detail` (`.agent/database.md`) : le
 * `MulliganOutcome` de la 117 (`setAside`, `drawn`), le tap qui prépare un coup (`paysFor`,
 * 444.2.c), et la reprise de la 444.2.a (`origin`, `returned`, `undone`).
 *
 * **Ce qu'elle ne connaît pas n'est pas jeté**, et c'est le point : `summarise()` imprime toute clef
 * inconnue sous sa forme brute. Un `detail` qui gagnerait un champ apparaîtrait donc à l'écran au
 * lieu de disparaître, ce qui est la seule conduite acceptable pour un outil de mise au point.
 */
const DETAIL_LABELS = {
    setAside: 'écartées',
    drawn: 'repiochées',
    paysFor: 'paie',
    origin: 'revenue de',
    returned: 'runes rendues',
    undone: 'défait',
};

/** `plan` est rendu à part — il porte sa propre marque de dérive, pas une valeur de plus. */
const PLAN = 'plan';

/**
 * Le `detail` d'une décision, en une ligne de texte.
 *
 * Pure et exportée pour la même raison que `driftOf()` : c'est du vocabulaire, pas du rendu.
 *
 * @param   {?object} detail
 * @returns {string} vide quand il n'y a rien à dire — l'appelant n'ajoute alors aucun nœud
 */
export function summarise(detail) {
    if (detail === null || typeof detail !== 'object') {
        return '';
    }

    const parts = [];

    for (const [key, value] of Object.entries(detail)) {
        if (key === PLAN) {
            continue;
        }

        const label = Object.hasOwn(DETAIL_LABELS, key) ? DETAIL_LABELS[key] : key;
        parts.push(`${label} : ${flatten(value)}`);
    }

    return parts.join(' · ');
}

/** Une valeur de `detail`, aplatie — jamais tronquée : ce tiroir montre ce que la base porte. */
function flatten(value) {
    if (Array.isArray(value)) {
        return value.length === 0 ? '—' : value.map(flatten).join(', ');
    }

    if (value !== null && typeof value === 'object') {
        return Object.entries(value).map(([key, inner]) => `${key}=${flatten(inner)}`).join(' ');
    }

    return value === null ? '—' : String(value);
}

export class JournalDrawer {
    /**
     * @param {?HTMLElement} host `#journal`, l'offcanvas du gabarit — `null` si la page ne le sert
     *                            pas, auquel cas ce module ne fait rien plutôt que de lever
     * @param {object}   options
     * @param {Function} options.notice ce qu'il fait d'un échec de lecture : la pile de toasts
     *                                  (§14.2), comme partout ailleurs dans ce dossier
     */
    constructor(host, { notice }) {
        this.host = host ?? null;
        this.body = this.host?.querySelector('[data-journal]') ?? null;
        this.url = this.host?.dataset.journalUrl ?? null;
        this.notify = notice;
        /* Les plans courants, posés par la boucle d'état et lus à l'ouverture. Une `Map` vide tant
           qu'aucun état n'est arrivé : le tiroir ne peut alors pas comparer, et il le dit. */
        this.plans = new Map();
    }

    /**
     * L'écoute, posée une seule fois — et c'est bien `show` et non `shown` : le tiroir doit
     * commencer sa lecture pendant l'animation d'ouverture, pas après.
     */
    bind() {
        this.host?.addEventListener('show.bs.offcanvas', () => this.load());
    }

    /**
     * Ce que la boucle d'état lui donne, et **rien d'autre** : les plans courants.
     *
     * Elle ne déclenche aucune lecture — voir « [à l'ouverture](#a-louverture) ». Un tiroir déjà
     * ouvert garde donc la liste qu'il affiche, ce qui est exact : une décision consignée ne change
     * pas parce que la partie a avancé, et la ligne neuve apparaîtra à la réouverture.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        this.plans = plansOf(data?.projection ?? null);
    }

    /** `GET /journal`, et l'impression de ce qu'il rend. */
    async load() {
        if (this.body === null || this.url === null) {
            return;
        }

        const result = await readJournal(this.url);

        if (result.outcome !== Outcome.Accepted) {
            this.notify(result);
            this.body.replaceChildren(empty('Le journal n’a pas pu être lu.'));

            return;
        }

        const rows = Array.isArray(result.data) ? result.data : [];

        this.body.replaceChildren(
            ...(rows.length === 0
                ? [empty('Aucune décision consignée — le moteur a tout fait seul.')]
                : rows.map((row) => this.line(row))),
        );
    }

    /**
     * Une décision, une ligne `.rb-diag` (§15.8 du thème).
     *
     * **Une ligne REFUSÉE se distingue**, et c'est ce pour quoi ce journal a été écrit
     * (`.agent/database.md`) : « un siège qui butte trois fois sur la même règle est un défaut
     * d'interface, et rien ne le disait ». `.rb-diag--error` est du thème ; la variante `--warning`
     * marque une dérive de plan, qui n'est pas un défaut mais un écart à instruire.
     */
    line(row) {
        const node = document.createElement('div');
        const drift = this.driftFor(row);
        const refused = row?.outcome === REFUSED;

        node.className = `rb-diag${refused ? ' rb-diag--error' : ''}`
            + (!refused && drift === Drift.Drifted ? ' rb-diag--warning' : '');

        node.append(
            span('rb-diag__id', `#${row?.sequence ?? '?'} · siège ${row?.seat ?? '?'} · ${row?.kind ?? '?'}`),
            this.message(row, drift),
            span('rb-diag__path', row?.at ?? ''),
        );

        return node;
    }

    /**
     * La règle, l'action, ce qui a répondu, et le refus s'il y en a un — dans cet ordre.
     *
     * `decided_by` porte deux valeurs qui ne sont PAS des noms de politique et qu'il ne faut donc
     * pas lire comme telles (`.agent/database.md`) : `only_legal_action` (la phase n'offrait qu'une
     * action, donc rien n'a été décidé) et `null` (un humain a répondu lui-même). Le second est
     * rendu par son absence, ce qui est le plus juste — écrire « humain » ici serait une déduction.
     */
    message(row, drift) {
        const node = document.createElement('span');
        node.className = 'rb-diag__msg';

        node.append(span('rb-ruleref', row?.rule ?? '—'), ' ', row?.actionId ?? '—');

        if (typeof row?.decidedBy === 'string') {
            node.append(' — ', span('', row.decidedBy));
        }

        // `alternatives` sans son contenu : « parmi quoi » est ce que le journal existe pour dire,
        // mais dérouler quinze identifiants par ligne rendrait le tiroir illisible. Le compte
        // suffit à distinguer « il n'avait pas le choix » de « il a choisi de ne rien faire », qui
        // est la question que la task-12 a rendue posable.
        const alternatives = Array.isArray(row?.alternatives) ? row.alternatives : [];
        if (alternatives.length > 0) {
            const count = span('rb-diag__path', `parmi ${alternatives.length}`);
            count.title = alternatives.join('\n');
            node.append(' ', count);
        }

        this.appendPlan(node, row, drift);
        this.appendRefusal(node, row);

        const detail = summarise(row?.detail ?? null);
        if (detail !== '') {
            node.append(document.createElement('br'), span('rb-diag__path', detail));
        }

        return node;
    }

    /** Le plan qui a décidé, et la marque de sa dérive — voir `#la-derive-du-plan`. */
    appendPlan(node, row, drift) {
        const plan = row?.detail?.plan ?? null;
        if (drift === null || !plan) {
            return;
        }

        const label = `plan ${plan.slug ?? '?'} v${plan.version ?? '?'}`;
        const mark = {
            [Drift.Aligned]: '',
            [Drift.Drifted]: ' ⚠ le dépôt n’en dérive plus cette version',
            [Drift.Unknown]: ' (version non comparable)',
        }[drift];

        node.append(' · ', span('rb-diag__path', label + mark));
    }

    /** Le refus, avec son code fermé ET la phrase de la règle — les deux, jamais l'un des deux. */
    appendRefusal(node, row) {
        if (row?.outcome !== REFUSED) {
            return;
        }

        node.append(' · ', span('rb-diag__id', row.refusedCode ?? 'refused'));

        if (typeof row.refusedReason === 'string' && row.refusedReason !== '') {
            node.append(' ', span('', row.refusedReason));
        }
    }

    /**
     * `null` quand cette décision n'a suivi aucun plan — un repli, ou un humain qui a choisi
     * lui-même. L'absence est l'information, et il n'y a alors rien à comparer.
     */
    driftFor(row) {
        const plan = row?.detail?.plan ?? null;

        return plan ? driftOf(plan, this.plans.get(row?.seat) ?? null) : null;
    }
}

/** Ce que le tiroir montre quand il n'a rien à montrer — une phrase, jamais un vide. */
function empty(text) {
    const node = document.createElement('p');
    node.className = 'rb-label text-body-secondary mb-0';
    node.textContent = text;

    return node;
}

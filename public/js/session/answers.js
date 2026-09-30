/*
 * LE PANNEAU DES RÉPONSES — toute question posée a un geste (task-172, ⚖️ n°1 : un panneau
 * générique d'abord).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module rend en BOUTONS, dans le bandeau d'attente, toute réponse qui ne désigne
 * aucune carte du plateau — et il n'en compose aucune que le serveur n'ait nommée.
 *
 * <a id="ce-quil-prend"></a>
 * ## Ce qu'il prend, et ce qu'il laisse — la question ouverte gagne le nœud
 *
 * Il ne prend une question que si aucun module ne la prend déjà : une candidate qui EST une carte
 * dessinée reste à `target.js` (le Board) et à `discard.js` (la main). Le panneau porte ce qui n'a
 * **pas** de carte :
 *
 * | Ce que l'attente sert | Identifiant composé | Règle |
 * |---|---|---|
 * | `detail.answers` — `keep`, `done` sous `target` | `target:{rang}:keep` / `target:{rang}:done` | 753, 355.13 |
 * | `detail.answers` — `keep` sous `choice` | `predict:{rang}:keep` | 436.1.a, 411.1, 355.13 |
 * | `detail.answers` — `accept`, `decline`, `amount` (+ `amount: {min, max}`) sous `choice` | `rescost:…` | 383.3.a.3, 204.3.b |
 * | `detail.answers` sous `choice` avec `detail.replacement` | `replace:accept:` / `replace:decline:` | 371.2.a |
 * | `detail.answers` — `pay`, `decline` sous `pay` | `basecost:pay:` / `basecost:decline:` | 383.3.a |
 * | `detail.modes` | `mode:{rang}:{rank}` | 355.3 |
 * | `detail.locations` | `location:{rang}:{id}` | 449.1 |
 * | `detail.players` | `target:{rang}:player:{siège}` | 355.9.a |
 * | `detail.candidates[].min`/`max` (une répartition) | `split:{rang}:{instance}:{montant}` | 355.14.e |
 * | une candidate qu'AUCUN nœud ne dessine (`designate.js` `#ce-qui-na-pas-de-case`) | `target:{rang}:{instance}` / `choice:{rang}:{instance}` | 355.8, 422.1.a |
 *
 * <a id="les-faces-sans-case"></a>
 * **Les faces sans case** (task-173, ⚖️ n°1 tranché en A) : le dessus d'un deck, un lot regardé ou
 * révélé, la main d'en face n'ont aucune case sur le plateau. La désignation dit lesquelles elle
 * n'a pas trouvées, et le panneau les rend en FACES — l'illustration et le nom servis, dans l'ordre
 * SERVI, un bouton chacune. Il ne sait pas pourquoi une candidate n'a pas de case et ne le demande
 * pas : le masquage est fait par le serveur, qui ne sert le `detail` qu'au siège qui a le droit de
 * le voir (128.4) ou aux deux quand un `reveal` l'a rendu public (424.1).
 *
 * **Aucun identifiant n'est servi** (ADR 0003, ADR 0101) : le verbe dit ce que l'attente peut
 * entendre, et l'instance vient de ce que le `detail` porte déjà — `replacement.instanceId`,
 * `memberInstanceId` puis `sourceInstanceId` — ou, pour le coût de base optionnel, de l'item
 * Pending de `projection.chain` (`.agent/routing.md` : « *le navigateur les compose depuis
 * `chain.items[]`* »).
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas
 *
 *  - **aucun bouton pré-choisi**, aucun focus posé d'office : un `Entrée` égaré n'enverra rien ;
 *  - **décliner, garder, s'arrêter sont des gestes POSITIFS** que la règle écrit — aucun n'est lié
 *    à `Échap`, qui garde son sens natif (renoncer à un armement, fermer une modale) ;
 *  - **aucune légalité calculée** : un verbe absent n'est pas dessiné, un montant n'est offert que
 *    dans la borne servie, et `POST /action` vérifie l'appartenance ;
 *  - **un verbe sans composition dans ce contexte** s'affiche éteint, en forme brute, et se signale
 *    à la console — jamais un bouton qui disparaît.
 */

import { Outcome } from './api.js';
import { image } from './cards.js';
import { designationAction, hintOf } from './designate.js';
import { answerLabel, seatName } from './translate.js';

/** Les trois attentes dont une réponse peut ne désigner aucune carte (`AnswerVerb`). */
const KINDS = new Set(['target', 'choice', 'pay']);

/**
 * Les boutons que l'attente appelle, ou `null` quand le panneau ne prend pas la question.
 *
 * Fonction PURE — la projection entre, des descriptions sortent — pour être éprouvée par
 * `make js-test` sans navigateur.
 *
 * @param   {?object} projection la projection de `GET /state`
 * @param   {{warn?: (message: string) => void}} hooks
 * @returns {?{source: ?string, buttons: Array<{actionId: ?string, label: string, title: string}>}}
 */
export function answerPanel(projection, { warn = defaultWarn, unseen = null } = {}) {
    const awaiting = projection?.awaiting ?? null;
    const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;
    const detail = awaiting?.detail ?? null;

    if (viewer === null || awaiting?.seat !== viewer || !KINDS.has(awaiting?.kind) || detail === null) {
        return null;
    }

    const rule = typeof awaiting.rule === 'string' ? awaiting.rule : null;
    const buttons = [
        ...faceButtons(awaiting.kind, unseen, rule),
        ...verbButtons(awaiting.kind, detail, projection, rule, warn),
        ...enumeratedButtons(detail, projection, viewer, rule),
    ];

    return buttons.length === 0 ? null : { source: sourceLine(detail, projection, viewer), buttons };
}

/**
 * `#les-faces-sans-case` — une face par candidate que la désignation n'a trouvée nulle part, dans
 * l'ordre qu'elle a reçu du serveur. `unseen` est ce que `designate.js` rend pour CETTE question ;
 * un `kind` qui ne correspond pas est une désynchronisation, et rien n'est dessiné.
 *
 * @param {?{kind: string, step: number, cards: Array<{instanceId: string, cardId?: ?string, name?: ?string}>}} unseen
 */
export function faceButtons(kind, unseen, rule) {
    if (unseen === null || unseen?.kind !== kind || !Array.isArray(unseen.cards)) {
        return [];
    }

    return unseen.cards.map((card) => {
        const name = typeof card.name === 'string' && card.name !== '' ? card.name : card.cardId ?? card.instanceId;
        const spec = button(designationAction(kind, unseen.step, card.instanceId), name, rule);

        return { ...spec, title: hintOf(kind, name, rule), cardId: typeof card.cardId === 'string' ? card.cardId : null };
    });
}

/**
 * `detail.answers` — un bouton par verbe offert, un par montant de la borne servie.
 */
function verbButtons(kind, detail, projection, rule, warn) {
    const answers = Array.isArray(detail.answers) ? detail.answers : [];
    const buttons = [];

    for (const verb of answers) {
        if (verb === 'amount') {
            buttons.push(...amountButtons(detail, rule));

            continue;
        }

        const actionId = verbAction(kind, verb, detail, projection);
        if (actionId === null) {
            warn(`réponse « ${verb} » servie sous « ${kind} » sans composition connue de cet écran.`);
        }

        buttons.push(button(actionId, answerLabel(verb), rule));
    }

    return buttons;
}

/**
 * L'identifiant qu'un verbe compose DANS CE CONTEXTE, ou `null`. La grammaire est celle du moteur,
 * mot pour mot (`RiftboundTargetActions`, `RiftboundChoiceActions`, `RiftboundResolutionCost`,
 * `RiftboundReplacementChoice`, `RiftboundTurnActions`).
 *
 * @returns {?string}
 */
export function verbAction(kind, verb, detail, projection) {
    const step = Number.isInteger(detail?.stepIndex) && detail.stepIndex >= 0 ? detail.stepIndex : null;

    if (kind === 'target') {
        return step !== null && (verb === 'keep' || verb === 'done') ? `target:${step}:${verb}` : null;
    }

    if (kind === 'pay') {
        const pending = pendingInstance(projection);

        return pending !== null && (verb === 'pay' || verb === 'decline') ? baseCostActionId(verb, pending) : null;
    }

    if (verb !== 'accept' && verb !== 'decline') {
        return verb === 'keep' && step !== null ? `predict:${step}:keep` : null;
    }

    const replaced = detail?.replacement?.instanceId ?? null;
    if (typeof replaced === 'string' && replaced !== '') {
        return `replace:${verb}:${replaced}`;
    }

    // 702.2.b (task-151) — la question d'un MEMBRE porte son instance, pas celle de la source.
    const asked = detail?.memberInstanceId ?? detail?.sourceInstanceId ?? null;

    return typeof asked === 'string' && asked !== '' ? `rescost:${verb}:${asked}` : null;
}

/**
 * 383.3.a — `basecost:pay:{instance}` / `basecost:decline:{instance}`, la grammaire de
 * `RiftboundTurnActions::payBaseCostActionId()`. Exportée pour la SECONDE porte du même `pay` : le
 * menu contextuel d'une carte que payer fait jouer (`context-menu.js` `#payer-cest-jouer`).
 *
 * @param {'pay'|'decline'} verb
 * @param {string} instanceId la SOURCE de la capacité
 * @returns {string}
 */
export function baseCostActionId(verb, instanceId) {
    return `basecost:${verb}:${instanceId}`;
}

/** 204.3.b — un bouton par montant de la borne SERVIE, jamais au-delà. */
function amountButtons(detail, rule) {
    const min = detail?.amount?.min;
    const max = detail?.amount?.max;
    const source = detail?.sourceInstanceId ?? null;

    if (!Number.isInteger(min) || !Number.isInteger(max) || min > max || typeof source !== 'string') {
        return [button(null, answerLabel('amount'), rule)];
    }

    const buttons = [];
    for (let amount = min; amount <= max; amount += 1) {
        buttons.push(button(`rescost:amount:${amount}:${source}`, `${answerLabel('amount')} ${amount}`, rule));
    }

    return buttons;
}

/**
 * Les réponses que le `detail` ÉNUMÈRE déjà — modes, cases, joueurs, parts d'une répartition. Aucun
 * verbe : la liste servie EST l'offre (ADR 0101).
 */
function enumeratedButtons(detail, projection, viewer, rule) {
    const step = Number.isInteger(detail?.stepIndex) && detail.stepIndex >= 0 ? detail.stepIndex : null;
    if (step === null) {
        return [];
    }

    const buttons = [];

    for (const mode of Array.isArray(detail.modes) ? detail.modes : []) {
        const steps = Array.isArray(mode?.steps) ? mode.steps.join(' · ') : '';
        buttons.push(button(`mode:${step}:${mode.rank}`, `Mode ${mode.rank}${steps ? ` — ${steps}` : ''}`, rule));
    }

    for (const location of Array.isArray(detail.locations) ? detail.locations : []) {
        buttons.push(button(`location:${step}:${location.id}`, locationLabel(location), rule));
    }

    for (const player of Array.isArray(detail.players) ? detail.players : []) {
        const name = seatName(projection?.seats, player.index);
        buttons.push(button(`target:${step}:player:${player.index}`, player.index === viewer ? `${name} (vous)` : name, rule));
    }

    for (const candidate of Array.isArray(detail.candidates) ? detail.candidates : []) {
        buttons.push(...splitButtons(step, candidate, rule));
    }

    return buttons;
}

/**
 * 355.14.e — la part d'UNE candidate, bornée par son `min`/`max` servis. Une candidate sans bornes
 * n'est pas une répartition : elle reste au module qui dessine sa carte.
 */
function splitButtons(step, candidate, rule) {
    const { min, max, instanceId, name } = candidate ?? {};
    if (!Number.isInteger(min) || !Number.isInteger(max) || typeof instanceId !== 'string') {
        return [];
    }

    const buttons = [];
    for (let amount = min; amount <= max; amount += 1) {
        buttons.push(button(`split:${step}:${instanceId}:${amount}`, `${name ?? instanceId} : ${amount}`, rule));
    }

    return buttons;
}

/**
 * Une case nommée : le nom SERVI d'un Battlefield, et « Base » pour la Base — la 141.1 n'en imprime
 * aucun, donc le serveur sert `name: null` et l'étiquette est une décision d'écran.
 */
function locationLabel(location) {
    if (typeof location?.name === 'string' && location.name !== '') {
        return location.name;
    }

    return location?.id === 'base' ? 'Base' : String(location?.id ?? '?');
}

/**
 * **Qui pose la question, et qui la contrôle** (`plateau.md#unless-a-lautre-siege`) — la source lue
 * dans le `detail` ou, à défaut, dans l'item de la Chain qu'il nomme. Le contrôleur n'est dit que
 * quand ce n'est PAS le spectateur : une question posée par un sort adverse doit le dire.
 *
 * @returns {?string}
 */
export function sourceLine(detail, projection, viewer) {
    const items = Array.isArray(projection?.chain?.items) ? projection.chain.items : [];
    const id = detail?.source?.instanceId ?? detail?.replacement?.sourceInstanceId ?? detail?.sourceInstanceId
        ?? pendingInstance(projection);
    const item = items.find((entry) => entry?.instanceId === id) ?? null;
    const name = detail?.source?.name ?? item?.card?.name ?? item?.source?.name ?? null;

    if (typeof name !== 'string' || name === '') {
        return null;
    }

    const controller = typeof item?.controller === 'number' ? item.controller : null;

    return controller !== null && controller !== viewer
        ? `« ${name} » — sort de ${seatName(projection?.seats, controller)}`
        : `« ${name} »`;
}

/** L'item Pending de la Chain (444) — celui dont un coût de base optionnel se décide (383.3.a). */
function pendingInstance(projection) {
    const items = Array.isArray(projection?.chain?.items) ? projection.chain.items : [];
    const pending = items.find((item) => item?.status === 'pending') ?? null;

    return typeof pending?.instanceId === 'string' ? pending.instanceId : null;
}

function button(actionId, label, rule) {
    return { actionId, label, title: rule ? `${label} (${rule})` : label };
}

export class AnswerPanel {
    /**
     * @param {HTMLElement} host `[data-turn-actions]` — le bandeau d'attente, que `Chrome.awaiting()`
     *        réécrit à chaque état : le groupe y est donc RÉ-ATTACHÉ, comme le bouton de fin de tour
     * @param {object}   options
     * @param {object}   options.channel le canal de Commands d'`api.js` — le seul garde du double envoi
     * @param {Function} options.resume  ce que l'écran fait d'une réponse acceptée — relire l'état
     * @param {Function} options.notice  ce qu'il fait d'un refus : la pile de toasts (§14.2)
     */
    constructor(host, { channel, resume, notice, unseen = () => null }) {
        this.host = host;
        this.channel = channel;
        this.resume = resume;
        this.notify = notice;
        /* Les candidates sans case de la question en cours — `designate.js` les rend (`#les-faces-sans-case`). */
        this.unseen = unseen;
        this.seq = null;
        this.group = null;
    }

    /**
     * Rendre le panneau d'après le dernier état. Appelée APRÈS `turn.render()` : le bandeau vient
     * d'être réécrit et le bouton de fin de tour ré-attaché, et le groupe se pose devant lui — on
     * dit ce qu'on attend, on offre les réponses, puis le contrôle principal (UX §41).
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const panel = answerPanel(projection, { unseen: this.unseen() });

        this.seq = projection?.seq ?? null;

        if (panel === null) {
            this.group?.remove();

            return;
        }

        if (this.group === null) {
            this.group = document.createElement('div');
            // Les utilitaires de Bootstrap et rien d'autre : aucun composant du thème ne porte une
            // rangée de réponses, et c'est une remontée (`plateau.md#le-panneau-des-reponses`).
            this.group.className = 'd-flex flex-wrap align-items-center gap-2';
            this.group.setAttribute('role', 'group');
            this.group.setAttribute('aria-label', 'Réponses');
            this.group.dataset.answers = '';
        }

        this.group.replaceChildren(...this.nodes(panel));

        const anchor = this.host.querySelector('[data-end-turn]');
        if (anchor !== null && anchor.parentNode === this.host) {
            this.host.insertBefore(this.group, anchor);
        } else {
            this.host.append(this.group);
        }
    }

    nodes(panel) {
        const nodes = [];

        if (panel.source !== null) {
            const source = document.createElement('span');
            source.className = 'rb-label';
            source.dataset.answersSource = '';
            source.textContent = panel.source;
            nodes.push(source);
        }

        for (const spec of panel.buttons) {
            const node = document.createElement('button');
            node.type = 'button';
            // Le bouton du bandeau (« Tour suivant ») : `btn-outline-light`, en retrait du contrôle
            // principal `btn-primary` — une réponse n'est pas l'action de phase (UX §41).
            node.className = 'btn btn-outline-light btn-sm';
            node.dataset.answer = spec.actionId ?? '';
            node.textContent = spec.label;
            if (spec.cardId) {
                // Une face : l'illustration servie, puis le nom — `data-card-id` sur l'image donne
                // l'aperçu de la touche `I` (`preview.js`) comme sur toute carte du plateau.
                const art = image(spec.cardId);
                art.alt = '';
                node.dataset.answerFace = '';
                node.prepend(art);
            }
            node.title = spec.actionId === null ? `${spec.title} — cet écran ne sait pas la composer` : spec.title;
            node.disabled = spec.actionId === null;
            node.addEventListener('click', () => this.send(spec.actionId));
            nodes.push(node);
        }

        return nodes;
    }

    /**
     * `POST /action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`. Les boutons
     * s'éteignent pendant l'envoi — la conséquence visible d'un envoi en cours, le garde qui compte
     * vivant dans le canal.
     */
    async send(actionId) {
        if (actionId === null || this.seq === null) {
            return undefined;
        }

        this.group?.querySelectorAll('button').forEach((node) => {
            node.disabled = true;
        });

        const result = await this.channel.action(this.host.dataset.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            this.notify(result);
        }

        this.group?.querySelectorAll('button').forEach((node) => {
            node.disabled = node.dataset.answer === '';
        });

        return undefined;
    }
}

function defaultWarn(message) {
    console.error(`[session] ${message}`);
}

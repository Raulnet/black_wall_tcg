/*
 * CE QUE LA PARTIE SERT ET QUE L'ÉCRAN REND ENFIN — la task-177.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module n'envoie rien : il REND des faits que la projection nomme — l'état d'une
 * unité, la raison d'une carte grise, ce qui pèse sur un joueur, le « * » d'un tour inséré — et il
 * n'en calcule aucun. La Might affichée est celle que le serveur sert, l'écart à l'imprimée est une
 * comparaison de deux nombres SERVIS, les causes sont une liste SERVIE.
 *
 * Les douze ⚖️ de la task-177 sont tranchés (Raulnet, 2026-09-30) ; chaque fonction dit le sien.
 * Les fonctions exportées sans DOM sont éprouvées par `make js-test`
 * (`tests/js/unit/session-reading.test.js`), le reste par l'e2e.
 *
 * <a id="un-nombre-une-marque"></a>
 * ## Un nombre, une marque (⚖️ n°1 et n°2)
 *
 * Cinq producteurs font bouger la même `might` : l'écran n'en dessine qu'UN nombre, au coin libre de
 * la carte (`.rb-bd__stat`), et le couple « dégâts / Might » prend sa place dès qu'un dégât est
 * marqué — une seule marque, jamais deux. L'écart à l'imprimée se dit en FORME (▲/▼) et en couleur :
 * §17 refuse que la couleur porte seule. Les causes vont au panneau `I` (`preview.js`).
 *
 * <a id="stunned-ne-touche-pas-au-nombre"></a>
 * ## Stunned ne touche pas au nombre (⚖️ n°4)
 *
 * La 423.1.b retire la Might de la somme de Combat, la 423.1.c la garde entière pour mourir : le mot
 * « stun · ne frappe pas » s'ajoute aux marques, le chiffre reste celui que le serveur sert.
 */

/** 423.1.b, 441.1.a, 703, 437.3 — les marques sans nombre, dans l'ordre de ce qui change le Combat d'abord. */
export const MARKS = Object.freeze({
    stun: { label: 'stun · ne frappe pas', rule: '423.1.b' },
    emp: { label: 'empowered', rule: '441.1.a' },
    buff: { label: 'buff', rule: '703' },
    prev: { label: 'prévient', rule: '437.3' },
});

/**
 * <a id="les-couches"></a>
 * ⚖️ n°9 — la COUCHE d'un refus en un mot : cinq conduites différentes, donc cinq mots. Le motif fin
 * (`reason`) reste imprimé tel quel au menu contextuel, jamais traduit.
 */
export const LAYER_WORDS = Object.freeze({
    not_payable: 'à payer',
    not_now: 'pas maintenant',
    no_legal_choice: 'aucune cible',
    restricted: 'interdit',
    not_executable: 'jamais',
    not_from_hand: 'pas depuis la main',
});

/**
 * <a id="les-conditions"></a>
 * ⚖️ n°7 et n°8 — ce qui pèse sur un joueur, par identifiant servi (`RiftboundSeatStateView`
 * `#les-conditions`). Un identifiant inconnu s'imprime tel quel : un mot inventé ferait mentir
 * l'écran le jour où le moteur en sert un de plus.
 */
export const CONDITION_WORDS = Object.freeze({
    score_points: 'ne marque pas',
    waives_energy_cost: 'gear sans Énergie',
    grants_repeat: 'prochain sort : [Repeat]',
    hides_ignoring_costs: 'cacher sans payer',
    prevents_spell_and_ability_damage: 'dégâts de sorts et capacités prévenus',
});

/** Les conditions qui RETIRENT (en `--rb-warning`) — les autres ouvrent une fenêtre (en `--rb-info`). */
const DENYING = new Set(['score_points']);

/**
 * La lecture d'une unité du Board, ou `null` quand l'objet n'en est pas une : c'est la présence de
 * `damage` (servi sur toute unité du Board, `RiftboundUnitState`) qui le dit, jamais un type
 * deviné. Une main, une Chain, un Trash ne servent pas `damage`.
 *
 * @param {?object} card l'objet servi
 * @returns {?{might: number, damage: number, trend: ?string, marks: Array<{kind: string, label: string, rule: string}>}}
 */
export function unitReading(card) {
    if (card === null || typeof card !== 'object' || !Object.hasOwn(card, 'damage') || typeof card.might !== 'number') {
        return null;
    }

    const printed = typeof card.printedMight === 'number' ? card.printedMight : null;
    const trend = printed === null || printed === card.might ? null : (card.might > printed ? 'up' : 'down');
    const buffs = typeof card.buffs === 'number' ? card.buffs : (card.buffed === true ? 1 : 0);
    const marks = [];

    if (card.stunned === true) {
        marks.push({ kind: 'stun', ...MARKS.stun });
    }
    if (card.empowered === true) {
        marks.push({ kind: 'emp', ...MARKS.emp });
    }
    if (buffs > 0) {
        marks.push({ kind: 'buff', label: buffs > 1 ? `buff ×${buffs}` : MARKS.buff.label, rule: MARKS.buff.rule });
    }
    if (typeof card.prevent === 'number') {
        marks.push({ kind: 'prev', label: `${MARKS.prev.label} ${card.prevent}`, rule: MARKS.prev.rule });
    }

    return { might: card.might, damage: typeof card.damage === 'number' ? card.damage : 0, trend, marks };
}

/**
 * ⚖️ n°1 — les causes servies, une ligne par cause, pour le panneau `I`. Le montant est signé ; la
 * source est nommée quand le serveur la nomme (un attaché), jamais devinée.
 *
 * @param {Array<{cause: string, amount: number, rule: string, source?: ?object}>} causes
 * @returns {Array<string>}
 */
export function causeLines(causes) {
    const words = { printed: 'imprimée', buff: 'compteur de Buff', attachment: 'attaché', effects: 'effets en cours' };

    return (causes ?? []).map((cause, index) => {
        const amount = index === 0 ? String(cause.amount) : (cause.amount >= 0 ? `+${cause.amount}` : String(cause.amount));
        const what = cause.source?.name ?? words[cause.cause] ?? cause.cause;

        return `${amount} ${what} (${cause.rule})`;
    });
}

/**
 * ⚖️ n°3 — les attachés visibles sous le porteur, BORNÉS à deux, et le compte de ceux qui restent.
 *
 * @param {Array<object>} attachments
 * @returns {{shown: Array<object>, more: number}}
 */
export function visibleAttachments(attachments) {
    const list = Array.isArray(attachments) ? attachments : [];

    return { shown: list.slice(0, 2), more: Math.max(0, list.length - 2) };
}

/**
 * ⚖️ n°6 — le « * » de la 738 et le siège qui suit, quand la file des tours est déformée. `next`
 * vaut `null` quand la file est la boucle de la 736 : l'alternance se lit alors seule.
 *
 * @param {?{additional?: boolean, queue?: Array<{seat: number, additional: boolean}>}} turn
 * @returns {{star: boolean, next: ?{seat: number, additional: boolean}}}
 */
export function turnMarker(turn) {
    const queue = Array.isArray(turn?.queue) ? turn.queue : [];

    return { star: turn?.additional === true, next: queue[0] ?? null };
}

/**
 * ⚖️ n°7 et n°8 — les lignes d'état d'un siège, dans l'ordre servi.
 *
 * @param {Array<{id: string, rule: string, source: ?object}>} conditions
 * @returns {Array<{id: string, word: string, rule: string, source: string, denies: boolean}>}
 */
export function conditionLines(conditions) {
    return (conditions ?? []).map((condition) => ({
        id: condition.id,
        word: CONDITION_WORDS[condition.id] ?? condition.id,
        rule: condition.rule,
        source: condition.source?.name ?? condition.source?.cardId ?? '',
        denies: DENYING.has(condition.id),
    }));
}

/**
 * ⚖️ n°9 — le mot de la couche d'un verdict, ou `null` quand la carte est offerte.
 *
 * @param {?{layer: string}} verdict `hand[].unplayable`
 * @returns {?string}
 */
export function layerWord(verdict) {
    if (verdict === null || typeof verdict !== 'object') {
        return null;
    }

    return LAYER_WORDS[verdict.layer] ?? verdict.layer;
}

/**
 * ⚖️ n°11 — le titre d'une information temporaire servie (`projection.shown`).
 *
 * @param {{kind: string, rule: string}} entry
 * @param {string} who le nom du siège
 * @returns {string}
 */
export function shownTitle(entry, who) {
    return entry.kind === 'reveal' ? `Révélé à tous · ${who}` : `Banni · ${who}`;
}

/* ---- Le rendu ----------------------------------------------------------- */

/**
 * <a id="appliquer-une-unite"></a>
 * Pose sur une face d'unité les `data-*` qui la DÉCRIVENT et les deux marques qui la RENDENT —
 * appelée par `cards.js applyState()`, donc aux deux Locations du Board et sur un nœud réutilisé
 * comme sur un nœud neuf (`board.js` `#flux-reconcilie`).
 *
 * @param {HTMLElement} node
 * @param {?object} card
 */
export function applyUnit(node, card) {
    const reading = unitReading(card);

    for (const name of ['damage', 'might', 'printedMight']) {
        const value = card?.[name];
        if (reading !== null && typeof value === 'number') {
            node.dataset[name] = String(value);
        } else {
            delete node.dataset[name];
        }
    }
    // 426 / 441.1.a / 423.1.a — par PRÉSENCE, jamais à `false` (`board.js` `#la-garnison`).
    node.toggleAttribute('data-buffed', reading !== null && card.buffed === true);
    node.toggleAttribute('data-empowered', reading !== null && card.empowered === true);
    node.toggleAttribute('data-stunned', reading !== null && card.stunned === true);

    node.querySelector(':scope > .rb-bd__stat')?.remove();
    node.querySelector(':scope > .rb-bd__marks')?.remove();

    if (reading === null) {
        delete node.dataset.mightCauses;

        return;
    }

    node.dataset.mightCauses = JSON.stringify(card.mightCauses ?? []);
    node.append(statNode(reading));
    if (reading.marks.length > 0) {
        node.append(marksNode(reading.marks));
    }
}

function statNode(reading) {
    const stat = document.createElement('span');
    stat.className = `rb-bd__stat${reading.trend ? ` is-${reading.trend}` : ''}`;
    stat.dataset.stat = '';

    if (reading.damage > 0) {
        stat.append(part('rb-bd__stat-dmg', String(reading.damage)), part('rb-bd__stat-sep', '/'), String(reading.might));
        stat.title = `${reading.damage} dégâts sur ${reading.might} de Might (143.1)`;
    } else {
        if (reading.trend !== null) {
            stat.append(part('rb-bd__stat-sign', reading.trend === 'up' ? '▲' : '▼'));
        }
        stat.append(String(reading.might));
        stat.title = `Might ${reading.might} (142.4.b)`;
    }

    return stat;
}

function marksNode(marks) {
    const host = document.createElement('div');
    host.className = 'rb-bd__marks';
    for (const mark of marks) {
        const node = part(`rb-bd__mark rb-bd__mark--${mark.kind}`, mark.label);
        node.dataset.mark = mark.kind;
        node.title = mark.rule;
        host.append(node);
    }

    return host;
}

/**
 * ⚖️ n°3 — les onglets des attachés, posés à côté de leur porteur : chacun porte l'`instanceId` de
 * l'attaché, donc il se désigne, se consulte (`I`) et porte ses gestes comme toute carte.
 * `known` rend un onglet déjà dessiné, pour la réconciliation (`board.js` `#flux-reconcilie`).
 *
 * @param {?object} card le porteur servi
 * @param {Map<string, HTMLElement>} known
 * @returns {Array<HTMLElement>}
 */
export function attachedTabs(card, known = new Map()) {
    const { shown, more } = visibleAttachments(card?.attachments);
    const tabs = shown.map((attached) => {
        const tab = known.get(attached.instanceId)?.hasAttribute('data-attached-to')
            ? known.get(attached.instanceId)
            : document.createElement('div');
        tab.className = 'rb-bd__attached';
        tab.dataset.attachedTo = String(card.instanceId);
        tab.dataset.instanceId = String(attached.instanceId);
        tab.dataset.cardId = String(attached.cardId ?? '');
        tab.dataset.cardName = String(attached.name ?? attached.cardId ?? '');
        const bonus = typeof attached.mightBonus === 'number' ? `+${attached.mightBonus}` : '';
        tab.replaceChildren(part('rb-bd__attached-name', attached.name ?? attached.cardId ?? ''), part('rb-bd__attached-bonus', bonus));
        tab.title = `${attached.name ?? attached.cardId} — attaché (434.1.b)${bonus ? `, ${bonus} Might (137)` : ''}`;

        return tab;
    });

    if (more > 0) {
        const tab = document.createElement('div');
        tab.className = 'rb-bd__attached rb-bd__attached--more';
        tab.dataset.attachedMore = String(card.instanceId);
        tab.append(part('rb-bd__attached-name', `+${more}`));
        tab.title = `${more} autre(s) attaché(s) (434.1.b.1)`;
        tabs.push(tab);
    }

    return tabs;
}

/**
 * ⚖️ n°9 — la carte de la main que le moteur n'offre pas : atténuée
 * (`.rb-bd-hand__card--unplayable`) et sa couche écrite dessus.
 *
 * @param {HTMLElement} node une carte de `.rb-bd-hand`
 * @param {?object} verdict `hand[].unplayable`
 */
export function applyVerdict(node, verdict) {
    const word = layerWord(verdict);
    node.classList.toggle('rb-bd-hand__card--unplayable', word !== null);
    node.querySelector(':scope > .rb-bd-hand__why')?.remove();

    if (word === null) {
        delete node.dataset.unplayableLayer;

        return;
    }

    node.dataset.unplayableLayer = verdict.layer;
    const why = part(`rb-bd-hand__why rb-bd-hand__why--${verdict.layer}`, word);
    why.title = `${verdict.reason} (${verdict.rule})`;
    node.append(why);
}

/**
 * ⚖️ n°7 et n°8 — la ligne d'état d'un siège, posée sur son BoardPlayer.
 *
 * @param {HTMLElement} host `.rb-bp__conds`
 * @param {Array<object>} conditions `seats[i].conditions`
 */
export function renderConditions(host, conditions) {
    const lines = conditionLines(conditions);
    host.hidden = lines.length === 0;
    host.replaceChildren(...lines.map((line) => {
        const node = document.createElement('span');
        node.className = `rb-bp__cond${line.denies ? '' : ' rb-bp__cond--info'}`;
        node.dataset.condition = line.id;
        node.append(line.word, ' ', part('rb-bp__cond-src', `— ${line.source} · ${line.rule}`));

        return node;
    }));
}

export function part(className, content) {
    const node = document.createElement('span');
    node.className = className;
    node.textContent = content;

    return node;
}

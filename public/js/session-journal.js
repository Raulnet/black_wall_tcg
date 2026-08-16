/*
 * Le tiroir de journal — suivre ce que l'IA et le joueur ont décidé, pendant qu'on joue.
 *
 * C'est un outil de mise au point, et il est écrit comme tel : il **ne traduit rien**. Un
 * `kind` vaut `mulligan`, une règle vaut `117`, une action vaut `declared:0,2` — ces chaînes
 * sont affichées telles quelles, parce que les traduire ici mettrait une seconde définition du
 * vocabulaire du jeu dans un fichier de débogage, où personne ne penserait à la corriger.
 *
 * La seule chaîne qu'il **regarde** au lieu de l'afficher est le préfixe d'`actionId`, et
 * uniquement pour décider quoi replier — voir ci-dessous.
 *
 * CE QU'IL MONTRE, ET POURQUOI CHAQUE COLONNE EST LÀ :
 *
 *  - **le siège et son contrôleur** — « qui » ;
 *  - **l'action retenue** — « quoi » ;
 *  - **ce qui a décidé** (`decidedBy`) — la seule colonne qui distingue `deck_plan` de ce sur
 *    quoi il s'est replié. Le siège dit ce qu'on a demandé, celle-ci dit ce qui a répondu ;
 *  - **le nombre d'alternatives** — sans lui, « le siège a gardé sa main » ne dit pas s'il
 *    pouvait faire autrement. Le détail se déplie, parce que onze lignes par décision noieraient
 *    le journal d'une partie entière.
 *
 * CE QU'IL REPLIE, ET POURQUOI C'EST UN FILTRE D'AFFICHAGE (décision Raulnet, 2026-08-16) :
 *
 * Les **gestes de rune isolés** — épuiser une carte, recycler une rune, et les deux annulations
 * qui les défont (164.2, 429.2) — sont repliés sous une ligne dépliable au lieu d'être listés un
 * par un. Un siège CPU en produit une poignée à chaque passage depuis la task-07, et ils noyaient
 * les décisions qu'on ouvre ce tiroir pour lire.
 *
 * **La donnée ne bouge pas d'un octet.** `session_decisions` continue de raconter une partie
 * complète — la mesure et le temps 3 du cycle du plan lisent la table, jamais cet écran — et le
 * repli vit ici, dans le module qui peint, et nulle part ailleurs. C'est la différence entre ne
 * pas montrer et ne pas écrire, et ce dépôt refuse la seconde en silence.
 *
 * **Replié et non absent**, parce qu'une ligne porte son rang (`#12`). Des rangs qui sautent sans
 * explication se lisent comme un journal troué — un joueur qui a tapé trois runes puis joué une
 * carte verrait le compteur bondir sans savoir de quoi —, là où « 3 gestes de rune · #4 → #6 » dit
 * à la fois ce qui a été fait et pourquoi le compteur avance. Le repli est donc la forme la plus
 * simple qui reste honnête, pas la plus riche : il ne résume rien, il cache des lignes intactes
 * derrière un `<details>`.
 *
 * **Trois choses restent dépliées, et chacune pour une raison** :
 *
 *  - **le PAIEMENT d'une carte** (444), qui est une vraie décision — laquelle des façons de payer
 *    un Total Cost a été retenue. Il porte son propre préfixe (`pay:{rang}`), donc le filtre ne
 *    peut pas l'attraper par accident. Le piège aurait été de filtrer sur le **mode** consommé,
 *    qui emploie exprès les mêmes verbes (`PaymentMode`) pour qu'un journal n'ait pas deux mots
 *    par geste selon qu'il a été fait à la main ou en payant ;
 *  - **un geste REFUSÉ par une règle**, qui n'est pas du bruit mais un fait : un siège qui bute
 *    trois fois sur la 415.1 est un défaut d'interface, et c'est le seul endroit qui le montre ;
 *  - **un verbe que ce module ne connaît pas.** La liste est fermée et recopiée de
 *    `RiftboundTurnActions` ; un cinquième verbe ajouté là-bas s'affichera ici tel quel plutôt que
 *    de disparaître en silence dans un filtre trop large.
 *
 * **Le filtre reconnaît un identifiant SERVI, il n'en fabrique aucun.** Il n'en dérive aucune
 * légalité et n'en compose aucune (§12.12) — il constate un préfixe pour choisir un gabarit.
 *
 * CE QU'IL NE MONTRE PAS : le flux fin des événements de §12.12. Il n'existe pas, et l'inventer
 * ici à partir de deux états comparés donnerait une animation plausible et fausse — c'est le
 * défaut précis que le contrat d'état nomme.
 */

/** Le journal est rechargé après chaque action ; ce cache évite de le redemander pour rien. */
let lastCount = -1;

/**
 * Le préfixe des actions portées par une carte du plateau qui ajoute des ressources
 * (`RiftboundTurnActions::ADD`). `pay:` est un autre préfixe, et c'est ce qui met le paiement de
 * la 444 hors d'atteinte de ce filtre sans qu'aucune exception ne soit écrite.
 */
const ADD = 'add';

/**
 * Les quatre verbes de la famille 164.2 / 429.2, recopiés de `RiftboundTurnActions`.
 *
 * **Fermée à dessein.** Un `add:` dont le verbe n'est pas là-dedans reste affiché : mieux vaut une
 * ligne de trop qu'un geste inventé plus tard qui disparaîtrait sans que personne ne le voie.
 * `ready` et `takeback` sont les ANNULATIONS des deux premiers — les replier avec elles est le
 * point même du filtre, puisqu'un aller-retour est le bruit le plus pur qui soit.
 */
const RUNE_GESTURES = ['exhaust', 'recycle', 'ready', 'takeback'];

/** Une décision que la règle a appliquée (`DecisionOutcome::Accepted`). */
const ACCEPTED = 'accepted';

/**
 * @param {HTMLElement} host  le corps de l'offcanvas
 * @param {string}      url   la route du journal
 * @param {boolean}     force recharge même si rien n'a bougé (ouverture du tiroir)
 */
export async function refreshJournal(host, url, force = false) {
    if (!host) { return; }

    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();

        if (!response.ok || !body.success) {
            throw new Error(body?.error?.message ?? 'Journal illisible.');
        }

        if (!force && body.meta.count === lastCount) { return; }
        lastCount = body.meta.count;

        paint(host, body.data, body.meta);
    } catch (error) {
        host.replaceChildren(diag('error', '—', error.message, ''));
    }
}

function paint(host, entries, meta) {
    if (entries.length === 0) {
        // Un état vide qui dit pourquoi, jamais un tiroir blanc : une partie sans décision est
        // une partie où personne n'a encore eu la main, pas un journal cassé.
        host.replaceChildren(empty(meta));

        return;
    }

    host.replaceChildren(...rows(entries));
}

/**
 * Les lignes du tiroir, gestes de rune repliés par SÉRIE CONSÉCUTIVE.
 *
 * Une série et non un total : replier tous les gestes d'une partie sous une ligne unique les
 * sortirait de leur place dans le déroulé, et le journal cesserait d'être chronologique — ce qui
 * est la seule chose qu'on lui demande sans réserve. Une série se referme dès qu'autre chose
 * arrive, donc l'ordre servi est préservé exactement.
 *
 * @param {Array<object>} entries les décisions, du plus ancien au plus récent (`journalOf`)
 * @returns {Array<HTMLElement>}
 */
function rows(entries) {
    const nodes = [];
    let run = [];

    const flush = () => {
        if (run.length > 0) {
            nodes.push(folded(run));
            run = [];
        }
    };

    for (const entry of entries) {
        if (foldable(entry)) {
            run.push(entry);
            continue;
        }

        flush();
        nodes.push(line(entry));
    }

    flush();

    return nodes;
}

/**
 * Ce geste se replie-t-il ? Un geste de rune que la règle a appliqué, et rien d'autre.
 *
 * Les deux conditions sont là pour deux raisons distinctes : le verbe dit que c'est du bruit de
 * ressource, l'issue dit qu'il n'y a rien à en apprendre. Un refus reste une information — c'est
 * là qu'on voit un siège buter sur la même règle — donc il sort de la série et s'affiche.
 *
 * `export` pour le seul test unitaire (`tests/js/unit/session-journal.test.js`) : la fonction est
 * pure, et l'exporter est la façon la moins invasive de la mettre à portée du runner `node:test`.
 * Aucun autre module ne l'importe, et aucun ne le doit — le repli est une décision d'affichage de
 * ce tiroir-ci.
 */
export function foldable(entry) {
    return entry.outcome === ACCEPTED && runeGesture(entry.actionId);
}

/**
 * `add:{verbe}:{instance}` avec un verbe connu, ou `false`.
 *
 * La découpe se fait à la main plutôt qu'avec `split(':', 3)` : en JavaScript la limite TRONQUE au
 * lieu de garder le reste, et un identifiant d'instance contient lui-même des deux-points
 * (`p0:rune-3:0`) — c'est le piège que `RiftboundTurnActions::parse()` documente côté serveur.
 * Ici seul le verbe est lu, donc il suffit de s'arrêter au premier séparateur et d'exiger qu'il
 * reste quelque chose derrière : sans ça `add:exhaust:` passerait pour un geste.
 *
 * `export` pour le test unitaire, même raison que `foldable()` juste au-dessus.
 */
export function runeGesture(actionId) {
    if (typeof actionId !== 'string' || !actionId.startsWith(`${ADD}:`)) { return false; }

    const rest = actionId.slice(ADD.length + 1);
    const separator = rest.indexOf(':');

    if (separator <= 0 || separator === rest.length - 1) { return false; }

    return RUNE_GESTURES.includes(rest.slice(0, separator));
}

/**
 * Une série de gestes de rune, sous une ligne dépliable.
 *
 * Le résumé porte le **compte et les rangs**, qui sont ce qui manquerait si la série était
 * simplement absente : les rangs continuent de se suivre d'une ligne à l'autre du tiroir, et le
 * lecteur voit où sont passés ceux qui ne s'affichent pas.
 *
 * Le dépliage rend les lignes RÉELLES, construites par `line()` comme n'importe quelle autre —
 * un résumé qui reformulerait ce qui a été fait serait une seconde lecture de la partie, et une
 * seconde lecture finit toujours par dire autre chose que la première.
 */
function folded(entries) {
    const node = document.createElement('details');
    // Le thème connaît la LIGNE de diagnostic et pas le GROUPE : `.rb-diag` est `display: flex` et
    // mettrait le résumé et les lignes dépliées côte à côte. La classe est en CSS custom, et elle
    // doit remonter au design comme la marque `[data-playable]` avant elle (`public/css/app.css`).
    node.className = 'rb-diag-fold';

    const summary = document.createElement('summary');
    summary.className = 'rb-diag__path';

    const first = entries[0].sequence;
    const last = entries[entries.length - 1].sequence;
    const span = first === last ? `#${first}` : `#${first} → #${last}`;
    const label = entries.length === 1 ? 'geste de rune' : 'gestes de rune';

    summary.textContent = `${entries.length} ${label} · ${span}`;

    node.append(summary, ...entries.map(line));

    return node;
}

function empty(meta) {
    const node = document.createElement('p');
    node.className = 'rb-empty';
    node.textContent = `Aucune décision encore prise — la partie est en « ${meta.lifecycle} ».`;

    return node;
}

/*
 * Une ligne de journal est une ligne de diagnostic (§15.8), pas une table : le composant existe,
 * il porte déjà l'identifiant en mono, le message et le chemin atténué.
 *
 * Le liseré distingue **qui a décidé** et rien d'autre. Il ne dit pas « bien » ou « mal » : ce
 * projet ne note pas une décision, il la rapporte — la couleur dirait un jugement que rien ne
 * calcule.
 */
function line(entry) {
    const node = diag(
        entry.controller === 'cpu' ? 'warning' : 'ok',
        `#${entry.sequence}`,
        '',
        // `refusedCode` en queue, et il est arrivé AVEC le repli des gestes de rune : le filtre
        // fait que la plupart des `add:` visibles sont désormais des refus, et une ligne qui ne
        // dirait pas pourquoi elle est restée se lirait comme une incohérence du repli. Le code
        // fermé et non la phrase (`refusedReason`), qui cite l'action et déborderait le rail.
        [entry.rule, entry.kind, entry.outcome === ACCEPTED ? null : entry.refusedCode]
            .filter(Boolean)
            .join(' · '),
    );

    const message = node.querySelector('.rb-diag__msg');
    message.append(
        strong(`Siège ${entry.seat}`),
        text(` ${entry.controller} — `),
        code(entry.actionId),
    );

    if (entry.decidedBy) {
        // Ce qui a répondu, quand ce n'est pas la personne devant l'écran.
        message.append(text(' par '), code(entry.decidedBy));
    }

    message.append(details(entry));

    return node;
}

function details(entry) {
    const node = document.createElement('details');
    const summary = document.createElement('summary');
    summary.className = 'rb-diag__path';
    summary.textContent = `${entry.alternatives.length} alternatives`;
    node.append(summary);

    const setAside = entry.detail?.setAside ?? [];
    const drawn = entry.detail?.drawn ?? [];
    node.append(
        row('écartées', setAside),
        row('repiochées', drawn),
        row('offertes', entry.alternatives.map((action) => action.id)),
    );

    return node;
}

function row(label, values) {
    const node = document.createElement('div');
    node.className = 'rb-diag__path';
    // « — » et non une ligne absente : zéro carte écartée est une réponse (un keep), et masquer
    // la ligne la rendrait indistinguable d'une donnée manquante.
    node.textContent = `${label} : ${values.length === 0 ? '—' : values.join(', ')}`;

    return node;
}

function diag(level, id, message, path) {
    const node = document.createElement('div');
    node.className = `rb-diag rb-diag--${level}`;
    node.append(span('rb-diag__id', id), span('rb-diag__msg', message), span('rb-diag__path', path));

    return node;
}

function span(className, content) {
    const node = document.createElement('span');
    node.className = className;
    node.textContent = content;

    return node;
}

function code(content) {
    const node = document.createElement('code');
    node.textContent = content;

    return node;
}

function strong(content) {
    const node = document.createElement('strong');
    node.textContent = content;

    return node;
}

function text(content) {
    return document.createTextNode(content);
}

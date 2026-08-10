/*
 * Le tiroir de journal — suivre ce que l'IA et le joueur ont décidé, pendant qu'on joue.
 *
 * C'est un outil de mise au point, et il est écrit comme tel : il **n'interprète rien**. Un
 * `kind` vaut `mulligan`, une règle vaut `117`, une action vaut `declared:0,2` — ces chaînes
 * sont affichées telles quelles, parce que les traduire ici mettrait une seconde définition du
 * vocabulaire du jeu dans un fichier de débogage, où personne ne penserait à la corriger.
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
 * CE QU'IL NE MONTRE PAS : le flux fin des événements de §12.12. Il n'existe pas, et l'inventer
 * ici à partir de deux états comparés donnerait une animation plausible et fausse — c'est le
 * défaut précis que le contrat d'état nomme.
 */

/** Le journal est rechargé après chaque action ; ce cache évite de le redemander pour rien. */
let lastCount = -1;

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

    host.replaceChildren(...entries.map(line));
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
        `${entry.rule} · ${entry.kind}`,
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

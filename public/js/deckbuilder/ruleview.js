/*
 * La règle citée, lue sans quitter le deck.
 *
 * Une checklist qui cite `103.2.b` et oblige à ouvrir un autre onglet pour savoir ce que
 * `103.2.b` dit n'a fait que déplacer le problème du badge « Illegal ». L'offcanvas répond
 * sur place, et rend au déclencheur le focus qu'il lui avait pris.
 *
 * Le texte vient de `/api/rules/{jeu}/{numéro}` — le même endpoint que `/rules`, donc une
 * seule source pour une règle donnée. **Rien n'est reconstruit ici** : ni le texte, ni le
 * titre, ni les renvois.
 */

import { clear } from './dom.js';

/** Les règles déjà lues. Un règlement ne change pas en cours de session. */
const cache = new Map();

let offcanvas = null;
let element = null;
let opener = null;

export function open(gameSlug, index, trigger) {
    opener = trigger;
    const panel = ensurePanel();

    panel.querySelector('[data-rule-index]').textContent = `Rule ${index}`;
    const body = panel.querySelector('[data-rule-body]');
    clear(body);
    body.appendChild(skeleton());

    offcanvas.show();
    load(gameSlug, index, body);
}

async function load(gameSlug, index, body) {
    try {
        const rule = cache.get(index) || await fetchRule(gameSlug, index);
        cache.set(index, rule);
        clear(body);
        body.appendChild(render(rule));
    } catch (error) {
        clear(body);

        const failure = document.createElement('div');
        failure.className = 'rb-empty rb-empty--error';
        const title = document.createElement('p');
        title.className = 'rb-empty__title';
        title.textContent = 'Rule unavailable';
        const text = document.createElement('p');
        text.className = 'rb-empty__text';
        // On nomme le numéro : « une règle est introuvable » n'aide pas à savoir laquelle.
        text.textContent = `Rule ${index} could not be loaded.`;
        failure.append(title, text);
        body.appendChild(failure);
    }
}

async function fetchRule(gameSlug, index) {
    const response = await fetch(`/api/rules/${gameSlug}/${index}`, {
        headers: { Accept: 'application/json' },
    });
    const payload = await response.json();

    if (!response.ok || payload.success !== true) {
        throw new Error(payload.error?.message || 'Unknown rule');
    }

    return payload.data;
}

function render(rule) {
    const wrapper = document.createElement('div');
    wrapper.className = 'rb-ruleview';

    const path = document.createElement('p');
    path.className = 'rb-rulepath';
    // Le chemin situe la règle : une phrase de règlement isolée ne dit pas de quoi elle parle.
    path.textContent = [rule.part, rule.section, rule.parent].filter(Boolean).join(' › ');
    wrapper.appendChild(path);

    // `.rb-rule` est une grille `84px 1fr` : le numéro dans la première colonne, le texte
    // dans la seconde. Un seul enfant tomberait dans les 84 px et s'y enroulerait mot par mot.
    const rule_ = document.createElement('div');
    rule_.className = 'rb-rule';
    rule_.dataset.depth = String(rule.depth ?? 1);

    const id = document.createElement('span');
    id.className = 'rb-rule__id';
    id.textContent = rule.index;
    rule_.appendChild(id);

    const body = document.createElement('span');
    body.className = 'rb-rule__body';
    writeRuleText(body, rule.text || 'This rule has no text in this language.');
    rule_.appendChild(body);

    wrapper.appendChild(rule_);

    if (rule.cites?.length) {
        wrapper.appendChild(references('Cites', rule.cites));
    }

    if (rule.citedBy?.length) {
        // Ce que la base sait et que le document ne dit pas : qui dépend de cette règle.
        wrapper.appendChild(references('Cited by', rule.citedBy));
    }

    const full = document.createElement('a');
    full.className = 'btn btn-secondary btn-sm';
    full.href = rule.url;
    full.textContent = 'Open in the rulebook';
    wrapper.appendChild(full);

    return wrapper;
}

/**
 * Écrit le texte d'une règle en rendant le **gras** du document.
 *
 * L'API renvoie le markdown intact — c'est la source, et la base en est une projection.
 * Le rendre en `<strong>` construits à la main plutôt qu'en `innerHTML` : le texte reste
 * de la donnée serveur, et un `**` affiché tel quel dans une citation de règlement passe
 * pour un défaut d'affichage.
 *
 * Le gras du document marque un **terme défini**, ce que `RuleTextExtension` explique en
 * détail côté serveur ; on n'en fait donc ni un lien ni une couleur, exactement comme lui.
 */
function writeRuleText(node, text) {
    const pattern = /\*\*(.+?)\*\*/gs;
    let cursor = 0;
    let match = pattern.exec(text);

    while (match !== null) {
        if (match.index > cursor) {
            node.appendChild(document.createTextNode(text.slice(cursor, match.index)));
        }

        const strong = document.createElement('strong');
        strong.textContent = match[1];
        node.appendChild(strong);

        cursor = match.index + match[0].length;
        match = pattern.exec(text);
    }

    if (cursor < text.length) {
        node.appendChild(document.createTextNode(text.slice(cursor)));
    }
}

function references(label, indexes) {
    const block = document.createElement('div');
    block.className = 'rb-seealso';

    const heading = document.createElement('span');
    heading.className = 'rb-label';
    heading.textContent = label;
    block.appendChild(heading);

    indexes.forEach((index) => {
        const chip = document.createElement('span');
        chip.className = 'rb-ruleref';
        chip.textContent = index;
        block.appendChild(chip);
    });

    return block;
}

function skeleton() {
    const wrapper = document.createElement('div');
    for (let i = 0; i < 3; i += 1) {
        const line = document.createElement('div');
        line.className = 'rb-skeleton rb-skeleton--line';
        wrapper.appendChild(line);
    }

    return wrapper;
}

/**
 * Le panneau est construit une fois et réutilisé.
 *
 * Bootstrap gère le piège à focus et la fermeture par `Échap` ; le focus rendu au
 * déclencheur, lui, demande la ligne ci-dessous — sans elle, fermer le panneau renvoie le
 * focus au `<body>` et la navigation au clavier repart du haut de la page.
 */
function ensurePanel() {
    if (element) {
        return element;
    }

    element = document.createElement('div');
    element.className = 'offcanvas offcanvas-end';
    element.tabIndex = -1;
    element.setAttribute('aria-labelledby', 'rule-offcanvas-title');
    element.style.setProperty('--bs-offcanvas-width', '480px');

    const header = document.createElement('div');
    header.className = 'offcanvas-header';

    const title = document.createElement('h2');
    title.className = 'rb-hud-title';
    title.id = 'rule-offcanvas-title';
    title.setAttribute('data-rule-index', '');
    header.appendChild(title);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('data-bs-dismiss', 'offcanvas');
    close.setAttribute('aria-label', 'Close');
    header.appendChild(close);

    const body = document.createElement('div');
    body.className = 'offcanvas-body';
    body.setAttribute('data-rule-body', '');

    element.append(header, body);
    document.body.appendChild(element);

    offcanvas = new bootstrap.Offcanvas(element);
    element.addEventListener('hidden.bs.offcanvas', () => opener?.focus());

    return element;
}

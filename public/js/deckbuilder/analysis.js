/*
 * La colonne d'analyse : deux KPI, une courbe, un équilibre, des jauges. Aucun `fetch`.
 *
 * **SVG écrit à la main, aucune librairie.** Trois graphes de cette forme tiennent en
 * ~150 lignes, héritent de `currentColor` et évitent d'avoir à re-thémer une bibliothèque
 * qui arrondit tout par défaut. Si une librairie devient un jour nécessaire, ce sera une
 * décision séparée, pas un import opportuniste.
 *
 * Ce que ce module ne fait jamais : recalculer. Les chiffres viennent du serveur, où vit
 * l'hypergéométrique. Une seconde implémentation divergerait, et c'est celle qu'on verrait.
 */

import { clear } from './dom.js';

/** Ordre fixe des domaines dans la barre empilée — il ne suit pas les quantités. */
const DOMAIN_ORDER = ['fury', 'calm', 'mind', 'body', 'order', 'chaos', 'colorless'];

/**
 * L'ouverture du bloc de détail, retenue **hors** du store : c'est un état d'affichage local,
 * pas un état du deck, et le faire transiter par le store le ferait voyager dans l'url.
 */
let expanded = false;

export function render(container, state) {
    const { analysis, analysisPending } = state;

    clear(container);

    if (!analysis) {
        container.appendChild(neverComputed(analysisPending));

        return;
    }

    container.appendChild(freshness(analysis, analysisPending));
    container.appendChild(kpis(analysis.kpis));
    container.appendChild(curve(analysis.curve));
    container.appendChild(domainBalance(analysis.domainBalance));
    analysis.meters.forEach((meter) => container.appendChild(gauge(meter)));

    if ((analysis.details || []).length > 0) {
        container.appendChild(details(analysis.details));
    }
}

/**
 * Le détail, replié.
 *
 * **Le résumé au-dessus lit 5 charges utiles sur 27** : le reste est calculé, stocké, et
 * n'était affiché nulle part. Le déplier est une décision du lecteur, pas du panneau — la
 * colonne est étroite et ces nombres répondent à des questions qu'on ne se pose pas à chaque
 * carte ajoutée.
 *
 * `<details>` natif plutôt qu'un bouton et une classe : il porte déjà l'état ouvert/fermé, le
 * clavier, et l'annonce du lecteur d'écran, et il reste ouvert sans JS si le script échoue.
 * L'ouverture est conservée d'un rendu à l'autre parce que le panneau est reconstruit à chaque
 * mutation du deck — sans ça, ajouter une carte le refermerait sous les doigts.
 */
function details(sections) {
    const box = document.createElement('details');
    box.className = 'rb-chart';
    box.open = expanded;
    box.addEventListener('toggle', () => {
        expanded = box.open;
    });

    const label = document.createElement('summary');
    label.className = 'rb-hud-title';
    label.textContent = 'All KPI';
    box.appendChild(label);

    sections.forEach((group) => {
        const heading = document.createElement('h4');
        heading.className = 'rb-label';
        heading.textContent = group.title;
        box.appendChild(heading);

        // `<dl>` de paires, mises en ligne par les **utilitaires Bootstrap** : le thème n'a
        // pas de composant clef/valeur, et §13.2 veut qu'on épuise les utilitaires avant
        // d'écrire du CSS. Le `<div>` intermédiaire est la forme HTML5 qui autorise à
        // grouper un `dt` et son `dd`.
        const list = document.createElement('dl');
        list.className = 'mb-3';

        group.rows.forEach((row) => {
            const pair = document.createElement('div');
            pair.className = 'd-flex justify-content-between gap-3';

            const term = document.createElement('dt');
            term.className = 'rb-label fw-normal';
            term.textContent = row.label;

            const value = document.createElement('dd');
            value.className = 'mb-0 text-nowrap';
            // `—` et non `0` : une valeur absente et une valeur nulle sont deux réponses
            // différentes, et les confondre est ce qui fait lire un deck sans mesure comme un
            // deck mesuré à zéro.
            value.textContent = row.value === null ? '—' : row.value;

            pair.append(term, value);
            list.appendChild(pair);
        });

        box.appendChild(list);
    });

    return box;
}

/**
 * L'état de fraîcheur accompagne **toujours** les chiffres.
 *
 * Un chiffre dont on ne sait pas s'il est encore vrai est pire qu'un chiffre absent : on le
 * lit avec la même confiance qu'un chiffre à jour, et c'est là qu'on décide sur du faux.
 */
function freshness(analysis, pending) {
    const box = document.createElement('p');
    box.className = 'rb-cadence';

    if (pending) {
        box.textContent = 'Recomputing…';

        return box;
    }

    if (analysis.stale) {
        box.textContent = analysis.changesSince > 0
            ? `Outdated — ${analysis.changesSince} change(s) since`
            : 'Outdated';
    } else {
        box.textContent = 'Up to date';
    }

    const when = document.createElement('span');
    when.className = 'rb-unit';
    // La date **et** la version d'algorithme : deux analyses du même deck peuvent différer
    // parce que le calcul a changé, pas le deck.
    when.textContent = ` · ${formatDate(analysis.computedAt)} · v${analysis.schemaVersion ?? '?'}`;
    box.appendChild(when);

    // Le recalcul suit normalement une mutation, avec 600 ms de retard. Mais un deck ouvert
    // après coup affiche une analyse périmée que **rien** ne relancerait tant qu'on n'y
    // touche pas : constater qu'un chiffre est faux sans pouvoir le corriger est la moitié
    // inutile de la marque de fraîcheur.
    if (analysis.stale) {
        const again = document.createElement('button');
        again.type = 'button';
        again.className = 'btn btn-secondary btn-sm ms-2';
        again.setAttribute('data-recompute', '');
        again.textContent = 'Recompute';
        box.appendChild(again);
    }

    return box;
}

function neverComputed(pending) {
    const box = document.createElement('div');
    box.className = 'rb-empty';

    const title = document.createElement('p');
    title.className = 'rb-empty__title';
    title.textContent = pending ? 'Computing…' : 'Not analysed yet';
    box.appendChild(title);

    const text = document.createElement('p');
    text.className = 'rb-empty__text';
    text.textContent = pending
        ? 'The first run takes a moment.'
        : 'Add a card and the analysis runs on its own.';
    box.appendChild(text);

    return box;
}

/**
 * Les deux KPI de tête. **Aucune valeur n'est colorée** : les seuils qui feraient qu'une
 * probabilité est bonne ou risquée relèvent du métier et ne sont pas décidables avant qu'un
 * corpus de decks existe. Colorer sans seuil reviendrait à inventer le seuil.
 */
function kpis(values) {
    const row = document.createElement('div');
    row.className = 'rb-metricbar';

    values.forEach((kpi) => {
        const stat = document.createElement('div');
        stat.className = 'rb-stat';

        const label = document.createElement('span');
        label.className = 'rb-stat__label';
        label.textContent = kpi.label;
        stat.appendChild(label);

        const value = document.createElement('span');
        value.className = 'rb-stat__value';
        value.textContent = kpi.value === null ? '—' : `${kpi.value}`;

        if (kpi.unit && kpi.value !== null) {
            const unit = document.createElement('span');
            unit.className = 'rb-unit';
            unit.textContent = kpi.unit;
            value.appendChild(unit);
        }

        stat.appendChild(value);

        const hint = document.createElement('span');
        hint.className = 'rb-stat__ctx';
        hint.textContent = kpi.hint;
        stat.appendChild(hint);

        row.appendChild(stat);
    });

    return row;
}

/**
 * Courbe de coût : des colonnes, **une seule teinte**, le pic étiqueté seul.
 *
 * Pas d'empilement par domaine : la question « combien de cartes à 3 » et la question
 * « de quels domaines » sont deux lectures, et les superposer rend les deux approximatives.
 * Un coût absent reste à zéro — un trou dans une courbe est une information.
 */
function curve(bars) {
    const block = section('Cost curve');

    if (bars.length === 0) {
        return block;
    }

    // La structure est celle que le thème attend, et elle n'est pas devinable : `.rb-bars`
    // est une rangée en `align-items: flex-end` où **chaque barre porte sa hauteur**, et
    // `.rb-axis` est une rangée *sœur* d'étiquettes, pas un enfant des barres. Nicher les
    // étiquettes dans les colonnes donnait des barres horizontales.
    const chart = document.createElement('div');
    chart.className = 'rb-bars';

    bars.forEach((bar) => {
        const column = document.createElement('div');
        column.className = bar.peak ? 'rb-bar rb-bar--peak' : 'rb-bar';
        column.style.setProperty('height', `${bar.height}%`);
        // Chaque colonne porte sa lecture complète : un graphe sans équivalent textuel est
        // muet au lecteur d'écran, et un `title` ne suffit pas.
        column.setAttribute('role', 'img');
        column.setAttribute('aria-label', `Cost ${bar.cost}: ${bar.copies} card(s)`);
        column.dataset.cost = bar.cost;

        // Étiquetage direct **sélectif** : un nombre sur chaque barre transforme le graphe
        // en table mal alignée.
        if (bar.peak) {
            const value = document.createElement('span');
            value.className = 'rb-bar__value';
            value.textContent = bar.copies;
            column.appendChild(value);
        }

        chart.appendChild(column);
    });

    const axis = document.createElement('div');
    axis.className = 'rb-axis';
    bars.forEach((bar) => {
        const tick = document.createElement('span');
        tick.textContent = bar.cost;
        axis.appendChild(tick);
    });

    block.append(chart, axis);

    return block;
}

/**
 * Équilibre de domaine : barre empilée **horizontale**, ordre fixe, étiquette et symbole
 * dans le segment.
 *
 * La palette de domaines échoue au test de deutéranopie sur `Chaos ↔ Mind` : la couleur ne
 * peut donc rien porter seule, et chaque segment nomme son domaine.
 */
function domainBalance(segments) {
    const block = section('Domain balance');

    if (segments.length === 0) {
        return block;
    }

    const ordered = [...segments].sort(
        (a, b) => DOMAIN_ORDER.indexOf(a.key) - DOMAIN_ORDER.indexOf(b.key),
    );

    const bar = document.createElement('div');
    bar.className = 'rb-stackbar';

    ordered.forEach((segment) => {
        const part = document.createElement('span');
        part.className = `rb-stackbar__seg rb-stackbar__seg--${segment.key}`;
        part.style.setProperty('flex-basis', `${segment.share}%`);
        part.setAttribute('role', 'img');
        part.setAttribute('aria-label', `${segment.key}: ${segment.copies} card(s)`);
        part.dataset.domain = segment.key;
        // `.rb-stackbar__seg` centre son propre contenu : l'étiquette va **dans** le segment,
        // pas dessous, parce que la palette échoue au test de deutéranopie sur
        // `Chaos ↔ Mind` et que la couleur ne peut donc rien porter seule.
        //
        // Le **nom entier**, pas son initiale : `Chaos`, `Calm` et `Colorless` commencent
        // tous par C, et une initiale les rendrait indistinguables au moment précis où elle
        // est censée compenser la couleur. Le segment tronque proprement s'il est étroit,
        // et la légende sous la barre porte de toute façon la correspondance complète.
        part.textContent = `${segment.key} ${segment.copies}`;

        bar.appendChild(part);
    });

    block.appendChild(bar);

    const legend = document.createElement('div');
    legend.className = 'rb-stackbar__legend';

    ordered.forEach((segment) => {
        const key = document.createElement('span');
        key.className = 'rb-stackbar__key';

        const swatch = document.createElement('span');
        swatch.className = `rb-stackbar__swatch rb-stackbar__seg--${segment.key}`;
        legend.appendChild(key);
        key.append(swatch, document.createTextNode(`${segment.key} ${segment.copies}`));
    });

    // **La convention de comptage est écrite, pas devinée.** Une carte bi-domaine compte
    // sous *chacun* de ses domaines (`kpi-resources.md#bi-domaines`), donc les parts sont
    // des parts de mentions de domaine et non de cartes : sans cette phrase, un total
    // supérieur au nombre de cartes du deck passe pour une erreur de calcul.
    const note = document.createElement('p');
    note.className = 'rb-truncation-note';
    note.textContent = 'A dual-domain card counts under each of its domains, so shares are of '
        + 'domain mentions rather than of cards.';

    block.append(legend, note);

    return block;
}

/**
 * Une jauge. `role="meter"` avec ses `aria-value*`, et la valeur **écrite à côté** : une
 * barre sans son nombre oblige à estimer à l'œil ce que le serveur connaît exactement.
 */
function gauge(meter) {
    const block = document.createElement('div');
    block.className = 'rb-progress-step';

    const name = document.createElement('span');
    name.className = 'rb-progress-step__name';
    name.textContent = meter.label;
    block.appendChild(name);

    const track = document.createElement('div');
    track.className = 'rb-meter';
    track.setAttribute('role', 'meter');
    track.setAttribute('aria-valuenow', String(meter.value));
    track.setAttribute('aria-valuemin', String(meter.min));
    track.setAttribute('aria-valuemax', String(meter.max));
    track.setAttribute('aria-label', meter.label);

    const fill = document.createElement('div');
    fill.className = 'rb-meter__fill';
    const span = meter.max - meter.min || 1;
    fill.style.setProperty('width', `${Math.min(100, Math.max(0, ((meter.value - meter.min) / span) * 100))}%`);
    track.appendChild(fill);
    block.appendChild(track);

    const value = document.createElement('span');
    value.className = 'rb-num';
    value.textContent = `${meter.value}${meter.unit}`;
    block.appendChild(value);

    return block;
}

function section(title) {
    const block = document.createElement('section');
    block.className = 'rb-chart';

    const heading = document.createElement('h3');
    heading.className = 'rb-hud-title';
    heading.textContent = title;
    block.appendChild(heading);

    return block;
}

function formatDate(iso) {
    const date = new Date(iso);

    return Number.isNaN(date.getTime()) ? 'unknown date' : date.toLocaleString();
}

/*
 * L'import d'une liste collée : relecture ligne par ligne, prévisualisation, puis décision.
 *
 * **Rien n'est écrit avant que quelqu'un ait tranché.** Le premier appel est un `dryRun` qui
 * ne fait que rendre un rapport ; l'écriture demande un second appel, donc un clic sur un
 * bouton dont l'étiquette dit ce qu'il va faire. Une liste de soixante lignes dont trois
 * sont fautives importe les cinquante-sept autres — mais seulement après confirmation.
 *
 * Les deux modes sont des **boutons radio**, sans défaut coché : remplacer un deck et lui
 * ajouter des cartes sont deux gestes irréconciliables, et deviner lequel est demandé est la
 * façon la plus rapide de détruire une composition.
 */

import { clear } from './dom.js';

let element = null;
let offcanvas = null;
let opener = null;
let deckId = null;
let onApplied = null;
let lastReport = null;

export function configure(id, applied) {
    deckId = id;
    onApplied = applied;
}

export function open(trigger) {
    opener = trigger;
    ensurePanel();
    offcanvas.show();
    element.querySelector('[data-import-text]').focus();
}

function ensurePanel() {
    if (element) {
        return;
    }

    element = document.createElement('div');
    element.className = 'offcanvas offcanvas-end';
    element.tabIndex = -1;
    element.setAttribute('aria-labelledby', 'import-offcanvas-title');
    element.style.setProperty('--bs-offcanvas-width', '560px');

    const header = document.createElement('div');
    header.className = 'offcanvas-header';

    const title = document.createElement('h2');
    title.className = 'rb-hud-title';
    title.id = 'import-offcanvas-title';
    title.textContent = 'Import a deck list';
    header.appendChild(title);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('data-bs-dismiss', 'offcanvas');
    close.setAttribute('aria-label', 'Close');
    header.appendChild(close);

    const body = document.createElement('div');
    body.className = 'offcanvas-body';
    body.append(textarea(), modes(), actions(), report());

    element.append(header, body);
    document.body.appendChild(element);

    offcanvas = new bootstrap.Offcanvas(element);
    element.addEventListener('hidden.bs.offcanvas', () => opener?.focus());
}

function textarea() {
    const wrapper = document.createElement('div');

    const label = document.createElement('label');
    label.className = 'form-label';
    label.setAttribute('for', 'import-text');
    label.textContent = 'Paste a deck list — the same format as the Text view';
    wrapper.appendChild(label);

    const field = document.createElement('textarea');
    field.id = 'import-text';
    field.className = 'form-control rb-decktext';
    field.setAttribute('data-import-text', '');
    // Douze lignes minimum : en dessous, une liste de deck se relit par la fenêtre d'une
    // meurtrière, et les erreurs qu'on vient corriger sont hors de vue.
    field.rows = 14;
    field.spellcheck = false;
    wrapper.appendChild(field);

    return wrapper;
}

function modes() {
    const group = document.createElement('fieldset');
    group.className = 'rb-form';

    const legend = document.createElement('legend');
    legend.className = 'rb-label';
    legend.textContent = 'What to do with the cards already in the deck';
    group.appendChild(legend);

    [
        ['merge', 'Merge', 'Add these quantities on top of what is already there.'],
        ['replace', 'Replace', 'Empty the deck first, then import. Destructive.'],
    ].forEach(([value, label, description]) => {
        const choice = document.createElement('label');
        choice.className = 'rb-choice';

        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'import-mode';
        input.value = value;
        // **Aucun mode n'est coché au départ** : le bouton d'import reste désactivé tant
        // qu'on n'a pas choisi, ce qui rend le choix impossible à subir par défaut.
        input.className = 'form-check-input';
        choice.appendChild(input);

        const title = document.createElement('span');
        title.className = 'rb-choice__title';
        title.textContent = label;

        const desc = document.createElement('span');
        desc.className = 'rb-choice__desc';
        desc.textContent = description;

        choice.append(title, desc);
        group.appendChild(choice);
    });

    group.addEventListener('change', refreshApplyState);

    return group;
}

function actions() {
    const row = document.createElement('div');
    row.className = 'rb-formbar';

    const check = document.createElement('button');
    check.type = 'button';
    check.className = 'btn btn-secondary btn-sm';
    check.textContent = 'Check the list';
    check.addEventListener('click', () => run(true));
    row.appendChild(check);

    const apply = document.createElement('button');
    apply.type = 'button';
    apply.className = 'btn btn-primary btn-sm';
    apply.setAttribute('data-import-apply', '');
    apply.disabled = true;
    apply.textContent = 'Import';
    apply.addEventListener('click', () => run(false));
    row.appendChild(apply);

    return row;
}

function report() {
    const box = document.createElement('div');
    box.setAttribute('data-import-report', '');
    box.setAttribute('role', 'status');
    box.setAttribute('aria-live', 'polite');

    return box;
}

async function run(dryRun) {
    const text = element.querySelector('[data-import-text]').value;
    const mode = element.querySelector('input[name="import-mode"]:checked')?.value;

    const response = await fetch(`/api/decks/${deckId}/import`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ text, mode: mode || 'merge', dryRun }),
    });

    const body = await response.json();
    if (!response.ok || body.success !== true) {
        renderFailure(body.error?.message || 'The list could not be read.');

        return;
    }

    lastReport = body.data.report;
    renderReport(body.data);

    if (body.data.applied) {
        onApplied?.(body.data.deck);
    }
}

function renderFailure(message) {
    const box = element.querySelector('[data-import-report]');
    clear(box);

    const failure = document.createElement('p');
    failure.className = 'rb-diag rb-diag--error';
    failure.textContent = message;
    box.appendChild(failure);
}

/**
 * Le rapport : ce qui passera, ce qui ne passera pas, et les compteurs par groupe.
 *
 * Les compteurs sont affichés **avant** l'import parce que c'est là qu'ils servent : un main
 * deck à 39 se corrige dans le textarea, pas après avoir écrasé le deck.
 */
function renderReport(data) {
    const box = element.querySelector('[data-import-report]');
    clear(box);

    const summary = document.createElement('p');
    summary.className = data.applied ? 'rb-diag rb-diag--ok' : 'rb-diag';
    const kept = data.report.lines.length;
    const failed = data.report.errors.length;
    summary.textContent = data.applied
        ? `Imported ${kept} line(s), ${failed} left out.`
        : `${kept} line(s) ready, ${failed} to fix.`;
    box.appendChild(summary);

    box.appendChild(counts(data.report.counts));

    if (failed > 0) {
        box.appendChild(errors(data.report.errors));
    }

    refreshApplyState();
}

function counts(byGroup) {
    // `.rb-stackbar__legend` et non `.rb-metricbar` : le premier est une rangée d'éléments
    // espacés, le second attend des `__item` en `flex: 1 1 160px`. Sans cet écart, les six
    // compteurs se collent en une seule chaîne — « rune 0main 2 » — où le chiffre d'un
    // groupe se lit comme le début du nom du suivant.
    const list = document.createElement('div');
    list.className = 'rb-stackbar__legend';

    Object.entries(byGroup).forEach(([group, count]) => {
        const stat = document.createElement('span');
        stat.className = 'rb-stackbar__key';
        stat.textContent = `${group} ${count}`;
        list.appendChild(stat);
    });

    return list;
}

function errors(list) {
    const box = document.createElement('div');

    list.forEach((error) => {
        const line = document.createElement('p');
        line.className = 'rb-lineerr';

        const number = document.createElement('span');
        number.className = 'rb-num';
        // Le numéro de ligne est ce qui rend l'erreur corrigeable : « carte introuvable »
        // sur soixante lignes n'est pas une information.
        number.textContent = `line ${error.line}`;
        line.appendChild(number);

        const reason = document.createElement('span');
        reason.textContent = ` ${error.reason}`;
        line.appendChild(reason);

        if (error.suggestion) {
            const hint = document.createElement('span');
            hint.className = 'rb-flavor';
            hint.textContent = ` · did you mean “${error.suggestion}” ?`;
            line.appendChild(hint);
        }

        box.appendChild(line);
    });

    return box;
}

/** Importer demande deux choses : un mode choisi, et au moins une ligne à écrire. */
function refreshApplyState() {
    const apply = element.querySelector('[data-import-apply]');
    const mode = element.querySelector('input[name="import-mode"]:checked');
    apply.disabled = !mode || !lastReport || lastReport.lines.length === 0;
}

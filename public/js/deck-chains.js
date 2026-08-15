/*
 * Les chaînes d'un deck, sur l'écran d'analyse — « quelles cartes de cette liste s'enchaînent ».
 *
 * CE QU'IL FAIT, ET SURTOUT CE QU'IL NE FAIT PAS.
 *
 * Il **affiche**, il ne dérive rien. Chaque colonne arrive mesurée depuis
 * `GET /api/decks/{id}/chains` : la probabilité d'assemblage est le KPI 6 posé sur les deux
 * extrémités, le plafond vient de l'inventaire de chaînes, et la chaîne du plan vient du
 * `.playbook.json` que `riftbound:playbook:derive` a écrit. Recalculer ou re-sélectionner ici
 * produirait une seconde dérivation d'un même fait — ce que le dossier d'analyse a déjà payé
 * deux fois.
 *
 * **Les noms de cartes arrivent résolus.** Un appariement ne connaît que des identifiants de
 * corpus (`ogn-173-298`), et la seule chose qui les traduise est la liste, qui est en base.
 *
 * **Aucun tri, aucun score, aucune couleur de valeur.** Les lignes gardent l'ordre de la source.
 * La seule ligne distinguée est celle que le plan retient, et la marque est une *identité*
 * (« plan »), jamais une note : les colonnes ne se somment ni ne se classent, et un score de
 * synergie est interdit. C'est aussi pourquoi rien ici n'est vert ni rouge.
 *
 * **La légende est rendue, pas mise en infobulle.** Les trois marques sont ce qui empêche de mal
 * lire un chiffre ; derrière un survol, elles deviendraient facultatives.
 */

const REASONS = {
    out_of_hand: 'hors main',
    degenerate: 'un seul bout',
    not_a_trigger_chain: 'pas un déclenchement',
};

/**
 * Pourquoi un deck n'a pas de plan — le vocabulaire fermé du serveur, traduit une seule fois.
 *
 * Un motif inconnu est affiché tel quel plutôt que masqué : un repli silencieux ferait
 * disparaître un aveu que le serveur a pris la peine de nommer.
 */
const PLANLESS = {
    no_playbook: 'Ce deck ne porte aucun plan dérivé : aucune de ses chaînes n\'en fonde un, '
        + 'et le dériveur n\'écrit pas de plan par défaut — un aveu, pas un repli.',
    side_specific: 'Le plan de ce deck dépend du côté (en premier / en second), que cette page '
        + 'ne connaît pas : elle préfère ne rien nommer plutôt qu\'en montrer la moitié.',
};

document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-chains-url]');
    if (section) {
        load(section);
    }
});

async function load(section) {
    const body = section.querySelector('[data-chains-body]');

    try {
        const response = await fetch(section.dataset.chainsUrl, { headers: { Accept: 'application/json' } });
        const payload = await response.json();

        if (!response.ok || !payload.success) {
            throw new Error(payload?.error?.message ?? 'Chaînes illisibles.');
        }

        paint(section, body, payload.data);
    } catch (error) {
        body.replaceChildren(note('rb-diag rb-diag--error', error.message));
    }
}

function paint(section, body, data) {
    const count = section.querySelector('[data-chains-count]');
    if (count) {
        count.textContent = `${data.counts.total} chaîne(s) · ${data.counts.plannable} utilisable(s) comme plan`;
    }

    // Le bloc du plan est rendu MÊME sans candidate, et c'est le cas qui compte : un deck vidé
    // de ses chaînes dont le `.playbook.json` traîne encore est exactement la situation où le
    // « plan périmé » doit se voir. Un retour anticipé sur `total === 0` l'aurait masquée.
    const blocks = [plan(data)];

    blocks.push(data.counts.total === 0
        // Une réponse d'étude, pas un écran cassé : ce deck ne porte aucun appariement.
        ? note('rb-kpi__note mb-0', 'Aucune chaîne : aucune carte de cette liste ne produit ce '
            + 'qu\'une autre attend.')
        : table(data));

    if (data.counts.total > 0) {
        blocks.push(legend());
    }

    body.replaceChildren(...blocks);
}

/** La chaîne que le PLAN retient, avec ses deux bouts nommés — la réponse à la question posée. */
function plan(data) {
    const frame = el('div', 'rb-frame mb-4');
    const inner = el('div', 'rb-frame__body');
    frame.append(inner);

    inner.append(el('div', 'rb-hud-title', 'La chaîne du plan'));

    if (!data.plan) {
        inner.append(note('rb-kpi__note mb-0', PLANLESS[data.planless] ?? data.planless ?? '—'));

        return frame;
    }

    const head = el('p', 'mb-2');
    head.append(el('strong', null, data.plan.key));
    head.append(el('span', 'rb-cardline__id ms-2', data.plan.criterion));
    inner.append(head);

    if (!data.plan.carried) {
        // Un playbook est suivi dans git et la liste bouge : un plan qui nomme une chaîne que
        // la liste ne porte plus se lirait comme un plan courant. Le dire est tout l'intérêt.
        inner.append(note(
            'rb-diag rb-diag--warning',
            'Ce plan nomme une chaîne que la liste ne porte plus — relancer '
            + '`php bin/console riftbound:playbook:derive`.',
        ));

        return frame;
    }

    inner.append(ends(data.plan.providers, data.plan.consumers));

    return frame;
}

/** « fournisseurs → écouteurs », les deux listes nommées et comptées. */
function ends(providers, consumers) {
    const row = el('div', 'd-flex flex-wrap align-items-center gap-2');
    row.append(el('span', 'rb-label', 'fournit'));
    row.append(cards(providers));
    row.append(el('span', 'rb-num', '→'));
    row.append(el('span', 'rb-label', 'écoute'));
    row.append(cards(consumers));

    return row;
}

/** Les cartes d'une extrémité : le NOM, la quantité de la liste, l'identifiant en attribut. */
function cards(list) {
    const host = el('span', 'd-inline-flex flex-wrap gap-2');

    list.forEach((card) => {
        const chip = el('span', 'rb-cardline__name');
        // `name` vaut `null` quand la liste ne porte pas la carte que l'index apparie : un défaut
        // d'index, affiché comme tel plutôt que déguisé en nom.
        chip.textContent = card.name ?? card.id;
        chip.title = card.id;
        chip.append(el('span', 'rb-cardline__qty ms-1', `×${card.quantity}`));
        host.append(chip);
    });

    return host;
}

/**
 * Les candidates, colonne par colonne — la table de `riftbound:playbook:derive --candidates`.
 *
 * `table-hover` et rien d'autre : pas de `table-striped` qui suggérerait des groupes, pas de
 * classe de couleur sur une ligne qui suggérerait une valeur.
 */
function table(data) {
    const wrapper = el('div', 'table-responsive');
    const node = el('table', 'table table-sm table-hover align-middle');

    const head = el('thead');
    const headRow = el('tr');
    ['Chaîne', 'Nature', 'Assemblage T0', 'Copies P/C', 'Goulot', 'Plafond', ''].forEach((label) => {
        headRow.append(el('th', null, label));
    });
    head.append(headRow);

    const rows = el('tbody');
    data.candidates.forEach((candidate) => {
        rows.append(row(candidate, data.plan));
    });

    node.append(head, rows);
    wrapper.append(node);

    return wrapper;
}

function row(candidate, retained) {
    const node = el('tr');

    const key = el('td');
    key.append(el('div', null, candidate.key));
    if (retained && retained.key === candidate.key) {
        // Une identité, pas une note : c'est la chaîne que le plan nomme.
        key.append(el('span', 'rb-label', 'plan'));
    }
    key.append(ends(candidate.providers, candidate.consumers));
    node.append(key);

    node.append(el('td', null, candidate.nature ?? '—'));
    node.append(el('td', 'rb-num', probability(candidate)));
    node.append(el('td', 'rb-num', `${candidate.providerCopies}/${candidate.consumerCopies}`));
    node.append(el('td', 'rb-num', String(candidate.bottleneckCopies)));
    node.append(el('td', 'rb-num', candidate.ceiling === null ? '—' : `≤${candidate.ceiling}`));

    const mark = el('td');
    if (candidate.unplannableReason) {
        mark.append(el('span', 'rb-label', REASONS[candidate.unplannableReason] ?? candidate.unplannableReason));
    }
    node.append(mark);

    return node;
}

/**
 * Le chiffre, et l'astérisque quand il ne répond pas à la question posée.
 *
 * Quand une extrémité est garantie (Chosen Champion, Legend), le KPI la tient pour toujours
 * disponible pendant que le critère de mulligan la cherche en main. Le nombre reste juste — il
 * n'est simplement pas la réponse au mulligan, et le publier nu le ferait lire comme si.
 */
function probability(candidate) {
    if (candidate.assemblyAtOpening === null) {
        return '—';
    }

    const value = candidate.assemblyAtOpening.toFixed(4).replace('.', ',');

    return candidate.assemblyAnswersTheMulligan ? value : `${value} *`;
}

/** La légende de la commande, mot pour mot — trois marques, et l'interdit qui les accompagne. */
function legend() {
    const host = el('div', 'rb-kpi__note');

    [
        ['Assemblage T0', 'le KPI 6 posé sur les deux extrémités : tenir au moins une carte de '
            + 'CHAQUE bout dans la main d\'ouverture (4 cartes), la population que la règle 117 juge.'],
        ['*', 'une extrémité est garantie (Chosen Champion, Legend) : le KPI la tient pour toujours '
            + 'disponible, le critère de mulligan la cherche en main. Le nombre reste juste, il ne '
            + 'répond simplement pas à la question du mulligan.'],
        ['hors main', 'une extrémité n\'a aucun exemplaire tirable : aucune main ne peut s\'en '
            + 'approcher, donc cette chaîne ne peut pas être un plan.'],
        ['un seul bout', 'les deux extrémités sont la même carte — le KPI ne sait rien en chiffrer, '
            + 'et le critère y mesurerait la présence d\'une seule carte.'],
        ['Goulot', 'le minimum des deux extrémités, jamais leur somme : une chaîne se tient par ses '
            + 'deux bouts.'],
    ].forEach(([term, text]) => {
        const line = el('p', 'mb-1');
        line.append(el('strong', null, `${term} — `));
        line.append(document.createTextNode(text));
        host.append(line);
    });

    host.append(note('mb-0', 'Les colonnes ne se somment pas et ne se classent pas.'));

    return host;
}

function note(className, text) {
    return el('p', className, text);
}

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

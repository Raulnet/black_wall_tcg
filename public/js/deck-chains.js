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
 * **Les noms ET les illustrations arrivent résolus.** Un appariement ne connaît que des
 * identifiants de corpus (`ogn-173-298`), et la seule chose qui les traduise — nom comme
 * `img_url` — est la liste, qui est en base.
 *
 * **Une vignette ne dit que ce que l'inventaire dit.** Sous l'image, le rôle est « fournit » ou
 * « écoute » suivi de la clef de la chaîne, parce que c'est exactement ce qu'un appariement
 * publie ; décrire ce que la carte *fait vraiment* demanderait de lire son texte, ce qui est le
 * travail du CardAst et pas celui de cet écran.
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
 * Ce qu'une extrémité **hors du compte** affiche — et pourquoi ce mot manquait.
 *
 * Les colonnes de copies comptent les exemplaires au MAIN DECK ; la quantité sous une vignette est
 * la ligne de la liste, toutes sections confondues. Les deux sont justes et répondent à deux
 * questions, mais côte à côte sans un mot elles n'en laissaient qu'une lecture — « le compteur ne
 * colle pas à sa liste » (Raulnet, 2026-08-15). Sur `Zed Lex 1`, `event:card_played` écoute cinq
 * cartes totalisant sept exemplaires pour un compteur à deux : les cinq autres sont au sideboard et
 * en Champion Zone.
 *
 * La marque vient du serveur (`counted`) et **jamais d'une section relue ici** : le navigateur ne
 * sait pas ce que la mesure a retenu, et le deviner en ferait un second lecteur du même fait.
 */
const UNCOUNTED = 'hors compte';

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
        whenVisible(section, () => load(section));
    }
});

/**
 * Charger quand la vue s'ouvre, et pas avant — **c'est la raison même de cette route**.
 *
 * `/decks/{id}/analyse` rend la dernière analyse STOCKÉE sans rien recalculer ; les chaînes, elles,
 * se dérivent à chaque appel (l'index d'interactions, plus un KPI 6 par appariement). C'est
 * pourquoi elles sont servies à côté et non dans le HTML — et depuis qu'elles vivent dans un
 * onglet, la même raison dit *quand* : payer cette dérivation pour un panneau que personne n'a
 * ouvert serait exactement le coût que le découpage évitait.
 *
 * **Aucune connaissance des onglets dans les deux sens.** Ce module demande « suis-je dans un
 * panneau caché ? » à la structure elle-même, et le module d'onglets ne sait rien des chaînes.
 * Hors d'un onglet — sur une page qui inclurait la section seule — la réponse est « visible », et
 * le chargement reste immédiat.
 *
 * L'écoute est sur le **document** et non sur le panneau, parce que Bootstrap 5 émet
 * `shown.bs.tab` sur le BOUTON : la barre d'onglets est une sœur de `.tab-content`, donc
 * l'événement ne remonte jamais jusqu'au panneau. On compare alors la cible déclarée du bouton à
 * l'identifiant du panneau — deux identifiants, comme partout ailleurs, jamais une supposition
 * sur la place du bouton dans l'arbre.
 *
 * **Ce module est chargé AVANT `deck-analyse-tabs.js`, et c'est une contrainte** : l'écouteur
 * ci-dessous doit exister quand une adresse `#chaines` fait ouvrir l'onglet au chargement. Le
 * gabarit porte le pourquoi complet à côté des deux balises.
 */
function whenVisible(section, run) {
    const pane = section.closest('.tab-pane');
    if (!pane || pane.classList.contains('active')) {
        run();

        return;
    }

    const listener = (event) => {
        if (event.target.dataset?.bsTarget !== `#${pane.id}`) {
            return;
        }

        // Une vue rouverte ne redérive rien : le panneau garde ce qu'il a peint. C'est aussi la
        // promesse faite au lecteur — changer d'onglet ne recalcule aucun chiffre.
        document.removeEventListener('shown.bs.tab', listener);
        run();
    };

    document.addEventListener('shown.bs.tab', listener);
}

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

    inner.append(planEnds(data.plan));

    return frame;
}

/**
 * Les deux extrémités du plan **en cartes** — l'illustration, et sous elle le rôle.
 *
 * <a id="deux-verbes"></a>
 * **Deux verbes et rien d'autre, parce que l'inventaire ne dit rien d'autre.** Un appariement de
 * l'index publie deux listes pour une clef : ceux qui la *fournissent*, ceux qui la *consomment*.
 * « Fournit `event:move_completed` » et « écoute `event:move_completed` » sont donc la traduction
 * exacte de la donnée — pas une paraphrase de ce que la carte fait, que rien ici ne mesure. Écrire
 * « inflige des dégâts puis fait piocher » serait lire le texte de la carte, ce que cet écran ne
 * fait pas et ce que le CardAst seul saurait faire.
 *
 * Le **verbe** est répété sous chaque vignette et pas seulement en tête de groupe : une carte
 * regardée seule doit dire ce qu'elle fait, sinon la vignette n'est qu'une image. La **clef**, en
 * revanche, ne l'est pas — elle est déjà en tête du bloc et en tête de chaque groupe, et
 * l'écrire une troisième fois sous les cinq vignettes la ferait imprimer huit fois pour une
 * chaîne qui n'a qu'une identité.
 *
 * <a id="pourquoi-pas-la-table"></a>
 * **La table des candidates montre elle aussi ses cartes, en MINIATURE** (demande de Raulnet,
 * 2026-08-15, qui ferme l'écart que la tranche précédente avait nommé ici). Ce que cet écart
 * protégeait n'a pas disparu — ses huit colonnes servent à comparer des chiffres ligne à ligne,
 * donc deux lignes doivent tenir ensemble à l'écran — mais c'est la **taille** qui y répond, pas
 * le refus : 40 px de large contre les 112 px de plancher d'une vignette de plan, sans nom sous
 * l'image. Les deux formats disent donc deux choses différentes, ce qui est la seule raison
 * d'en avoir deux : ici on identifie une carte d'un coup d'œil, là on la lit.
 */
function planEnds(plan) {
    const host = el('div', 'd-flex flex-column gap-4');
    host.append(roleGroup('fournit', plan.key, plan.providers));
    host.append(roleGroup('écoute', plan.key, plan.consumers));

    return host;
}

/** Une extrémité : son verbe, la clef de la chaîne, puis ses vignettes. */
function roleGroup(role, key, list) {
    const group = el('div');

    const head = el('div', 'd-flex flex-wrap align-items-center gap-2 mb-2');
    head.append(el('span', 'rb-label', role));
    head.append(el('span', 'rb-cardline__id', key));
    group.append(head);

    const grid = el('div', 'rb-cardgrid');
    list.forEach((card) => grid.append(tile(card, role)));
    group.append(grid);

    return group;
}

/**
 * Une carte de la chaîne : l'illustration, la quantité de la liste, le nom et le rôle dessous.
 *
 * **`alt` porte le NOM**, jamais l'identifiant — c'est la leçon nommée de la task-11, où l'`alt`
 * d'une carte était son `cardId` et ne décrivait donc rien à qui ne voit pas l'image.
 *
 * **Sans illustration, une carte-texte et pas une image cassée.** `image` vaut `null` pour une
 * carte que le corpus n'illustre pas : le cadre garde alors sa place et son gabarit, et le nom
 * qui vit de toute façon sous l'image devient l'identité de la vignette. Elle reste **cliquable
 * comme les autres** — ce qu'on ouvre est une fiche, pas une image.
 *
 * <a id="un-vrai-lien"></a>
 * **C'est un vrai `<a href>`, et c'est ce qui la rend accessible.** Le triple attribut est
 * exactement celui que les vignettes rendues par le serveur portent déjà
 * (`deck/riftbound/cards.html.twig`) : `href` vers la fiche, `data-card-preview` vers le
 * fragment, `data-card-name` pour le titre de la modale. `card-modal.js` intercepte le clic
 * gauche simple et rien d'autre — donc Ctrl+clic et clic milieu ouvrent la fiche dans un onglet,
 * la vignette est atteignable et activable au clavier, et sans le module (ou sans modale sur la
 * page) le lien retombe sur la fiche complète. Un `div` porteur d'un `onclick` n'aurait tenu
 * aucune de ces quatre promesses — c'est le défaut a11y nommé par la task-11.
 *
 * **Les deux chemins arrivent du serveur.** Le payload ne connaît qu'un identifiant de corpus ;
 * les deux routes de la fiche sont clefées sur la clef primaire, et les recomposer ici ferait
 * d'une route Symfony une constante de JavaScript. `page` et `preview` tombent ensemble quand la
 * liste ne porte pas la carte — la vignette redevient alors un cadre inerte, jamais un lien mort.
 */
function tile(card, role) {
    // `name` vaut `null` quand la liste ne porte pas la carte que l'index apparie : un défaut
    // d'index, affiché comme tel plutôt que déguisé en nom.
    const label = card.name ?? card.id;
    const linked = typeof card.page === 'string';
    const node = el(linked ? 'a' : 'figure', 'rb-card-tile mb-0');
    node.title = card.id;

    if (linked) {
        node.href = card.page;
        node.dataset.cardPreview = card.preview;
        node.dataset.cardName = label;
    }

    const art = el('div', 'position-relative');
    if (card.image) {
        const image = el('img', 'd-block w-100');
        image.src = card.image;
        image.alt = label;
        image.loading = 'lazy';
        art.append(image);
    } else {
        const blank = el('div', 'rb-card-tile__art d-flex align-items-center justify-content-center');
        blank.append(el('span', 'rb-label', 'sans illustration'));
        art.append(blank);
    }

    art.append(quantity(card));
    node.append(art);

    // `figcaption` n'a de sens que dans un `figure` : la vignette liée porte donc un `div`, sinon
    // le balisage serait invalide au moment précis où il devient interactif.
    const bar = el(linked ? 'div' : 'figcaption', 'rb-card-tile__bar');
    bar.append(el('div', 'rb-card-tile__name', label));
    // Le rôle et l'exclusion sur la même ligne : « écoute » dit ce que la carte fait dans la
    // chaîne, « hors compte » dit que ses exemplaires n'entrent dans aucune des deux colonnes.
    // Les deux sont vrais en même temps, et c'est précisément ce qui se lisait mal.
    bar.append(el('div', 'rb-label', card.counted === false ? `${role} · ${UNCOUNTED}` : role));
    node.append(bar);

    return node;
}

/**
 * Le badge de quantité, **et la marque quand cet exemplaire n'est pas compté**.
 *
 * Il est le seul endroit où les deux nombres se touchent : c'est ce badge qu'un lecteur compare à
 * la colonne « Copies P/C », donc c'est là que l'exclusion doit se dire. `counted` est servi par le
 * même objet qui a produit la colonne — un `undefined` (payload d'avant le champ) se lit donc comme
 * « compté », l'état qui était implicitement affirmé jusqu'ici, plutôt que de marquer tout l'écran.
 */
function quantity(card) {
    const badge = el('span', card.counted === false ? 'rb-qty rb-qty--uncounted' : 'rb-qty', `×${card.quantity}`);
    if (card.counted === false) {
        badge.title = 'Hors du main deck : ces exemplaires ne sont comptés par aucune des deux '
            + 'colonnes de copies.';
    }

    return badge;
}

/**
 * « fournisseurs → écouteurs », les deux extrémités **en images**.
 *
 * **Les deux bouts restent séparés par où ils l'étaient** : les deux verbes de l'inventaire et la
 * flèche entre eux. C'est la seule chose que l'appariement publie ([deux verbes](#deux-verbes)),
 * et la remplacer par deux colonnes ou deux couleurs inventerait une distinction que la donnée ne
 * porte pas.
 */
function ends(providers, consumers) {
    const row = el('div', 'd-flex flex-wrap align-items-center gap-2');
    row.append(el('span', 'rb-label', 'fournit'));
    row.append(cards(providers));
    row.append(el('span', 'rb-num', '→'));
    row.append(el('span', 'rb-label', 'écoute'));
    row.append(cards(consumers));

    return row;
}

/**
 * Les cartes d'une extrémité, en bande de miniatures — et une pastille de nom quand il n'y a pas
 * d'image à montrer.
 *
 * **Le repli est par CARTE et non par bande**, ce qui est le point : une bande où une carte sur
 * cinq serait un gabarit vide se lirait comme un défaut d'affichage, alors qu'un nom au milieu de
 * quatre images dit exactement ce qui est vrai — cette carte-là n'a pas d'illustration. Mesuré au
 * 2026-08-15 : sur les 734 cartes que les 122 lignes de candidates du corpus portent, **aucune**
 * n'est sans illustration ; le repli existe pour l'autre cas, celui d'une carte que l'index
 * apparie et que la liste ne porte pas — elle n'a alors ni nom, ni image, ni fiche, et la pastille
 * montre son identifiant, qui est tout ce qu'on sait d'elle.
 */
function cards(list) {
    const host = el('span', 'rb-chainstrip');

    list.forEach((card) => host.append(card.image ? miniature(card) : chip(card)));

    return host;
}

/**
 * Une miniature : l'illustration, le badge de quantité, et rien d'autre de visible.
 *
 * <a id="le-nom-ne-disparait-pas"></a>
 * **Le nom quitte l'écran, jamais l'accessibilité.** Il est l'`alt` de l'image — donc ce qu'un
 * lecteur d'écran annonce et ce qui s'affiche si l'illustration ne charge pas — et il ouvre le
 * `title`, qui est le survol. L'identifiant de corpus le suit dans le `title` parce que c'est lui
 * que les pastilles portaient et que rien d'autre ne le montre plus : un écran qui sert à
 * comparer doit pouvoir nommer sans ambiguïté ce qu'il compare.
 *
 * **C'est le même `.rb-card-tile` que la vignette du plan**, à un modificateur de largeur près
 * (`app.css`) : un second composant aurait deux façons de dessiner une carte, et elles auraient
 * divergé à la première mise à jour du thème. Ce qui saute est le `__bar` — le nom sous l'image —
 * qui n'a de sens qu'à la taille où il se lit.
 *
 * **Le triple attribut est celui de partout ailleurs** : `href` vers la fiche, `data-card-preview`
 * vers le fragment, `data-card-name` pour le titre de la modale. `card-modal.js` délègue au
 * document, donc il attrape ces miniatures peintes bien après lui, et la même modale s'ouvre —
 * jamais une seconde. Un vrai `<a href>` reste un lien : atteignable au clavier, ouvrable dans un
 * onglet par Ctrl+clic, et fonctionnel sans le module. Une carte que la liste ne porte pas n'a
 * aucun chemin, et la miniature redevient un `span` inerte plutôt qu'un lien mort — mais elle
 * n'aurait pas d'image non plus, donc elle passe déjà par la pastille.
 */
function miniature(card) {
    const label = card.name ?? card.id;
    const linked = typeof card.page === 'string';
    const node = el(linked ? 'a' : 'span', 'rb-card-tile rb-card-tile--mini');
    node.title = label === card.id ? card.id : `${label} — ${card.id}`;
    if (card.counted === false) {
        // À cette taille il n'y a pas de barre pour porter un mot : le badge de quantité prend la
        // marque et le survol la nomme, ce qui garde la ligne comparable d'un coup d'œil.
        node.title += ` — ${UNCOUNTED} (hors main deck)`;
    }

    if (linked) {
        node.href = card.page;
        node.dataset.cardPreview = card.preview;
        node.dataset.cardName = label;
    }

    const art = el('div', 'position-relative');
    const image = el('img', 'd-block w-100');
    image.src = card.image;
    image.alt = label;
    // Une ligne de candidates porte jusqu'à treize cartes et un deck jusqu'à huit lignes : sans
    // `lazy`, ouvrir l'onglet demanderait une centaine d'illustrations d'un coup.
    image.loading = 'lazy';
    art.append(image);

    art.append(quantity(card));
    node.append(art);

    return node;
}

/** La pastille de nom d'avant les images — le repli d'une carte sans illustration. */
function chip(card) {
    const node = el('span', 'rb-cardline__name');
    // `name` vaut `null` quand la liste ne porte pas la carte que l'index apparie : un défaut
    // d'index, affiché comme tel plutôt que déguisé en nom.
    node.textContent = card.name ?? card.id;
    node.title = card.id;
    node.append(el('span', 'rb-cardline__qty ms-1', `×${card.quantity}`));
    if (card.counted === false) {
        node.append(el('span', 'rb-label ms-1', UNCOUNTED));
    }

    return node;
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

/**
 * La légende de la commande, mot pour mot — trois marques, et l'interdit qui les accompagne.
 *
 * **Deux entrées ont été ajoutées le 2026-08-15, et toutes deux réparent une lecture et non un
 * chiffre** (défauts trouvés par Raulnet sur `Zed Lex 1`) :
 *
 * - « Copies P/C » était la seule colonne sans définition, et la seule dont la population diffère
 *   de ce que les vignettes montrent. Un lecteur voyait « 2 » sous cinq cartes totalisant sept
 *   exemplaires : sans un mot, la seule conclusion possible était que le compteur se trompait ;
 * - « fournit » se lisait comme « joue une carte » sur la clef `event:card_played`, alors que la
 *   règle 353 fait émettre cet événement par TOUTE carte jouée. Ce que l'index appelle un
 *   fournisseur est plus étroit et plus intéressant : une carte dont un EFFET fait survenir
 *   l'événement — ici `Fizz, Trickster`, qui rejoue un sort du trash (419.4). D'où un plafond à 1
 *   là où « toutes les cartes jouées » n'en aurait aucun.
 */
function legend() {
    const host = el('div', 'rb-kpi__note');

    [
        ['Assemblage T0', 'le KPI 6 posé sur les deux extrémités : tenir au moins une carte de '
            + 'CHAQUE bout dans la main d\'ouverture (4 cartes), la population que la règle 117 juge.'],
        ['fournit', 'une carte dont un EFFET fait survenir la clef — pas le geste ordinaire de '
            + 'jouer une carte. Sur event:card_played, la règle 353 fait émettre l\'événement par '
            + 'toute carte jouée, mais seule celle qui en REJOUE une (règle 419.4) est comptée '
            + 'fournisseur : c\'est ce que le plafond mesure.'],
        ['Copies P/C', 'les exemplaires au MAIN DECK des deux extrémités — la seule population '
            + 'qu\'une pioche interroge. Les cartes hors main deck (sideboard, Chosen Champion, '
            + 'Legend, battlefields) sont des extrémités réelles dont aucun exemplaire n\'est '
            + 'compté : elles portent la marque « hors compte ». La quantité sous une vignette est '
            + 'la ligne de la liste, toutes sections confondues — les deux nombres répondent à deux '
            + 'questions et ne s\'additionnent pas.'],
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

/*
 * LE GRAPHE DE DECK, V1 — les appariements de l'étape 12 vus comme ce qu'ils sont : un graphe
 * biparti (`document/deck-analyse/roadmap.md#etape-14-4`).
 *
 * <a id="ce-que-la-v1-montre"></a>
 * **Ce que cette vue ajoute à la table, et pourquoi elle n'en est pas un doublon.** Le panneau
 * « Chaînes » lit une chaîne à la fois : une ligne, ses deux colonnes, ses chiffres. Ce qu'il ne
 * peut pas montrer est la chose qu'une liste ne montre jamais — **une carte qui tient plusieurs
 * chaînes**. Ici elle est un nœud unique d'où partent plusieurs arêtes, et c'est visible sans
 * lire : le deck a un pivot, ou il n'en a pas. C'est aussi ce qui rend la vue utile avant la 14.3,
 * qui lui donnera des prérequis par arête et des cycles `infinite`.
 *
 * **Il n'affiche que ce que le serveur a mesuré.** Chaque nœud, chaque arête et chaque marque
 * vient de `GET /api/decks/{id}/chains` : les appariements de l'index, le niveau de lien de la
 * 14.1 (par chaîne ET par extrémité), la chaîne que le playbook retient. Rien n'est dérivé ici —
 * ni un niveau, ni un plafond, ni une sélection. Le navigateur n'a ni les artefacts ni les tables
 * de règles qu'il faudrait, et le fait qu'il ne les ait pas est la garantie.
 *
 * <a id="pas-de-score"></a>
 * **Aucun score, aucun classement, aucune épaisseur d'importance.** Les interdits du panneau
 * « Chaînes » valent trait pour trait : une arête est une **correspondance constatée**, sa FORME
 * dit son niveau de lien, jamais une valeur. Toutes les arêtes ont donc la même épaisseur, aucun
 * nœud n'est dimensionné par un degré, et aucune teinte ne dit « bon » ou « mauvais » — les trois
 * niveaux se distinguent par leur pointillé, qui est un vocabulaire fermé et non une échelle de
 * note (§17.2 : une information ne tient jamais à la seule teinte).
 *
 * <a id="ce-quune-arete-dit"></a>
 * **Ce qu'une arête dit exactement, et ce qu'elle ne dit pas.** Une arête est une extrémité dans
 * un rôle — `fournisseur → clef` ou `clef → écouteur` —, jamais un couple : un couple
 * (fournisseur, écouteur) est un CHEMIN de deux arêtes à travers le nœud-clef. Son niveau est donc
 * le plus fort des couples auxquels cette extrémité prend part (`byProvider` / `byConsumer`,
 * `RiftboundDeckInteractions` #par-extremite). Conséquence à lire une fois :
 *
 *   - `nominal` sur une arête est une DÉMONSTRATION — aucun couple de cette carte ne se déclenche.
 *     C'est le renseignement utile : ce sont les quatre écouteurs inertes d'`event:card_played` sur
 *     `Zed Lex 1`, qu'aucune vue ne distinguait avant la 14.1 ;
 *   - `pratique` sur les deux arêtes d'un chemin ne prouve PAS que ce couple-là fonctionne. La
 *     légende le dit, parce qu'un graphe invite précisément à suivre les chemins du doigt.
 *
 * <a id="deux-bouts-structurel"></a>
 * **« Fournit et consomme » n'a pas besoin de son glyphe ici** : une carte aux deux bouts d'une
 * clef porte DEUX arêtes vers le même nœud-clef, une dans chaque sens. Ce que la table devait
 * écrire (`⇄`, pour qu'on ne lise pas un doublon d'affichage), le graphe le montre. Le mot reste
 * dans le survol — un dessin qu'on ne sait pas lire n'est pas une information.
 *
 * <a id="focus-au-clic"></a>
 * **Le clic DROIT isole le voisinage, et le clic gauche ne bouge pas** (demande de Raulnet,
 * 2026-08-16, amendée le jour même). Un graphe de deck devient illisible dès qu'une liste apparie
 * une dizaine de clefs : les anneaux se remplissent, et la question qu'on lui pose — « à quoi CETTE
 * carte est-elle rattachée ? » — est précisément celle qu'un dessin dense ne sait plus rendre. Le
 * clic droit y répond en atténuant tout ce qui n'est pas sur un chemin passant par le nœud visé.
 *
 * **Le geste existant garde son bouton**, et c'est ce qui a été amendé : la fiche de carte reste sur
 * le clic **gauche**, elle n'est pas passée au double-clic. Un double-clic aurait obligé à retarder
 * le simple pour distinguer les deux, donc à faire attendre le geste le plus fréquent pour servir le
 * plus rare. Le clic droit porteur d'action a d'ailleurs un précédent maison : le plateau de jeu y
 * recycle une rune (`session-play.js`).
 *
 * Les trois gestes sont écrits dans la légende, parce qu'un geste qu'on ne devine pas n'existe pas.
 *
 * <a id="profondeur-du-focus"></a>
 * **La profondeur retenue est « les chemins qui passent par ce nœud », et rien de plus.** C'est une
 * seule règle, et elle se dit une fois : le graphe est **biparti**, donc un chemin complet est
 * toujours `carte → clef → carte`. Depuis une carte il faut donc DEUX pas (ses clefs, puis les
 * cartes de ces clefs) ; depuis une clef, UN seul suffit à tenir ses deux bouts. C'est ce que
 * `paths()` écrit, et c'est pourquoi cliquer une clef n'ouvre pas les autres chaînes de ses cartes :
 * cette question-là est celle qu'on pose en cliquant la CARTE.
 *
 * Un troisième pas aurait ramené presque tout le deck sur les clefs larges (`zone:self:hand` touche
 * la moitié d'une liste), c'est-à-dire annulé le focus au moment précis où il sert le plus.
 *
 * <a id="attenuer-jamais-masquer"></a>
 * **On atténue, on ne masque pas — et c'est le layout `concentric` qui tranche.** Les positions sont
 * calculées une fois au montage et ne sont jamais recalculées, délibérément ([le rendu](#le-rendu)).
 * Un `display: none` sur le reste laisserait donc le voisinage éparpillé aux places qu'il occupait
 * dans l'anneau, avec des trous partout ; le corriger demanderait un recadrage ou un second layout,
 * c'est-à-dire exactement le dessin qui change à chaque ouverture que ce module refuse. L'atténuation
 * garde le dessin **immobile** : le voisinage reste net à sa place, et le reste devient la carte du
 * pays où il se situe — ce qu'un masquage retirerait. Rien n'est retiré, donc rien n'est à remettre.
 *
 * **Et aucune transition n'est animée**, ce qui rend `prefers-reduced-motion` structurel ici comme
 * pour le layout : il n'y a pas de branche qui pourrait un jour oublier de le respecter. Les classes
 * changent, Cytoscape repeint, c'est tout.
 *
 * <a id="pas-de-couleur-litterale"></a>
 * **Aucune couleur littérale, ici comme dans les gabarits et le CSS.** Cytoscape peint sur un
 * `<canvas>` et ne lit donc aucune feuille de style : les teintes sont **lues** dans les tokens
 * `--rb-*` par `getComputedStyle` au moment de construire le style du graphe. Un token manquant
 * arrête la vue avec un message plutôt que de peindre avec un repli — un repli en dur serait la
 * seule couleur littérale du fichier, et elle survivrait à toutes les mises à jour du thème.
 *
 * <a id="pas-daccessibilite-perdue"></a>
 * **Un canvas n'est pas navigable au clavier, et rien n'est perdu pour autant** : le panneau
 * « Chaînes » est la même donnée en table, avec de vrais liens et de vrais en-têtes. Le graphe est
 * une seconde vue d'un objet qui reste entièrement accessible dans la première — c'est ce qui
 * autorise à le dessiner plutôt qu'à le décrire.
 *
 * <a id="cout-declare"></a>
 * **Coût déclaré : ouvrir les deux onglets appelle la route deux fois.** Les deux vues sont
 * paresseuses et indépendantes ; mutualiser leur requête demanderait un cache partagé entre deux
 * modules qui n'ont sinon rien à se dire. Deux vues d'un même objet demandent chacune une fois au
 * serveur, ce qui reste une dérivation par vue ouverte et jamais une par affichage.
 *
 * <a id="non-teste-par-le-rendu"></a>
 * **Le rendu lui-même n'est pas testé, et il ne peut pas l'être ici** : il n'y a aucun exécuteur
 * JavaScript dans la suite. Ce que les tests tiennent est le **câblage** — l'onglet, son conteneur,
 * la balise CDN avec son `integrity`, l'ancre `#graphe` — plus la moitié serveur du contrat, qui
 * est celle où une erreur serait silencieuse (`DeckChainsControllerTest`). Un graphe qui ne
 * s'afficherait pas se voit au premier coup d'œil ; un niveau de lien faux, non.
 *
 * **L'isolement au clic droit a ajouté une seconde sorte de test, et il faut savoir ce qu'elle
 * vaut** : `DeckAnalysePageTest` lit désormais la SOURCE de ce fichier, comme
 * `SessionPlayPageTest` le fait de `session-play.js`. Il ne constate toujours aucun pixel — il garde
 * les quatre disciplines dont l'oubli produirait une **faute** et non un défaut d'aspect : le
 * voisinage lu dans le graphe, le dessin qui ne bouge pas, rien de retiré, aucune animation.
 */

import {
    BOTH_ENDS,
    LINK,
    LISTENS,
    PROVIDES,
    REASONS,
    UNCOUNTED,
    bothEndsIds,
    listenColumn,
} from './chain-reading.js';
import { whenVisible } from './tab-pane.js';

/**
 * Les deux familles de nœuds, nommées — un graphe biparti n'a de sens que si les deux côtés se
 * distinguent au premier regard.
 */
const CARD = 'card';
const KEY = 'key';

/**
 * Le rendu de chaque niveau de lien, **par la forme du trait et jamais par une teinte de note**.
 *
 * Les trois niveaux mesurés partagent la même épaisseur : une épaisseur qui varierait se lirait
 * comme une importance, ce que [l'interdit du dossier](#pas-de-score) refuse. Ce qui les sépare est
 * le pointillé — un vocabulaire visuel fermé, comme les trois mots qu'il traduit — doublé d'une
 * opacité qui suit l'ordre que la mesure elle-même déclare (`ChainLink::LEVELS`, « du plus faible
 * au plus fort »). L'ordre est donc celui de la mesure, pas un jugement ajouté par l'écran.
 *
 * `unmeasured` n'est pas un quatrième niveau : c'est l'absence de la question. Une clef de zone ou
 * de ressource n'a aucun déclenchement dont on puisse confronter le sujet, exactement comme la
 * case « Lien » reste **blanche** dans la table. Il se nomme donc dans la légende, jamais en
 * « indéterminé » — les deux disent des choses opposées.
 *
 * <a id="non-confronte-lisible"></a>
 * **Il se dessinait en fantôme, et le fantôme était un défaut** (retour d'écran de Raulnet,
 * 2026-08-16). À `solid`/0,28 il partageait la forme de `practical` et ne se distinguait que par
 * une opacité si basse qu'elle le rendait introuvable : Raulnet cherchait les arêtes `zone:` de
 * `Fizz → zone:self:trash` — servies par le payload, vérifiées — sans les voir. **« La question du
 * lien ne se pose pas » ne doit pas se lire comme « négligeable »** : une clef de coût est une
 * mesure de plein droit, c'est le *lien* qui n'a pas de sujet à confronter. Deux corrections dans
 * le même geste :
 *
 * - **une FORME à lui, quatrième et dernière du vocabulaire.** Le tiret-point n'est pas un tiret
 *   plus faible : c'est le trait d'une autre NATURE, la convention qu'une carte emploie pour une
 *   limite qui n'est pas du même genre que les autres. C'est ce qui ferme le vocabulaire par la
 *   forme — les quatre se distinguent désormais sans qu'on ait à comparer deux opacités, ce que le
 *   dessin ne permet de toute façon que côte à côte ;
 * - **une opacité qui n'est PAS le bas de la rampe.** Les trois niveaux mesurés en portent une qui
 *   suit l'ordre de `ChainLink::LEVELS` ; `unmeasured` est hors de cet ordre, donc la sienne ne
 *   classe rien et ne répond qu'à « se lit-elle d'un coup d'œil ? ». La poser sous `nominal`
 *   rangerait « non confronté » sous le plus faible des mesurés, ce qui est précisément la lecture
 *   à tuer. Seule borne conservée : `practical` reste le plus affirmé.
 *
 * **La légende ne nomme aucune opacité — elle nomme quatre traits**, et c'est ce qui autorise ce
 * chiffre à n'être qu'un réglage de lisibilité plutôt qu'un rang de plus à lire.
 */
const EDGE = {
    practical: { style: 'solid', opacity: 1 },
    indeterminate: { style: 'dotted', opacity: 0.85 },
    nominal: { style: 'dashed', opacity: 0.55 },
    unmeasured: { style: 'dashed', pattern: [11, 4, 2, 4], opacity: 0.7 },
};

/** Ce que la légende écrit pour une arête que rien n'a confrontée. */
const UNMEASURED = 'non confronté';

/**
 * Les deux marques du focus, et **l'opacité de ce qui reste hors du voisinage**.
 *
 * La valeur est basse exprès, et **sa justification a changé le 2026-08-16 en même temps que le
 * rendu d'`unmeasured`** ([ci-dessus](#non-confronte-lisible)). Elle se bornait à la plus faible
 * opacité qu'une arête portait en temps normal, qui était celle du fantôme `unmeasured` (0,28) : à
 * 0,07 le rapport n'était que de quatre pour un, et la borne elle-même était fondée sur un rendu
 * qu'un lecteur ne trouvait pas.
 *
 * La plus faible est désormais `nominal` (0,55), donc **le même 0,07 tient le rapport à huit pour
 * un** sans qu'on ait à le baisser — la valeur ne bouge pas, seule sa raison est refaite. Ce
 * qu'elle protège n'a pas changé : « hors du voisinage » et « non confronté » sont deux
 * vocabulaires différents, et une atténuation qui s'approcherait de l'un des quatre traits les
 * ferait lire comme un seul. Ce qui s'estompe doit se lire comme un fond de carte, jamais comme
 * une arête qu'on hésiterait à suivre.
 */
const FOCUS = 'focus';
const DIM = 'dim';
const DIM_OPACITY = 0.07;

/**
 * Les tokens du thème que le graphe consomme. **Tous requis** : un `undefined` passé à Cytoscape
 * peint en noir sur noir sans rien signaler, ce qui est précisément le défaut silencieux que ce
 * dépôt refuse. La vue s'arrête et le dit.
 */
const TOKENS = [
    '--rb-text', '--rb-text-dim', '--rb-text-muted',
    '--rb-surface-2', '--rb-surface-3',
    '--rb-line-strong', '--rb-accent', '--rb-font-chrome',
];

document.addEventListener('DOMContentLoaded', () => {
    const section = document.querySelector('[data-graph-url]');
    if (section) {
        whenVisible(section, () => load(section));
    }
});

async function load(section) {
    const body = section.querySelector('[data-graph-body]');

    try {
        const response = await fetch(section.dataset.graphUrl, { headers: { Accept: 'application/json' } });
        const payload = await response.json();

        if (!response.ok || !payload.success) {
            throw new Error(payload?.error?.message ?? 'Graphe illisible.');
        }

        paint(section, body, payload.data);
    } catch (error) {
        body.replaceChildren(note('rb-diag rb-diag--error', error.message));
    }
}

function paint(section, body, data) {
    const count = section.querySelector('[data-graph-count]');
    if (count) {
        count.textContent = `${data.counts.total} chaîne(s) · ${data.counts.plannable} utilisable(s) comme plan`;
    }

    if (data.counts.total === 0) {
        // Une réponse d'étude, pas un écran cassé — et surtout pas un canvas vide, qui se lirait
        // comme un graphe qui n'a pas su se dessiner. Le mot est celui du panneau Chaînes.
        body.replaceChildren(note(
            'rb-kpi__note mb-0',
            'Aucune chaîne : aucune carte de cette liste ne produit ce qu\'une autre attend. '
            + 'Il n\'y a donc aucun graphe à tracer — ce deck n\'a pas d\'arêtes, ce qui est une '
            + 'réponse et non une absence de mesure.',
        ));

        return;
    }

    if (typeof cytoscape !== 'function') {
        body.replaceChildren(note(
            'rb-diag rb-diag--error',
            'La bibliothèque de graphe n\'a pas été chargée. Le panneau « Chaînes » porte les '
            + 'mêmes appariements en table.',
        ));

        return;
    }

    const host = document.createElement('div');
    host.className = 'rb-graph';
    body.replaceChildren(host, legend());

    const palette = read(host);
    if (palette === null) {
        body.replaceChildren(note(
            'rb-diag rb-diag--error',
            'Le thème n\'expose pas ses tokens de couleur : le graphe refuse de peindre plutôt '
            + 'que d\'inventer des teintes.',
        ));

        return;
    }

    draw(host, palette, elements(data));
}

/**
 * Les teintes et la police du thème, **lues et jamais écrites**.
 *
 * `null` dès qu'un token manque, ce qui est un aveu et non une précaution : le thème est chargé
 * par `base.html.twig` sur toutes les pages, donc son absence est un défaut de page et pas un
 * environnement exotique à ménager.
 */
function read(host) {
    const styles = getComputedStyle(host);
    const palette = {};

    for (const token of TOKENS) {
        const value = styles.getPropertyValue(token).trim();
        if (value === '') {
            return null;
        }

        palette[token] = value;
    }

    return palette;
}

/**
 * Le graphe biparti, **assemblé depuis les candidates et rien d'autre**.
 *
 * <a id="un-noeud-par-carte"></a>
 * **Une carte est UN nœud, même quand elle tient trois chaînes**, et c'est tout l'intérêt de la
 * vue : la dupliquer par chaîne redonnerait une table avec des traits, en perdant le seul fait
 * qu'une liste ne sait pas montrer. Les marques qui sont propres au couple (carte, chaîne)
 * descendent donc sur les ARÊTES, où elles ont un sens, et le survol du nœud récapitule ses rôles.
 *
 * **`hors compte` fait exception et reste sur le nœud** : `counted` dit si les colonnes de copies
 * comptent cette carte, or elles comptent les exemplaires au **main deck** — une propriété de la
 * carte dans la liste, pas de la chaîne. Elle est donc constante d'une chaîne à l'autre par
 * construction (`RiftboundAnalysisWindow::group()` retient la même population à chaque appel), et
 * l'union ci-dessous ne fait que la relever là où le serveur l'a écrite. Si les deux divergeaient
 * un jour, ce serait un défaut de mesure, pas un cas d'affichage à trancher ici.
 */
function elements(data) {
    const cards = new Map();
    const nodes = [];
    const edges = [];

    data.candidates.forEach((candidate) => {
        nodes.push(keyNode(candidate, data.plan));

        const both = bothEndsIds(candidate);
        const levels = candidate.link ?? {};

        candidate.providers.forEach((card) => {
            remember(cards, nodes, card, candidate, PROVIDES.verb, both);
            edges.push(edge(card, candidate, PROVIDES, levels.byProvider?.[card.id]));
        });

        listenColumn(candidate).forEach((card) => {
            remember(cards, nodes, card, candidate, LISTENS.verb, both);
            edges.push(edge(card, candidate, LISTENS, levels.byConsumer?.[card.id]));
        });
    });

    return [...nodes, ...edges];
}

/**
 * Un nœud-carte, créé une fois et **enrichi** à chaque chaîne où la carte reparaît.
 *
 * `name` vaut `null` quand la liste ne porte pas la carte que l'index apparie : un défaut d'index,
 * affiché tel quel plutôt que déguisé en nom — même aveu que dans la table.
 */
function remember(cards, nodes, card, candidate, verb, both) {
    const label = card.name ?? card.id;
    let node = cards.get(card.id);

    if (node === undefined) {
        node = {
            data: {
                id: `${CARD}:${card.id}`,
                kind: CARD,
                label,
                image: card.image ?? '',
                page: card.page ?? null,
                preview: card.preview ?? null,
                uncounted: false,
                roles: [],
            },
        };
        cards.set(card.id, node);
        nodes.push(node);
    }

    if (card.counted === false) {
        node.data.uncounted = true;
    }

    const said = both.has(card.id) ? BOTH_ENDS : verb;
    const role = `${said} ${candidate.key}`;
    if (!node.data.roles.includes(role)) {
        node.data.roles.push(role);
    }
}

/**
 * Un nœud-clef : l'identité de la chaîne, son niveau de lien, et la marque du plan.
 *
 * Le niveau est écrit **en toutes lettres sur le nœud** et pas seulement porté par les arêtes :
 * c'est le porteur qui ne dépend d'aucune teinte ni d'aucun pointillé (§17.2), et c'est aussi le
 * seul endroit où le compte des couples (« pratique 6/6 ») a un sens — une arête n'en porte pas.
 *
 * « plan » est une **identité et jamais une note**, exactement comme dans la table : c'est la
 * chaîne que le playbook nomme, pas la meilleure.
 */
function keyNode(candidate, retained) {
    const lines = [candidate.key];
    const level = summary(candidate.link);

    if (level !== null) {
        lines.push(level);
    }

    const marks = [];
    if (retained && retained.key === candidate.key) {
        marks.push('plan');
    }
    if (candidate.unplannableReason) {
        marks.push(REASONS[candidate.unplannableReason] ?? candidate.unplannableReason);
    }
    if (marks.length > 0) {
        lines.push(marks.join(' · '));
    }

    return {
        data: {
            id: `${KEY}:${candidate.key}`,
            kind: KEY,
            label: lines.join('\n'),
            planned: retained !== null && retained !== undefined && retained.key === candidate.key,
            hint: `${candidate.nature ?? 'nature inconnue'} — ${level ?? UNMEASURED}`,
        },
    };
}

/**
 * Le niveau de la chaîne et le compte des couples qui le fondent — les deux ensemble, parce que
 * l'étiquette seule est ambiguë dans le sens le plus dangereux : « pratique 1/6 » et « pratique
 * 6/6 » portent le même mot et ne décrivent pas la même chaîne.
 *
 * `null` hors des clefs d'événement, où il n'y a aucun déclenchement à confronter.
 */
function summary(level) {
    if (!level) {
        return null;
    }

    const known = LINK[level.level];
    const total = Object.values(level.pairs ?? {}).reduce((sum, n) => sum + n, 0);
    const counted = level.pairs?.[level.level] ?? 0;

    return `${known ? known.label : level.level} ${counted}/${total}`;
}

/**
 * Une arête : une extrémité dans un rôle, orientée dans le sens que ce rôle impose.
 *
 * Le sens est la seule chose que ce graphe affirme au-delà de la mesure, et il est exact : un
 * fournisseur fait survenir la clef, un écouteur en dépend. C'est la **clef** qui est au milieu,
 * ce qui est précisément ce que le retrait de la flèche « fournisseurs → écouteurs » avait
 * protégé — jamais un trait direct d'une carte à une autre, qui affirmerait un déclenchement.
 */
function edge(card, candidate, role, level) {
    const known = level ? LINK[level] : null;
    const provides = role === PROVIDES;

    return {
        data: {
            id: `${provides ? 'p' : 'c'}:${candidate.key}:${card.id}`,
            source: provides ? `${CARD}:${card.id}` : `${KEY}:${candidate.key}`,
            target: provides ? `${KEY}:${candidate.key}` : `${CARD}:${card.id}`,
            level: level ?? 'unmeasured',
            hint: `${card.name ?? card.id} ${role.verb} ${candidate.key} — `
                + (known ? `${known.label} : ${known.hint}` : `${UNMEASURED} : la question ne se pose pas`),
        },
    };
}

/**
 * <a id="le-rendu"></a>
 * Le rendu, **sans aucune animation et sans physique**.
 *
 * `concentric` plutôt qu'une simulation de forces : le registre du thème est sobre, et surtout un
 * layout physique redonnerait un dessin différent à chaque ouverture, donc une vue qu'on ne peut
 * ni comparer ni décrire. Deux anneaux, qui sont exactement les deux familles du graphe biparti —
 * les clefs au centre, les cartes autour.
 *
 * **`animate: false` sans condition**, et c'est ce qui rend `prefers-reduced-motion` structurel
 * plutôt que conditionnel : il n'y a aucune animation à désactiver, donc aucune branche qui
 * pourrait un jour oublier de l'être. Le zoom et le déplacement restent conduits par la main du
 * lecteur, ce qui n'est pas une animation.
 */
function draw(host, palette, items) {
    const cy = cytoscape({
        container: host,
        elements: items,
        style: stylesheet(palette),
        layout: {
            name: 'concentric',
            // Les clefs au centre, les cartes autour : deux anneaux pour deux familles.
            concentric: (node) => (node.data('kind') === KEY ? 2 : 1),
            levelWidth: () => 1,
            minNodeSpacing: 26,
            animate: false,
            fit: true,
            padding: 24,
        },
        minZoom: 0.25,
        maxZoom: 3,
        // Une sélection au lasso n'a rien à sélectionner : aucune action de masse n'existe.
        boxSelectionEnabled: false,
    });

    // La sélection native de Cytoscape est coupée entière, et ce n'est pas une économie : elle
    // posait un cadre d'accent au clic gauche, donc EXACTEMENT la marque que le focus emploie
    // maintenant pour dire tout autre chose. Deux mécanismes pour un même trait auraient fini par
    // se contredire ; il n'en reste qu'un, et le cadre a désormais un sens.
    cy.autounselectify(true);

    tooltips(cy, host);
    open(cy);
    isolate(cy, host);
}

/**
 * Le style du graphe, **construit depuis les tokens** puisque Cytoscape ne lit aucune feuille.
 *
 * Toutes les arêtes ont la même épaisseur et tous les nœuds d'une famille la même taille : ni le
 * degré ni le niveau ne dimensionnent quoi que ce soit ([l'interdit](#pas-de-score)).
 */
function stylesheet(palette) {
    const font = palette['--rb-font-chrome'];
    const line = palette['--rb-line-strong'];

    const style = [
        {
            selector: `node[kind = "${CARD}"]`,
            style: {
                shape: 'round-rectangle',
                width: 46,
                height: 64,
                'background-color': palette['--rb-surface-2'],
                'border-width': 1,
                'border-color': line,
                label: 'data(label)',
                color: palette['--rb-text'],
                'font-family': font,
                'font-size': 9,
                'text-valign': 'bottom',
                'text-halign': 'center',
                'text-margin-y': 4,
                'text-max-width': 92,
                'text-wrap': 'ellipsis',
            },
        },
        {
            selector: `node[kind = "${KEY}"]`,
            style: {
                shape: 'round-hexagon',
                width: 58,
                height: 50,
                'background-color': palette['--rb-surface-3'],
                'border-width': 1,
                'border-color': line,
                label: 'data(label)',
                color: palette['--rb-text-dim'],
                'font-family': font,
                'font-size': 9,
                'text-valign': 'bottom',
                'text-halign': 'center',
                'text-margin-y': 4,
                'text-max-width': 130,
                'text-wrap': 'wrap',
            },
        },
        {
            // L'illustration n'est posée QUE sur les cartes qui en ont une. Une carte sans image
            // (ou qu'aucune liste ne porte) garde son cadre et son nom, jamais une image cassée —
            // le même repli par CARTE que les vignettes de la table, et il évite au passage de
            // passer une URL vide à Cytoscape.
            selector: `node[kind = "${CARD}"][image != ""]`,
            style: {
                'background-image': 'data(image)',
                'background-fit': 'cover',
                // On affiche l'illustration, on ne relit jamais les pixels du canvas : demander
                // le CORS ferait échouer une image servie sans en-tête pour aucun bénéfice.
                'background-image-crossorigin': 'null',
            },
        },
        {
            // Le plan se marque par un CADRE, pas par une couleur de valeur : c'est l'identité de
            // la chaîne que le playbook nomme, et le mot « plan » est déjà dans l'étiquette.
            selector: 'node[?planned]',
            style: { 'border-width': 2, 'border-color': palette['--rb-accent'] },
        },
        {
            selector: 'edge',
            style: {
                width: 1.5,
                'curve-style': 'bezier',
                'target-arrow-shape': 'triangle',
                'arrow-scale': 0.7,
                'line-color': line,
                'target-arrow-color': line,
            },
        },
    ];

    for (const [level, rendering] of Object.entries(EDGE)) {
        style.push({
            selector: `edge[level = "${level}"]`,
            style: {
                'line-style': rendering.style,
                opacity: rendering.opacity,
                // Le motif n'est posé que là où il fait la différence : `nominal` garde les tirets
                // par défaut de Cytoscape, et `unmeasured` porte le tiret-point qui le sort de la
                // famille des tirets. Un motif recopié sur les deux les rendrait à nouveau
                // confusables au premier coup d'œil, ce qui est le défaut qu'on vient de corriger.
                ...(rendering.pattern ? { 'line-dash-pattern': rendering.pattern } : {}),
                // Le seul niveau qui se distingue aussi par la teinte est `practical`, et il le
                // fait dans le sens que la mesure déclare (`ChainLink::LEVELS`) — jamais du vert
                // contre du rouge, qui se lirait comme une note.
                ...(level === 'practical'
                    ? {
                        'line-color': palette['--rb-text-dim'],
                        'target-arrow-color': palette['--rb-text-dim'],
                    }
                    : {}),
            },
        });
    }

    // LES DEUX DERNIERS BLOCS, et l'ordre est ce qui les fait marcher : Cytoscape applique ses
    // règles dans l'ordre du tableau et la dernière l'emporte, donc l'atténuation doit venir APRÈS
    // les opacités par niveau qu'elle écrase. Les remonter plus haut les rendrait sans effet sur
    // les arêtes — et sur elles seules, ce qui est le pire des deux : le focus marcherait à moitié.
    style.push(
        {
            // Le nœud d'où part l'isolement. Un cadre plus épais que celui du plan (2), parce que
            // les deux peuvent tomber sur le même nœud et qu'ils ne disent pas la même chose : l'un
            // est une identité de la mesure, l'autre l'endroit où le lecteur a posé sa question.
            selector: `node.${FOCUS}`,
            style: { 'border-width': 3, 'border-color': palette['--rb-accent'] },
        },
        {
            // Ni teinte ni retrait : une opacité, donc le dessin reste EXACTEMENT où il était.
            selector: `.${DIM}`,
            style: { opacity: DIM_OPACITY },
        },
    );

    return style;
}

/**
 * Le survol : le nom complet d'une carte et ses rôles, ou ce qu'une arête affirme.
 *
 * Un `<div>` positionné plutôt que l'attribut `title` du conteneur : le graphe est un seul canvas,
 * donc un `title` posé au survol d'un nœud ne se rafraîchirait pas en passant au suivant sans
 * sortir de l'élément — l'infobulle native resterait sur la première carte survolée.
 *
 * L'infobulle est **du texte et jamais la seule source d'une information** : tout ce qu'elle dit
 * est déjà écrit dans la légende ou sur les étiquettes des nœuds. Elle nomme ce que le dessin
 * montre, elle ne le remplace pas.
 */
function tooltips(cy, host) {
    const tip = document.createElement('div');
    tip.className = 'rb-graph__tip';
    tip.hidden = true;
    host.append(tip);

    const hide = () => { tip.hidden = true; };

    cy.on('mouseover', 'node, edge', (event) => {
        const target = event.target;
        const text = target.isNode()
            ? label(target)
            : target.data('hint');

        tip.textContent = text;
        tip.hidden = false;

        // Le centre de la boîte englobante RENDUE, et la même méthode pour un nœud comme pour une
        // arête : c'est la seule position qui existe pour les deux, et elle est déjà dans le
        // repère du conteneur — donc aucune conversion de coordonnées à écrire ni à maintenir.
        const box = target.renderedBoundingBox();
        tip.style.left = `${(box.x1 + box.x2) / 2}px`;
        tip.style.top = `${(box.y1 + box.y2) / 2}px`;
    });

    cy.on('mouseout', 'node, edge', hide);
    // Le dessin bouge sous l'infobulle : la laisser affichée la poserait à côté de ce qu'elle
    // nomme, ce qui est pire que de ne rien dire.
    cy.on('pan zoom drag', hide);
}

/**
 * Ce qu'un nœud dit au survol : son nom entier, puis ce qu'il fait dans chaque chaîne — et le geste
 * qui ne se devine pas.
 *
 * **Le clic droit est rappelé ici parce qu'un bouton secondaire ne s'essaie pas au hasard**, là où
 * le clic gauche, lui, se trouve tout seul et n'a pas à être annoncé sur chaque nœud. La légende
 * reste le porteur de l'information — l'infobulle ne fait que la placer sous la main au moment où
 * elle sert (`#pas-daccessibilite-perdue` : rien de ce qu'elle dit n'est écrit là seulement).
 */
function label(node) {
    const gesture = 'clic droit : isoler le voisinage';

    if (node.data('kind') === KEY) {
        return `${node.data('label').split('\n')[0]} — ${node.data('hint')} · ${gesture}`;
    }

    const lines = [node.data('label'), ...node.data('roles')];
    if (node.data('uncounted')) {
        lines.push(`${UNCOUNTED} : hors main deck, aucun exemplaire compté par les colonnes de copies`);
    }

    lines.push(gesture);

    return lines.join(' · ');
}

/**
 * Le clic GAUCHE sur une carte ouvre **la modale du dépôt**, jamais une seconde.
 *
 * `window.rbCardPreview` est exposé par `card-modal.js` exactement pour ça — « les vues qui n'ont
 * pas de lien à intercepter ». Un canvas n'a aucun `<a>` à cliquer, donc c'est le même cas que le
 * plateau de jeu, et réécrire la modale ici l'aurait fait diverger sur le jeton de requête ou le
 * repli en cas d'échec.
 *
 * **Sans le module, on navigue vers la fiche** : une carte n'est jamais un cul-de-sac, ce qui est
 * la promesse que le triple attribut tient dans toutes les autres vues.
 */
function open(cy) {
    cy.on('tap', `node[kind = "${CARD}"]`, (event) => {
        const node = event.target;
        const preview = node.data('preview');
        const page = node.data('page');

        // Une carte que la liste ne porte pas n'a ni fiche ni aperçu (défaut d'index) : le nœud
        // reste inerte plutôt que de mener à une adresse inventée.
        if (preview === null && page === null) {
            return;
        }

        if (preview !== null && window.rbCardPreview) {
            window.rbCardPreview.open({ url: preview, name: node.data('label'), href: page });

            return;
        }

        if (page !== null) {
            location.assign(page);
        }
    });
}

/**
 * L'isolement du voisinage : le clic droit sur un nœud, et les trois façons d'en sortir.
 *
 * <a id="rien-nest-invente"></a>
 * **Le voisinage se lit dans le graphe, il ne se recalcule jamais depuis le payload.** C'est le même
 * interdit que partout ici : `paths()` ne connaît que les arêtes que `elements()` a posées, donc un
 * chemin affiché est un chemin **mesuré** par le serveur. Le recomposer en repartant de
 * `candidates` en ferait une seconde dérivation du même fait, qui pourrait diverger — précisément
 * ce que `listenColumn()` refuse de faire dans l'autre sens (`chain-reading.js` #pourquoi-un-module).
 *
 * <a id="menu-contextuel"></a>
 * **Le menu contextuel n'est coupé QUE sur un nœud**, ce qui est la règle de `session-play.js`
 * (« seulement quand un geste s'applique — couper le clic droit partout prendrait à l'utilisateur
 * son inspecteur et ses raccourcis pour rien ») portée sur un canvas, où elle est nettement plus
 * difficile à tenir : le dessin est **un seul élément DOM**, donc l'`event.target` d'un `contextmenu`
 * désigne toujours la même chose et ne dit jamais ce qu'il y a dessous.
 *
 * Ce que Cytoscape donne pour s'en sortir est `cxttapstart`, qui part sur le **mousedown** du bouton
 * droit — donc avant le `contextmenu` que ce mousedown provoque, l'un étant la conséquence de
 * l'autre. Le nœud visé est donc déjà connu au moment de décider, et un clic droit sur le fond garde
 * son menu natif. Sans cette porte, il aurait fallu choisir entre couper le menu sur toute l'aire de
 * dessin et laisser un menu s'ouvrir par-dessus chaque isolement.
 *
 * **Le retour à zéro a trois portes et pas une**, parce qu'aucune n'est devinable seule : le clic
 * gauche sur le fond (le geste qu'on essaie d'instinct), un second clic droit sur le même nœud (la
 * symétrie de l'aller), et Échap (le réflexe clavier). Le clic **droit** sur le fond, lui, ne fait
 * rien : il ouvrirait son menu par-dessus un dessin qui vient de changer, ce qui est le seul cas où
 * les deux gestes se gêneraient.
 */
function isolate(cy, host) {
    let held = null;
    let aimed = null;

    const clear = () => {
        held = null;
        cy.elements().removeClass(DIM).removeClass(FOCUS);
    };

    cy.on('cxttapstart', (event) => { aimed = event.target === cy ? null : event.target; });

    // Le seul `preventDefault` du module, et il ne part que sur un nœud.
    host.addEventListener('contextmenu', (event) => {
        if (aimed !== null) { event.preventDefault(); }
    });

    cy.on('cxttap', 'node', (event) => {
        const node = event.target;
        if (held === node.id()) {
            clear();

            return;
        }

        held = node.id();
        cy.elements().addClass(DIM).removeClass(FOCUS);
        paths(node).removeClass(DIM);
        node.addClass(FOCUS);
    });

    cy.on('tap', (event) => { if (event.target === cy) { clear(); } });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && held !== null) { clear(); }
    });
}

/**
 * Les chemins qui passent par un nœud — **une seule règle, dite une fois**.
 *
 * Le graphe est **biparti**, donc un chemin complet est toujours `carte → clef → carte`. Depuis une
 * clef, un pas suffit à tenir ses deux bouts ; depuis une carte, il en faut deux — ses clefs, puis
 * les cartes de ces clefs — et le second pas est le même pas appliqué à ses clefs. C'est pour ça
 * qu'isoler une CLEF n'ouvre pas les autres chaînes de ses cartes : cette question-là est celle
 * qu'on pose en isolant la **carte**.
 *
 * **La profondeur s'arrête là**, et le troisième pas est la chose à ne pas ajouter : sur une clef
 * large (`zone:self:hand` touche la moitié d'une liste) il ramènerait presque tout le deck, donc il
 * annulerait le focus au moment précis où il sert le plus.
 *
 * L'union avec le nœud lui-même couvre le cas d'une clef qu'aucune carte n'apparie — le focus
 * n'aurait alors plus rien à montrer, et un dessin entièrement atténué se lirait comme une panne.
 */
function paths(node) {
    const keys = node.data('kind') === KEY ? node : node.neighborhood(`node[kind = "${KEY}"]`);

    return keys.closedNeighborhood().union(node);
}

/**
 * La légende — **rendue, jamais mise en infobulle**, exactement comme celle du panneau Chaînes.
 *
 * Les marques sont ce qui empêche de mal lire un dessin ; derrière un survol, elles deviendraient
 * facultatives. Les trois niveaux y sont nommés avec les mots de `chain-reading.js`, donc les deux
 * panneaux ne peuvent pas se contredire.
 */
function legend() {
    const host = document.createElement('div');
    host.className = 'rb-kpi__note mt-3';

    [
        ['Nœud-carte', 'une carte de la liste. Elle est UNIQUE même quand elle tient plusieurs '
            + 'chaînes — c\'est ce que la table ne peut pas montrer, et la seule raison d\'avoir '
            + 'un graphe.'],
        ['Nœud-clef', 'la clef que l\'index apparie (event:move_completed…), avec sa nature, son '
            + 'niveau de lien et le compte des couples qui le fondent. C\'est elle qui est au '
            + 'milieu : il n\'y a jamais de trait direct d\'une carte à une autre, qui '
            + 'affirmerait un déclenchement que rien n\'a mesuré.'],
        ['clic · clic droit · clic sur le fond', 'le clic gauche ouvre la fiche d\'une carte ; le '
            + 'clic DROIT sur un nœud isole son voisinage — la carte, les clefs qu\'elle touche et '
            + 'les cartes de l\'autre bout de ces clefs restent nets, tout le reste s\'atténue (sur '
            + 'une clef, ce sont ses deux bouts). Rien n\'est retiré et le dessin ne bouge pas : ce '
            + 'qui s\'estompe reste la carte du pays où le voisinage se situe. Un clic gauche sur le '
            + 'fond, un second clic droit sur le même nœud, ou Échap, réaffichent tout.'],
        [PROVIDES.head, 'une arête carte → clef : un EFFET de cette carte fait survenir la clef, '
            + 'pas le geste ordinaire de jouer une carte.'],
        [LISTENS.head, 'une arête clef → carte : un déclenchement de cette carte attend la clef.'],
        [BOTH_ENDS, 'une carte aux DEUX bouts porte deux arêtes vers la même clef, une dans '
            + 'chaque sens. Ce n\'est pas un doublon de dessin : l\'inventaire la range aux deux '
            + 'extrémités.'],
        [LINK.practical.label, 'trait plein — cette extrémité prend part à au moins un couple que '
            + 'rien n\'interdit. ATTENTION : deux arêtes pratiques de part et d\'autre d\'une clef '
            + 'ne prouvent pas que CE couple-là fonctionne ; le niveau d\'une arête résume les '
            + 'couples de son extrémité, et le compte sur le nœud-clef dit combien sur combien.'],
        [LINK.nominal.label, 'tirets — une restriction écrite DÉMONTRE qu\'aucun couple de cette '
            + 'extrémité ne se déclenche. C\'est une affirmation, pas un doute, et c\'est le '
            + 'renseignement le plus utile du graphe.'],
        [LINK.indeterminate.label, 'pointillés — la carte imprimée POSE une restriction que la '
            + 'grammaire ne représente pas encore (« unrecorded », tarifé dans report-gaps). Ni '
            + 'oui ni non : la compter comme pratique referait l\'erreur que la 14.1 corrige.'],
        [UNMEASURED, 'trait mixte (tiret-point) — la clef n\'est pas un événement (zone, '
            + 'ressource), donc il n\'y a aucun sujet de déclenchement à confronter. La question ne '
            + 'se pose pas, ce qui n\'est ni « indéterminé » ni « négligeable » : ces arêtes sont '
            + 'aussi mesurées que les autres, c\'est leur LIEN qui n\'a rien à confronter. D\'où un '
            + 'trait d\'une autre nature plutôt qu\'un trait plus pâle.'],
        ['plan', 'la chaîne que le playbook dérivé retient, encadrée. Une identité, jamais une '
            + 'note : ce n\'est pas « la meilleure », c\'est celle que le critère nomme.'],
        [UNCOUNTED, 'les exemplaires de cette carte ne sont comptés par aucune des deux colonnes '
            + 'de copies : elle est hors main deck (sideboard, Chosen Champion, Legend, '
            + 'battlefield). Elle reste une extrémité réelle de la chaîne.'],
    ].forEach(([term, text]) => {
        const line = document.createElement('p');
        line.className = 'mb-1';

        const strong = document.createElement('strong');
        strong.textContent = `${term} — `;
        line.append(strong, document.createTextNode(text));
        host.append(line);
    });

    host.append(note('mb-0', 'Aucune arête n\'est plus épaisse qu\'une autre et aucun nœud n\'est '
        + 'dimensionné par son nombre de liens : une arête est une correspondance constatée, sa '
        + 'forme dit son niveau de lien, jamais une valeur.'));

    return host;
}

function note(className, text) {
    const node = document.createElement('p');
    node.className = className;
    node.textContent = text;

    return node;
}

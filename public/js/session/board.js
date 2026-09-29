/*
 * LE PLATEAU — remplir les hôtes que le gabarit sert vides.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module ne fait que la première moitié, et n'en fait rien de plus :
 *
 *  - il **ne lit jamais `legalActions`**. Le champ n'est plus servi du tout depuis la sous-tranche
 *    5.5 (2026-08-20) — la clef est ABSENTE de la réponse, et aucune ligne d'ici ne la nomme ;
 *  - il **ne pose aucune marque `[data-playable]`**. Ce que le moteur offre, c'est le moteur qui
 *    le dira, avec le geste qui va avec ;
 *  - il **ne calcule aucune légalité, aucun coût, aucune cible**. Rien ici ne sait ce qu'est une
 *    règle du jeu.
 *
 * <a id="projection-dabord"></a>
 * ## `projection` d'abord, `state` seulement pour ce qu'elle ne décrit pas
 *
 * `.agent/roadmap.md` (« Le masquage s'arrête à `projection` ») demande qu'un écran lise la
 * projection partout où elle sert le champ. C'est tenu ici plus strictement que dans l'écran
 * précédent : les piles, la Legend, le Chosen Champion, les runes, la Base, la main et le score
 * sortent tous de `projection.seats[]`, et le tour de `projection.turn`.
 *
 * **IL NE RESTE PLUS AUCUNE LECTURE DE `state` — la dernière est tombée le 2026-08-25** (task-23,
 * tranche 0, ⚖️ n°3). Elle était nommée ici depuis le 2026-08-16 : `projection` ne décrivait pas
 * les Battlefields du tout — ni le champ, ni sa garnison, ni son contrôleur — donc le choix était
 * entre lire le snapshot brut et des bandes vides, c'est-à-dire une unité qui disparaît de l'écran
 * au bout du geste qui l'y a mise. Ce n'était pas une fuite (107.1.d fait des Battlefields une
 * zone publique), c'était une dépendance, et son correctif était nommé : `projection.battlefields`.
 * Il existe, et c'est cette lecture-ci qui a été reprise en premier, comme annoncé.
 *
 * **Ce que le champ apporte en plus de ce que `state` donnait** : la garnison est **décrite** par
 * le serveur (nom, illustration, coût — le corpus, que le navigateur n'a pas), et chaque unité
 * porte son `damage` et sa `might` **courante** (142.4.b, servie par le `LayersResolver` et jamais
 * recalculée ici). Aucun des deux n'est dessiné aujourd'hui — le thème n'a pas de marqueur de
 * blessure, et l'inventer est ce que `.agent/frontend.md` interdit : c'est la remontée au design
 * de la tranche 0, et la donnée est là pour le jour où elle sera tranchée.
 */

import { PlayerHand } from '../hand.js';
import { SYMBOLISED, applyState, backs, domainSymbol, face, image, span } from './cards.js';
import { runeTally } from './runes.js';
import { boardState, sideOf } from './translate.js';

/**
 * Ce qui IDENTIFIE une carte de main d'un état au suivant — la clef de réconciliation de
 * `PlayerHand` (`hand.js` `#rendu-stable`), et donc ce qui décide si un nœud est gardé.
 *
 * C'est ici et pas dans `hand.js` parce que c'est une question de **jeu** : un composant de main
 * générique n'a jamais entendu parler d'`instanceId`. Et c'est bien l'instance et non la carte —
 * deux exemplaires de la même carte en main sont deux objets distincts, et les confondre en
 * ferait disparaître un.
 *
 * Le repli sur le rang n'est pas une prudence : c'est la clef **exacte** d'une main de dos. La
 * projection ne décrit que la main du spectateur (108.7, 128) et sert un simple compte pour
 * l'autre, donc deux dos sont interchangeables — passer de quatre à cinq doit garder quatre nœuds
 * et en ajouter un, ce qui est précisément ce que le rang produit.
 */
const keyOf = (card, index) => (typeof card?.instanceId === 'string' ? card.instanceId : `#${index}`);

/**
 * <a id="ordre-physique"></a>
 * L'ordre dans lequel les Battlefields sont DESSINÉS — **BF0 · BF2 · BF1** à trois, l'ordre servi
 * en dessous (décision Raulnet, 2026-08-29).
 *
 * **C'est l'ordre PHYSIQUE de la table**, et rien d'autre : le troisième lieu est celui que les
 * deux joueurs se disputent, donc il est posé AU CENTRE, entre celui de chacun. Le servir dans
 * l'ordre de la liste le rangeait tout à droite, à côté de celui d'un seul des deux sièges — un
 * écran qui ne ressemble pas à la table qu'il représente.
 *
 * **C'est une décision d'AFFICHAGE, et elle ne touche à aucun identifiant.** `battlefield:{index}`
 * reste l'index **servi** partout — dans `data-battlefield`, dans les `move:` et `play:` que le
 * navigateur compose, dans les libellés. Seule la POSITION du nœud change, ce qui est exactement
 * pourquoi elle vit ici et pas dans la projection : le serveur nomme les cases, l'écran les place.
 *
 * Une permutation et jamais un tri : la liste sort avec les mêmes éléments, dans un ordre décidé
 * par leur NOMBRE et pas par leur contenu. À deux — le Duel d'aujourd'hui — il n'y a pas de centre,
 * donc rien à déplacer ; au-delà de trois, aucune règle ne dit où irait un quatrième, donc l'ordre
 * servi est rendu tel quel plutôt qu'inventé.
 *
 * @template T
 * @param {Array<T>} list les Battlefields dans l'ordre que la projection sert
 * @returns {Array<T>} les mêmes, dans l'ordre où on les dessine
 */
export const physicalOrder = (list) => (list.length === 3
    ? [list[0], list[2], list[1]]
    : [...list]);

export class BoardView {
    /**
     * @param {HTMLElement} board l'hôte `#board`, d'où TOUT est atteint par `data-*` — jamais par
     *                            un identifiant global recomposé, ni par une imbrication : c'est ce
     *                            qui a permis à la rangée des runes de changer de structure le
     *                            2026-08-16 sans qu'une ligne de JS bouge.
     */
    constructor(board) {
        this.board = board;
        const renderCard = (card) => face(card);
        this.hands = {
            p1: new PlayerHand(document.querySelector('[data-hand="p1"]'), { renderCard, keyOf }),
            // Inversé : l'éventail d'en face se lit comme tenu par quelqu'un qui nous fait face.
            p2: new PlayerHand(document.querySelector('[data-hand="p2"]'), { renderCard, keyOf, inverted: true }),
        };
    }

    /**
     * Rendre un état complet.
     *
     * @param {{state: object, projection: object, seats: Array<object>}} data la charge utile de
     *        `GET /api/sessions/{id}/state`
     */
    render(data) {
        const projection = data.projection ?? {};
        const seats = projection.seats ?? [];

        // Rule 310 — les quatre valeurs de la règle, dérivées de ce que la projection sert et de
        // rien d'autre. Deux sélecteurs du thème la lisent chacun par un bout (`translate.js`).
        const state = boardState(projection.state);
        if (state === null) {
            delete this.board.dataset.state;
        } else {
            this.board.dataset.state = state;
        }

        // Le nombre de champs de bataille est une donnée de la partie, pas une constante du
        // gabarit : le thème masque le troisième sur `data-battlefields="2"`.
        const battlefields = projection.battlefields ?? [];
        this.board.dataset.battlefields = String(battlefields.length);

        this.rail(projection.victoryScore ?? 8, seats);
        this.battlefields(battlefields);

        for (const seat of seats) {
            this.seat(seat, projection);
        }

        this.hand(seats);
    }

    /* ---- Piste de score -----------------------------------------------------
     * Sa longueur est le Victory Score de la partie : 194.3 le pose à 8 par défaut et 194.3.a le
     * laisse altérer, donc l'écrire en dur ferait mentir la piste d'un mode qui le change.
     */
    rail(victory, seats) {
        const host = this.board.querySelector('[data-rail]');
        if (!host) {
            return;
        }

        const score = { p1: pointsOf(seats, 0), p2: pointsOf(seats, 1) };
        const ticks = [];

        for (let n = 0; n < victory; n++) {
            ticks.push(tick('p2', n, score.p2));
        }

        const goal = document.createElement('div');
        goal.className = 'rb-bd__goal';
        goal.title = `Victory Score — ${victory} (194.3), altérable (194.3.a)`;
        goal.append(span('rb-bd__goal-n', String(victory)), span('rb-bd__goal-end', 'fin'));

        /* 194.2 : gagner demande le seuil ET strictement plus de points que tout adversaire.
           `.is-won-*` s'excluent, donc l'égalité au seuil ne se dessine pas — et c'est le trou que
           §12.9 nomme : 194.2.b fait CONTINUER la partie dans ce cas, si bien que le mot « fin »
           annoncerait une fin qui n'a pas lieu. On n'invente pas de troisième état. */
        if (score.p1 >= victory && score.p1 > score.p2) {
            goal.classList.add('is-won-p1');
        }
        if (score.p2 >= victory && score.p2 > score.p1) {
            goal.classList.add('is-won-p2');
        }
        ticks.push(goal);

        for (let n = victory - 1; n >= 0; n--) {
            ticks.push(tick('p1', n, score.p1));
        }

        host.replaceChildren(...ticks);
    }

    /* ---- Champs de bataille -------------------------------------------------
     * La carte du lieu occupe le bout extérieur de sa moitié de plateau : première pour le premier
     * champ, dernière pour le dernier, de sorte que les deux soient symétriques par rapport au
     * centre. Celui du milieu prend la sienne en premier, par convention — aucun de ses bouts n'y
     * est « l'extérieur ».
     *
     * **Le côté d'une unité vient de son contrôleur et jamais de sa position dans la liste** : la
     * 141.1.a.1 met les unités des deux joueurs au MÊME Battlefield, et `controllerIndex` dit à qui
     * chacune appartient. Une convention de position serait juste jusqu'au premier Combat.
     *
     * **L'ORDRE DE DESSIN N'EST PLUS CELUI DE LA LISTE** depuis le 2026-08-29 (`#ordre-physique`) :
     * à trois lieux, le troisième est dessiné AU CENTRE. Deux positions se lisent donc désormais
     * sur deux axes différents, et les confondre serait la faute à faire ici — le bout extérieur
     * (`--start` / `--end`) suit la position DESSINÉE, puisque c'est une question de géométrie,
     * tandis que l'index et la marque du lieu optionnel suivent l'index SERVI, puisque ce sont des
     * identités. La grille du thème (`repeat(3, 1fr)`) place dans l'ordre du DOM, donc aucune ligne
     * de CSS n'a à le savoir.
     *
     * <a id="garnison-et-colonne"></a>
     * ## Une bande a DEUX blocs depuis le 2026-08-29 — « Garnison » et « BF + HiddingZone »
     *
     * La structure validée par Raulnet sur `.local/boardgame/demo.html` : la carte du lieu cesse
     * d'être un item de la **première rangée** pour devenir la tête d'une **colonne** qui traverse
     * les deux, avec la HiddingZone empilée dessous (`.rb-bd__bfcol`). Le motif est la 811 : la
     * 107.3.a donne à **chaque** Battlefield une Facedown Zone, donc il fallait un endroit où la
     * poser, et le thème n'en a aucun — il ne connaît que `.rb-bd__bfcard`, posé en `grid-row: 1`.
     *
     * **Trois enfants et non plus trois nœuds plats**, et le reste de cette méthode ne bouge pas :
     * l'ordre du DOM garde la colonne au bout EXTÉRIEUR (la phrase d'ouverture ci-dessus), ce que
     * la maquette n'a pas besoin de faire puisque `rb-bd-hz.css` place chaque enfant
     * **explicitement** — le rendu est le même, l'ordre de tabulation suit l'œil.
     *
     * **RIEN N'Y EST DÉCIDÉ** : la case est un hôte, servi VIDE, exactement comme le gabarit sert
     * les siens depuis le 2026-08-16. Ce qui la remplirait n'existe pas — voir `hiddingZone()`.
     */
    battlefields(list) {
        const host = this.board.querySelector('[data-battlefields-host]');
        if (!host) {
            return;
        }

        // L'index SERVI est résolu AVANT le réordonnancement : après lui, le rang dans la liste
        // dessinée n'est plus celui de la projection, donc le repli ne pourrait plus être calculé.
        const served = list.map((battlefield, index) => ({ battlefield, index: battlefield.index ?? index }));

        host.replaceChildren(...physicalOrder(served).map(({ battlefield, index }, position) => {
            const last = position === served.length - 1;
            const node = document.createElement('div');
            node.className = `rb-bd__bf rb-bd__bf--${last ? 'end' : 'start'}`;
            node.dataset.gab = '*';
            // L'INDEX, celui-là même que `PlayLocation` écrit (`battlefield:2`). Il décrit la case,
            // il n'ouvre aucun geste : c'est le moteur qui nommera les destinations légales.
            // SERVI par la projection depuis la task-23, et non plus compté ici — un écran qui
            // numérote ses propres lignes redérive ce que le moteur nomme. Et il ne suit PAS la
            // position dessinée : c'est l'identité de la case, pas sa place.
            node.dataset.battlefield = String(index);
            // Le lieu optionnel est le TROISIÈME du Duel — celui d'index 2 — et il le reste où
            // qu'il soit dessiné. Le thème le pointille et l'efface à deux lieux (`--optional`).
            if (index === 2) {
                node.classList.add('rb-bd__bf--optional');
            }

            // Le NOM du lieu, servi par la projection et posé sur la case pour le seul lecteur
            // qui en a besoin : `move.js destinationLabel()`, qui annonçait « Battlefield 2 »
            // faute de pouvoir le nommer (`src/Plugin/Riftbound/.agent/plateau.md#deplacer-une-unite`). Il décrit la
            // case, il n'ouvre aucun geste — comme `data-battlefield` juste au-dessus.
            if (battlefield.card?.name) {
                node.dataset.battlefieldName = battlefield.card.name;
            }

            const card = document.createElement('span');
            card.className = 'rb-bd__bfcard';
            if (battlefield.card?.cardId) {
                card.append(image(battlefield.card.cardId));
                card.dataset.cardId = battlefield.card.cardId;
            }
            // L'INSTANCE du carton, servie par la projection : un Battlefield est aussi un Game
            // Object (la 355.9 le laisse désigner), et c'est par elle que `designate.js` trouve la
            // candidate — comme sur toute face de `cards.js`. Elle décrit l'objet, elle n'ouvre rien.
            if (typeof battlefield.card?.instanceId === 'string') {
                card.dataset.instanceId = battlefield.card.instanceId;
            }
            if (battlefield.card?.name) {
                card.dataset.cardName = battlefield.card.name;
            }

            // Le bloc « BF + HiddingZone » (`#garnison-et-colonne`) : la carte du lieu, et la
            // Facedown Zone de la 107.3.a empilée dessous. Une colonne et non deux nœuds frères,
            // parce que ce qu'on aligne n'est pas la pile sur elle-même mais chaque carte sur la
            // garnison qui lui fait face — `rb-bd-hz.css` rejoue les deux rangées de la bande.
            const column = document.createElement('div');
            column.className = 'rb-bd__bfcol';
            column.append(card, hiddingZone());

            // `projection.battlefields[i].units` est une LISTE de cartes décrites, là où
            // `state` servait une `Zone` sérialisée (`{cards: […]}`) d'instances nues. La clef
            // du contrôleur change avec elle — `controller`, le mot que `chain.items[]` emploie
            // déjà — parce que c'est le serveur qui décrit, pas le snapshot qui se sérialise.
            const units = battlefield.units ?? [];
            const top = strip('p2', units.filter((unit) => unit.controller !== 0));
            const bottom = strip('p1', units.filter((unit) => unit.controller === 0));
            node.append(last ? top : column, last ? bottom : top, last ? column : bottom);

            return node;
        }));
    }

    /* ---- Un siège ------------------------------------------------------------ */
    seat(view, projection) {
        const side = sideOf(view.index);

        // Les deux pioches sont Secret Information (108.4.d, 108.5.d) : un compte et un dos, jamais
        // un contenu. La défausse est publique (108.2.d) et montre sa carte du dessus — et la
        // projection sert son contenu décrit, donc l'illustration vient du corpus et non d'ici.
        this.pile(side, 'main-deck', view.mainDeckCount ?? 0, null);
        this.pile(side, 'rune-deck', view.runeDeckCount ?? 0, null);
        this.pile(side, 'trash', view.trashCount ?? 0, topOf(view.trash));

        this.single(side, 'legend', view.legend);
        this.single(side, 'champion', view.champion);

        // La Base séparée par le SERVEUR : `runes` d'un côté, `permanents` de l'autre. La
        // séparation demande de savoir ce qu'est une rune, donc elle vit dans un service du plugin
        // et jamais ici, où elle serait une seconde définition de la carte (107.1.c).
        this.flow(`[data-base="${side}"]`, view.permanents ?? []);
        this.flow(`[data-runes="${side}"]`, runeRow(view));
        this.runeCounters(side, view);

        const section = this.board.querySelector(`[data-seat="${side}"]`);
        if (!section) {
            return;
        }

        /* Rule 315+ — le tour : un liseré ambiant au bord extérieur, il change une fois par tour.
           Rule 312 — la main : des crochets d'angle, parce qu'elle change plusieurs fois par tour.
           Deux repères et pas un, parce que 312.2.d fait passer la Priority au joueur suivant dès
           qu'une Chain existe : l'adversaire peut avoir la main PENDANT votre tour.

           CE QUI SERT DE PRIORITÉ ICI : `awaiting.seat`, c'est-à-dire le siège à qui le moteur
           demande quelque chose. C'est SERVI, pas déduit — le front ne sait pas ce qu'est la
           Priority et n'a pas à l'apprendre. */
        const turnPlayer = projection.turn?.player ?? null;
        const awaited = projection.awaiting?.seat ?? null;
        const hasPriority = awaited === view.index;
        const offTurn = hasPriority && view.index !== turnPlayer;

        section.classList.toggle('is-turn', view.index === turnPlayer);
        section.classList.toggle('has-priority', hasPriority);
        section.classList.toggle('is-offturn', offTurn);
        section.setAttribute('aria-label', label(view, turnPlayer, awaited));
        handPill(section, hasPriority, offTurn);
    }

    /* Une pile n'affiche un dos QUE si son compte est > 0 ; à zéro la case reste, en tireté, avec
       son étiquette — une zone ne disparaît pas parce qu'elle est vide. */
    pile(side, kind, count, top) {
        const slot = this.board.querySelector(`[data-pile="${kind}"][data-side="${side}"]`);
        if (!slot) {
            return;
        }

        slot.querySelectorAll('.rb-bd__face').forEach((node) => node.remove());
        slot.classList.toggle('is-empty', count === 0);
        // A6 du livrable `public/design/card-fx.html` : la profondeur dit qu'il y a une PILE, le
        // compteur dit combien. Les deux fantômes ne comptent donc pas les cartes — d'où le seuil à
        // deux et pas un dégradé de profondeurs.
        slot.classList.toggle('fx-pile', count > 1);
        if (count === 0) {
            return;
        }

        // La défausse montre sa carte du dessus (108.2.d) ; les deux pioches montrent LEUR dos —
        // `--main-deck` et `--rune-deck` sont deux dos physiques distincts et le thème les porte
        // tous les deux, donc les confondre ferait mentir la case.
        const node = top === null ? down(kind) : face(top, {});
        const counter = span('rb-bd__count', String(count));
        if (top !== null) {
            counter.classList.add('rb-bd__count--corner');
        }
        node.append(counter);
        slot.append(node);
    }

    /* Deux formes, et le serveur décide laquelle : `legend` est un identifiant de corpus, `champion`
       une carte DÉCRITE (108.3.e) depuis que la 419.1.a en fait une zone d'origine du jeu d'une
       carte. On LIT la forme reçue, on n'en déduit rien — l'instance qui arrive avec l'objet
       atterrit dans le DOM par `face()`, sans qu'un geste la lise encore. */
    single(side, zone, card) {
        const slot = this.board.querySelector(`[data-zone="${zone}"][data-side="${side}"]`);
        if (!slot) {
            return;
        }

        slot.querySelectorAll('.rb-bd__face').forEach((node) => node.remove());
        slot.classList.toggle('is-empty', !card);
        if (!card) {
            return;
        }

        const described = typeof card === 'string' ? { cardId: card } : card;
        slot.append(face(described, { variant: zone === 'legend' ? 'legend' : 'champ' }));
    }

    /**
     * <a id="flux-reconcilie"></a>
     * Un flux de cartes — **réconcilié par instance, jamais reconstruit**.
     *
     * C'est le même correctif que celui de la main (`hand.js` `#rendu-stable`), pour une autre
     * raison : ces zones-ci ne rejouent aucune animation (mesuré à la tranche 1 — ni `animation` ni
     * `transition` sur `.rb-bd__face`), mais depuis la tranche 4 elles portent un **focus clavier**.
     * Un `replaceChildren()` après chaque geste détacherait la carte qu'on vient d'activer, et le
     * focus retomberait sur `<body>` : au clavier, on ne pourrait taper qu'une rune par tour.
     *
     * Ce qu'un nœud gardé se voit réécrire est exactement ce qui bouge sous une instance —
     * `applyState()` le dit et le borne (`cards.js` `#ce-qui-bouge`). Oublier cet appel ferait
     * afficher l'état d'avant le clic, **sans erreur et sans trace**, ce qui est précisément le
     * piège que la réconciliation apporte avec elle.
     *
     * Deux détails qui ne se devinent pas : `insertBefore` n'est appelé que si le nœud n'est pas
     * déjà à sa place (il DÉTACHE et réinsère, donc il perdrait le focus qu'on vient de sauver) ; et
     * les survivants se retirent par la **queue**, ce qui est exact parce que la boucle vient de
     * ranger les nœuds retenus aux premiers rangs.
     */
    flow(selector, cards) {
        const host = this.board.querySelector(selector);
        if (!host) {
            return;
        }

        const known = new Map();
        for (const node of host.children) {
            if (node.dataset.instanceId !== undefined) {
                known.set(node.dataset.instanceId, node);
            }
        }

        const rendered = cards.map((card) => {
            const node = known.get(card.instanceId) ?? face(card, { variant: 'fill' });
            applyState(node, card);

            return node;
        });

        rendered.forEach((node, index) => {
            const current = host.children[index];
            if (current !== node) {
                host.insertBefore(node, current ?? null);
            }
        });

        while (host.children.length > rendered.length) {
            host.lastElementChild.remove();
        }

        layout(host);
    }

    /**
     * Les deux compteurs de la rangée des runes — **la seule lecture des ressources de l'écran**
     * depuis le 2026-08-16.
     *
     * Le compteur de Rune Pool (`.rb-bd__res`, Energy et Power du réservoir, 166.2) a été retiré du
     * gabarit ce jour-là (décision Raulnet : « inutile et faux »). Il annonçait un TOTAL ; ce qui se
     * lit sur un plateau est **d'où** la ressource vient, et c'est ce que ces deux nombres disent —
     * une rune couchée est une Energy produite (164.2.a), une rune recyclée un Power de son domaine
     * (164.2.b). Le second est donc par DOMAINE et jamais en total : 103.1.b.2 fait de l'identité de
     * domaine du deck celle de son Champion Legend, un deck en porte le plus souvent deux, et
     * « trois runes recyclées » répondrait à une question que personne ne pose — c'est *lequel* qui
     * change ce qu'on peut payer.
     *
     * **Les flottantes comptent des DEUX côtés de la barre**, et le décompte lui-même vit dans
     * `runes.js` (`runeTally()` `#les-flottantes-comptent`) : c'est une lecture de ce que les deux
     * capacités de la 164.2 ont produit, donc elle appartient au module qui les joue, et elle y est
     * une fonction pure que `make js-test` tient.
     */
    runeCounters(side, view) {
        const tally = runeTally(view);

        const stat = this.board.querySelector(`[data-runes-exhausted="${side}"] .rb-runes__n`);
        if (stat) {
            stat.textContent = `${tally.exhausted}/${tally.total}`;
        }

        const pair = this.board.querySelector(`[data-runes-recycled="${side}"] [data-pair]`);
        if (pair) {
            // L'ordre est celui de la projection — l'identité de domaine du Champion Legend — et le
            // JS ne choisit ni les domaines ni leur rang : il les dessine.
            pair.replaceChildren(...(view.recycledRunes ?? []).map(tallyOfDomain));
        }
    }

    /**
     * Les deux mains, servies par la PROJECTION et jamais par le snapshot.
     *
     * Le snapshot porte les deux mains en clair ; la projection ne décrit que celle du spectateur et
     * sert un **compte** pour l'autre (108.7, 128 — le contenu est privé, le nombre est public).
     * Lire le snapshot obligerait à masquer par une convention de position, ce qui est juste tant
     * que le siège humain est le 0 et faux dès qu'il est le 1 : il verrait sa propre main en dos.
     */
    hand(seats) {
        for (const index of [0, 1]) {
            const view = seats.find((seat) => seat.index === index);
            const described = view?.hand ?? null;
            const hand = this.hands[sideOf(index)];

            // La main qu'on peut approcher est celle qui est DÉCRITE, pas celle qui est en bas : le
            // survol qui soulève une carte pour la lire n'a aucun sens sur un éventail de dos.
            hand.root.classList.toggle('rb-bd-hand--interactive', described !== null);
            hand.setCards(described ?? backs(view?.handCount ?? 0));
        }
    }

    /** Replacer les éventails après un changement de géométrie — aucune donnée n'y est relue. */
    relayout() {
        for (const hand of Object.values(this.hands)) {
            hand.layout();
        }
    }
}

/* ---- Utilitaires de rendu ------------------------------------------------- */

/**
 * Ce que la case des runes montre : celles de la Base, **puis les flottantes**.
 *
 * Une flottante n'est plus dans la Base — un Recycle l'a mise au fond du Rune Deck (416.1.b) — et
 * la projection la sert dans une liste à part pour cette raison exactement. Elle est dessinée
 * quand même, à sa place, parce que les deux compteurs de la case la comptent **des deux côtés de
 * la barre** (`runes.js` `#les-flottantes-comptent`) : un dénominateur qui compte une carte que
 * l'écran ne montre nulle part est un nombre que rien n'explique. Et c'est ce qui décrit ce qui
 * vient de se passer — la rune n'a pas disparu, elle est reprenable.
 *
 * Le drapeau est ajouté sur une COPIE : la liste servie décrit la zone, et la marquer sur place
 * ferait porter à la projection un champ que le serveur n'a pas écrit.
 */
function runeRow(view) {
    return [
        ...(view.runes ?? []),
        ...(view.floating ?? []).map((rune) => ({ ...rune, floating: true })),
    ];
}

/** Le dos d'une pile — `main-deck` ou `rune-deck`, les deux que le thème dessine. */
function down(kind) {
    const node = document.createElement('div');
    node.className = `rb-bd__face rb-bd__face--down rb-bd__face--${kind}`;

    return node;
}

/**
 * La garnison d'un siège à un Battlefield.
 *
 * `data-strip` porte le côté **en plus** de la classe du thème, et c'est la tranche 6 qui l'a
 * demandé : `move.js` doit atteindre les unités que le spectateur contrôle à un Battlefield, et un
 * module de geste n'a pas à connaître le nom d'une classe du thème — `.rb-bd__strip--p1` est du
 * design, `[data-strip="p1"]` est un crochet. C'est la discipline de tout ce dossier (« tout est
 * atteint par `data-*` »), et c'est ce qui a permis à la rangée des runes de changer de structure
 * sans qu'une ligne de JS bouge.
 *
 * Le côté vient du **contrôleur** de chaque unité et jamais de sa position dans la liste : la
 * 141.1.a.1 met les unités des deux joueurs au MÊME Battlefield (voir `battlefields()`).
 */
/**
 * <a id="la-garnison"></a>
 * Les unités d'un côté d'un Battlefield (141.1.a.1).
 *
 * **Quatre `data-*` DÉCRIVENT chaque unité sans qu'aucun geste ne les lise** — `damage` (143.1, les
 * dégâts marqués), `might` (142.4.b, la Might **courante** que le `LayersResolver` sert),
 * `buffed` (426/704, le compteur posé sur elle, servi depuis la tranche 3 de la task-23) et
 * `empowered` (441.1.a, le statut binaire du Board, servi depuis la task-41). C'est
 * exactement le précédent de `data-instance-id` dans `cards.js` : « posée dès maintenant parce
 * qu'elle décrit l'objet rendu, pas parce qu'un geste la lit ».
 *
 * **Rien n'est DESSINÉ avec**, et c'est une décision : le thème n'a aucun composant pour marquer
 * une unité blessée ni une Might modifiée, et l'inventer dans `app.css` est ce que
 * `.agent/frontend.md` interdit. C'est la remontée au design de la task-23 (tranche 0) ; ce que
 * l'écran porte en attendant est la donnée, qu'un parcours peut lire et qu'un composant pourra
 * accrocher sans une ligne de JS de plus.
 *
 * `might` peut être absente — le serveur rend `null` quand le corpus ne connaît pas la carte
 * (`UnitMight` `#null`), et un `0` inventé se lirait « elle meurt au premier dégât ».
 */
function strip(side, units) {
    const node = document.createElement('div');
    node.className = `rb-bd__strip rb-bd__strip--${side}`;
    node.dataset.strip = side;
    node.replaceChildren(...units.map((unit) => {
        const card = face(unit, { variant: 'fill' });

        if (typeof unit.damage === 'number') {
            card.dataset.damage = String(unit.damage);
        }
        if (typeof unit.might === 'number') {
            card.dataset.might = String(unit.might);
        }
        // 426 / 704 — l'attribut est posé par PRÉSENCE et jamais à `false` : un compteur est un
        // objet qui est là ou n'est pas là (702.3), et `data-buffed="false"` sur chaque unité
        // serait un fait écrit là où il n'y a rien. C'est la même lecture que `[data-playable]`,
        // dont le thème ne connaît que la forme négative.
        if (unit.buffed === true) {
            card.dataset.buffed = '';
        }
        // 441.1.a / 441.2 — le statut Empowered, posé par PRÉSENCE pour la raison de la ligne
        // au-dessus : la règle n'en connaît que deux états, donc `data-empowered="false"` sur
        // chaque unité serait un fait écrit là où il n'y a rien. C'est le CINQUIÈME état de
        // `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, et aucun pixel ne le dessine.
        if (unit.empowered === true) {
            card.dataset.empowered = '';
        }
        // 718 / 719 — les cartes ATTACHÉES ne sont PAS posées ici : `face()` passe par
        // `applyState()`, qui les marque pour les deux Locations du Board d'un seul endroit
        // (`cards.js` `#la-troisieme-marque`). La Base, elle, ne passe pas par `strip()`.

        return card;
    }));

    return node;
}

/**
 * <a id="la-hiddingzone"></a>
 * La **HiddingZone** d'un Battlefield — la Facedown Zone de la 107.3, une par lieu.
 *
 * UNE CASE ET JAMAIS UN FLUX : la 107.3.b lui donne une occupation maximale de **un**, donc un
 * porte-carte, et pas la rangée que `strip()` construit à côté. Elle reste visible **vide** pour
 * la raison qui garde une pioche à zéro (`pile()`) : une zone ne disparaît pas parce qu'elle n'a
 * rien, et la 107.3.a en associe une à **chaque** Battlefield.
 *
 * <a id="la-hz-na-aucun-producteur"></a>
 * **⚠️ ELLE EST SERVIE VIDE, ET C'EST MESURÉ PLUTÔT QUE PROVISOIRE.** Deux choses manquent, et
 * l'une suffirait :
 *
 *  - **rien ne peuple une Facedown Zone.** `Battlefield::$facedownZone` existe et se sérialise
 *    dans les deux sens, et le seul appelant d'`add()` dans `src/` est sa propre relecture — la
 *    **811.1.c** (le Hide, une Discretionary Action) n'a aucun handler. Le Cleanup sait déjà en
 *    RETIRER (107.3.d), ce qui est l'autre moitié d'un mécanisme dont la première n'existe pas ;
 *  - **la projection n'en sert AUCUN champ.** `RiftboundBattlefieldView` rend `index`, `card`,
 *    `controller`, `contestedBy` et `units`, et rien d'autre. Le navigateur n'a donc pas de quoi
 *    dessiner une carte cachée, et **en inventer une serait un état que rien ne pilote** — ce que
 *    `.agent/plateau.md` refuse depuis `.rb-bd__waiting`.
 *
 * **LA BRANCHE « OCCUPÉE » N'EST DONC PAS ÉCRITE**, et ce qu'elle fera est écrit ici plutôt que
 * deviné le jour venu. Elle se lit à l'endroit marqué ci-dessous, et sa règle d'affichage est
 * tranchée (Raulnet, 2026-08-29) : une HZ occupée montre le **dos officiel**
 * `/images/game/riftbound/back-blue.png`, par une `<img>` — jamais l'art (107.3.f : la zone est
 * publique, la carte qui s'y trouve est **privée**), et jamais le dos CSS des pioches
 * (`.rb-bd__face--down`, qui le tire de `--bd-back-main`). Les deux se ressemblent aujourd'hui,
 * et ce n'est pas la même chose : le dos d'un deck est un `background`, celui-ci est une carte
 * posée face cachée à un lieu.
 */
function hiddingZone() {
    const node = document.createElement('div');
    node.className = 'rb-bd__hz';

    // L'étiquette du thème (`.rb-bd__tag`), qui nomme une case vide et passe DERRIÈRE la carte
    // dès qu'il y en a une. Le mot est celui de la maquette validée ; la règle, elle, dit
    // « Facedown Zone » (107.3) — les deux nomment la même case et la carte, elle, est *Hidden*.
    node.append(span('rb-bd__tag', 'Hidden'));

    // ICI se lira le champ servi, LE JOUR OÙ IL EXISTE (`#la-hz-na-aucun-producteur`) — une carte
    // face cachée, donc `face()` ne convient pas : il décide du dos par l'ABSENCE de `cardId`
    // (`cards.js` `#cardid-decide`) et rendrait le dos de deck principal. Ce qu'il faudra est une
    // `<img>` sur `/images/game/riftbound/back-blue.png` dans un `.rb-bd__face--img --fill`.

    return node;
}

function tick(side, n, score) {
    const node = document.createElement('div');
    node.className = `rb-bd__tick rb-bd__tick--${side}`;
    // Un score est un CUMUL : à 3 points on a aussi franchi 0, 1 et 2. Un jeton unique dirait « le
    // joueur est ici », ce qui est faux d'un compteur.
    if (n <= score) {
        node.classList.add('is-reached');
    }
    if (n === score) {
        node.classList.add('is-head');
    }
    if (n === 0 || n === score) {
        node.classList.add('is-labelled');
    }
    node.append(span('', String(n)));

    return node;
}

/**
 * Un domaine et son compte de runes recyclées.
 *
 * Le symbole et la liste des domaines qui en ont un vivent dans `cards.js` depuis la sous-tranche
 * 5.3 (`#symbolise`) : la ligne d'attente en est devenue le second lecteur (« reste à payer :
 * 1 Fury »), et deux copies auraient fini par dessiner six domaines d'un côté et cinq de l'autre.
 * Le REPLI, lui, reste ici : `rb-runes__initial` est une classe de cette rangée-là.
 *
 * `aria-label` porte le nom du domaine sur l'ENSEMBLE et le SVG reste `aria-hidden` : à la
 * différence du badge de `card/_domains.html.twig`, aucun libellé écrit ne suit le symbole, donc
 * rien ne nommerait le domaine à voix haute.
 */
function tallyOfDomain({ domain, count }) {
    const node = document.createElement('span');
    node.className = `rb-runes__dom rb-domain--${domain}`;
    // Le domaine en clair, et pas seulement dans la classe : depuis la tranche 4, cette icône est
    // le bouton de la reprise d'une flottante (`runes.js`), et lire un domaine dans un nom de
    // classe demanderait de découper une chaîne pour retrouver une donnée qu'on possède.
    node.dataset.domain = domain;
    node.setAttribute('aria-label', `${domain} : ${count} recyclée(s)`);
    node.append(
        SYMBOLISED.includes(domain) ? domainSymbol(domain) : span('rb-runes__initial', (domain[0] ?? '?').toUpperCase()),
        span('rb-runes__n', String(count)),
    );

    return node;
}

/*
 * La puce de main, au bord extérieur du siège — jamais au centre, où elle couvrirait des cartes.
 *
 * Elle porte le mot, le liseré porte la couleur : §17 interdit que la couleur soit seule à dire
 * quelque chose, et « hors tour » est précisément le cas que l'indicateur existe pour rendre
 * lisible (312.2.d).
 */
function handPill(section, hasPriority, offTurn) {
    section.querySelector('.rb-bd__hand')?.remove();
    if (!hasPriority) {
        return;
    }

    const pill = span(`rb-bd__hand${offTurn ? ' rb-bd__hand--offturn' : ''}`, offTurn ? 'la main · hors tour' : 'la main');
    section.append(pill);
}

function label(view, turnPlayer, awaited) {
    const parts = [view.name ?? `siège ${view.index}`, `${view.points ?? 0} point(s)`];
    if (view.index === turnPlayer) {
        parts.push('à son tour');
    }
    if (view.index === awaited) {
        parts.push('a la main');
    }

    return parts.join(' · ');
}

/* Le pas d'un flux : la gouttière normale tant que ça rentre, sinon la valeur négative qui fait
   tenir la ligne — chaque carte passant par-dessus la précédente. Borné à 60 % de la carte : en
   deçà, une ligne ne dit plus ce qu'elle contient. C'est la seule réponse au débordement qui ne
   cache rien — un défilement masquerait de l'information publique (107.1.d), et réduire la taille
   de carte déplacerait tout le plateau. */
function layout(host) {
    host.style.removeProperty('--flow-step');
    const cards = [...host.children];
    if (cards.length < 2) {
        return;
    }

    const styles = getComputedStyle(host);
    const gap = Number.parseFloat(getComputedStyle(cards[1]).marginLeft) || 0;
    const available = host.clientWidth
        - Number.parseFloat(styles.paddingLeft)
        - Number.parseFloat(styles.paddingRight);
    const total = cards.reduce((sum, card) => sum + card.getBoundingClientRect().width, 0);
    if (total + gap * (cards.length - 1) <= available) {
        return;
    }

    const floor = -0.6 * cards[0].getBoundingClientRect().width;
    host.style.setProperty('--flow-step', `${Math.max(floor, (available - total) / (cards.length - 1))}px`);
}

/** La carte du dessus d'une défausse : l'ordre servi est celui de la zone, la dernière est dessus. */
function topOf(trash) {
    const list = trash ?? [];

    return list.length === 0 ? null : list[list.length - 1];
}

function pointsOf(seats, index) {
    return seats.find((seat) => seat.index === index)?.points ?? 0;
}

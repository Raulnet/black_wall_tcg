/*
 * LES REPÈRES PARTAGÉS DE L'E2E — monter une partie réelle, et résoudre un deck par son nom.
 *
 * Ce fichier avait été **vidé de ses trois quarts le 2026-08-16** avec la suppression du JS du
 * plateau : ses helpers conduisaient une interface qui n'existait plus, et les garder aurait fait
 * du code mort qui SEMBLE décrire l'écran courant. Ils reviennent **avec les interactions**, une à
 * la fois — c'est le principe de la reprise, et `startGame()` est le premier à revenir, avec la
 * tranche 1 de la task-19 (le squelette : charger, rendre, avancer).
 *
 * `settle()` et `openAndKeep()` sont revenus avec la **tranche 2** — le Mulligan est la première
 * chose qu'un parcours humain doit franchir, donc tout ce qui viendra après lui commencera par ces
 * deux lignes. Ce qui n'est PAS revenu, et ne reviendra qu'avec le geste qu'il sert :
 * `graspableCard()` (le PLAY, tranche 5). Le réécrire d'avance produirait exactement le code mort
 * qu'on vient de retirer.
 *
 * `resumeUntilOwnMainPhase()` a MONTÉ ici avec la **tranche 4**, pour la raison qui a fait monter
 * `seatName()` dans `translate.js` : il est né dans le parcours de la 305 et il en a un second
 * lecteur (celui des runes). Deux copies auraient fini par attendre deux choses différentes en
 * disant le même nom.
 *
 * `handOf()` et `offeredCard()` ont fait le même chemin avec la **sous-tranche 5.3**, depuis
 * `session-drag.spec.js` où ils étaient nés — et `projectionOf()` / `journalOf()` sont arrivés avec
 * eux. Les deux derniers ne sont pas un confort : ce sont les deux SOURCES que ces parcours ont le
 * droit de lire à côté de l'écran, l'état servi et le journal des décisions. Le second est ce qui
 * distingue « le geste a été refusé » de « le geste n'a jamais eu lieu », que l'écran seul ne dit
 * pas (un toast d'erreur survit au geste suivant, §14.2).
 *
 * Tout passe par les chemins que le projet possède déjà : `POST /api/sessions` pour monter,
 * `/sessions/{id}` pour regarder, **ou un état nommé du manifeste**, produit par le même moteur à
 * `make db-e2e` — et rien d'autre. Aucun raccourci de base de données, aucun état fabriqué : un
 * test qui monterait un plateau à la main éprouverait un plateau que personne ne joue.
 *
 * <a id="troisieme-porte"></a>
 * La troisième porte est arrivée avec la **task-22**, et elle n'entame pas la phrase ci-dessus —
 * c'est ce que sa défense doctrinale démontre en entier
 * (`docs/tasks/task-22-plateaux-pre-montes-e2e.md`). Un plateau pré-monté n'est pas un état
 * fabriqué : `app:e2e:stage` monte par `GameSessionService` et déroule par
 * `GameSessionPlayService::advance()` / `::apply()`, les **mêmes** services que les contrôleurs, si
 * bien que chaque état nommé est un snapshot que le moteur a écrit en jouant un pas réel. Ce qui
 * change est **quand** la partie se joue (une fois, à la reconstruction), jamais **comment**.
 *
 * Ce qu'elle achète : les tranches 6 à 8 de la task-19 demandent toutes un milieu de partie, que
 * chaque parcours devrait sinon jouer pendant des minutes avant son premier assert (28 à 36 s pour
 * une Main Phase avec des runes, mesurés). `stagedState()` et `resumeStaged()` sont les deux
 * portes, et elles ne demandent pas la même chose — voir leurs docblocs.
 *
 * <a id="etiquetage"></a>
 * ## Les parties restent, et se reconnaissent
 *
 * ⚖️ de la task-17, et il redevient effectif maintenant qu'on remonte des parties : elles sont
 * **gardées et étiquetées** (`e2e:` dans le `matchId` et dans le nom des sièges), jamais
 * supprimées — un `DELETE` dans un test est la ligne qu'on regrette le jour où elle vise une
 * partie qu'un humain a jouée, et supprimer des snapshots serait la première entorse à « ne rien
 * élaguer » (task-08).
 */

import { readFileSync } from 'node:fs';

import { expect } from '@playwright/test';

/** Le préfixe qui rend une partie d'e2e reconnaissable — voir « [étiquetage](#etiquetage) ». */
export const TAG = 'e2e:';

/**
 * Le manifeste des plateaux pré-montés, écrit par `app:e2e:stage` à `make db-e2e`.
 *
 * Le chemin est résolu depuis **ce module** et non depuis le répertoire courant : `working_dir` du
 * service `node` est `/app/tests/js` aujourd'hui, et un chemin qui en dépendrait casserait le jour
 * où un parcours se lance d'ailleurs — sans rien dire de compréhensible. Le fichier vit dans `var/`
 * du projet, non versionné comme les autres journaux de production.
 *
 * Son absence n'est **pas** un cas nominal ici, contrairement aux journaux que la console d'accueil
 * lit : un parcours qui nomme un état veut cet état, et se rabattre sur autre chose reviendrait à
 * éprouver un plateau que personne n'a nommé.
 */
const MANIFEST = new URL('../../../var/e2e-stage.json', import.meta.url);

/**
 * <a id="le-toast-derreur"></a>
 * **Où un refus s'affiche** — depuis le 2026-08-19, la pile de toasts de §14.2 et rien d'autre.
 *
 * Il a remplacé `[data-board-error]`, un `alert alert-danger` posé dans le flux sous le bandeau que
 * quatre parcours lisaient. Le sélecteur monte ici pour la raison qui a fait monter
 * `resumeUntilOwnMainPhase()` : quatre lecteurs, donc quatre copies qui finiraient par regarder
 * deux endroits en disant le même nom.
 *
 * Il vise la CLASSE DE NIVEAU et pas seulement `.rb-toast` : un parcours qui affirme « aucune
 * erreur en chemin » ne doit pas être rendu vert par l'absence d'un toast de succès, ni rouge par
 * sa présence.
 */
export const ERROR_TOAST = '[data-toasts] .rb-toast--error';

/**
 * <a id="les-decks"></a>
 * Les deux listes des parcours de plateau.
 *
 * `Lux Proving Grounds` porte des cartes que le moteur sait exécuter, `Zed Champion Deck` n'en
 * porte **aucune** (`.agent/mesures.md#duree-cpu`). C'est la paire dont la roadmap a mesuré les
 * parties les plus courtes — le Conquer n'est pas contesté, donc la partie finit par les points
 * plutôt que de s'étirer —, et une partie courte est ce qu'un parcours qui la déroule d'un bout à
 * l'autre demande. Les identifiants sont résolus par NOM à l'exécution : `{jeu}:decks:import`
 * réécrit les listes à chaque `make db-e2e`, donc un identifiant en dur pointerait un jour ailleurs.
 */
export const FAST_DECK = 'Lux Proving Grounds';
export const SLOW_DECK = 'Zed Champion Deck';

/**
 * Monte une partie et rend son identifiant.
 *
 * Le siège **0** est celui du bas du plateau, quel que soit celui qu'on tient (`sideOf()`), donc
 * c'est celui dont la main est `[data-hand="p1"]`. Un siège humain reçoit l'utilisateur de la
 * requête et n'est **jamais nommé dans le payload** (`.agent/routing.md`) — un joueur que le client
 * enverrait serait un joueur dont il pourrait mentir.
 *
 * **Zéro siège humain est valide** : c'est la partie de mesure, CPU contre CPU, et c'est
 * exactement ce qu'un parcours qui déroule une partie entière veut monter.
 *
 * @param {import('@playwright/test').Page} page
 * @param {{label: string, seed?: number, controllers?: Array<'human'|'cpu'>, decks?: Array<string>}} options
 * @returns {Promise<number>}
 */
export async function startGame(page, { label, seed, controllers = ['cpu', 'cpu'], decks = [FAST_DECK, SLOW_DECK] }) {
    const ids = await deckIds(page, decks);

    const response = await page.request.post('/api/sessions', {
        data: {
            // `seats` est ORDONNÉ : la position d'un siège dans le tableau est sa position dans
            // l'état de la partie (`.agent/routing.md`).
            seats: controllers.map((controller, index) => ({
                deck: ids[decks[index]],
                controller,
                name: `${TAG}${label} ${controller}${index}`,
            })),
            // Une graine fixée rend la partie rejouable à l'identique ; `undefined` laisse le Core
            // en tirer une. Le `behaviour` d'un siège CPU n'est pas envoyé : le plugin sert son
            // défaut (`.agent/database.md`) ; l'écran, lui, le choisit (ADR 0105,
            // `session-new-behaviour.spec.js`).
            seed,
            matchId: `${TAG}${label}`,
        },
    });

    expect(response.status(), await response.text()).toBe(201);

    return (await response.json()).data.sessionId;
}

/**
 * <a id="lire-un-etat"></a>
 * **Lire** un état nommé — aucune écriture, aucun retour arrière.
 *
 * Elle est volontairement séparée de `resumeStaged()` : lire et agir ne demandent pas la même chose
 * du serveur (une lecture n'exige **aucun siège**, `.agent/routing.md`) et elles ne laissent pas la
 * même trace. Un parcours qui ne fait que regarder ne doit pas écrire un état de plus.
 *
 * <a id="lecture-a-deux-etages"></a>
 * **Elle rend DEUX choses, et il faut savoir laquelle dit quoi** — c'est une limite constatée en
 * l'écrivant, pas un choix :
 *
 * - `projection` est l'état **nommé**, servi par `GET /state?sequence=N`. C'est la lecture exacte
 *   du rang que la production a posé, et elle vaut à tout moment de la vie de la partie ;
 * - l'écran, lui, montre l'état **courant** de la partie. `session/main.js` n'a aucun lecteur de
 *   `?sequence=` : la vue appelle `GET /state` sans rang et rend le dernier. Les deux coïncident au
 *   premier passage après `make db-e2e` et après tout `resumeStaged()`, et divergent dès qu'un
 *   parcours a joué.
 *
 * **Ce qui le débloquerait est nommé** : un lecteur de `?sequence=` dans la vue de partie, qui
 * rendrait un état antérieur en lecture seule — la route le sert déjà, et c'est le front qui ne le
 * demande pas. Tant qu'il n'existe pas, un parcours qui veut *voir* un état nommé passe par
 * `resumeStaged()`, qui l'y ramène pour de bon.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} name le nom d'état, tel qu'un checkpoint de scénario le pose
 * @returns {Promise<{sessionId: number, sequence: number, seatIndex: number, projection: object}>}
 */
export async function stagedState(page, name) {
    const state = stagedEntry(name);

    const response = await page.request.get(
        `/api/sessions/${state.sessionId}/state?sequence=${state.sequence}`,
    );
    expect(response.status(), await response.text()).toBe(200);

    await page.goto(`/sessions/${state.sessionId}`);
    await settle(page);

    return { ...state, projection: (await response.json()).data.projection };
}

/**
 * <a id="agir-depuis-un-etat"></a>
 * **Agir** depuis un état nommé — il commence par un `POST /rollback` vers sa séquence.
 *
 * Un plateau pré-monté sert plusieurs parcours et plusieurs passages : le premier à jouer y ajoute
 * des états, donc le suivant doit d'abord y **revenir**. Le retour arrière est fait pour ça et il
 * n'efface rien — il ajoute un état dont le contenu est la copie de celui qu'on vise
 * (`.agent/database.md`), et le hasard reprend à l'identique parce que le compteur d'occurrences
 * voyage dans le payload. Deux passages qui reprennent le même état et jouent les mêmes gestes
 * voient donc la **même** partie : c'est ce qui rend un parcours sur plateau pré-monté aussi
 * déterministe qu'un parcours qui monte le sien.
 *
 * <a id="le-409-attendu"></a>
 * **Le `409 ALREADY_AT_TARGET` est traité comme « déjà en place », et ce helper est le SEUL endroit
 * qui ait le droit de le dire.** Au tout premier passage après `make db-e2e`, la partie est encore
 * exactement là où la production l'a laissée : la route refuse alors de fabriquer un jumeau du
 * dernier état pour rien, ce qui est le bon refus — et, ici seulement, la bonne nouvelle. Partout
 * ailleurs ce code reste un échec ; l'écrire une fois, nommément, vaut mieux que de le voir
 * réapparaître dans quatre parcours qui le toléreraient chacun pour une raison différente.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 * @returns {Promise<{sessionId: number, sequence: number, seatIndex: number}>}
 */
export async function resumeStaged(page, name) {
    const state = stagedEntry(name);

    // **On ouvre AVANT de reprendre**, et `settle()` avant de lire le rang. Deux raisons, et la
    // seconde est un piège : la vue demande des pas au moteur dès l'ouverture, donc un `seq` lu
    // pendant qu'elle roule serait périmé au moment du `POST` et la route répondrait `409` — le
    // même code que le refus qu'on tolère plus bas, pour une raison qui n'a rien à voir.
    await page.goto(`/sessions/${state.sessionId}`);
    await settle(page);

    const projection = await projectionOf(page, state.sessionId);

    const response = await page.request.post(`/api/sessions/${state.sessionId}/rollback`, {
        data: { seq: projection.seq, target: state.sequence },
    });

    const body = await response.json();
    const alreadyThere = response.status() === 409 && body?.error?.code === 'ALREADY_AT_TARGET';

    expect(
        response.status() === 200 || alreadyThere,
        `reprise de « ${name} » refusée : ${JSON.stringify(body)}`,
    ).toBe(true);

    // Le rollback a écrit un état DE PLUS (il n'efface rien) : l'écran doit relire, sans quoi il
    // peindrait encore celui d'avant la reprise.
    await page.reload();
    await settle(page);

    return state;
}

/**
 * L'entrée du manifeste, ou un échec qui dit quoi faire.
 *
 * Le message nomme `make db-e2e` parce que c'est la seule réponse : les états ne se produisent
 * qu'à la reconstruction (⚖️ n°2 de la task-22 — la reprise passe par le snapshot, jamais par un
 * rejeu), donc un manifeste absent ou muet sur ce nom ne se répare pas depuis un parcours.
 *
 * **Exportée** : le manifeste ne nomme aucun jeu, mais `stagedState()` et `resumeStaged()` attendent l'écran de
 * Riftbound (`settle()`, `[data-turn-actions]`). One Piece n'a plus de plateau pré-monté : ses scénarios partent de
 * parties de fixture (`_fixture.js`, task 242), sauf la création par le formulaire et la seule partie jouée en entier
 * (`session-onepiece-board`).
 *
 * @param {string} name
 * @returns {{sessionId: number, sequence: number, seatIndex: number}}
 */
export function stagedEntry(name) {
    let manifest;
    try {
        manifest = JSON.parse(readFileSync(MANIFEST, 'utf8'));
    } catch {
        throw new Error(`manifeste des plateaux pré-montés introuvable (${MANIFEST.pathname}) — \`make db-e2e\` ?`);
    }

    const state = manifest.states?.[name];
    expect(
        state,
        `aucun état nommé « ${name} » au manifeste — le scénario qui le pose a-t-il été monté ? (make db-e2e)`,
    ).toBeTruthy();

    return state;
}

/**
 * La boucle de pas est-elle au repos ?
 *
 * `[data-driving]` est posé par la vue tant qu'elle demande des pas au moteur (`session/main.js`).
 * L'attendre plutôt qu'un délai est ce qui rend ces parcours mesurables : cliquer entre deux pas
 * ferait tomber le geste dans le garde du double envoi d'`api.js`, et un `waitForTimeout`
 * mesurerait le timeout au lieu de la partie.
 *
 * @param {import('@playwright/test').Page} page
 */
export async function settle(page) {
    await expect(page.locator('[data-turn-actions]:not([data-driving])')).toBeVisible({ timeout: 120_000 });
}

/**
 * Ouvre une partie et franchit sa 117 en **gardant** la main — `declared:none`.
 *
 * C'est le premier des helpers de geste à revenir (tranche 2), et il reviendra devant tous les
 * autres : une partie à siège humain s'arrête sur le Mulligan, donc tout parcours qui veut voir une
 * Main Phase commence par là. Il garde plutôt qu'il ne mulligane parce que c'est la décision qui ne
 * demande rien — un parcours qui veut éprouver le Mulligan lui-même ne passe pas par ici.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 */
export async function openAndKeep(page, sessionId) {
    await page.goto(`/sessions/${sessionId}`);
    await settle(page);

    await expect(page.locator('[data-mulligan] .rb-setup')).toBeVisible();
    await page.locator('[data-mulligan-keep]').click();
    await expect(page.locator('[data-mulligan]')).toBeHidden();

    // **La modale refermée ne veut pas dire la 117 finie**, et la nuance a un producteur : le siège
    // d'en face doit encore la sienne, et c'est `POST /advance` qui la lui fait faire. Attendre la
    // ligne d'attente plutôt que `settle()` seul est ce qui rend ce helper utilisable — `settle()`
    // passe immédiatement quand la boucle n'a pas encore eu le temps de se marquer `[data-driving]`,
    // et le parcours lirait alors un journal auquel il manque une décision.
    await expect(page.locator('[data-awaiting]')).not.toContainText('mulligan');
    await settle(page);
}

/**
 * Relance la partie jusqu'à ce que la Main Phase du siège tenu s'ouvre.
 *
 * Il en faut un parce que **le premier joueur est tiré au sort** (115) : le siège humain ouvre la
 * partie une fois sur deux, et l'autre fois il faut d'abord laisser le tour d'en face se dérouler.
 * Le repère est le bouton de fin de tour lui-même — « il est offert » est exactement l'état qu'on
 * cherche, puisqu'il rend `awaiting` sous la forme d'une affordance (`turn.js`
 * `#eteindre-nest-pas-decider`) —, ce qui garde les parcours indépendants de la graine.
 *
 * La borne existe pour que le parcours échoue au lieu de tourner : deux ou trois relances suffisent,
 * vingt sont très au-dessus de ce qu'une ouverture peut demander.
 *
 * @param {import('@playwright/test').Page} page
 * @returns {Promise<number>} le nombre de relances qu'il a fallu
 */
export async function resumeUntilOwnMainPhase(page) {
    const endTurn = page.locator('[data-end-turn]');
    const resume = page.locator('[data-resume]');
    let relaunches = 0;

    while (!(await endTurn.isEnabled()) && relaunches < 20) {
        if (await resume.count() === 0) {
            break;
        }

        await resume.click();
        relaunches++;
        await settle(page);
    }

    await expect(endTurn).toBeEnabled();

    return relaunches;
}

/**
 * La main du spectateur, telle que la projection la DÉCRIT (108.7, 128).
 *
 * Elle a MONTÉ ici avec la sous-tranche 5.3, pour la raison qui a fait monter
 * `resumeUntilOwnMainPhase()` : un second lecteur est arrivé (le parcours de la carte Pending), et
 * deux copies auraient fini par lire deux endroits en disant le même nom.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 * @returns {Promise<Array<object>>}
 */
export async function handOf(page, sessionId) {
    const projection = await projectionOf(page, sessionId);

    return projection.seats.find((seat) => seat.index === projection.viewerSeat)?.hand ?? [];
}

/**
 * La première carte que la projection OFFRE, ou `null`.
 *
 * `unplayable === null` est l'affordance SERVIE (`.agent/routing.md`) : le parcours lit ce que le
 * serveur a décidé, exactement comme un joueur lirait sa main. Il ne consulte pas `legalActions` —
 * ce champ n'est lu nulle part dans `public/js` ni ici, et un `git grep` le vérifie.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 * @returns {Promise<?object>}
 */
export async function offeredCard(page, sessionId) {
    return (await handOf(page, sessionId)).find((card) => card.unplayable === null) ?? null;
}

/**
 * La projection SERVIE — `GET /state`, sans passer par l'écran.
 *
 * C'est ce qui permet à un parcours d'affirmer « le moteur attend un paiement » sans le déduire de
 * ce qui est peint : les deux doivent se rejoindre, et un test qui ne lirait que l'écran ne dirait
 * pas lequel des deux a tort.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 * @returns {Promise<object>}
 */
export async function projectionOf(page, sessionId) {
    return (await (await page.request.get(`/api/sessions/${sessionId}/state`)).json()).data.projection;
}

/**
 * Le journal des décisions d'une partie — `GET /api/sessions/{id}/journal`.
 *
 * **C'est là qu'on lit si un geste a EU LIEU**, et c'est un renseignement payé par la sous-tranche
 * 5.2 : sur cet écran, « le geste a-t-il été refusé ? » et « le geste a-t-il seulement eu lieu ? »
 * sont indiscernables à l'écran, parce qu'un toast d'erreur survit au geste suivant (§14.2). Le
 * journal, lui, ne porte que ce qui est réellement parti.
 *
 * @param {import('@playwright/test').Page} page
 * @param {number} sessionId
 * @returns {Promise<Array<object>>}
 */
export async function journalOf(page, sessionId) {
    return (await (await page.request.get(`/api/sessions/${sessionId}/journal`)).json()).data;
}

/**
 * Les identifiants des decks nommés, lus dans la page `/decks`.
 *
 * Par le HTML et non par une requête SQL : ce dossier n'a aucun accès à la base, et c'est très
 * bien — un test d'interface qui interrogerait Postgres pourrait passer sur des données qu'aucun
 * écran ne montre.
 *
 * @param {import('@playwright/test').Page} page
 * @param {Array<string>} names
 * @returns {Promise<Record<string, number>>}
 */
async function deckIds(page, names) {
    const found = {};
    for (const name of names) {
        found[name] = await deckId(page, name);
    }

    return found;
}

/**
 * L'identifiant d'un deck, résolu par son NOM.
 *
 * `{jeu}:decks:import` réécrit les listes à chaque `make db-e2e`, donc un identifiant en dur
 * pointerait un jour une autre liste — sans rien casser, ce qui est le pire des deux.
 *
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 * @returns {Promise<number>}
 */
export async function deckId(page, name) {
    // `game=0` vide explicitement le contexte de jeu (`.agent/routing.md`) : sans lui, un jeu
    // mémorisé en session filtrerait la liste et ferait échouer la recherche pour une raison qui
    // n'a rien à voir avec le test. `q=` est le critère de recherche que le filtre valide.
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);

    const href = await page
        .locator('a[href^="/decks/"]', { hasText: name })
        .first()
        .getAttribute('href');

    const id = Number.parseInt(String(href).replace(/\D+/g, ''), 10);
    expect(
        Number.isNaN(id),
        `deck introuvable dans /decks : « ${name} » — la base de l'e2e a-t-elle ses listes ? (make db-e2e)`,
    ).toBe(false);

    return id;
}

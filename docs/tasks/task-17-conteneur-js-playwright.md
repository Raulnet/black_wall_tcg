# Task 17 — Le conteneur de test JS (Node + Playwright)

**Décidée par Raulnet le 2026-08-16 au soir, PRIORITAIRE — à faire en premier le lendemain
matin, avant toute autre tranche.**

## Le fait qui l'a décidée

Six tranches JS de suite ont été livrées « validées par lecture » (l'idiome de test « lecture
de la source », né faute d'exécuteur JS), et le premier vrai passage navigateur — le debug du
D&D le 2026-08-16 — a trouvé en dix minutes un bug que n'importe quel test de comportement
aurait attrapé (le drag natif des `<img>` sur les cartes non jouables). Le coût de l'aveugle
est maintenant mesuré ; il dépasse celui de l'infra.

## Objectif

Un service Node dans le compose, **de test uniquement**, et trois étages :

1. **`make js-check`** — `node --check` sur tout `public/js/` (syntaxe, gratuit, à câbler
   partout où `make test` se lance) ;
2. **`make js-test`** — tests unitaires de la logique PURE avec le runner natif `node:test`
   (les tables de vocabulaire, `familyOf`, `chain-reading.js`, le repli du journal, la découpe
   des identifiants…) — sans dépendance npm ou presque ; les tests « lecture de source »
   existants se convertissent en vrais tests quand la logique s'y prête, et l'idiome reste pour
   ce qui est réellement du DOM ;
3. **`make js-e2e`** — **Playwright** contre le serveur de dev : les parcours que la lecture ne
   peut pas prouver. Premiers scénarios, dans l'ordre de la douleur vécue : le D&D (saisir une
   jouable → zones allumées → drop → paiement ; saisir une NON-jouable → aucun fantôme), le
   mode focus du graphe (clic droit / fond / Échap), la modale de rollback, le mulligan.

## Ce que la task NE réintroduit PAS

`.agent/frontend.md` reste entier : **aucune chaîne d'assets**. Le conteneur ne compile rien,
ne sert rien, n'installe rien dont `public/` dépendrait — les fichiers servis restent écrits à
la main et chargés tels quels. Node et Playwright sont de l'outillage de test, au même titre
que PHPUnit dans le conteneur php.

## Décisions ⚖️ — tranchées par Raulnet le 2026-08-16 (matin), avant le lancement

| ⚖️ | Décision | Pourquoi cette forme |
|---|---|---|
| **Image et versions** | l'image officielle `mcr.microsoft.com/playwright:v{X}-noble`, **épinglée** à la version de `@playwright/test` (1.62.1 au jour de la décision — Node 22 LTS et les navigateurs embarqués), service `node` sous `profiles: [test]`, `node_modules` en volume nommé comme `vendor` | `make start` ne le lance pas — c'est de l'outillage de test, pas un service du site ; les navigateurs sont dans l'image, donc aucun `playwright install` à chaque build |
| **Où vivent les tests** | **`tests/js/` autonome** : `tests/js/package.json` (Playwright en seule devDependency), `tests/js/unit/` (runner natif `node:test`), `tests/js/e2e/` et son `playwright.config.js` — **rien à la racine** | un `package.json` racine se lirait comme la chaîne d'assets que `.agent/frontend.md` interdit ; rangé sous `tests/`, il dit ce qu'il est |
| **Playwright contre quel serveur** | le serveur de dev de l'arbre principal, joint par le réseau compose (`http://php:8000`), base de dev | suffit pour commencer ; **l'e2e depuis un worktree d'agent reste le problème connu** (le conteneur monte `.:/app`, donc le serveur sert l'arbre principal) — instruit ici, pas résolu en douce |
| **Les parties de l'e2e** | **gardées, étiquetées** : chaque partie que l'e2e crée porte un préfixe reconnaissable (`e2e:` dans le nom de siège / `matchId`), aucune suppression, aucune seconde base | une partie jouée est un résultat de mesure, et supprimer des snapshots serait la première entorse à « ne rien élaguer » (task-08) ; à reconsidérer sur un **coût mesuré**, jamais d'avance |

### AMENDEMENT au ⚖️ « les parties de l'e2e » — 2026-08-16 au soir (Raulnet)

**La décision d'origine ci-dessus n'est pas réécrite, et sa moitié qui compte tient toujours.** Ce
qu'elle annonçait est arrivé : elle disait « à reconsidérer sur un **coût mesuré**, jamais d'avance »,
et le coût a été mesuré.

**Le coût, mesuré dans la session qui l'écrit.** Un passage complet de `make js-e2e` (16 parcours)
écrit :

| | |
|---|---|
| Parties | **11** |
| Snapshots | **628**, dont ~460 pour la seule partie CPU contre CPU (45 relances, jusqu'à T46, 507,8 s) |
| Décisions | **119** |
| Sièges | **22** |

Tout cela atterrissait dans la base de **développement**, et chaque tranche de la task-19 en ajoute.
La base de dev est celle où Raulnet joue ; ses parties et celles des tests s'y mélangeaient, et
l'étiquette `e2e:` rendait le tri lisible sans rendre l'accumulation gratuite.

**La nouvelle réponse, et ce qu'elle ne change pas.** Ce qui cède est « aucune seconde base » — ce
qui tient est tout le reste :

| | Avant | Après |
|---|---|---|
| Base | `black_wall_tcg` (dev) | **`black_wall_tcg_e2e`**, même Postgres, même utilisateur (`make db-e2e`) |
| Serveur | `http://php:8000`, le serveur de dev | **`http://php:8001`**, un second `php -S` dans le **même** conteneur `php` (`make e2e-server`) |
| Les parties | gardées, étiquetées `e2e:` | **gardées, étiquetées `e2e:`** — aucun `DELETE`, aucun élagage de snapshots |

**Aucun `DELETE` n'a été écrit, et c'est le point.** La solution qu'un ⚖️ de nettoyage aurait
produite — supprimer les parties d'un test après coup — reste refusée pour la raison d'origine : ce
serait la première entorse à « ne rien élaguer » (task-08), et c'est la ligne qu'on regrette le jour
où elle vise une partie qu'un humain a jouée. Ce qui a changé est **où** les parties s'accumulent,
jamais qu'elles survivent.

**L'étiquette reste et change d'emploi.** Dans une base à elle, `e2e:` ne distingue plus ces parties
de celles d'un humain — il n'y en a pas. Elle dit désormais quel **parcours** a monté la partie
qu'on relit quand un passage échoue, ce qui est la lecture pour laquelle elle a réellement servi.

**Ni conteneur ni Postgres de plus, et c'est ce qui rend l'amendement petit.** Le second serveur est
le même processus lancé une seconde fois dans le conteneur qui tourne déjà, avec un `DATABASE_URL`
surchargé par `-e` ; le port 8001 n'est **pas publié** sur l'hôte, parce qu'il n'y a rien à y
regarder à la main. Ce n'est donc pas la « seconde façon de servir ce projet » que l'« Écarté
nommément » refusait d'improviser pour le worktree d'agent — c'est le même serveur, sur une autre
base.

**Cinq choses trouvées en l'écrivant, toutes vérifiées plutôt que supposées :**

1. **`APP_ENV=dev` et surtout PAS `test`, et c'est la raison qui décide.**
   `config/packages/framework.yaml` met le stockage de session en
   `session.storage.factory.mock_file` sous `when@test` : un vrai navigateur ne garderait pas sa
   connexion d'une requête à l'autre, alors que `auth.setup.js` pose un cookie de session Symfony
   et que tout le bloc « session » est derrière l'authentification depuis le 2026-08-16. L'e2e est
   un test qui a besoin de l'environnement de **développement** — le seul endroit du dépôt où ces
   deux mots se séparent. La base est donc reconstruite en `dev` elle aussi, sans quoi le suffixe
   `_test` de `doctrine.yaml` viserait une troisième base.
2. **Le `var/cache/dev` partagé par les deux serveurs ne fige pas `DATABASE_URL`** — Symfony résout
   les `%env()%` à l'exécution, ce qui était l'hypothèse et qui a été **prouvé** plutôt que cru :
   un deck renommé dans la seule base e2e apparaît en résultat sur 8001 et n'existe pas sur 8000.
3. **`db-e2e` porte une étape que `db-test` n'a pas** — `decks:import`. La différence est
   structurelle et pas un oubli de l'une ou de l'autre : les tests PHP créent les decks dont ils ont
   besoin, l'e2e monte ses parties depuis des listes **réelles** résolues par leur nom
   (`tests/js/e2e/_game.js`), et ce dossier n'a aucun accès à la base pour s'en fabriquer.
4. **`make help` cachait `js-e2e` depuis la task-17, et aurait caché les trois cibles neuves.** Son
   `awk` filtre sur `^[a-zA-Z_-]+:` — **sans les chiffres** —, donc une liste qui s'annonce comme
   celle de « tous les targets » en omettait un en silence, et `db-e2e` (la cible à taper une fois)
   aurait disparu de la même façon. Un caractère dans la classe corrige les quatre d'un coup.
5. **`e2e-server-stop` se tuait lui-même.** Le shell qui balaie `/proc` porte le motif recherché
   *dans sa propre ligne de commande* : il se trouvait, s'envoyait `SIGTERM`, et la cible sortait en
   **143** après avoir pourtant bien arrêté le serveur — un succès qui se lit comme un échec. Elle
   saute son propre PID depuis. Les processus nés pendant la boucle (`tr`, `grep`) ne sont pas
   concernés, le glob étant développé avant qu'ils existent.

**Ce qui reste explicitement manuel** : `make js-e2e` ne reconstruit **pas** la base à chaque
passage. Même arbitrage que `db-test`, avec un argument de plus que le coût (7,6 s) — une
reconstruction automatique ferait de `make js-e2e ARGS=un-fichier` un geste qui efface. Aucune
spécification ne dépend d'une base vide : chacune monte SA partie par `POST /api/sessions` et la
relit par son identifiant, donc les parties accumulées ne sont vues par personne. Le jour où l'une
en dépendrait, c'est elle qu'il faudrait corriger — un parcours qui lit une partie qu'il n'a pas
créée lirait déjà celle d'un autre parcours.

**Ce que ça ne débloque pas** : l'e2e depuis un worktree d'agent, toujours nommé dans « Écarté
nommément ». Le conteneur monte `.:/app` et **les deux** serveurs servent l'arbre principal ; ce
qui manque reste un php monté sur le worktree. La moitié « sa propre base » de cette entrée est en
revanche écrite, et réutilisable telle quelle.

**Où l'agent travaille** : dans l'arbre principal et non en worktree, ce qui est l'inverse des
tranches moteur — cette task ne touche ni `src/` ni `public/js/` (le site reste stable), et elle
touche `compose.yaml` et le `Makefile`, que `docker compose` ne lit que depuis l'arbre monté.

## Critères d'acceptation

- `make js-check` et `make js-test` tournent en conteneur et rougissent sur un défaut construit.
- Au moins le scénario e2e du D&D passe en vert sur une partie réelle, et rougit si on
  réintroduit le bug du drag natif (le test de non-régression du 2026-08-16).
- `make test` n'est pas ralenti (les cibles JS sont séparées).
- `.agent/frontend.md` inchangé ; la doc du conteneur dans le README ou `CLAUDE.md` (les
  commandes, comme les autres).

---

## Livré — 2026-08-16

Tous les critères d'acceptation sont tenus, chacun **vérifié dans les deux sens** (vert, puis rouge
sur un défaut construit, puis vert à nouveau). Les chiffres ci-dessous sont mesurés dans la session
qui les écrit, jamais déclarés.

### Le conteneur

| | |
|---|---|
| Image | `mcr.microsoft.com/playwright:v1.62.1-noble` — le tag existe, tiré et employé |
| Taille | **3,52 Go** sur disque (949 Mo de couches téléchargées) — les trois navigateurs sont dedans, aucun `playwright install` ne tourne |
| Node / npm de l'image | v24.18.1 / 11.16.0 |
| Profil | `profiles: [test]` — `make start` ne le démarre pas |
| `node_modules` | volume nommé `js_node_modules`, comme `/app/vendor` du service php |
| Utilisateur | `${HOST_UID:-1000}:${HOST_GID:-1000}`, passé par le Makefile |

**L'utilisateur n'est pas un détail de confort.** Playwright écrit `test-results/` et
`playwright-report/` **dans l'arbre monté** ; en root ils arriveraient root:root chez l'hôte,
illisibles pour l'IDE et impossibles à nettoyer sans sudo. Le `pwuser` de l'image est en **1001** et
ne collerait pas davantage — d'où l'uid réel de celui qui tape la commande. Deux conséquences
écrites plutôt que subies : le point de montage `tests/js/node_modules` est le seul dossier que
Docker crée en root (il est vide côté hôte, son contenu vit dans le volume), et `js-install`
commence par un `chown` idempotent du volume, qui naît root:root faute d'un chemin correspondant
dans l'image.

**Pas de `depends_on: php`** : le site tourne pour de vrai pendant qu'on teste, et une dépendance
déclarée donnerait à `docker compose run` le droit de le démarrer. Le réseau par défaut suffit à
joindre `http://php:8000`.

### Les quatre cibles

| Cible | Mesuré | Ce qu'elle voit | Ce qu'elle NE voit pas |
|---|---|---|---|
| `make js-install` | 3 paquets, ~2 s | `npm ci` sur un lock suivi | — |
| `make js-check` | **39 fichiers**, 1,6 s | la **syntaxe** de tout `public/js/`, `deckbuilder/` compris | rien d'autre : un module valide peut lire un champ que le serveur ne sert plus |
| `make js-test` | **40 tests**, **63 ms** | la logique PURE, modules importés tels quels | aucun DOM réel — pas de jsdom, et il ne doit pas y en avoir |
| `make js-e2e` | **18 tests**, **2 min 45** | quatre parcours dans un vrai Chromium | ce que le stack éteint ne peut pas servir |

`make js` enchaîne les deux gratuits. **`make test` est inchangé** : 1 446 tests, 33 262
assertions, 42 s — mêmes chiffres avant et après.

<a id="node-check-ment"></a>
#### Une découverte qui change la cible `js-check`

**`node --check fichier.js` rend `0` sur un module ES cassé.** Mesuré sur Node 24.18.1 : un fichier
contenant `export const a = 1;` puis `const = ;` passe le contrôle sans un mot, alors que le même
fichier sans la ligne `export` échoue correctement. La détection de syntaxe de Node essaie
CommonJS, échoue, en déduit « c'est sans doute un module » et rend la main sans revérifier.

Tous les fichiers de `public/js/` sont des modules ES. **La forme évidente de cette cible aurait
donc été verte sur n'importe quoi** — un garde qui ne garde rien, ce qui est pire que pas de garde,
et c'est exactement le défaut que cette task existe pour ne plus produire. La cible passe par
`node --input-type=module --check` sur l'entrée standard, et réimprime le nom du fichier parce que
l'entrée standard fait dire `[stdin]` à l'erreur.

### Ce qui a été converti de « lecture de source »

Six méthodes PHP lisaient un module avec `file_get_contents()`. Après :

| Méthode | Sort |
|---|---|
| `test_card_images_are_never_the_drag_source` | **retirée** — les trois propriétés sont constatées dans un vrai Chromium (voir le bloc `#fantome-parti-en-e2e` laissé à sa place dans le fichier) |
| `test_the_journal_folds_rune_gestures_…` | **3 assertions sur 4 retirées** — `runeGesture()` et `foldable()` sont appelées pour de vrai |
| `test_only_a_card_with_a_location_is_graspable_…` | **2 assertions sur 3 retirées** — `reflectDraggable()` est appelée sur une unité et un sort côte à côte |
| `test_the_turnbar_abbreviates_…` | **gardée** — `phases()` fait son `document.querySelector()` en son milieu |
| `test_the_drag_module_reads_the_served_actions_…` | **gardée** — tout `session-drag.js` est du DOM |
| `test_the_graph_isolates_a_neighbourhood_…` | **gardée** — le graphe est un `<canvas>`, il n'y a rien à interroger |

Le critère est unique et se relit : **on retire quand un test JS tient la MÊME propriété**, pas
quand un test JS parle du même fichier. Et on ne retire qu'après avoir vu le remplaçant rougir.

**Le prix est écrit plutôt que tu** : le garde du fantôme ne tourne plus dans `make test`. Il
demande le stack et `make js-e2e`. Les deux commandes sont côte à côte dans `CLAUDE.md`.

### Les trois `export` ajoutés dans `public/js/`

Aucun comportement n'a changé, et c'est le seul genre de modification que la task s'autorisait :
`foldable()` et `runeGesture()` dans `session-journal.js`, `familyOf()` et `playHere()` dans
`session-turn.js` — quatre fonctions déjà pures et déjà au niveau module. Chacune porte en
commentaire pourquoi elle est exportée et que personne d'autre ne doit l'importer.

### Les rouges vérifiés

| Défaut construit | Ce qui rougit |
|---|---|
| `export function cassé( {` ajouté à `keys.js` | `make js-check` → `Error 123`, avec le nom du fichier |
| une assertion inversée dans `session-highlight.test.js` | `make js-test` → `ERR_ASSERTION`, `Error 1` |
| `node.draggable = false;` commenté dans `session-play.js` | `make js-e2e` → « aucune illustration n'est jamais une source de glissé » nomme les **dix** images devenues glissables |

### Les quatre parcours e2e

Le premier est le critère d'acceptation ; les trois autres sont ceux que la task nommait, et ils y
sont tous.

| Fichier | Tests | Ce qu'il constate |
|---|---|---|
| `e2e/session-drag.spec.js` | 4 | le D&D de la 355.2 sur une partie réelle : aucune illustration glissable, un bouton `Play` par Location, une carte non offerte qui n'allume rien, et le lâcher qui joue la carte |
| `e2e/session-mulligan.spec.js` | 5 | la 117 : aucune carte saisissable, « Recyclées, pas défaussées », le libellé qui dit l'action, le plafond de deux appliqué en silence, la graine affichée |
| `e2e/session-rollback.spec.js` | 4 | le retour arrière **AJOUTE** un état — le tour recule, `snapshot N of M` monte —, et la partie repart après avoir rejoué le Mulligan |
| `e2e/deck-graph.spec.js` | 4 | le focus du graphe : clic droit, Échap, clic sur le fond, et la légende qui nomme le geste |

<a id="dragto-bloque"></a>
#### `locator.dragTo()` ne rend jamais la main sur la vue de partie

Mesuré, et c'est la surprise de la tranche. `dragTo()` **marche** dans ce conteneur : éprouvée sur
une page synthétique (`<div draggable>` vers un autre), elle produit bien `dragstart` / `dragover` /
`drop`. Sur `/sessions/{id}`, elle bloque — ni `sourcePosition`, ni `force: true`, ni un `timeout`
explicite n'y changent quoi que ce soit, et le `timeout` **n'est pas honoré** : le blocage est dans
l'interception de glissé du protocole, pas dans la boucle d'actionnabilité de Playwright. Trois
passages l'ont constaté, chacun tué par une minuterie externe. `page.mouse.down()` puis
`page.mouse.move()` bloque de la même façon, et pour une raison connue : hors de `dragTo`,
l'interception n'est pas armée du tout.

Le geste est donc **dispatché** — `dragstart` / `dragover` / `drop` avec un `DataTransfer` réel et
partagé, ce que la task autorisait explicitement. Ce que ça éprouve reste l'essentiel : les
gestionnaires du module, le vrai DOM, les `closest()`, le marquage `.fx-drop` / `.is-over`,
l'identifiant rejoué et la Command envoyée. Ce que ça n'éprouve pas est nommé — que Chromium veuille
bien DÉMARRER le glissé —, et c'est précisément la moitié que l'assertion sur `draggable` garde
autrement, celle qui rougit quand on défait `8793647`.

#### Trois défauts trouvés dans les tests eux-mêmes, et ils valent d'être lus

Aucun n'est un défaut de l'écran ; tous les trois sont des façons de mal écrire un test de cette
vue, et chacun a coûté un passage :

1. **`[data-mulligan]` n'est jamais « visible ».** Le gabarit sert un `<div>` NU dont le seul enfant
   peint est `position: fixed` (section 30.5 du thème). L'hôte a donc une boîte de hauteur zéro même
   quand la modale couvre l'écran, et Playwright le tient — à juste titre — pour invisible. Le
   repère est `.rb-setup`.
2. **La boucle de pas s'arrête à CHAQUE fin de tour, pas seulement aux nôtres** (317.3). Un tour CPU
   se déroule entièrement tout seul et se termine sur `Tour suivant`, jamais sur `End Turn` : un
   test qui attendrait `End Turn` après avoir fini son tour reste bloqué sur la fin du tour adverse.
3. **`End Turn` reste À L'ÉCRAN, désactivé, pendant tout le tour d'en face** — `freeze()` désarme les
   boutons dès qu'une Command part. Un locator qui l'accepterait dirait « la Main Phase est revenue »
   sur le tour qu'on vient de finir. D'où `:not([disabled])`, qui est la moitié du repère et pas une
   précaution. Corollaire : `[data-turn-actions]` est repeint toutes les 700 ms, donc un bouton lu
   peut avoir disparu avant d'être cliqué — la boucle relit au lieu d'attendre son retour.

**Deux réglages sont mesurés et non choisis** : `viewport: 1600×900` (en 720 de haut, l'éventail de
la main déborde de la fenêtre et une carte n'est plus atteignable en entier) et
`reducedMotion: 'reduce'`, qui n'est pas un contournement mais le mode que le thème promet de
supporter — sa branche `prefers-reduced-motion` coupe l'animation d'entrée d'un pas, donc un bouton
fraîchement rendu ne bouge plus sous le curseur.

### Note du 2026-08-16 (soir) — trois des quatre parcours sont partis le jour même

Tout ce qui précède est laissé **tel quel** : c'est ce qui a été livré, et le réécrire effacerait ce
qui a été appris. Ce qui a changé le soir même est en dehors de cette task — **le JS de la vue de
partie a été supprimé en entier** (décision Raulnet : « on supprime tout le JS du boardgame et on
reprend étape par étape »), parce qu'il portait trop de logique métier : légalité calculée à
l'écran, modale de paiement qui pré-choisissait les runes, consommation de `legalActions`. Il se
réécrit interaction par interaction, sur un principe unique — **le JS rend et envoie un geste, il ne
décide rien**.

Les spécifications sont donc parties **avec les modules qu'elles éprouvaient** : `session-drag`,
`session-mulligan` et `session-rollback` conduisaient une interface qui n'existe plus, et un test
qui survit à son objet est pire qu'un test absent — il se lit comme une garantie.

| | livré (matin) | après (soir) |
|---|---|---|
| `make js-e2e` | **18 tests**, 2 min 45 | **5 tests**, ~15 s — `auth.setup.js` + les quatre du graphe de chaînes |
| `make js-test` | **40 tests** | **15 tests** — `card-foil` et `chain-reading` |
| `make test` | 1 446 | 1 442 — les quatre méthodes de `SessionPlayPageTest` qui lisaient une source |
| `tests/js/e2e/_game.js` | monter et conduire une partie | `deckId()` seul, ce dont `deck-graph.spec.js` se sert |

**Ce qui n'est pas remis en cause est la task elle-même.** Le conteneur, les trois étages, la
découverte sur `node --check`, le ⚖️ des parties gardées : tout tient, et c'est justement l'outillage
qui accueillera les parcours quand les gestes reviendront. Le jugement de la task sur l'idiome
`file_get_contents(...public/js/...)` tient aussi — la suppression n'en retire que l'objet.

### Note du 2026-11-30 — le plateau One Piece à quatre workers (task-241)

`workers: 1` reste le réglage de `playwright.config.js`, donc de `make js-e2e` et de `make js-e2e-full`, qui
jouent toujours toute la suite en série contre `make e2e-server` (port 8001). Une cible de plus,
`make js-e2e-onepiece`, joue les seuls fichiers `session-onepiece-*` et `session-new-onepiece` à `WORKERS=4`
workers (`--workers` en ligne de commande) contre un `php -S` à autant de processus (`PHP_CLI_SERVER_WORKERS`,
port 8002), devant la même base e2e. Riftbound reste en série pour la raison que le commentaire de la config
donne : ses plateaux pré-montés se reprennent par retour arrière. Ce qui a été vérifié, mesuré et laissé en série
est dans [la task-241](task-241-l-e2e-one-piece-a-quatre-workers.md#livree).

### Note du 2026-12-02 — les parties de fixture One Piece (task-242)

`make db-e2e` recopie aussi les parties de fixture enregistrées dans le dépôt (`tests/js/e2e/fixtures/`), une copie
par worker (`E2E_FIXTURE_COPIES`, `WORKERS` par défaut) ; un scénario One Piece qui en part revient au point de la
copie de son worker par retour arrière. Le mécanisme est dans
[la task-242](task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md#tranche-1-livree).

Depuis sa [tranche 2](task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md#tranche-2-livree),
tous les scénarios One Piece en partent, sauf `session-new-onepiece` (la création par le formulaire) et
`session-onepiece-board`, la seule partie jouée en entier (CPU contre CPU, graine 4242, jusqu'à la victoire). One
Piece n'a plus de scénario `@long` : celui de `session-onepiece-end-turn` part du tour 13 d'une partie de fixture, et
`make js-e2e` le joue ; le seul `@long` qui reste est celui de Riftbound.

## Écarté nommément

- **Les modules non importables dans Node, un par un.** `session-play.js` (1 962 lignes) fait
  `document.getElementById('board')`, branche une dizaine d'écouteurs et lance `drive()` à son
  niveau supérieur : l'importer demanderait un DOM complet et **démarrerait une partie**. Ses
  fonctions intéressantes (`phases()`, `handCard()`, `image()`) font leur propre `querySelector` en
  leur milieu, donc les extraire serait un refactor — ce que la task s'interdit. `session-mulligan.js`
  et `session-drag.js` sont dans le même cas. `card-foil.js` est le cas limite : un seul
  `document.querySelectorAll()` en dernière ligne, contourné par un faux `document` d'une méthode
  posé AVANT un import dynamique — ce qui ne change pas une ligne du module.
- **Un `jsdom` dans `tests/js/unit/`.** Le faux DOM de `_fakedom.js` couvre exactement ce que les
  fonctions de marquage touchent (un `dataset`, des attributs, une liste de classes), et c'est
  délibéré : il ne peut pas mentir par excès de capacité, et un module qui se mettrait à lire un
  parent ou une géométrie planterait au lieu de passer. Ce qu'il ne couvre pas est dit une fois :
  les **sélecteurs** — son `querySelectorAll()` rend tous les nœuds quel que soit l'argument. Cette
  question-là est celle de l'e2e, qui a un vrai navigateur.
- **Le retour EXACT du graphe à son image d'avant le focus.** Mesuré : après `Échap` ou un clic sur
  le fond, le dessin change bien à nouveau, mais il n'est pas identique octet pour octet à l'image
  de départ — le rendu de Cytoscape n'est pas reproductible au pixel après un redessin (cache de
  textures). L'affirmer rendrait le fichier rouge sans qu'aucun défaut existe. Ce qui le
  débloquerait est une comparaison à tolérance, donc un choix de seuil — ce que ce dépôt refuse
  ailleurs et refuse ici.
- **Quel nœud du graphe est visé.** Le clic droit tombe au centre de l'aire, où `concentric` met le
  nœud de plus haut degré. Rien dans le test ne sait lequel c'est, et l'exposer demanderait de
  publier l'instance Cytoscape sur `window` — une modification de comportement pour l'agrément d'un
  test.
- **Firefox et WebKit.** L'image les porte, la configuration ne les monte pas : le thème est éprouvé
  par Raulnet dans un seul navigateur, et ces tests gardent des GESTES, pas un rendu. Élargir se
  décide sur une mesure (« ce parcours casse-t-il ailleurs ? »), jamais d'avance — et c'est une
  ligne de `playwright.config.js`, rien à installer.
- **L'e2e depuis un worktree d'agent reste le problème connu**, exactement comme le ⚖️ l'annonçait :
  le conteneur monte `.:/app` et le serveur sert **l'arbre principal**, donc un agent en worktree
  éprouverait le code de quelqu'un d'autre. Rien n'a été tenté pour le résoudre en douce. Ce qui le
  débloquerait est un second service php monté sur le worktree, avec son propre port et sa propre
  base — c'est-à-dire une seconde façon de servir ce projet, à instruire plutôt qu'à improviser.
- **Le nettoyage des parties d'e2e.** Aucun `DELETE`, aucune seconde base (⚖️ de la task). Chaque
  passage laisse quatre parties étiquetées `e2e:` dans la base de dev. À reconsidérer sur un coût
  **mesuré**, jamais d'avance.

  > **Amendé le 2026-08-16 au soir** (voir l'AMENDEMENT sous le tableau des ⚖️) : le coût a été
  > mesuré et la « seconde base » est écrite — `black_wall_tcg_e2e`, servie par un second `php -S`
  > sur 8001. Le **nettoyage**, lui, reste écarté mot pour mot : toujours aucun `DELETE`, toujours
  > aucun élagage. Les parties sont gardées et étiquetées, ailleurs.
- **Le câblage de `js-check` dans `make test`.** La task le suggérait (« à câbler partout où
  `make test` se lance ») ; il ne l'est pas, parce que `make test` tourne dans le conteneur **php**
  et que `js-check` demande le conteneur **node** — les chaîner ferait échouer la suite PHP sur une
  image absente. `make js` est la commande à taper à côté, et elle est documentée comme telle.

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# Les tests JAVASCRIPT — trois étages dans le conteneur `node` (task-17, 2026-08-16), et AUCUN
# dans `make test`, qui n'est pas ralenti d'une seconde. `make js` enchaîne les deux gratuits.
#
# Ils existent parce que le coût de l'aveugle a été mesuré : six tranches JS livrées « validées par
# lecture » (l'idiome `file_get_contents(...public/js/...)`, né faute d'exécuteur JS), et le premier
# vrai passage navigateur a trouvé en dix minutes le bug du drag natif du 2026-08-16. Rien de tout
# ça n'est une chaîne d'assets : le conteneur ne compile rien, ne sert rien, et `public/js/` reste
# écrit à la main et chargé tel quel (`.agent/frontend.md`).
#
#   js-install  `npm ci` dans le conteneur. Le lock est SUIVI, donc l'installation est
#               reproductible. À faire une fois (et après toute mise à jour du lock).
#   js-check    la syntaxe de TOUS les `.js` de `public/js/`, `deckbuilder/` compris. Ne prouve QUE
#               ça — un module valide peut lire un champ que le serveur ne sert plus.
#               ATTENTION en le modifiant : `node --check fichier.js` rend **0 sur un module ES
#               cassé** (la détection de syntaxe de Node abandonne après l'échec CommonJS), donc la
#               cible passe par `--input-type=module` et l'entrée standard. La forme évidente
#               aurait été verte sur n'importe quoi.
#   js-test     225 tests `node:test` sur la logique PURE, en ~220 ms. Les DIX derniers sont ceux de
#               la mini-tranche de plateau de la task-40 (`session-order-triggers.test.js`) : la
#               composition d'`order:{rangs}` (382, 383.3.d), la seule du dossier qui soit une
#               PERMUTATION et non une désignation — donc rien n'y est trié ni dédoublonné, à
#               l'inverse de `declared:` (117.1). ⚠️ Et l'INVERSION de la 340.1 y est éprouvée dans
#               les deux sens : la liste montre l'ordre de RÉSOLUTION, l'identifiant porte l'ordre de
#               PLACEMENT, et un test vérifie que la relire rend l'ordre de départ.
#               AUCUN parcours Playwright ne l'accompagne, et c'est MESURÉ : 210 parties sur six
#               appariements, ZÉRO `order_triggers` — voir `src/Plugin/Riftbound/.agent/plateau.md#ordonner-des-declenchements`.
#               ⚠️ ET UN WORKTREE FRAIS NE SAIT PAS REJOUER `js-e2e` : il ne porte que les fichiers
#               SUIVIS, donc il lui manque `var/e2e-stage.json` (le manifeste des plateaux
#               pré-montés) et les 611 Mo de `public/images/game/*/cards/`. Ce qui remplace la
#               vérification est un contrôle « avec et sans » — le même arbre, la même base, les
#               modifications remisées puis remises : mêmes échecs des deux côtés, +1 test. Les modules de `public/js/`
#               sont importés TELS QUELS — pas de bundler, pas de copie, donc on éprouve le fichier
#               servi. Ne touche AUCUN DOM : pas de jsdom ici, et il ne doit pas y en avoir.
#   js-e2e      67 tests Playwright (Chromium, `[setup]` compris), **~8,0 min** — `js-e2e-full` en compte
#               68 et coûte **~17 min** depuis le 2026-08-25, voir plus bas. La mini-tranche de
#               plateau de la task-40 n'en ajoute AUCUN, et le zéro est mesuré et non subi : aucun
#               deck du corpus n'amène deux déclenchements d'un même siège sur un même fait.
#               `app:e2e:stage` ne fabriquant aucun état, il n'y a pas de plateau à monter.
#               Les TROIS derniers sont ceux de la task-40 tranche 3 (`session-attack-target.spec.js`) :
#               une capacité DÉCLENCHÉE qui demande sa cible (355.5.b) — la même attente que la 7a,
#               posée pour la première fois PENDANT un Combat, le « here » qui borne les candidates à
#               la Location de la source (359.3.f.1), et le clic qui vise. Zéro ligne de JS : le module
#               de la 7a y répond tel quel, et c'est ce que ce parcours existe pour constater.
#               Les TROIS derniers sont ceux de la task-38 (`session-equip.spec.js`) : un Gear lâché
#               à la Base qui entre PRÊT (149.1, 359.2.d), son `[Equip]` dans le menu contextuel, et
#               l'attache qui fait MONTER la Might servie (137.3) — le premier plateau du dossier à
#               porter `data-attachments`, et le premier parcours à se servir de `F9` pour ATTEINDRE
#               un geste (la main recouvre la rangée de runes, `docs/tasks/task-38-jouer-un-gear.md#f9-sert-enfin-a-quelque-chose`).
#               Les TROIS d'avant sont ceux de la task-39 (`session-merchant.spec.js`) : le Move
#               d'une unité qui OUVRE une question (383.3.b, le premier de ce dossier), et les deux
#               portes qui y répondent — le glissé main → Trash et le menu contextuel.
#               Les SEPT derniers sont ceux de la task-32 : cinq pour le menu contextuel et
#               l'activation d'une capacité (`session-activate.spec.js`, le premier `activate:`
#               jamais envoyé depuis un navigateur), un pour la preuve que le glissé et le menu
#               écrivent la même ligne de journal, et le solde d'un parcours de runes réécrit. Demande `make start`, `make db-e2e`
#               UNE fois, et rien d'autre : il appelle `make e2e-server` lui-même.
#
# L'E2E N'ÉCRIT PLUS DANS LA BASE DE DEV (2026-08-16 au soir, décision Raulnet sur un coût mesuré —
# amendement au ⚖️ de la task-17). Il a sa base et son serveur :
#
#   db-e2e      reconstruit `black_wall_tcg_e2e` — même Postgres, même utilisateur, autre base.
#               Les cinq étapes de `db-test` PLUS `decks:import` : l'e2e monte ses parties depuis
#               des listes réelles résolues par leur NOM, et n'a aucun accès à la base pour s'en
#               fabriquer. **`APP_ENV=dev` et surtout pas `test`** — `when@test` met la session en
#               `mock_file` (`config/packages/framework.yaml`), donc un vrai navigateur perdrait sa
#               connexion à chaque requête. Mesuré : **7,6 s**. Geste EXPLICITE comme `db-test` :
#               `js-e2e` ne le rejoue pas, sans quoi `make js-e2e ARGS=un-fichier` effacerait.
#   e2e-server  un second `php -S` dans le conteneur `php` DÉJÀ LÀ, port **8001**, même code, un
#               `DATABASE_URL` surchargé. Non publié sur l'hôte : seul le réseau compose l'atteint.
#               Idempotente par le PORT (bash `/dev/tcp` — pas de `pgrep` ni de `nc` dans l'image),
#               donc `js-e2e` l'appelle sans réfléchir. Il meurt avec le conteneur ; `make stop`
#               puis `make start` le laissent éteint et le passage suivant le rallume.
#               `make e2e-server-stop` l'arrête sans toucher au serveur de dev.
#
# CE QUE ÇA COÛTAIT, MESURÉ : un passage complet écrit **11 parties, 628 snapshots, 119 décisions et
# 22 sièges**, dont une seule CPU contre CPU qui en porte ~460 à elle seule — et tout ça atterrissait
# dans la base de Raulnet. Chaque tranche de la task-19 en ajoute. Le ⚖️ de la task-17 disait « à
# reconsidérer sur un coût mesuré » ; il l'était.
#
# CE QUI NE CHANGE PAS : les parties restent **gardées et étiquetées** `e2e:`, aucun `DELETE`, aucun
# élagage — seul l'endroit où elles s'accumulent a changé.
#
# CE QUE COÛTENT CES ~9 MINUTES, ET POURQUOI ON LES PAIE : un seul parcours en consomme la totalité —
# une partie CPU contre CPU déroulée du montage à la victoire par le bouton « Tour suivant ».
# Mesuré : **45 relances, jusqu'à T46, en 421 s**, soit ~600 pas à ~0,7 s le pas, reproductible à la
# graine près. L'essentiel est le SERVEUR (`POST /advance` écrit un snapshot et fait tourner le
# moteur, `GET /state` relit tout), pas le navigateur : la boucle demande deux requêtes par pas, et
# c'est le prix de l'invariant « `GET /state` est le seul chemin par lequel un état atteint
# l'écran ». C'est aussi le seul parcours qui éprouve la boucle de bout en bout et le seul qui
# constate qu'une partie se TERMINE dans un navigateur. `ARGS="… -g 'siège humain'"` isole le
# parcours court (2 s) quand on ne veut pas le payer.
#
# ⚠️ CE CHIFFRE ÉTAIT FAUX, ET LA PHRASE JUSTE AU-DESSUS AUSSI (corrigé le 2026-08-24, sur un défaut
# trouvé en partie réelle par Raulnet — `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#long-etait-vert-sur-un-gel`). Les
# **45 relances jusqu'à T46** n'étaient pas la fin d'une partie mais son **point de gel** :
# `projection.advance` mentait sur un Showdown que les deux sièges venaient de passer, le bouton
# s'éteignait, et ce parcours — dont les trois assertions sont satisfaites par un gel autant que par
# une victoire — concluait « finie ». La session est en base `in_progress`, 474 snapshots, jamais
# conclue. Il ne « constatait » donc PAS qu'une partie se termine dans un navigateur ; il le
# constate depuis, parce qu'il demande `lifecycle === 'finished'`.
#
# LE CHIFFRE DU 2026-08-24, même graine 4212, correctif en place : **70 relances, jusqu'à T71, en
# 1 106 s**, 953 snapshots, `finished` / `winner_index = 0`. Le plafond du parcours suit (quinze →
# quarante minutes, le même ratio) et `make js-e2e-full` passait de ~15 min à ~27 min — tout l'écart
# est ce parcours, et `make js-e2e` n'est pas touché d'une seconde puisqu'il l'exclut. Les deux blocs
# qui suivent comparent des mesures prises AVANT le correctif : ils restent exacts sur ce qu'ils
# comparent (une base, une charge machine) et faux sur ce qu'ils croyaient mesurer (une partie
# entière).
#
# ET IL A REBAISSÉ LE 2026-08-25 — **45 relances, jusqu'à T46, en 559,5 s**, `finished`, pour un
# `js-e2e-full` de **16 min 50** (52 verts). La cause n'a rien à voir avec le défaut ci-dessus :
# la tranche 1 de la task-23 fait APPLIQUER `[Assault X]` et `[Shield X]`, donc le camp qui subissait
# joue enfin sept cartes de plus et les parties CPU vs CPU sont deux fois plus courtes
# (`.agent/mesures.md#duree-cpu-23`, 62,4 → 29,2 demi-tours sur 30 graines). Le « 45 / T46 » de ce
# jour-là RESSEMBLE au faux chiffre du 2026-08-16 et n'a rien de commun avec lui : celui-ci porte
# l'assertion `lifecycle === 'finished'`, et la partie est bien conclue. Le plafond du parcours n'a
# PAS été rabaissé — il garde ses quarante minutes, parce qu'un plafond protège d'un moteur qui
# tourne en rond et pas d'une partie qui dure.
#
# CE CHIFFRE A ÉTÉ REPRIS SUR 8001, ET LA COMPARAISON EST LE SEUL INTÉRÊT DE L'AVOIR NOTÉ : mêmes
# **45 relances jusqu'au même T46** — la partie est identique, ce qui est le contrôle qu'on
# attendait d'un changement de base — en **507,8 s** contre 421 s, pour un total de **11 min 53**
# (16 verts). Le surcoût n'est PAS imputable au second serveur : la mesure a été prise pendant que
# la même session interrogeait Postgres en boucle et lançait `js-check`, c'est-à-dire dans les
# conditions que l'avertissement ci-dessous décrit déjà. Le relever proprement demande une machine
# au repos, et c'est la seule façon honnête de le faire.
#
# LES CHIFFRES ONT BAISSÉ LE 2026-08-16 PUIS REMONTÉ LE MÊME JOUR, et les deux mouvements sont
# voulus. Le JS de la vue de partie a été supprimé en entier (décision Raulnet — « on supprime tout
# le JS du boardgame et on reprend étape par étape ») et les spécifications du plateau sont parties
# AVEC les modules qu'elles éprouvaient : `js-test` 40 → 15, `js-e2e` 18 → 5 (2 min 45 → 15 s),
# `make test` 1 446 → 1 442. Puis les tranches de la task-19 les font remonter avec ce qu'elles
# livrent : tranche 1 (le squelette) `js-test` 15 → 44, `js-e2e` 5 → 7, `make test` 1 442 → 1 444 ;
# tranche 2 (le Mulligan, 117) `js-test` 44 → **55**, `js-e2e` 7 → **9** (+13 s), `make test`
# 1 444 → **1 445, 33 266 assertions** ; puis un **dixième** parcours avec le retour de F10 et
# l'équilibre haut/bas du cadre (`js-e2e` 9 → **10**, +11 s), et un **onzième** avec le correctif du
# rendu de la main (`js-test` 55 → **64**, `js-e2e` 10 → **11**, +20 s) ; tranche 3 (finir son tour,
# 305) `js-test` 64 → **73**, `js-e2e` 11 → **13** (+51 s, mesurés parcours par parcours) ;
# tranche 4 (taper une rune, 164.2) `js-test` 73 → **90**, `js-e2e` 13 → **16** (deux parcours de
# runes, 28 s et 36 s, plus un d'aperçu à 18 s), `make test` **inchangé à 1 450 / 33 288** — aucune
# tranche avant la 5 ne touche `src/`. Le principe de la reprise se lit dans ces chiffres — un test
# revient avec le geste qu'il constate, jamais avant : le JS rend et envoie un geste, il ne décide
# rien.
#
# UN CHIFFRE DE CE BLOC N'EST PAS COMPARABLE AUX AUTRES, ET IL FAUT LE SAVOIR AVANT DE S'EN
# ALARMER : le TOTAL de `js-e2e` a été relevé à 9 min 50 pendant que deux passages Playwright
# partageaient la même base de dev, contre 8 min 15 seul. Le parcours long y a mis 461 s pour les
# mêmes 45 relances jusqu'au même T46, contre 423 s seul — même graine, même partie, deux fois plus
# de monde sur le serveur. Le coût d'une tranche se mesure donc parcours par parcours, jamais au
# total du fichier.
                               # prouver qu'une partie se TERMINE dans un navigateur

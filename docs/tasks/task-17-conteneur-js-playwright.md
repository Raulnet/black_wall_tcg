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
- **Le câblage de `js-check` dans `make test`.** La task le suggérait (« à câbler partout où
  `make test` se lance ») ; il ne l'est pas, parce que `make test` tourne dans le conteneur **php**
  et que `js-check` demande le conteneur **node** — les chaîner ferait échouer la suite PHP sur une
  image absente. `make js` est la commande à taper à côté, et elle est documentée comme telle.

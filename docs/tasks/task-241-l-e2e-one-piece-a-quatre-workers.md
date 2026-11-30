# Task 241 — L'e2e One Piece à quatre workers

**Cadrée le 2026-11-29**, sur la demande de Raulnet du même jour (« pour gagner du temps, ne peut-on pas paralléliser les parties e2e ? ») et l'essai qu'il a demandé. **Task d'OUTILLAGE de test**, affectée à `opus-moteur` en worktree. Zéro ligne sous `src/` ; aucun scénario réécrit dans ce qu'il affirme.

## Le fait qui la fonde

La suite e2e du plateau One Piece joue chaque scénario sur une partie neuve, à un seul worker (`tests/js/playwright.config.js`, `workers: 1`) contre un `php -S` mono-processus. Mesuré le 2026-11-29 sur `main`, mêmes fichiers (`e2e/session-onepiece-` et `e2e/session-new-onepiece.spec.js`) :

| Passage | Scénarios | Résultat | Durée |
|---|---|---|---|
| en série, un worker (avant les E6/4.33 à 4.36) | 81 | 81 verts | 52,5 min |
| en série, dans le worktree de la E6/4.36 | 88 | 87 verts, `journal:208` rouge | 55,2 min |
| **essai : `--workers=4`, un second `php -S` avec `PHP_CLI_SERVER_WORKERS=4`** | 88 | **88 verts** | **20,7 min** |
| essai : `--workers=8`, `PHP_CLI_SERVER_WORKERS=8`, **deux agents au travail sur la machine** (charge 5 à 10 pour 16 cœurs) | 91 | 90 verts, « un refus rendu » de `setup` rouge | 19,8 min |

**Huit workers ne gagnent rien sur quatre dans ces conditions** : chaque fichier y dure plus longtemps (`end-turn` 10,5 min contre 6,8, `values` 7,5 contre 6,2), et le plus long borne le passage ; la mesure à huit n'est pas à machine égale (deux agents tournaient, dont un jouait les suites PHP), elle est à refaire au repos. Le rouge est la course connue du second clic perdu, rouge aussi en série.

L'essai n'a rien modifié au dépôt : un serveur de plus sur le port 8002, contre la même base e2e, et `--workers=4` en ligne de commande. Les trois scénarios connus comme sensibles à la charge (`journal:208`, « un refus rendu » de `setup`, `attack:361`) y sont passés. Un seul passage : ce n'est pas encore une preuve de stabilité. Les fichiers les plus longs bornent le gain (`session-onepiece-end-turn` 6,8 min, `session-onepiece-values` 6,2 min), Playwright ne parallélisant ici que par fichier.

## Livrable

1. **Une cible `make` pour l'e2e One Piece en parallèle** (nom à proposer, `WORKERS=4` par défaut), qui démarre un serveur e2e à plusieurs processus et joue les seuls fichiers One Piece ; `make js-e2e` et `make js-e2e-full` restent ce qu'ils sont.
2. **Riftbound reste en série** : ses fichiers reprennent des états pré-montés partagés par retour arrière, et le commentaire de `playwright.config.js` dit pourquoi un second worker en ferait une course. La séparation se fait par projets Playwright ou par cible, à l'agent de proposer la forme la plus simple — sans qu'un plugin emprunte l'outillage de l'autre (ADR 0064).
3. **L'indépendance des scénarios One Piece, vérifiée et non supposée** : aucun ne lit une partie qu'un autre a créée, aucun ne dépend de l'ordre ni d'un compteur global de la base ; ce qui en dépendrait est nommé et corrigé ou laissé en série.
4. **La stabilité mesurée** : cinq passages de suite à quatre workers, le compte de verts et la durée de chacun ; tout rouge rejoué seul et dit.
5. **Les sorties rangées sous `var/`** (traces, captures d'échec), comme l'essai (`var/e2e-parallel/`) ; les captures des fiches que les scénarios réécrivent dans `docs/` : l'agent dit ce qu'elles coûtent en parallèle et propose où elles devraient vivre, sans les déplacer.
6. **Ce que les fichiers longs coûtent** : pour les trois plus lents, ce que donnerait `fullyParallel` à l'intérieur du fichier, mesuré sur un passage.

## Critères d'acceptation

- La suite One Piece entière verte à quatre workers, cinq fois de suite, ou les rouges nommés avec leur cause.
- `make js-e2e-full` sans argument joue toujours tout, en série, avec les mêmes comptes qu'avant.
- `docs/tasks/task-17-conteneur-js-playwright.md` et le commentaire de `playwright.config.js` disent l'instant T ; `make docs-check` vert.

## Ce qui est tranché d'avance

- L'e2e One Piece se joue en parallèle, **à quatre workers par défaut** (Raulnet, 2026-11-29, sur les deux essais : « 4 workers est suffisant ») ; `WORKERS=` reste réglable, aucune autre valeur n'est à mesurer.
- La base e2e reste une seule base ; un second serveur n'est pas une seconde façon de servir le projet, c'est le même `php -S` avec plusieurs processus.
- Aucune reprise automatique (`retries: 0` reste) : un scénario qui ne passe qu'au second essai est un défaut.

## Hors périmètre

Accélérer les animations (`--op-speed`) ; les plateaux pré-montés pour One Piece ; l'instruction des trois scénarios sensibles à la charge.

<a id="livree"></a>
## Livrée — 2026-11-30

**`make js-e2e-onepiece`**, sur `main` après `make start` et `make db-e2e` : les fichiers `session-onepiece-*.spec.js`
et `session-new-onepiece.spec.js`, pris par motif (`E2E_ONEPIECE_FILES`, 37 fichiers et 124 scénarios ce jour,
`[setup]` en plus), joués à `WORKERS=4` workers (`--workers` en ligne de commande) contre un `php -S` à autant de
processus (`PHP_CLI_SERVER_WORKERS`) sur le port 8002 (`E2E_PARALLEL_PORT`), devant la même base e2e. Le serveur est
redémarré à chaque passage, son nombre de processus se fixant au démarrage. Traces et captures d'échec sous
`var/e2e-parallel/test-results/`. Exemple : `make js-e2e-onepiece E2E_ONEPIECE_FILES=session-onepiece-values WORKERS=1`.

Ce qui n'a pas bougé : `playwright.config.js` garde `workers: 1`, `fullyParallel: false` et `retries: 0` (seul son
commentaire dit l'instant T) ; `make js-e2e` et `make js-e2e-full` jouent toujours tout en série sur 8001 —
`npx playwright test --list` y compte **225 tests dans 66 fichiers**, avant comme après, aucun scénario n'ayant été
touché. Rien sous `src/`, `public/`, `templates/`.

<a id="separation-241"></a>
### La séparation : une cible, pas un projet Playwright

La forme la plus simple : un filtre de fichiers et `--workers` en ligne de commande, sur la config commune. Un projet
Playwright de plus aurait fait jouer les fichiers One Piece deux fois à `js-e2e-full` (une par projet) ou demandé de
les exclure du projet `chromium`, donc de toucher à ce que `js-e2e-full` joue. Riftbound n'emprunte rien de la cible
One Piece et inversement (ADR 0064) : la cible est à One Piece, la config et `[setup]` sont l'outillage commun qu'ils
partageaient déjà.

<a id="independance-241"></a>
### L'indépendance des scénarios, vérifiée fichier par fichier

- **Chacun monte SA partie** : les 36 fichiers `session-onepiece-*` postent `POST /api/sessions` (37 appels, deux dans
  `effect`) et ne relisent que l'identifiant rendu ; `session-new-onepiece` crée la sienne par le formulaire et lit
  l'URL d'arrivée. Aucun ne lit un plateau pré-monté (`e2e:stage`, `var/e2e-stage.json`), aucun ne fait de retour
  arrière sur une partie qu'il n'a pas créée, aucun ne compte des parties, des decks ou des lignes de la base.
- **Ce qu'ils partagent, en lecture seule** : les listes de decks importées par `db-e2e`, résolues par leur nom
  (`deckId()` de `_game.js`) ; l'étiquette `TAG`. Aucun n'écrit ni ne supprime un deck.
- **Pas d'état de module entre scénarios** : aucun `let`, `beforeAll` ni `describe.serial` ; les `const` de tête sont
  des données (graines, listes de réponses).
- **Ce qui est partagé et mutable, nommé** : la **session de connexion**. Tous les workers portent le même cookie
  (`.auth/player.json`, posé une fois par `[setup]`), donc le même jeu mémorisé en session : `deckId()` le remet à zéro
  (`/decks?game=0`), `session-new-onepiece` le pose en ouvrant la page du jeu puis le remet à zéro. Les scénarios du
  plateau n'en dépendent pas (ils vont à `/sessions/{id}`), et `session-new-onepiece` suit des liens qui portent
  l'identifiant du jeu dans l'URL : aucun rouge des cinq passages n'en vient. **`deck-build-onepiece.spec.js` en
  dépend** (il ouvre la liste des decks, choisit le jeu, puis crée un deck depuis ce contexte) : il reste en série
  dans `js-e2e`, hors du motif de la cible. Le même cookie implique aussi que le verrou de session PHP sérialise les
  requêtes qui ouvrent la session ; c'est une lecture du code, pas une mesure.

<a id="captures-241"></a>
### Les captures que les scénarios réécrivent sous `docs/`

27 fichiers `session-onepiece-*` écrivent des captures dans `docs/tasks/one-piece/E6-plateau/*-captures/` (200 PNG
suivis, 54 Mo pour le dossier). **En parallèle, aucun conflit** : aucun chemin n'est écrit par deux fichiers (vérifié
par motif ; `4.36.1-captures` reçoit trois fichiers de trois scénarios, sous trois noms). **Ce qu'elles coûtent est le
même qu'en série** : un passage complet réécrit **116 PNG** sur les 200, tous octet pour octet différents, donc un arbre sale qu'il faut
restaurer avant chaque commit (`git checkout -- docs/tasks/one-piece/E6-plateau/`), et un `git add` large les
emporterait. **Proposition, non appliquée** : écrire ces captures sous `var/e2e-captures/{tranche}/` par défaut, et
dans `docs/` seulement quand on les livre avec une fiche, par une variable (`E2E_CAPTURES=docs`) lue à un seul endroit
de l'outillage.

<a id="questions-241"></a>
### Question de forme enregistrée, deux lectures

**Le serveur à plusieurs processus : un port à lui, ou 8001 pour tous ?** Écrite : un second `php -S` sur 8002,
redémarré à chaque passage, `e2e-server` (8001, mono-processus, idempotent) inchangé — la cible ne peut pas tomber sur
un serveur mono-processus laissé par `js-e2e`, et `js-e2e` ne change pas de serveur. L'autre lecture : un seul serveur
e2e, 8001 démarré avec `PHP_CLI_SERVER_WORKERS` pour toutes les cibles — un processus de moins, mais `js-e2e` et
`js-e2e-full` changeraient de serveur, ce que la fiche exclut.

<a id="mesures"></a>
## Mesures

<a id="cinq-passages-241"></a>
### Cinq passages de suite à quatre workers — 2026-11-30, worktree, pile `opt241`

`make js-e2e-onepiece`, 125 tests (124 scénarios et `[setup]`), sans rien entre deux passages. La charge est le
`uptime` (1, 5, 15 min) au début et à la fin, machine de 16 cœurs ; une autre pile (`galactic-citizen`) et la pile
principale tournaient. Durée : celle que Playwright rend, puis le temps mur de la cible (serveur compris).

| Passage | Verts | Rouges | Playwright | Mur | Charge au début → à la fin |
|---|---|---|---|---|---|
| 1 | 124 | `trigger:302` | 26,3 min | 1 582 s | 2,17 → 5,79 (8,46 à mi-passage) |
| 2 | 125 | — | 28,5 min | 1 711 s | 5,79 → 3,91 |
| 3 | 125 | — | 27,5 min | 1 649 s | 3,91 → 3,17 |
| 4 | 125 | — | 26,9 min | 1 617 s | 3,17 → 2,26 |
| 5 | 123 | `attacked:165`, `attacked:242` | 26,2 min | 1 576 s | 2,26 → 2,77 |

**Trois passages verts sur cinq ; trois rouges, chacun vert rejoué seul.** Rejeu : `make js-e2e-onepiece
E2E_ONEPIECE_FILES="session-onepiece-trigger session-onepiece-attacked" WORKERS=1`, 8 verts en 5,3 min (charge 2,57).

- `session-onepiece-trigger.spec.js:302` (« le CPU active ») : `seen` vide, aucune animation consignée entre le clic
  d'attaque et le retour à la phase principale — l'écran a rattrapé l'état sans jouer le combat. Il a échoué en 14,7 s
  et passe seul en 28,9 s. Sensible à la charge, comme `attack:361` de la fiche ; cause non instruite (hors périmètre).
- `session-onepiece-attacked.spec.js:165` et `:242`, au même passage : la dernière réponse envoyée reste
  `counter_character:…` là où `no_counter` est attendu (`Échap` à la ligne 234, le clic « Don't counter » à la
  ligne 316) — le second geste après un Contre n'est pas parti. C'est la forme de la « course connue du second clic
  perdu » que la fiche nomme pour `setup`. Non instruite (hors périmètre).

Aucun des trois ne vient d'une dépendance entre scénarios : chacun lit sa propre partie, et le rouge est un geste
d'écran, pas une donnée lue ailleurs.

<a id="fichiers-lents-241"></a>
### Les trois fichiers les plus lents

Somme des durées de leurs tests, à quatre workers (un fichier ne se parallélise pas à l'intérieur) :

| Fichier | Tests | P1 | P2 | P3 | P4 | P5 |
|---|---|---|---|---|---|---|
| `session-onepiece-end-turn` | 2 | 7,3 | 7,5 | 7,4 | 8,0 | 7,3 min |
| `session-onepiece-values` | 5 | 7,2 | 7,6 | 7,3 | 7,0 | 7,0 min |
| `session-onepiece-request` | 7 | 4,5 | 5,2 | 5,0 | 4,7 | 4,5 min |

`values` joue maintenant deux parties par scénario : 7,0 à 7,6 min contre 6,2 à la mesure du cadrage. La somme de
toutes les durées de test est de 86,9 à 95,0 min par passage pour 26 à 28,5 min de mur — un facteur 3,3 à quatre
workers ; ce n'est pas une mesure en série (non rejouée ici : 124 scénarios en série dépassent une heure).

<a id="fully-parallel-241"></a>
### `fullyParallel` à l'intérieur des fichiers — un passage

`make js-e2e-onepiece ARGS=--fully-parallel` (les tests d'un même fichier répartis entre les quatre workers ; aucun
état de module ne lie deux tests d'un même fichier, vérifié pour les trois). Charge 2,10 → 4,01.

| | Verts | Playwright | Mur |
|---|---|---|---|
| quatre workers, par fichier (passages 1 à 5) | 123 à 125 | 26,2 à 28,5 min | 1 576 à 1 711 s |
| **quatre workers, `--fully-parallel`** | 124, `setup:222` rouge | **25,8 min** | 1 549 s |

| Fichier | Par fichier (somme, P1–P5) | `--fully-parallel` : le plus long de ses tests | somme |
|---|---|---|---|
| `end-turn` | 7,3 à 8,0 min | 6,6 min (le `@long`, une partie jusqu'au bout) | 7,4 min |
| `values` | 7,0 à 7,6 min | 3,2 min | 12,0 min |
| `request` | 4,5 à 5,2 min | 1,6 min | 5,8 min |

**Le gain est de l'ordre du bruit (une minute au plus).** La suite n'est plus bornée par son fichier le plus long mais
par le travail total : 87 à 98 min de tests pour quatre workers donnent ~24 min, quoi qu'on répartisse. `end-turn` ne
descend pas sous son scénario `@long` (6,6 min) ; `values` se répartit mais chacun de ses tests ralentit (12,0 min de
somme contre 7) quand ses parties tournent à côté des autres. `fullyParallel` reste faux.

`setup:222` (« un refus rendu », 409 au rang périmé) : un élément attendu jamais visible ; vert rejoué seul
(`E2E_ONEPIECE_FILES=session-onepiece-setup WORKERS=1`, 10 verts en 2,7 min, charge 3,63). C'est l'un des trois
scénarios que la fiche nomme sensibles à la charge, et son instruction est hors périmètre.

<a id="journal-des-agent"></a>
## Journal des .agent

Aucun `.agent/` touché. `CLAUDE.md` reçoit une ligne de commande dans son bloc JS ; `task-17` une note au présent
qui renvoie ici ; le commentaire de `workers: 1` de `tests/js/playwright.config.js` dit que le plateau One Piece se joue
à plusieurs workers par sa propre cible.

# Task 242 — Les scénarios e2e partent d'un snapshot enregistré en fixture

**Cadrée le 2026-12-02**, sur la décision de Raulnet du même jour ([ADR 0492](../adr/0492-un-scenario-e2e-part-d-un-snapshot-enregistre-en-fixture-cree-par-une-partie-reelle-il-ne-rejoue-pas-la-partie.md)) : « le test ne devrais pas à avoir besoin de rejouer toute la partie pour tester une action au tour 10 […] Le snapshot doit être créer via une Partie et sauvegarder en Fixture pour être charger au debut des test. » **Task d'OUTILLAGE de test**, affectée à `opus-moteur` en worktree, en deux tranches : le mécanisme et un pilote d'abord, **puis l'agent s'arrête et rend la mesure**. **Elle dépend de la [E5/5.4](one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md)** ([ADR 0493](../adr/0493-une-partie-one-piece-se-cree-sous-une-graine-nulle-avec-des-pioches-declarees-pour-les-fixtures-des-tests.md)) : la partie qui produit une fixture se crée sous une graine nulle, ses pioches et ses réponses déclarées — elle est écrite pour atteindre la position voulue, pas cherchée parmi des graines.

## Le fait qui la fonde

142 scénarios One Piece dans 39 fichiers, 35 à 45 minutes à quatre workers ([task 241](task-241-l-e2e-one-piece-a-quatre-workers.md)). Chaque scénario joue sa partie depuis le début pour atteindre sa position ; les plus lents la jouent deux fois (`survey()` puis la partie jouée) : `session-onepiece-values` 9,5 min, `-request` 8,0, `-end-turn` 7,9, `-don` 5,2, `-sixth` 5,1, `-battle-effect` 9 scénarios. Un changement du moteur ou du CPU déplace ces parties (57 sur 70 à la E5/4.24.1) et casse des scénarios qui ne testaient pas ce changement. Les deux plateaux pré-montés de la nulle (`tests/js/e2e/scenarios/onepiece-idle-*.json`, `app:e2e:stage`) sont rejoués par le moteur à chaque `make db-e2e` : ils ne rejouent pas la partie dans le test, mais ils bougent encore avec le moteur.

## Livrable

### Tranche 1 — le mécanisme et un pilote

1. **Le relevé d'abord, écrit dans la fiche avant le code** : ce que fait aujourd'hui `app:e2e:stage` (task 22, sa doctrine, son manifeste, la reprise par retour arrière), ce qu'un snapshot One Piece porte et ne porte pas (`game_snapshots.state`, `schema_version`, les sièges, le comportement du CPU, l'utilisateur, les listes — `.agent/database.md`), ce qu'il faut pour qu'une session rouverte depuis un snapshot seul se joue (le journal, les décisions, la graine du tirage du CPU pour la suite), et ce qui dans un snapshot dépend de la base (les identifiants de cartes du corpus).
2. **L'outil qui crée une fixture par une partie réelle** : une commande qui joue une partie en local par les mêmes services que les routes (`GameSessionService`, `GameSessionPlayService` — ceux d'`app:e2e:stage`), jusqu'à une position nommée, et **enregistre dans le dépôt** le snapshot de cette position avec sa provenance : les listes, les sièges, la déclaration de la partie (l'ordre des decks, qui commence, les mélanges, la suite des réponses des deux sièges — E5/5.4), le rang, la version du contrat d'état, la révision du dépôt, la date. La position se nomme par son contenu (un point de contrôle affirmé sur la projection, comme la task 22), pas par un numéro de rang seul. Aucun snapshot n'est écrit ni retouché à la main.
3. **Le chargement au début des tests, et le retour au point** ([ADR 0494](../adr/0494-les-scenarios-e2e-reviennent-par-retour-arriere-a-un-point-d-une-partie-de-fixture-partagee-un-minimum-de-snapshots.md)) : une fixture est une **partie** enregistrée avec ses points nommés. Elle est chargée une fois, et chaque scénario revient à son point par le retour arrière du Core (`POST /api/sessions/{id}/rollback`) avant d'agir ; plusieurs scénarios partagent la même partie. **À quatre workers, chaque worker reçoit sa propre copie des parties de fixture** : deux workers ne touchent jamais la même partie, et à l'intérieur d'un worker les scénarios se suivent. L'agent dit comment la copie par worker se fait (à `make db-e2e` pour le nombre de workers demandé, ou au premier scénario d'un worker par une porte réservée à l'environnement e2e) ; une porte de création n'existe dans aucun autre environnement et un test le tient. Il relève aussi ce qu'une partie de fixture doit porter pour qu'on y revienne : tous ses rangs, ou seulement ses points nommés rangés à la suite — avec la taille mesurée de chacune des deux formes dans le dépôt.
4. **Le garde de relecture** : un test PHP charge chaque fixture sous le contrat d'état courant et la projette pour chaque siège. Une fixture que le contrat ne relit plus, ou dont une carte n'est plus au corpus, rougit en nommant la fixture et la commande qui la régénère. Une montée de version du contrat d'état dit, dans la fiche, ce qu'elle coûte : régénérer, ou migrer.
5. **La régénération** : une cible `make` rejoue la création d'une fixture, ou de toutes, depuis leur provenance. Quand la partie rejouée n'atteint plus la position (le moteur ou le CPU a changé), la commande le dit et s'arrête : elle ne remplace pas en silence une position par une autre.
6. **Le pilote** : `session-onepiece-values.spec.js` et `session-onepiece-battle-effect.spec.js` passent aux fixtures. Chaque scénario garde toutes ses affirmations ; la partie de relevé (`survey()`) et la conduite jusqu'au rang d'avant disparaissent. Les deux plateaux de la nulle passent aux fixtures aussi, et le staging rejoué de One Piece sort de `make db-e2e`.
7. **La mesure, et l'arrêt** : la durée des deux fichiers avant et après (seuls, puis dans `make js-e2e-onepiece`), la durée de `make db-e2e` avant et après, la taille des fixtures dans le dépôt, et **la carte des parties de fixture** pour les 37 autres fichiers : le plus petit jeu de parties déclarées qui couvre tous les scénarios, avec pour chaque partie ses points nommés et les scénarios qui y reviennent. **L'agent s'arrête là et rend la mesure** : la tranche 2 se décide dessus.

### Tranche 2 — tous les scénarios (cadrée après la mesure)

Les 37 autres fichiers passent aux fixtures. Un scénario qui commence au tour 1 ou à la mise en place part lui aussi d'une fixture (l'état d'ouverture), pour que la règle n'ait pas d'exception ; ceux dont l'objet est justement de monter une partie (`session-new-onepiece`, la mise en place) sont nommés et gardés tels quels, avec leur raison.

## Critères d'acceptation

- Les scénarios du pilote sont verts cinq fois de suite seuls et deux fois dans `make js-e2e-onepiece` à quatre workers ; aucune affirmation retirée.
- Un garde tient qu'un scénario revient à son point avant d'agir, et qu'il n'en lit pas l'état laissé par le scénario d'avant : la suite du pilote jouée dans un ordre mélangé donne le même résultat.
- Une fixture changée à la main fait rougir le garde (une empreinte de la fixture avec sa provenance, ou la relecture par rejeu : l'agent propose et dit le coût).
- `make js-e2e` et `make js-e2e-full` jouent toujours tout ; Riftbound inchangé (ses plateaux pré-montés gardent leur mécanisme).
- `make test`, `make stan`, `make cs-check`, `make docs-check`, `make test-suites-check` verts ; la documentation de l'e2e (`docs/tasks/task-17-conteneur-js-playwright.md`, `task-22-*.md`, le commentaire de `_game.js`, `tests/js/e2e/scenarios/README.md`) dit l'instant T.

## Ce qui est tranché d'avance

- L'ADR 0492 : le snapshot vient d'une partie réelle, il est enregistré en fixture, il est chargé au début des tests ; il n'est pas rejoué à la construction de la base.
- L'ADR 0494 : des parties de fixture partagées, le retour arrière jusqu'au point de chaque scénario, un minimum de snapshots. Le garde « un plateau par scénario » de la E6/4.38.1 (`tests/js/unit/e2e-onepiece-staged.test.js`) est remplacé.
- Le Core transporte, il ne lit pas : l'outil et le chargement ne nomment aucun jeu (comme `app:e2e:stage`) ; ce qui est propre à One Piece (ses positions, ses politiques de partie) vit avec ses scénarios, sans emprunter l'outillage de Riftbound (ADR 0064).
- Aucune ligne du moteur d'un jeu n'est écrite pour servir un test. Si charger un snapshot seul ne suffit pas à rouvrir une partie jouable, l'agent s'arrête et nomme ce qui manque.
- Aucune reprise automatique (`retries: 0`). Aucun ADR écrit par l'agent ; un doute s'enregistre en question avec ses deux lectures.

## Hors périmètre

- Les scénarios Riftbound.
- Les trois scénarios qui rougissent par intermittence sous charge (`setup:222`, `detail:229` et `:272`) : instruits à part.

## Le relevé

<a id="releve"></a>

Écrit le 2026-12-02 sur `main` à `89a8aaba`, avant toute ligne de code, par lecture seule (aucune pile, aucun scénario
joué). Le livrable 1, augmenté du compte que l'[ADR 0497](../adr/0497-un-ordre-declare-peut-ne-fixer-que-le-dessus-du-deck-behaviour-garde-un-comportement-offert-la-task-242-releve-d-abord-les-reponses-cpu-apres-le-point.md)
(réponse 3) demande ; **l'agent s'arrête ici**, la suite se tranche sur ce compte.

### Ce que fait `app:e2e:stage` aujourd'hui

<a id="releve-stage"></a>

- **La commande** (`src/Core/Session/Stage/` : `ScenarioStager`, `StagedScenario`, `StageManifest`), du Core, ne nomme
  aucun jeu. Elle lit `tests/js/e2e/scenarios/*.json` (des decks par nom, des sièges — `"user": "player"` pour l'humain
  —, une graine, un déroulé `{"advance": N}` / `{"act": {seat, action}}`, des `checkpoint` dont le bloc `expect` est
  affirmé), monte par `GameSessionService` et déroule par `GameSessionPlayService::advance()` / `apply()` — les services
  des routes. Elle saute un scénario dont le `matchId` (`e2e:stage:{slug}`) existe avec la même empreinte, refuse une
  empreinte différente (« `make db-e2e` »), et écrit le manifeste `var/e2e-stage.json`
  (`{nom d'état: {sessionId, sequence, seatIndex}}`).
- **Sa doctrine** ([task 22](task-22-plateaux-pre-montes-e2e.md), ⚖️ 2 et 3) : aucun état fabriqué, la partie est
  jouée par le moteur, **une fois à chaque `make db-e2e`** (`memory_limit=1G --no-debug`, sous `APP_ENV=dev` comme le
  serveur e2e) ; une partie porte plusieurs états nommés ; la reprise passe par `POST /rollback` (`resumeStaged()`,
  le `409 ALREADY_AT_TARGET` toléré là seul), jamais par un rejeu. L'ADR 0492 garde le « joué par le moteur » et amende
  le « rejoué à chaque construction ».
- **One Piece** : deux scénarios, `onepiece-idle-nulle` (graine 11) et `onepiece-idle-cpu-laisse-venir` (graine 19),
  lus par `stagedEntry()` dans `session-onepiece-idle.spec.js` (scénarios 2 et 3), qui reprend par ses propres gestes
  (`resumeStaged()` attend l'écran de Riftbound). Le garde `tests/js/unit/e2e-onepiece-staged.test.js` tient « un
  plateau, un seul test » (E6/4.38.1) ; l'ADR 0494 le remplace.

### Ce qu'un snapshot One Piece porte, et ce qu'il ne porte pas

<a id="releve-snapshot"></a>

- **Porte** (`game_snapshots.state`, contrat **1.2**, [`state.md`](../../src/Plugin/OnePieceCardGame/document/engine/state.md)) :
  l'état du moteur tel quel — `seed` (`null` pour une partie déclarée), `artefacts`, `draws`, `policyPicks`, `turn`,
  `lastGestureTurn`, `firstPlayer`, `activeSeat`, `phase`, `battle`, `outcome`, `pending`, `effects`, `resolution`,
  `seats` (sept zones par siège, **l'ordre complet du deck** compris, les DON!!). Une carte y est nommée par son
  identité de partie (`s0-c04`) et son **numéro imprimé** (`OP01-001`), jamais par un identifiant de base.
  `schema_version` est à côté, dans la ligne.
- **Ne porte pas** : la déclaration (tenue par `OnePieceDeclaredGames`, le temps du processus) ; le fait qui a produit
  l'état (`session_decisions`) ; le tampon de paiement d'un humain (`one_piece_payment_buffer`, une ligne sans
  historique) ; ce qui se recalcule (puissance, coût, offre, projection, mouvements, journal léger). Hors du payload :
  les sièges (`game_session_seats` : contrôleur, `behaviour` = `random_legal:kind` même pour une partie déclarée,
  `deck_id`, `user_id`), la ligne de session (`game_id`, `rng_seed` nullable, `match_id`, statut, `winner_index`).

### Ce qu'il faut pour qu'une session rouverte se joue

<a id="releve-rouvrir"></a>

- **Plus que le snapshot du point.** `projection.step` lit le snapshot `sequence − 1` et la ligne de `session_decisions`
  du rang (`Service/GameSetup/Step/OnePieceStep.php`, l.57 et l.75) ; le journal léger relit les rangs et leurs décisions
  (`Journal/OnePieceJournal`) ; le retour arrière ne recopie qu'un rang **présent** dans la session. Un rang de
  fixture sans son prédécesseur ni sa décision se lit, mais ne sert ni son pas ni ses lignes de journal ; plusieurs
  scénarios lisent `?sequence=` de rangs antérieurs à leur point, ou le journal complet depuis le rang 0
  (`journal` « scroll » et « pages », relevés plus bas). La question « tous les rangs ou les seuls points nommés » du
  livrable 3 dépend donc de ces lecteurs.
- **Les sièges** : un siège humain rattaché à l'utilisateur connecté (`player`), sans quoi `/action` et `/rollback`
  répondent `403` ; un siège CPU dont le `behaviour` est offert.
- **La reprise du CPU** : `policyPicks` et `draws` voyagent dans l'état, si bien qu'une partie **à graine** reprend
  ses tirages à l'identique après un retour arrière. Une partie **déclarée** rechargée par un autre processus n'a ni
  graine ni déclaration : son premier tirage ou sa première réponse CPU après le point est refusé `422 undeclared`
  ([E5/5.4](one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md#declarer-une-partie)),
  et le serveur e2e tourne en `dev` (Makefile, `db-e2e` : le stockage de session `mock_file` de `when@test` ferait
  perdre sa connexion au navigateur).
- **Les artefacts** : `GameStateVersion::resume()` lève `OtherArtefacts` quand la version `CardAst` servie n'est pas
  celle que l'état nomme — une fixture se relit, mais ne se reprend plus, après une montée du schéma `CardAst`.

### Ce qui dépend de la base

<a id="releve-base"></a>

- **Des identifiants à reposer au chargement** : `game_id`, `deck_id` (`ON DELETE SET NULL`), `user_id` du siège
  humain, l'identifiant de session lui-même (les scénarios le lisent dans la réponse de création).
- **Le corpus, par numéro** : l'état ne porte que des numéros, mais le journal nomme les cartes par une requête sur
  `CardOnePiece` (`Journal/JournalCardNames.php`, l.78 : `cardNumber IN (…)`), et l'écran affiche images et textes du
  corpus. Une carte retirée du corpus ou renumérotée casse la relecture ; c'est le garde du livrable 4.
- **Les noms des sièges** : chaque fichier nomme les siens (`${TAG}op-{fichier} human`), et plusieurs affirment une
  ligne de journal qui les contient (`turn`, `stage`, `drag-don`, `rewind`, `give-don`, `damage`) : une partie de
  fixture partagée entre fichiers devra les harmoniser.

### Deux faits du front qui décident du compte

<a id="releve-boucle"></a>

1. **La page One Piece avance d'elle-même** (`public/js/session-onepiece/board-play.js`, `loop()` l.153-178,
   `advance()` l.185-197) : tant que `projection.advance` est vrai — un pas imposé, ou une demande posée au siège CPU
   (`OnePieceProjection::cpuAsked()`) — elle envoie `POST /advance`, jusqu'à une demande au joueur, la fin, ou un refus
   autre que `409`, sur lequel elle **s'arrête**, la bulle du message affichée. Une page ouverte sur une partie vivante
   à un rang qui n'attend pas le joueur traverse donc les réponses du CPU qui suivent. Une page à `?sequence=N` ne
   joue rien.
2. **Un `422` sur `/advance` entre dans la console** — déduit, non joué : Chromium y écrit « Failed to load resource:
   the server responded with a status of 422 », que les scénarios qui relèvent `errors` ne filtrent que pour les
   images (`values` l.241-248, `battle-effect` l.270-278, et `activate`, `trigger-ranks`, `card-menu`, `end-turn`,
   `request`, `attack`). Une réponse CPU demandée **en passant** fait donc rougir un tel scénario si le refus arrive
   avant son `expect(errors).toEqual([])` — c'est une course, pas un vert.

`OnePieceSessionAdvance::imposed()` enchaîne en un seul `/advance` les pas imposés et n'écrit qu'un snapshot ; une
réponse CPU (`cpu()`) écrit le sien : **un rang `step.kind === 'imposed'` n'est jamais une réponse du CPU** (constaté).

### Le compte — les réponses CPU et les tirages attendus après le point

<a id="releve-compte"></a>

**Les catégories.** Le **point** est la position d'où le scénario commence à affirmer (le rang d'avant que la page joue
le rang trouvé, la demande au joueur où il agit, ou l'ouverture quand il affirme la mise en place). Après lui, un
scénario attend :

- **rien** — des pas imposés, des gestes du joueur, des lectures `?sequence=` ; une pioche ordinaire lit l'ordre du deck
  et n'est pas un tirage ;
- **CPU-affirmation** — une réponse du CPU dont l'affirmation dépend (le rang affirmé est sa réponse, ou suit son tour) ;
- **CPU-en-passant** — une réponse du CPU que la boucle de la page demande sans que l'affirmation en dépende (rouge
  quand même par la console, plus haut) ;
- **tirage** — un mélange de la mise en place (5.2.1.2), la désignation de qui choisit (5.2.1.4), une repioche
  (5.2.1.6.1) ; aucune carte des listes jouées n'imprime « shuffle your deck » (relevé par `grep` du corpus sur les
  numéros des listes de `give-don` à `backs`, déduit pour les autres) ;
- **à vérifier** — la lecture ne tranche pas (qui attaque, à quel tour le rang tombe) ; la lecture la plus probable est
  dite.

Un scénario est rangé dans la catégorie la plus contraignante (tirage > CPU-affirmation > CPU-en-passant > rien). Un
scénario est un test **exécuté** : une boucle `for` en compte plusieurs.

**Méthode.** Les deux pilotes sont lus ici ; les 39 autres fichiers ont été lus en entier par quatre lectures
parallèles sous une même consigne, puis rassemblées. « Constaté » : lu dans le scénario ou dans le code qu'il
appelle ; « déduit » : de la politique du fichier, du texte d'une carte, ou de qui attaque. Aucun scénario n'a été
joué pour ce relevé.

#### Les pilotes

**`session-onepiece-values.spec.js` — 5 scénarios**, cinq parties distinctes (Barbe Noire/Kaido graine 2 `decline`,
Barbe Noire/Kaido 4, Barbe Noire/Robin 3, Barbe Noire/Kaido 2 `accept`, Kaido/Koala 2). Point : le rang d'avant le rang
trouvé par `survey()` (l.270-282) ; `drive()` y affirme que le rang n'attend pas le joueur (l.214-216) et la page ouverte
joue le rang trouvé (l.285-294).

| scénario | après le point | geste et réponse | constaté / déduit |
|---|---|---|---|
| 5.2.10 puissance −2000 | CPU-affirmation | le CPU pose la puissance (son jeu ou son effet), puis `reach()` mène à l'`expire` de fin de tour (l.363) : le CPU finit son tour | constaté : « posée par le CPU » (l.12) ; déduit : c'est son tour |
| 2.9 coût −3 | à vérifier | coût baissé sur un Personnage du CPU (`s1-`, l.66) : si c'est un effet du joueur à son tour, rien jusqu'à l'`expire`, puis le tour du CPU en passant | qui pose le coût n'est pas lu |
| 5.2.16 « ne peut pas attaquer » | CPU-affirmation | le CPU pose l'interdiction (l.16) ; ensuite des rendus directs | constaté (en-tête) |
| ADR 0456 `[Jouée]` annulés | à vérifier | la marque sur le siège 1 ; `findRank()` va au tour suivant du CPU (l.438) — atteint par la fin du tour du joueur et des pas imposés si la marque est posée au tour du joueur | lecture la plus probable : CPU-en-passant |
| 3.12 `[Une fois par tour]` du CPU | CPU-affirmation | le CPU active son effet ; `findRank()` va à l'`expire` de la fin de son tour (l.461) | constaté (en-tête l.19, `move.seat === 1`) |

`rien 0 · CPU-affirmation 3 · CPU-en-passant 0 · tirage 0 · à vérifier 2`

**`session-onepiece-battle-effect.spec.js` — 10 scénarios** (9 `test`, dont un généré deux fois l.339). Point : le
rang d'avant le rang trouvé par `survey()` (l.262-268, l.304-315) ; tous les rangs cherchés sauf les trois de la
E5/5.2.4 sont `imposed(cur)` (l.41) — le passage du point au rang n'est donc jamais une réponse du CPU. La politique
`accept` du joueur répond `no_counter` (`ACCEPT`, l.31-32) : un Contre est toujours celui du CPU.

| scénario | après le point | geste et réponse | constaté / déduit |
|---|---|---|---|
| rest — combat au repos à l'étape de Blocage | à vérifier | rang imposé ; si l'attaquant est le CPU, la page continue son tour en passant | l'attaquant n'est pas lu |
| attackMine — effet de fenêtre d'attaque du joueur | rien | rang imposé, tour du joueur, la page s'arrête à sa demande `main` | déduit (`moves[0].seat === 0`) |
| attackTheirs — effet de fenêtre d'attaque du CPU | CPU-en-passant | rang imposé au tour du CPU, puis la suite de son tour | déduit (`moves[0].seat === 1`) |
| blockPower — puissance à l'étape de Blocage | à vérifier | même partie que `attackMine` (Kaido/Robin graine 8) ; l'attaquant n'est pas lu | — |
| onKo — K.O. et `[En cas de KO]` | à vérifier | le joueur n'attaque que le Leader : le K.O. vient d'un blocage du CPU (tour du joueur, rien) ou d'une attaque du CPU (en passant) | — |
| heldEnd — combat gardé à l'étape de Fin | à vérifier | la demande de l'effet est au joueur (l.389-390) ; après la levée du combat, la page continue — le tour n'est pas lu | — |
| damageResumed — Dégât repris après `[Déclenchement]` | à vérifier | qui subit le dégât n'est pas lu | — |
| E5/5.2.4 1 — `[Contre]` d'OP06-115 | CPU-affirmation | le rang (`step.kind === 'counter'`) est le Contre du CPU (Robin) | déduit de `ACCEPT` |
| E5/5.2.4 2 — `[Contre]` d'OP07-076 | CPU-affirmation | le Contre du CPU (Kaido) et son paiement | déduit de `ACCEPT` |
| E5/5.2.4 3 — OP15-078, deux DON!! | rien | le joueur joue et paie, la route joue le rang, rendu direct (l.446-478) | constaté |

`rien 2 · CPU-affirmation 2 · CPU-en-passant 1 · tirage 0 · à vérifier 5`

#### Les 39 autres fichiers

| fichier | scén. | rien | CPU-aff. | CPU-en-passant | tirage | à vérifier |
|---|---|---|---|---|---|---|
| `session-onepiece-activate` | 5 | 4 | 0 | 0 | 0 | 1 |
| `session-onepiece-trigger-ranks` | 14 | 5 | 1 | 4 | 0 | 4 |
| `session-onepiece-card-menu` | 4 | 2 | 0 | 0 | 2 | 0 |
| `session-onepiece-end-turn` | 2 | 0 | 0 | 0 | 2 | 0 |
| `session-onepiece-request` | 7 | 5 | 0 | 2 | 0 | 0 |
| `session-onepiece-attack` | 5 | 1 | 4 | 0 | 0 | 0 |
| `session-new-onepiece` | 1 | 0 | 0 | 0 | 1 | 0 |
| `session-onepiece-tools` | 1 | 0 | 0 | 0 | 1 | 0 |
| `session-onepiece-board` | 1 | 0 | 0 | 0 | 1 | 0 |
| `session-onepiece-give-don` | 3 | 2 | 1 | 0 | 0 | 0 |
| `session-onepiece-play` | 4 | 3 | 1 | 0 | 0 | 0 |
| `session-onepiece-trigger` | 4 | 0 | 2 | 2 | 0 | 0 |
| `session-onepiece-damage` | 3 | 0 | 0 | 3 | 0 | 0 |
| `session-onepiece-attacked` | 3 | 0 | 1 | 2 | 0 | 0 |
| `session-onepiece-don` | 4 | 2 | 1 | 0 | 0 | 1 |
| `session-onepiece-event` | 4 | 3 | 1 | 0 | 0 | 0 |
| `session-onepiece-counter` | 3 | 2 | 0 | 1 | 0 | 0 |
| `session-onepiece-backs` | 1 | 0 | 0 | 0 | 1 | 0 |
| `session-onepiece-stage` | 4 | 4 | 0 | 0 | 0 | 0 |
| `session-onepiece-unseen` | 4 | 3 | 0 | 1 | 0 | 0 |
| `session-onepiece-moved` | 6 | 3 | 0 | 3 | 0 | 0 |
| `session-onepiece-effect` | 4 | 3 | 1 | 0 | 0 | 0 |
| `session-onepiece-turn` | 3 | 0 | 1 | 0 | 2 | 0 |
| `session-onepiece-rewind` | 3 | 1 | 1 | 0 | 1 | 0 |
| `session-onepiece-detail` | 4 | 3 | 0 | 0 | 1 | 0 |
| `session-onepiece-journal` | 4 | 1 | 1 | 0 | 2 | 0 |
| `session-onepiece-drag-don` | 5 | 5 | 0 | 0 | 0 | 0 |
| `session-onepiece-sixth` | 2 | 1 | 1 | 0 | 0 | 0 |
| `session-onepiece-look` | 2 | 1 | 0 | 0 | 0 | 1 |
| `session-onepiece-setup` | 9 | 2 | 0 | 0 | 7 | 0 |
| `session-onepiece-arrange` | 3 | 3 | 0 | 0 | 0 | 0 |
| `session-onepiece-idle` | 3 | 1 | 2 | 0 | 0 | 0 |
| `session-onepiece-effect-text` | 2 | 2 | 0 | 0 | 0 | 0 |
| `session-onepiece-skip` | 3 | 0 | 3 | 0 | 0 | 0 |
| `session-onepiece-revealed` | 1 | 0 | 1 | 0 | 0 | 0 |
| `session-onepiece-pile` | 2 | 1 | 0 | 0 | 0 | 1 |
| `session-onepiece-engage` | 6 | 6 | 0 | 0 | 0 | 0 |
| `session-onepiece-concede` | 2 | 0 | 0 | 1 | 1 | 0 |
| `session-onepiece-replace` | 2 | 1 | 0 | 1 | 0 | 0 |
| **39 fichiers** | **143** | **70** | **23** | **20** | **22** | **8** |

**Les scénarios qui attendent une réponse CPU après leur point** — le geste, et la réponse attendue :

- **CPU-affirmation (23)** :
  - `attack` au clic, au glisser, au clavier (point : `main` du tour 3, graine 3) : le joueur attaque Leader contre
    Leader ; le clash et `battle === null` affirmés demandent le Blocage et le Contre du CPU. `attack` Personnage
    contre Personnage (graine 7, tour 8) : même chose, puis le K.O. ou le rebond ;
  - `trigger-ranks` replaceAsked (Barbe Noire/Robin 2) : le CPU répond au remplacement d'EB05-052, affirmé à
    `rang + 2` (l.348) ;
  - `give-don` T1, `play` T4, `turn` « DON!! revient », `journal` « ↓ N new », `skip` « saut au bouton » : le joueur
    finit son tour, **le CPU joue son tour** (3, et 5 pour `play`), l'affirmation porte sur ce qui suit ;
  - `trigger` T3 et T4 : le joueur attaque ; le CPU répond au Blocage et au Contre, puis **active** (T3) ou **refuse**
    (T4) son `[Déclenchement]` ;
  - `attacked` T1 : l'animation de la déclaration d'attaque du CPU est affirmée (seul le pas joué pose `op-anim-draw`),
    puis ses réponses ;
  - `don` T4 : le CPU paie un coût `DON!! −1` (Leader OP17-058), puis `drive()` traverse ses tours jusqu'au second ;
  - `event` T3 : le Contre du CPU par OP16-058 (le rang trouvé) ;
  - `effect` `[En attaquant]` du CPU : la page joue le tour 6 du CPU, Bunkov attaque ;
  - `rewind` « retour pendant un paiement » : retour au tour 1 du CPU, **qui rejoue son tour** ;
  - `sixth` 6e Personnage du CPU : le CPU joue et défausse (`discard_character` du siège 1) ;
  - `idle` 1 : le CPU **passe** ses tours 1, 3 et 5 ; `idle` 3 (plateau pré-monté) : au tour 7, le CPU **ne prend pas**
    `reset_idle_turns` ;
  - `skip` sans saut et saut au clic : le tour 1 du CPU, rejoué à l'écran ;
  - `revealed` : le CPU révèle OP17-080 de son deck et l'ajoute à sa main (« reveal up to 1 ») ;
  - et les trois des pilotes (`values` puissance, interdiction, `[Une fois par tour]`) plus les deux Contres de
    `battle-effect`, comptés plus haut — **28 en tout**.
- **CPU-en-passant (20)** : `trigger-ranks` triggerAfterReplace, releasedAfterReplace, declinedChain, mill (le CPU
  attaquait, son tour continue) ; `request` OP18-014 « Choose nothing » (Blocage et Contre du CPU) et le remplacement
  (OP17-095, tour du CPU) ; `trigger` T1 et T2, `damage` ×3, `attacked` T2 et T3, `counter` T1 (le joueur répond à
  une attaque du CPU, son tour continue) ; `unseen` EB05-010 ; `moved` « recherche du CPU », « K.O. par effet »,
  « jouée depuis le Trash » ; `concede` « pendant le tour du CPU » ; `replace` « refuser » — **21 avec `battle-effect`
  attackTheirs**.
- **Tirage (22)** : la mise en place affirmée — `setup` ×7 (deux mélanges et « You win the draw » ; la **repioche du
  CPU** à la graine 3, journal `CPU mulligan` ; la repioche du joueur ; graine 7 : le CPU choisit premier et joue son
  tour 1), `card-menu` ×2, `tools`, `backs` (et la repioche éventuelle du CPU), `concede` 1 (la repioche du CPU à la
  graine 3), `end-turn` ×2 (dont `@long`, une partie entière), `turn` ×2, `rewind` « tour 3 », `detail` « mulligan »,
  `journal` « scroll » et « pages » (le journal complet depuis le rang 0), `board` (CPU contre CPU, mise en place des
  deux CPU puis cinq tours), `session-new-onepiece` (créée **par le formulaire**, graine 4141 : aucune fixture ne la
  remplace tant qu'elle se crée à l'écran).

**À vérifier (15)** : `values` coût −3 et `[Jouée]` annulés ; `battle-effect` rest, blockPower, onKo, heldEnd,
damageResumed ; `activate` OP17-058 (attaque du joueur ou du CPU) ; `trigger-ranks` D2 queued, playThis,
playThisWhen (un `[Jouée]` d'EB05-056 pourrait interroger le CPU), koFromCounter ; `don` T1 (le `[Déclenchement]`
d'OP07-076 tomberait au tour du CPU) ; `look` OP16-118 (son `[En cas de KO]` au tour du CPU ?) ; `pile` « pendant le
tour adverse » (la fenêtre s'ouvre à un rang qui dépend du temps, au moins en passant). Chacun se tranche en lisant
`?sequence=` du rang trouvé : son tour et son siège actif.

#### Le total

| | scénarios | rien | CPU-affirmation | CPU-en-passant | tirage | à vérifier |
|---|---|---|---|---|---|---|
| les deux pilotes | 15 | 2 | 5 | 1 | 0 | 7 |
| les 39 autres | 143 | 70 | 23 | 20 | 22 | 8 |
| **41 fichiers** | **158** | **72** | **28** | **21** | **22** | **15** |

**Écart au chiffre de la fiche** : 158 scénarios dans 41 fichiers (38 `session-onepiece-*`, `session-new-onepiece`, les
deux pilotes compris), et non 142 dans 39 — 150 `test(` écrits, plus les générés (`battle-effect` +1,
`trigger-ranks` +5, `setup` +2). `deck-build-onepiece.spec.js` n'est pas compté (le constructeur, hors du motif de
`js-e2e-onepiece`).

**Ce qui déplace le compte, dit tel quel** :

- **Où l'on pose le point d'un scénario de mise en place.** Plusieurs « tirage » affirment l'animation de la mise en
  place ou l'ouverture parce qu'aujourd'hui ils l'ont sous les yeux. Posé à la demande `first_or_second` au joueur,
  sept passent en « rien » (`card-menu` ×2, `tools`, les trois mulligans mesurés de `setup`, `concede` 1 si la
  repioche du CPU n'est pas affirmée) et deux en CPU-affirmation (`end-turn` 1, `backs` : le mulligan et le tour du
  CPU). Les treize autres restent tirage par objet — `setup` « garder » (repioche du CPU), « repiocher », « au
  clavier », « tirage désigne le CPU », `board`, `session-new-onepiece`, `turn` ×2, `rewind` « tour 3 », `detail`
  « mulligan », `journal` « scroll » et « pages », `end-turn` `@long` ; la tranche 2 nomme déjà ceux qui montent une
  partie.
- **Le moment où le refus arrive** pour les 21 en passant : la course avec `expect(errors)` (plus haut).
- **Les 15 « à vérifier »** : la plupart penchent vers « en passant » (le CPU attaquait).

### Les réponses CPU : toujours les mêmes, ou dépendantes du test ?

<a id="releve-declarable"></a>

**Constaté sur les 158 : toutes sont fixées d'avance.** Chaque partie a une graine écrite, le CPU joue le défaut du
plugin (`random_legal:kind`, aucun `behaviour` envoyé), et le joueur joue des gestes fixes — clics écrits, une
politique de routes déterministe (`answerOf()`, `DECLINES`, `ACCEPT`), des refus pris dans l'offre servie. Aucun geste
ne dépend d'une durée ni d'un hasard, sauf `pile` « pendant le tour adverse » (le rang où la fenêtre s'ouvre dépend du
temps, pas la réponse du CPU). Aucun scénario ne dépend d'une graine non fixée.

**Mais pas une seule suite par partie.** Une suite déclarée est indexée par `policyPicks[siège]`, un rang **par
partie** : deux scénarios qui reviennent au même point puis jouent des gestes différents demandent au CPU des
réponses différentes au même rang. Relevé, les points de bifurcation qui précèdent une réponse CPU :

- Ace/Luffy graine 7, `main` du tour 2 (`drag-don` ×5, `journal` ×4, `turn` 2 et 3, `rewind` paiement, `give-don` ×3,
  `play` ×4, `engage` ×4, `arrange` 1 et 3, `skip` 3 — à confirmer partie jouée, les politiques de route différant
  d'un fichier à l'autre) : finir le tour (`journal`, `skip`, `play`
  T4) et donner 1 ou 2 DON!! **puis** finir le tour (`turn` 3, `give-don` T1) mènent à deux ou trois tours 3 du CPU
  différents ; `rewind` paiement revient au tour 1 du CPU ;
- Ace/Luffy graine 3, ouverture (`setup` ×6, `concede` ×2, `card-menu` 2 et 4, `tools`, `end-turn` ×2, `attack` ×4,
  `rewind` 1 et 3, `backs`, `attacked` T2 jusqu'au tour 3) : garder ou repiocher, concéder, attaquer ou passer au
  tour 3 (`end-turn` 1 contre `@long`) ;
- `trigger` T1 / T2 (`add_to_hand` / `reveal_trigger`, puis le tour 10 du CPU) ; `counter` T1 (contre au tour 4)
  contre la ligne de la politique ; `replace` appliquer / refuser ; `damage` T1 / T2 ; `pile` 1 / 2.

Les réponses sont donc **déclarables d'avance, branche par branche** : autant de suites que de branches après un
point, ou autant de parties de fixture.

**Un fait de `rewind`** : après un retour arrière, le CPU rejoue ses réponses sur des **rangs neufs** (`before + 1`…)
— sans incidence pour une suite déclarée, indexée par `policyPicks` que l'état recopie, et non par le rang.

### Les deux lectures, chiffrées — sans trancher

<a id="releve-deux-lectures"></a>

| | **A — la fixture porte sa déclaration, le serveur e2e la rattache** | **B — le hasard reprend après le point** |
|---|---|---|
| Ce qui se joue après le point | exactement la partie déclarée : les 28 CPU-affirmation et les 21 en passant gardent leurs réponses ; les 22 tirages reçoivent leurs mélanges déclarés | une graine tire les réponses du CPU et les mélanges dès le point : les 72 « rien » ne bougent pas, les 21 en passant non plus (l'affirmation n'en dépend pas) ; les **28 CPU-affirmation** et les tirages qui affirment une carte précise (la repioche du CPU, graine 3) dépendent de nouveau de la graine et de la politique — le problème de l'ADR 0493, après le point |
| Au moteur | la déclaration, aujourd'hui tenue en mémoire par `OnePieceDeclaredGames` sous `APP_ENV=test`, doit être relue par un autre processus, sous `dev` : persistée (une table, une colonne, ou le fichier de fixture lu au chargement) et rattachée à la session rechargée ; la fabrique accepte alors un environnement de plus | une partie à graine `null` doit pouvoir **continuer à graine** : une graine portée par l'état à partir d'un rang (une clef ou une valeur de plus, donc une version 1.3 du contrat d'état), `Chance`/`PolicyChance` reprenant sur `draws`/`policyPicks` qu'il porte déjà ; l'invariant « `seed: null` ⇔ tirages déclarés » s'écrit autrement |
| À l'outil | il enregistre la déclaration avec la partie ; une suite par branche (plus haut) — ou une partie de fixture par branche ; le chargement la rattache au processus du serveur e2e | il enregistre la partie déclarée jusqu'au dernier point, puis la graine de reprise ; les 28 retrouvent leur rang par contenu ou s'assurent d'une graine (une recherche, ce que l'ADR 0493 voulait éviter) |
| Réponse 2 de l'ADR 0495 (« déclarée pour toujours ») | tenue | **retournée** : après le point, la partie n'est plus déclarée |
| Réponse 3 (« `test` seul ») | **retournée ou contournée** : le serveur e2e tourne en `dev` ; soit la fabrique s'ouvre à un environnement e2e, soit le serveur e2e passe en `test` (ce que le stockage de session `mock_file` empêche aujourd'hui) | tenue : aucune déclaration n'est lue hors de l'outil |
| Ce qui reste refusé `undeclared` | rien, si chaque branche est déclarée jusqu'à la fin de son scénario — y compris les réponses que la page demande en passant | rien |

Les deux lectures demandent un changement du moteur One Piece ; la fiche dit qu'aucune ligne du moteur ne s'écrit pour
servir un test et que l'agent s'arrête en nommant ce qui manque — c'est ce que ce tableau fait.

### Ce qui n'a pas été vérifié

<a id="releve-non-verifie"></a>

- Aucun scénario joué, aucune partie déclarée servie à un navigateur : le compte est une lecture.
- Le `422` en console (déduit du comportement de Chromium sur une réponse en erreur), et ce que la page fait du refus
  au-delà de l'arrêt de sa boucle.
- Les 15 « à vérifier », chacun tranchable par une lecture de son rang (`?sequence=`) sur une partie jouée.
- Que les deux plateaux de la nulle (`idle`) et les parties à graine se rejouent en partie déclarée aux mêmes points.
- La taille d'une partie de fixture dans le dépôt (tous ses rangs, ou ses points seuls) : livrable 3, non commencé.

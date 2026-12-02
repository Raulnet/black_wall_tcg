# Task 242 — Les scénarios e2e partent d'un snapshot enregistré en fixture

**Cadrée le 2026-12-02**, sur la décision de Raulnet du même jour ([ADR 0492](../adr/0492-un-scenario-e2e-part-d-un-snapshot-enregistre-en-fixture-cree-par-une-partie-reelle-il-ne-rejoue-pas-la-partie.md)) : « le test ne devrais pas à avoir besoin de rejouer toute la partie pour tester une action au tour 10 […] Le snapshot doit être créer via une Partie et sauvegarder en Fixture pour être charger au debut des test. » **Task d'OUTILLAGE de test**, affectée à `opus-moteur` en worktree, en deux tranches : le mécanisme et un pilote d'abord, **puis l'agent s'arrête et rend la mesure**. **Elle dépend de la [E5/5.4](one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md)** ([ADR 0493](../adr/0493-une-partie-one-piece-se-cree-sous-une-graine-nulle-avec-des-pioches-declarees-pour-les-fixtures-des-tests.md)) : la partie qui produit une fixture se crée sous une graine nulle, ses pioches et ses réponses déclarées — elle est écrite pour atteindre la position voulue, pas cherchée parmi des graines.

**Statut : livrée** — la [tranche 1](#tranche-1-livree) et la [tranche 2](#tranche-2-livree) le 2026-12-02 ; un
fichier et un scénario sont laissés tels quels ([`#laisses-tels-quels`](#laisses-tels-quels)), six questions restent
([`#questions`](#questions)).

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

### Tranche 2 — tous les scénarios

**Cadrée le 2026-12-02** sur la mesure de la tranche 1 ([`#mesures`](#mesures)) et les ADR [0499](../adr/0499-l-e2e-one-piece-ne-joue-qu-une-partie-en-entier-tout-le-reste-part-d-un-snapshot.md), [0500](../adr/0500-la-partie-e2e-jouee-en-entier-part-d-une-graine-dediee-du-mulligan-a-la-victoire-son-nombre-de-tours-borne.md), [0501](../adr/0501-la-partie-e2e-entiere-deux-sieges-cpu-deux-decks-definis-une-graine-moins-de-quinze-tours-par-joueur.md) et [0508](../adr/0508-task-242-un-point-une-session-la-porte-par-le-nom-de-la-base-la-regeneration-a-la-main-la-tranche-2-d-un-coup.md) : en une task.

8. **Les 37 autres fichiers passent aux fixtures**, sur [la carte](#carte), `session-onepiece-trigger-ranks` d'abord (il borne la durée de la suite). Aucune affirmation retirée ; un scénario qui commence à la mise en place ou au tour 1 part d'une fixture d'ouverture.
9. **Une seule partie jouée en entier** : un scénario oppose deux sièges CPU sur deux decks définis et une graine entière dédiée, du mulligan à la victoire ; il n'affirme pas le déroulement, il affirme que la partie se termine en moins de quinze tours par joueur, et il rougit sans boucler quand elle ne finit pas. Aucun autre scénario ne rejoue sa partie.
10. **Ce qui n'a plus de siège humain dans la partie entière reste couvert** par des scénarios partis d'une fixture d'ouverture : la création d'une session par le formulaire, le choix premier ou second, le mulligan à la main, l'écran de fin. Un scénario dont l'objet ne peut pas partir d'une fixture est nommé, avec sa raison, et laissé à Raulnet.
11. **La mesure** : la durée de `make js-e2e-onepiece` à quatre workers avant et après, la somme des tests, la durée de `make db-e2e` et de `make e2e-fixtures`, la taille des fixtures, le nombre de parties.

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

## Tranche 1 — livrée

<a id="tranche-1-livree"></a>

Livrée le 2026-12-02 sur `3561e39c`, branche `task-242-t1`, par `opus-moteur` en worktree. Le Core porte l'outil et le
chargement sans nommer de jeu ; One Piece porte sa porte de copie ; les scénarios portent leurs parties.

| Livrable | Ce qui le tient |
|---|---|
| 1 — le relevé | [plus haut](#releve), commité avant le code |
| 2 — l'outil qui crée une fixture | `app:e2e:fixture:record` (`src/Command/RecordE2eFixturesCommand.php`, `src/Core/Session/Fixture/E2eFixtureRecorder.php#enregistrer`), `make e2e-fixtures [SLUG=…]` |
| 3 — le chargement et le retour au point | `app:e2e:fixture:load` (`E2eFixtureLoader#charger`) dans `make db-e2e`, la porte `OnePieceE2eFixtures::copy()` (`#porte-de-copie`), `tests/js/e2e/_fixture.js` (`backTo`, `rewind`) |
| 4 — le garde de relecture | `tests/Plugin/OnePieceCardGame/Service/GameSetup/OnePieceE2eFixturesTest.php#garde-de-relecture`, `tests/Core/Session/Fixture/E2eFixtureFileTest.php` |
| 5 — la régénération | `make e2e-fixtures` : rejoue chaque déclaration, s'arrête sur le premier point qui ne tient plus et laisse le fichier intact |
| 6 — le pilote | `session-onepiece-values` (5 scénarios), `session-onepiece-battle-effect` (10), les scénarios 2 et 3 de `session-onepiece-idle` ; le staging One Piece est sorti de `make db-e2e` |
| 7 — la mesure et l'arrêt | [Mesures](#mesures), [la carte](#carte) |

### Une partie de fixture

<a id="partie-de-fixture"></a>

**Un fichier par partie, `tests/js/e2e/fixtures/{slug}.json`** (`E2eFixtureFile#fichier`), en deux moitiés :

- **la définition** : le jeu (`game`), les listes (`decks`, par nom), les sièges (`seats`, l'humain par son compte
  `player`), la `declaration` (opaque au Core : tirages et réponses du siège CPU, E5/5.4), les gestes du siège humain
  (`acts`, une suite de `[siège, identifiant]` rejouée par `GameSessionPlayService::apply()`), les **points nommés**
  (`points` : `name`, `rank`, `seat`, `expect` affirmé sur la projection du rang, `then` sur celle du rang suivant — le
  rang que la page jouera) et `harvestedFrom` ;
- **l'enregistrement**, écrit par l'outil seul : `record.provenance` (révision du dépôt, date, versions du contrat
  d'état, dernier rang joué, pourquoi la partie s'est arrêtée), `record.points` (l'état de chaque point, sa version,
  son tour, sa phase), `record.sizes` (les deux formes, mesurées), et `fingerprint`, l'empreinte SHA-256 de tout le
  reste.

**La partie se joue jusqu'au bout de sa déclaration** : `advance()` tant qu'un pas revient, le geste humain suivant
sinon ; après le dernier geste, le premier pas que la déclaration ne couvre plus (`undeclared`) termine
l'enregistrement et est noté dans `provenance.end`. Un refus avant le dernier geste est un défaut de la définition. Les
points sont affirmés sur la partie rejouée : un point qui ne tient plus arrête la commande, rien n'est réécrit.

**D'où viennent les seize déclarations** : chacune est **relevée** sur la partie à graine que l'ancien scénario jouait
par les routes, par `tools/e2e/onepiece/declaration-from-session.php` (PDO, aucune écriture) — l'ordre de chaque deck
après son mélange, le siège interrogé, chaque repioche, les réponses du CPU (`session_decisions.detail.answers`) et les
gestes du joueur. Un ordre déclaré nomme des numéros et le moteur prend la première copie restante : deux copies d'une
carte peuvent changer d'identité, et le script rejoue ce choix pour renommer les identités des réponses. Rejouées
déclarées, les seize parties atteignent le même dernier rang que leur partie à graine (à un rang près, le pas imposé
que la page n'avait pas encore demandé) et tous leurs points tiennent. `harvestedFrom` nomme la session et la graine.

### Charger, et revenir au point

<a id="charger-et-revenir"></a>

`make db-e2e` lance `app:e2e:fixture:load --copies=$(E2E_FIXTURE_COPIES)` (= `WORKERS`, 4) après `app:e2e:stage` :
**chaque point nommé de chaque fixture est recopié une fois par worker**, par la porte du plugin, comme le rang 0 d'une
session neuve, sa déclaration avec lui ; `var/e2e-fixtures.json` dit `{slug: {points: {nom: {sessions, sequence, rank}}}}`.
Un scénario prend la session de **son** worker (`test.info().parallelIndex`), y revient par
`POST /api/sessions/{id}/rollback` **avant** d'ouvrir la page (`409 ALREADY_AT_TARGET` = déjà au point, toléré là
seul), puis la page joue : les réponses du CPU et les tirages sont ceux de la déclaration, que `draws` et
`policyPicks` de l'état reprennent au point (E5/5.6). Rien n'est rejoué au chargement : 17 points × 4 copies = 68
sessions écrites en quelques secondes.

**Un point, une session** (`E2eFixtureCopy#un-point-une-session`) — c'est l'[écart 1](#ecarts) : le journal One Piece
remonte les rangs et suit `rolled_back_from` vers le rang recopié (`OnePieceJournal::walk()`), qui doit exister dans la
session. Rangés à la suite dans une seule session, les points devraient soit porter tous les rangs qui les précèdent,
soit prétendre recopier un rang qu'ils ne recopient pas ; posé en rang 0, un point ouvre sa session (pas `origin`, journal
vide au point) et son rang dans la partie enregistrée reste dans le fichier et le manifeste. Deux scénarios d'un même
point partagent sa session et y reviennent chacun ; deux points d'une même partie (`onepiece-battle-kaido-robin` :
`blockPower` au rang 151, `attackMine` au rang 160) partagent la déclaration.

**La porte de copie, réservée à l'e2e** (ADR 0505) : `OnePieceE2eFixtures::copy()` refuse toute base dont le nom ne
finit pas par `_e2e` — l'e2e tourne en `dev` comme le développement (le stockage de session `mock_file` de `when@test`
ferait perdre sa connexion au navigateur), et **la seule chose qui le distingue aujourd'hui est sa base**,
`black_wall_tcg_e2e`. Le garde PHP le tient dans l'environnement `test` (base `…_test`). C'est une lecture, l'autre
étant un environnement à part : [question 1](#questions).

**La création reste sous `APP_ENV=test`** (ADR 0495, 0498) : `make e2e-fixtures` reconstruit une base à elle,
`black_wall_tcg_fixture` (`…_fixture_test` par le suffixe de `when@test`) — celle des tests PHP n'a ni le corpus One
Piece ni ses listes, et ses tests créent le jeu eux-mêmes — puis rejoue les définitions.

### Le garde de relecture, et ce que coûte une montée du contrat d'état

<a id="garde"></a>

Sans jouer une partie, `OnePieceE2eFixturesTest` tient : l'empreinte de chaque fixture (retouchée à la main, elle
rougit en nommant `make e2e-fixtures SLUG=…`, et `app:e2e:fixture:load` la refuse avant toute écriture) ; chaque point
relu par `GameStateVersion::read()` sous le contrat courant, chacun de ses numéros au corpus suivi, et projeté pour les
deux sièges par `GameSessionPlayService::project()` ; la porte refusée hors de la base de l'e2e.

**Une montée du contrat d'état coûte une régénération**, pas une migration : `make e2e-fixtures` rejoue les seize
déclarations sous le moteur courant en 47,4 s (base comprise) et réaffirme chaque point. Migrer un état enregistré
reviendrait à écrire un état que le moteur n'a pas produit. **Le garde proposé est l'empreinte** (une lecture, moins
d'une seconde) ; la relecture par rejeu est `make e2e-fixtures` elle-même, 47 s, et elle seule dit qu'un changement du
moteur ou du CPU a déplacé une position — la question de la lancer en garde (avant merge, ou à chaque task moteur) est
la [question 3](#questions).

### Le pilote

<a id="pilote"></a>

- **`session-onepiece-values`** : `survey()` et la seconde partie conduite jusqu'au rang d'avant disparaissent ; chaque
  scénario revient au `point` de sa fixture et la page joue le rang affirmé, le premier après le point qui sert `at`.
  `reach()` attend la retombée (`ends`) jouée par la page ; si la page s'arrête sur une demande au joueur, la politique
  conduit par les routes jusqu'à elle, puis **revient au rang d'avant** (`rewind`) et la page rouverte la joue — un
  retour arrière dans la partie au lieu d'une seconde partie.
- **`session-onepiece-battle-effect`** : chaque sous-cas revient à son point (le nom du sous-cas) ; `mainTwoCards`, qui
  comparait le rang joué par la page à celui de la partie de relevé, joue d'abord le rang par les routes depuis le point,
  puis revient au point et le fait jouer à l'écran : la comparaison est gardée.
- **`session-onepiece-idle`**, scénarios 2 et 3 : les deux plateaux pré-montés sont devenus deux parties de fixture,
  relevées sur leurs sessions de staging ; `scenarios/onepiece-*.json` est retiré, `app:e2e:stage` ne monte plus que
  Riftbound, inchangé.
- **Aucune affirmation retirée** ; `retries: 0`. Le garde de la E6/4.38.1 (`e2e-onepiece-staged.test.js`) est remplacé
  par `tests/js/unit/e2e-onepiece-fixtures.test.js` : aucun plateau One Piece ne reste, chaque fixture a ses points, son
  enregistrement et un scénario qui la nomme, la copie suit le worker.

### Ce qui est vérifié sur le pilote, et non plus déduit

<a id="verifie"></a>

- **Un `422` traversé par la page rougit un scénario par la console** (déduit au [relevé](#releve-boucle), constaté) :
  la déclaration d'une copie de `onepiece-values-power` amputée de ses réponses CPU, la page ouverte au point envoie
  `/advance` (200, puis 422 `undeclared`) et la console reçoit « Failed to load resource: the server responded with a
  status of 422 (Unprocessable Content) », que le filtre des pilotes ne retire pas.
- **Les sept « à vérifier » des pilotes**, tranchés par le siège actif au point (`state.activeSeat`, lu sur la partie
  à graine, constaté) :

  | scénario | au point | catégorie |
  |---|---|---|
  | `values` coût −3 | tour 9, au joueur ; la retombée est l'`expire` de sa fin de tour, la page continue au tour du CPU | CPU-en-passant |
  | `values` `[Jouée]` annulés | tour 1, au joueur ; `findRank` conduit au tour 2 du CPU, la marque est lue sur un de ses rangs | CPU-en-passant |
  | `battle-effect` rest | tour 4, au CPU (il attaque) | CPU-en-passant |
  | `battle-effect` blockPower | tour 9, au CPU | CPU-en-passant |
  | `battle-effect` onKo | tour 8, au CPU : le K.O. vient de son attaque | CPU-en-passant |
  | `battle-effect` heldEnd | tour 6, au CPU ; la demande de l'effet au joueur, puis le combat levé | CPU-en-passant |
  | `battle-effect` damageResumed | tour 3, au joueur | rien |

  Aucun n'a rencontré de réponse hors déclaration : les dix-huit scénarios passent sans un `422`.

## Tranche 2 — livrée

<a id="tranche-2-livree"></a>

Livrée le 2026-12-02 sur `d8e30257`, branche `task-242-t2`, par `opus-moteur` en worktree (commits T5 à T13). Aucune
ligne sous `src/` : le Core et le moteur sont ceux de la tranche 1.

| Livrable | Ce qui le tient |
|---|---|
| 8 — les 37 fichiers aux fixtures | 36 fichiers convertis, 136 parties de fixture de plus (152 en tout, 154 points) ; `trigger-ranks` d’abord (T5), puis par lots (T6 à T13) ; `session-onepiece-rewind` et un scénario de `-journal` [laissés tels quels](#laisses-tels-quels) |
| 9 — une seule partie jouée en entier | [`session-onepiece-board`](#partie-entiere) ; `end-turn` ne joue plus de `@long` |
| 10 — ce qui n'a plus de siège humain | les fixtures d'ouverture de `setup` (premier ou second, mulligan à la main, au clavier, le tirage au CPU), de `card-menu` et `detail` (le mulligan), l'écran de fin d'`end-turn` (depuis le tour 13), `concede` ; `session-new-onepiece` (le formulaire) garde sa création, il ne joue aucune partie |
| 11 — la mesure | [`#mesures-tranche-2`](#mesures-tranche-2) |

### Comment chaque fixture a été relevée

<a id="releve-tranche-2"></a>

Comme en tranche 1, et sans exception : chaque fichier a d'abord été joué **tel qu'il était** (une passe, quatre
workers, 129 tests verts), une ligne temporaire notant, avant chaque page ouverte sur une session, la session et son
rang courant — le point. Chaque session à graine ainsi jouée a ensuite été **prolongée** par `POST /advance` jusqu'à
la demande suivante au joueur (la page, qui avance seule, ne trouve donc jamais une réponse CPU non déclarée), puis
relevée par `tools/e2e/onepiece/declaration-from-session.php`, ses points écrits avec le tour, le siège actif et la
demande que la projection du rang sert (`expect`), et le pas du rang suivant quand le point n'attend pas le joueur
(`then`), puis enregistrée par `app:e2e:fixture:record`. Aucun point ni aucune déclaration n'est écrit à la main. La
ligne temporaire et le script de prolongement ne sont pas commités.

**Le relevé coupe les gestes humains au dernier point** (T6, argument facultatif du script) : ceux d'après sont ceux
que le scénario joue lui-même, et un geste du tampon de paiement (E6/4.7) n'écrit ni rang ni décision, si bien qu'une
suite de gestes rejouée par les routes au-delà du point y bute (`activate` `koala-086-refusals`, `kaido-058`). Les
réponses du CPU sont toutes gardées.

**Une partie de fixture par scénario** (ADR 0505) : chaque scénario a la sienne, relevée sur sa propre partie à graine,
le point nommé du libellé qu'il donnait à sa partie ; deux points d'une même partie quand un scénario en ouvrait
deux (`don` `back` et `back-zone`, `sixth` `cpu` et `cpu-live` étant deux parties). La [carte](#carte) en déduisait
~66 en partageant les ouvertures : voir la [question 5](#questions).

### Ce que la conversion a changé dans les scénarios

<a id="conversion"></a>

- **La conduite par les routes disparaît** (`create`, `drive`, `survey`, leurs politiques) : le prédicat que la conduite
  cherchait est **affirmé sur le point servi** (`reached`), un rang fixé de la partie à graine (`CPU_COUNTER_RANK`,
  `WHEN_ATTACKING.opened`, `IDLE.rank`, `MINE.counter`, les `rank` de `don`, `moved`, `revealed`) devient le rang
  d'après le point, `from + 1`. Aucune affirmation n'est retirée ; trois sont ajoutées, qui disent que le point est la
  position cherchée (`trigger-ranks`, le rang affirmé suit le point ; `don` `back-zone`, le rang est le `DON!! −1` de la
  zone de Coût ; `attack` `character`, la demande `main` du tour 8).
- **Un paiement ne peut pas être un point** (`effect` `on-play` et `nothing`, `effect-text` `on-play`) : le jeu d'une
  carte ouvre le tampon de paiement sans écrire de rang. Le point est la demande `main` d'avant, et le scénario envoie
  par la route le seul geste qui ouvre le paiement (`toPayment`), comme la conduite le faisait.
- **Un rang se lit depuis le point repris** : une copie est rejouée par chaque scénario de son worker, et chaque
  retour au point ajoute un rang ; un numéro absolu (`setup` `'4'`, le refus « sequence 1, not 0 », `?sequence=0` ;
  `end-turn` compte les comparaisons servies depuis le rang 1) se lit depuis `from`. Constaté : ces quatre lectures
  rougissaient au second passage et seulement là.
- **Cinquante-quatre scénarios partent d'une fixture d'ouverture** (rang 0, la mise en place à jouer) : ceux qui ouvraient leur
  page à la création de la partie (`engage`, `damage`, `attacked`, `drag-don`, `journal`, `play`, `give-don`, `turn`,
  `skip`, `concede`, `arrange` ×2, `setup`, `tools`, `backs`, `idle` 1, `card-menu` ×2, `detail` 1, `end-turn` 1). Ils
  ne rejouent plus une partie à graine (leurs tirages et les réponses du CPU sont déclarés) mais leur page joue la
  même suite qu'avant, d'où un temps inchangé : la [question 4](#questions). `attack` (quatre gestes au tour 3) part de
  la demande `main` du tour 3 et ne rejoue plus la mise en place ni les tours 1 et 2.

### La partie jouée en entier

<a id="partie-entiere"></a>

**`session-onepiece-board`** (ADR 0499, 0500, 0501) : deux sièges CPU, les deux listes de démonstration (Ace contre
Luffy), la graine 4242 — celle que ce fichier jouait déjà —, de la mise en place (le mulligan de chaque CPU) à la
victoire, par `POST /advance`. Il garde ses trois lectures (l'origine, la fin de la mise en place, le milieu de partie)
et affirme ensuite que la partie se termine par une victoire **en moins de quinze tours par joueur** (tour 28 au plus,
les tours étant numérotés à la suite) ; la conduite s'arrête au premier état qui dépasse la borne et rougit, et elle
est elle-même bornée à 6 000 pas. **Constaté** : victoire du siège 0 au **tour 10** (cinq tours chacun), Vie adverse
épuisée, rang 170, le test entier en 1,8 à 2,1 min (108,0 à 126,0 s) dont ~97 s après le milieu de partie.

**Pourquoi `board` et non `end-turn @long`** : `board` était déjà le seul CPU contre CPU ; le prolonger jusqu'à la
victoire donne la partie de l'ADR 0501 sans un fichier de plus. **`end-turn @long`** (un humain contre le CPU, la
graine 3 jouée à l'écran jusqu'au bout, 7 à 8 min) rejouait une partie entière : son scénario part désormais du
point `long`, la demande `main` du **tour 13** du joueur, quatre tours avant la victoire de sa partie relevée (tour 17),
et garde toutes ses affirmations (une attaque par tour où elle est offerte, chaque comparaison servie jouée à l'écran,
les demandes posées à l'écran, la bannière et l'écran de fin) ; il perd son étiquette `@long` et `make js-e2e` le
joue. Constaté au relevé de la partie rejouée : 2 « End turn », 1 refus cliqué, 4 comparaisons pour 4 servies.

### Laissé tel quel

<a id="laisses-tels-quels"></a>

- **`session-onepiece-rewind`** (3 scénarios) : il **compte les points de reprise de sa session** (`.op-rewind__opt`,
  « 3 » au tour 3, « 2 » pendant un paiement) — un rang antérieur à son point. Converti puis rejoué au second passage
  sur une copie déjà rejouée, il en trouvait un de plus chaque fois (4 au lieu de 3, 3 au lieu de 2) : chaque retour au
  point en ajoute un. Il monte toujours sa partie à graine ; le garde JS l'admet nommément. C'est le cas que l'ADR 0508
  laisse à Raulnet (« un scénario ne lit pas le journal des rangs antérieurs à son point ») : [question 6](#questions).
- **`session-onepiece-journal` « rechargée après plusieurs tours »** (`pages`, 1 scénario sur 4) : il relit **tout le
  journal de sa session en remontant** jusqu'à `data-log-whole`. Converti, il passait sur une copie neuve et rougissait
  au second passage de `make js-e2e-onepiece`, sur une copie déjà rejouée (deux fois sur deux, `data-log-whole` absent
  après 20 s ; vert une fois rejoué seul). Il monte toujours sa partie à graine ; les trois autres scénarios du fichier
  partent de leur fixture. Même question 6.
- **`session-new-onepiece`** : il crée sa session par le formulaire et s'arrête à l'ouverture ; il ne joue aucune partie.

## Mesures

<a id="mesures"></a>

Rejouées dans le worktree, pile Docker `t242` (`compose.worktree.yaml` non suivi, par `COMPOSE_FILE`, aucun port
publié) ; worktree neuf : `make vendor-install`, `make ast-generate`, `riftbound:index:build`,
`make onepiece-ast-generate`, `make db-test`, `riftbound:effects:coverage`, `make js-install`, `make db-e2e`. Machine
de 16 cœurs, une autre session au travail sur la machine. « Avant » est le code de `3561e39c`, « après » celui de cette
tranche.

**Les deux fichiers seuls** (`make js-e2e ARGS=e2e/session-onepiece-….spec.js`, en série, un worker, port 8001) :

| fichier | avant | après | écart |
|---|---|---|---|
| `session-onepiece-values` (5 scénarios) | 449,2 s (7,5 min) | 94,6 s (1,6 min) | −354,6 s, ÷ 4,7 |
| `session-onepiece-battle-effect` (10) | 946,0 s (15,7 min) | 75,0 s (1,2 min) | −871,0 s, ÷ 12,6 |
| `session-onepiece-idle` (3, dont 2 passés aux fixtures) | 80,5 s | 78,3 s | −2,2 s (le scénario 1, 56 s, joue toujours depuis l'ouverture) |

Les trois fichiers ensemble, passages 2 à 5 : 217,3 · 218,4 · 217,9 · 218,6 s, 19 verts chacun.

**Dans `make js-e2e-onepiece`** (quatre workers, port 8002) — somme des durées des tests de chaque fichier, et mur du
passage :

| | avant (1 passage) | après, passage 1 | après, passage 2 |
|---|---|---|---|
| `session-onepiece-values` | 429,9 s (7,2 min) | 87,3 s (1,5 min) | 83,3 s (1,4 min) |
| `session-onepiece-battle-effect` | 1 740,2 s (29,0 min) | 74,4 s (1,2 min) | 74,7 s (1,2 min) |
| `session-onepiece-idle` | 78,8 s | 79,4 s | 79,5 s |
| tous les tests, sommés | 163,2 min | 134,8 min | 136,8 min |
| verts / scénarios | 159 / 159 | 159 / 159 | 159 / 159 |
| mur | **45,1 min** (2 708 s) | **34,5 min** (2 070 s) | **34,9 min** (2 099 s) |
| charge (début → fin) | 0,87 → 1,20 | 1,81 → 3,91 | 3,91 → 3,32 (la suite PHP `engine` tournait) |

« Avant » se joue sur le worktree, les trois fichiers de `3561e39c` remis en place et leurs deux plateaux pré-montés
remontés par `make e2e-stage`, puis rendus. **Le mur ne descend que de 10,6 min pour 28,4 min de tests en moins** : il
est désormais borné par `session-onepiece-trigger-ranks`, 41 à 44 min de tests à lui seul (contre 7 à 8 pour
`end-turn`, le suivant), et `battle-effect`, qui jouait ses dix tests en parallèle sur les quatre workers, n'y prend plus
que 1,2 min.

**`make db-e2e`** : 177,8 s avant (worktree neuf, premier passage, cache froid), 154,2 et 156,1 s après (cache chaud) —
l'écart n'est pas à machine égale ; ce qui a changé dans la cible est connu : le staging One Piece retiré (2 parties,
17 et 23 pas) et `app:e2e:fixture:load` ajouté (68 sessions recopiées, rien de joué).

**`make e2e-fixtures`** (les seize parties, base comprise) : 47,4 s.

**La taille des fixtures dans le dépôt** (`record.sizes`, mesurée par l'outil sur chaque partie rejouée) :

| forme | 16 parties, 17 points |
|---|---|
| les points nommés seuls (la forme livrée), les fichiers entiers | **699 946 octets** (36 à 77 Ko par fichier, dont ~26 Ko par point) |
| tous les rangs jusqu'au dernier joué, et leurs lignes de journal | **50 709 165 octets** (0,47 à 6,08 Mo par partie) |

**Les gardes** :

| garde | résultat |
|---|---|
| le pilote seul, cinq fois de suite | **vert 5/5** : passage 1 fichier par fichier (6 + 11 + 4), passages 2 à 5 les trois fichiers ensemble, 19 verts chacun |
| le pilote dans `make js-e2e-onepiece`, deux fois | **vert 2/2** : 159/159 chaque passage, dont les 18 du pilote |
| l'ordre mélangé | **vert** : les dix-huit scénarios un par un, dix-sept invocations dans l'ordre `battle-effect:420, values:440, idle:223, battle-effect:361, values:342, battle-effect:456, idle:205, values:395, battle-effect:383, battle-effect:334, values:416, battle-effect:430, idle:162, battle-effect:350, values:372, battle-effect:445, battle-effect:370` — `blockPower` (361) avant `attackMine` (350), sur la même partie ; chacun revient à son point sur des sessions laissées par les passages d'avant |
| une fixture changée à la main | **rouge** : un `turn` de `onepiece-values-power` passé de 3 à 4, `OnePieceE2eFixturesTest` rend deux erreurs « Fixture « onepiece-values-power » : son empreinte ne correspond plus à son contenu (retouchée à la main ?) — régénérer par `make e2e-fixtures SLUG=onepiece-values-power` » ; le fichier rendu, vert |
| `make test ARGS="…OnePieceE2eFixturesTest.php tests/Core/Session/Fixture"` | vert, 8 tests, 79 assertions |
| `make test SUITE=engine` | vert, 4 959 tests, 101 070 assertions (45 min 21 s) |
| `make test SUITE=core` | 3 684 tests, **1 échec, étranger et connu** : `NoStaticDataTest` → `OnePieceDerivedValuesTest.php:28` ; 3 PHPUnit Notices, déjà là au premier passage, hors des fichiers de la tranche. Un premier passage avait rendu deux échecs de plus, de cette tranche (`DraftGuardTest`, `OnePieceDeclaredGamesTest`), corrigés en T3 |
| `make js` | vert, 763 tests (le nouveau garde compris) |
| `make stan` | vert, aucune erreur ; `phpstan-baseline.neon` inchangé |
| `make cs-check` | vert, 0 fichier sur 3 133 |
| `make test-suites-check` | vert : engine 4 959, cardast 509, deck 853, core 3 684, somme 10 005 |
| `make docs-check` | vert : contexte ok, 4 364 ancres, 0 cassée, `INDEX.md` à jour |

### Tranche 2

<a id="mesures-tranche-2"></a>

Rejouées dans le worktree, pile Docker `t242b` (`compose.worktree.yaml` non suivi, par `COMPOSE_FILE`, aucun port
publié), préparée comme en tranche 1. Machine de 16 cœurs, une autre session au travail : charge 2,5 à 10,6 pendant
les passages (`uptime` noté à chaque passage), donc les murs ne sont pas à machine égale. « Avant » est le code de
`d8e30257`, joué une fois (les 38 autres fichiers ensemble, puis `trigger-ranks` seul), « après » celui de `4307ede2`.

**`make js-e2e-onepiece`, quatre workers, la suite entière** :

| | avant (tranche 1, `#mesures`) | après, passage 3 | après, passage 4 |
|---|---|---|---|
| mur | 34,5 / 34,9 min | **15,1 min** (907,8 s) | **14,9 min** (892,9 s) |
| tous les tests, sommés | 134,8 / 136,8 min | **57,1 min** (3 426,8 s) | **56,1 min** (3 365,2 s) |
| verts / scénarios | 159 / 159 | 158 / 158 | 158 / 158 |
| charge (début → fin) | — | 5,8 → 7,5 | 7,5 → ~10 |

Le compte des scénarios est 158 hors `auth.setup.js` (159 avec, comme la tranche 1 le comptait). Deux passages
précédents, avant que `journal` « pages » ne soit laissé tel quel (T13) : 14,5 min et 15,6 min de mur, 54,3 et 58,6 min
sommées, 158/158 puis 157/158 (`journal` « pages », au second passage).

**`trigger-ranks` seul**, quatre workers (T5) : avant 11,5 min de mur et 2 467,7 s sommées ; après 36,0 et 37,2 s de
mur, 107,2 et 110,0 s sommées.

**Fichier par fichier** — somme des durées de ses tests, quatre workers, en secondes ; « avant » : les 38 fichiers joués
ensemble et `trigger-ranks` seul, le code de `d8e30257` :

| fichier | avant | après, passage 3 | après, passage 4 |
|---|---|---|---|
| `trigger-ranks` | 2 467,7 | 111,2 | 106,1 |
| `end-turn` | 439,6 | 139,2 | 131,7 |
| `don` | 285,0 | 35,9 | 32,7 |
| `attack` | 280,6 | 50,4 | 52,7 |
| `request` | 280,5 | 31,1 | 31,2 |
| `engage` | 271,2 | 280,8 | 270,7 |
| `damage` | 252,0 | 264,0 | 246,0 |
| `attacked` | 240,0 | 228,0 | 228,0 |
| `moved` | 211,4 | 62,7 | 59,4 |
| `drag-don` | 198,5 | 199,3 | 192,9 |
| `journal` | 190,1 | 192,1 | 188,4 |
| `play` | 189,4 | 185,4 | 186,2 |
| `counter` | 183,2 | 27,6 | 27,6 |
| `sixth` | 176,3 | 22,9 | 23,7 |
| `setup` | 174,8 | 171,5 | 169,4 |
| `trigger` | 152,6 | 61,7 | 59,8 |
| `rewind` (laissé tel quel) | 144,2 | 146,2 | 146,0 |
| `unseen` | 143,9 | 19,6 | 18,3 |
| `give-don` | 134,7 | 141,2 | 137,1 |
| `turn` | 118,0 | 117,0 | 117,0 |
| `card-menu` | 116,9 | 38,4 | 37,1 |
| `effect` | 112,6 | 28,4 | 28,1 |
| `event` | 105,7 | 31,5 | 30,6 |
| `pile` | 102,1 | 21,8 | 22,2 |
| `skip` | 100,7 | 97,7 | 96,2 |
| `activate` | 91,7 | 42,4 | 46,9 |
| `replace` | 91,1 | 9,6 | 9,1 |
| `concede` | 90,3 | 77,0 | 77,9 |
| `idle` | 79,6 | 81,1 | 80,7 |
| `detail` | 75,3 | 25,3 | 22,3 |
| `look` | 73,5 | 12,9 | 12,1 |
| `stage` | 70,5 | 32,9 | 34,1 |
| `effect-text` | 67,9 | 12,1 | 10,6 |
| `arrange` | 67,1 | 61,1 | 63,2 |
| `revealed` | 54,5 | 27,6 | 26,1 |
| `backs` | 48,8 | 45,4 | 46,2 |
| `board` (la partie entière) | 37,6 | 126,0 | 114,0 |
| `tools` | 6,1 | 5,0 | 5,6 |
| `session-new-onepiece` | 3,9 | 4,7 | 7,3 |
| **ces 39 fichiers** | **7 929,6** | **3 268,7** | **3 195,2** |

Le mur reste borné par les fichiers partis de l'ouverture : `engage` (~4,6 min à lui seul), `damage`, `attacked`,
`drag-don`, `journal`, `play` jouent leurs tours à l'écran comme avant ([question 4](#questions)).

**`make db-e2e`** : 179,7 s (premier passage de la tranche 2, 156 parties de fixture), 226,0 s (152 parties, charge
5,8 à 9,7) ; 2 167 lignes au manifeste `var/e2e-fixtures.json`. Ce que la cible fait de plus que la tranche 1 :
`app:e2e:fixture:load` recopie 154 points × 4 copies = 616 sessions, rien de joué.

**`make e2e-fixtures`** (base comprise) : 171,1 s pour 48 parties, 321,7 s pour 82, 341,0 s pour 95, 385,5 s pour 156 ;
chaque rejeu sans autre écart que `revision`, `date` et `fingerprint` (comparé fichier par fichier, ces trois clefs
retirées).

**Les fixtures dans le dépôt** : 152 parties, 154 points, **5 934 239 octets** (5,9 Mo, de 35 à 77 Ko par fichier) ;
la forme « tous les rangs » en ferait 211 312 381 (211 Mo, `record.sizes.allRanks` sommé).

**Les gardes de la tranche 2** :

| garde | résultat |
|---|---|
| chaque lot seul, deux fois | vert deux fois par lot (T5 à T13) ; au second passage, `setup` ×2, `end-turn` « fin de partie », `rewind` ×2 et `journal` « pages » ont rougi sur des copies déjà rejouées, puis ont été corrigés (lecture relative) ou laissés tels quels — chaque lot rejoué ensuite deux fois, vert |
| `make js-e2e-onepiece`, deux fois | **vert 2/2** : 158/158 chaque passage (passages 3 et 4 ci-dessus) |
| `make e2e-fixtures` rejoué après chaque lot | sans autre écart que `revision`, `date`, `fingerprint`, à chaque fois ; le dernier : 152 parties, 401,0 s |
| une fixture changée à la main | **rouge** : un `turnNumber` d'`onepiece-request-sanji` passé à 99, `OnePieceE2eFixturesTest` rend deux erreurs « Fixture « onepiece-request-sanji » : son empreinte ne correspond plus à son contenu (retouchée à la main ?) — régénérer par `make e2e-fixtures SLUG=onepiece-request-sanji` » ; le fichier rendu, vert |
| `make test ARGS=tests/Plugin/OnePieceCardGame/Service/GameSetup` | vert, 315 tests, 65 757 assertions |
| `make test ARGS=tests/Core/Session/Fixture` | vert, 4 tests, 7 assertions |
| `make test SUITE=core` | vert, 3 700 tests, 179 676 assertions, 3 PHPUnit Notices (déjà là en tranche 1) ; 6 min 15 s. L'échec étranger de la tranche 1 (`NoStaticDataTest`) n'y est plus |
| `make js` | vert, 764 tests (le garde « une seule partie jouée en entier » compris) |
| `make stan` | vert, aucune erreur ; `phpstan-baseline.neon` inchangé |
| `make cs-check` | vert, 0 fichier sur 3 163 (un premier passage avait relevé la signature du garde de relecture, corrigée) |
| `make test-suites-check` | vert : core 3 700, somme 10 032 — inchangé, `CLAUDE.md` n'a rien à suivre |
| `make docs-check` | vert : 4 374 ancres, 0 cassée, `INDEX.md` à jour |
| `make test` entier, `make js-e2e-full` | **non joués** |

## La carte des parties de fixture

<a id="carte"></a>

**La règle qui la cadre** (ADR 0499, 0500, 0501, 0505) : l'e2e ne joue qu'**une** partie en entier — deux sièges CPU,
deux listes définies, une graine entière dédiée, du mulligan à la victoire, moins de quinze tours par joueur, la borne
étant une sécurité ; tout autre scénario part d'un point d'une partie de fixture ; **une partie porte une suite** : deux
scénarios qui reviennent au même point et y attendent ensuite des réponses du CPU différentes demandent deux parties.
Deux scénarios qui n'attendent **rien** du CPU après leur point partagent la partie, quels que soient leurs gestes.

**Ce qu'elle est** : une proposition **déduite du [relevé](#releve-compte)** et de la mesure du pilote, aucun des 37
fichiers n'ayant été rejoué ; chaque partie se relèvera, comme celles du pilote, sur la partie à graine que son fichier
joue aujourd'hui, et chaque point s'affirmera à l'enregistrement.

| fichier | scén. | parties de fixture proposées, et leurs points | scénarios qui y reviennent |
|---|---|---|---|
| `drag-don`, `engage`, `arrange`, `give-don`, `play`, `journal`, `turn`, `skip` (Ace contre Luffy, graine 7) | 5 + 6 + 3 + 3 + 4 + 4 + 3 + 3 | **`ace-luffy-7-main-t2`**, point `main` du tour 2 au joueur ; **`…-fin-t2`** (le joueur finit son tour, le tour 3 du CPU), **`…-don-1`** et **`…-don-2`** (une ou deux DON!! données puis la fin du tour), **`…-tour1-cpu`** (le retour au tour 1 du CPU pendant un paiement) | les 22 « rien » du groupe au premier point ; `journal` « ↓ N new », `skip` « saut au bouton », `play` T4 au deuxième ; `turn` 3 et `give-don` T1 aux troisième et quatrième ; `rewind` paiement au cinquième — **5 parties** |
| `setup`, `card-menu`, `tools`, `concede`, `end-turn`, `attack`, `rewind`, `backs`, `attacked` (Ace contre Luffy, graine 3) | 9 + 4 + 1 + 2 + 2 + 5 + 3 + 1 + 3 | **`ace-luffy-3-ouverture`**, points `first_or_second` au joueur et `mulligan` au joueur ; une partie par réponse du CPU affirmée ensuite : **`…-garder`** et **`…-repiocher`** (la repioche du CPU), **`…-cpu-premier`** (le tirage désigne le CPU, son tour 1), **`…-attaque-t3`** (point `main` du tour 3 : l'attaque Leader contre Leader, son Blocage et son Contre), **`…-fin-t1`** (`end-turn` 1 : le tour du CPU) | `card-menu` ×2, `tools`, les trois mulligans mesurés de `setup` et `concede` 1 aux points d'ouverture ; `attack` clic, glisser et clavier (un même geste, une même suite) au point du tour 3 ; `backs`, `attacked` T2, `rewind` 1 et 3 à leurs branches — **6 parties** ; `attack` Personnage contre Personnage (graine 7, tour 8) : **1 partie** de plus |
| `trigger-ranks` | 14 | une partie par paire de listes et par branche : les 5 « rien » sur 2 parties, chacun des 5 CPU (affirmation ou en passant) et des 4 « à vérifier » sur la sienne | ≤ 11 parties |
| `request` | 7 | les 5 « rien » sur une partie (point par scénario), OP18-014 « Choose nothing » et le remplacement d'OP17-095 sur une chacun | 3 |
| `activate`, `event`, `counter`, `stage`, `unseen`, `moved`, `effect`, `detail`, `effect-text`, `sixth`, `look`, `pile`, `replace`, `don`, `trigger`, `damage`, `idle` (le scénario 1), `revealed` | 5 + 4 + 3 + 4 + 4 + 6 + 4 + 4 + 2 + 2 + 2 + 2 + 2 + 4 + 4 + 3 + 1 + 1 | une partie par fichier pour ses « rien », plus une par scénario qui attend ensuite une réponse du CPU différente (`trigger` T1/T2 et T3/T4, `counter` T1, `replace` appliquer/refuser, `damage` T1/T2/T3, `pile` 1/2, `moved` ×3, `effect` `[En attaquant]`, `event` T3, `sixth`, `unseen` EB05-010, `don` T4, `revealed`, `idle` 1) | ≈ 40 parties |
| `board` | 1 | **la partie entière** de l'ADR 0501, ou sa voisine (voir plus bas) | — |
| `session-new-onepiece` | 1 | aucune : la session se crée **par le formulaire** | — |

**Le compte** : ≈ 66 parties de fixture pour les 37 fichiers (5 + 7 + ≤ 11 + 3 + ≈ 40) ; à 4 copies par point, ~300
sessions recopiées par `make db-e2e`, quelques secondes ; à ~40 Ko par partie, ~2,5 Mo dans le dépôt. La forme « tous
les rangs » en coûterait ~200 Mo.

**La partie entière** : aucun scénario d'aujourd'hui ne la joue telle que l'ADR 0501 la fixe. Le plus proche est
**`session-onepiece-end-turn` `@long`** — une partie jouée jusqu'au bout (graine 3, Ace contre Luffy), mais un humain
contre un CPU, sans borne de tours ; **`session-onepiece-board`** est le seul CPU contre CPU, mais il s'arrête après
cinq tours. La partie entière de la tranche 2 est `board` prolongé jusqu'à la victoire, sa graine choisie dans la borne.

**Ce qui sortirait de l'e2e si la partie entière n'a plus de siège humain, et ce qui le couvrirait** :

| ce qui ne se jouerait plus à l'écran | aujourd'hui dans | la fixture qui le couvrirait |
|---|---|---|
| la création d'une session par le formulaire | `session-new-onepiece` | aucune : un scénario qui crée la session et s'arrête à l'ouverture, sans la jouer — il ne joue pas une partie en entier, la règle de l'ADR 0499 n'en est pas touchée |
| le choix « premier ou second » par le joueur | `setup` (« au clavier », le choix du joueur) | `ace-luffy-3-ouverture`, point `first_or_second` au joueur |
| le mulligan joué à la main (garder, repiocher) | `setup`, `card-menu`, `concede` 1, `backs` | `ace-luffy-3-ouverture`, point `mulligan` au joueur ; ses branches `…-garder` et `…-repiocher` pour la repioche du CPU qui suit |
| l'écran de fin d'une victoire ou d'une défaite du joueur | `end-turn` `@long`, `concede` | une partie de fixture dont le point est le rang d'avant le dernier coup (le Dégât qui vide la Vie), et `concede` depuis un point quelconque |

### La carte relevée

<a id="carte-relevee"></a>

La tranche 2 a suivi la règle de la carte (une partie par suite déclarée) sans en suivre le regroupement : **une partie
par scénario**, relevée sur la partie à graine du scénario lui-même — 136 parties pour 36 fichiers, 152 en tout avec
celles de la tranche 1, 154 points. Ce que la carte déduisait et que le relevé a corrigé :

| la carte disait | le relevé a constaté |
|---|---|
| la graine 7 et la graine 3 partagent un point `main` du tour 2 (ou l'ouverture) entre huit et neuf fichiers | chaque fichier nomme ses sièges (`${TAG}op-{fichier} …`) et plusieurs affirment une ligne de journal qui les contient : un point partagé entre fichiers changerait ces noms ; à l'intérieur d'un fichier, deux scénarios d'une même ouverture jouent des gestes différents, donc deux suites (ADR 0505) |
| la plupart des scénarios « rien » partent d'un point avancé | 54 scénarios ouvraient leur page à la création de la partie et jouent toute leur suite à l'écran : leur point est l'ouverture (rang 0) |
| `board` ou sa voisine devient la partie entière | `board`, prolongé jusqu'à la victoire (graine 4242 : tour 10) |
| `end-turn @long` est la partie la plus proche | il ne joue plus une partie entière : il part du tour 13 de sa partie relevée |
| `rewind` « paiement » revient au tour 1 du CPU depuis une branche de la graine 7 | `rewind` compte les points de reprise de sa session : laissé tel quel |
| un point peut être la demande `pay` | le jeu d'une carte ouvre le tampon de paiement sans écrire de rang : le point est la demande `main` d'avant |

## Écarts au cadrage

<a id="ecarts"></a>

1. **Un point, une session**, et non une partie chargée une fois où chaque scénario revient à son point : le journal
   One Piece exige que le rang qu'un état recopie existe dans la session (`#charger-et-revenir`). Le dépôt porte une
   partie par fichier, ses points nommés ; la base en porte une session par point et par worker. Deux points d'une même
   partie partagent la déclaration (`onepiece-battle-kaido-robin`).
2. **Un contrat optionnel du Core** de plus, `E2eFixtureGameInterface` (`supports`, `start`, `copy`), pour que l'outil
   et le chargement ne nomment aucun jeu : la classe du plugin qui l'implémente porte la **porte de copie** (la seule
   écriture neuve) et un `start()` qui délègue à la fabrique de la E5/5.4. **Une méthode de plus à cette fabrique**,
   `OnePieceDeclaredGames::startStored()` (trois lignes : la forme stockée relue par `Declaration::fromArray()`, puis
   `start()`) : la porte ne peut nommer aucune classe `#[Draft]` sans être une porte de siège (`DraftGuardTest`), et
   `OnePieceDeclaredGamesTest` compte désormais `OnePieceE2eFixtures` parmi les fichiers qui nomment la fabrique.
   Aucune ligne sous `Game/`, aucun changement de ce que le moteur joue.
3. **Les déclarations sont relevées, pas écrites à la main** : sur les parties à graine que les fichiers jouaient,
   par un script d'auteur (`tools/e2e/onepiece/`). La partie de fixture est déclarée et ne cherche aucune graine ; la
   graine d'où sa déclaration vient est sa provenance (`harvestedFrom`).
4. **Les fixtures se créent sur leur propre base de test** (`black_wall_tcg_fixture_test`), pas sur celle des tests PHP.
5. **Le point d'un scénario de `values` est le rang d'avant le rang affirmé**, et `reach()` revient au rang d'avant la
   retombée par un retour arrière quand la page s'arrête ; `mainTwoCards` joue son rang deux fois dans la même partie
   (routes, puis écran) au lieu de deux parties.
6. **Les titres des scénarios 2 et 3 de `idle`** disent « depuis la partie de fixture » au lieu de « depuis le plateau
   pré-monté » ; leurs affirmations sont inchangées.
7. **Tranche 2 — une partie par scénario** (152 parties, 5,9 Mo) et non ~66 parties partagées (~2,5 Mo) : la carte
   regroupait des scénarios de fichiers différents, dont les sièges portent des noms différents, et des scénarios
   d'un même point aux gestes différents (ADR 0505). [Question 5](#questions).
8. **Tranche 2 — 54 scénarios partent de l'ouverture** et leur temps ne baisse pas : ils jouaient toute leur suite à
   l'écran depuis la création de la partie, ce qu'ils font toujours, sur une partie déclarée. [Question 4](#questions).
9. **Tranche 2 — le relevé coupe les gestes humains au dernier point** (`declaration-from-session.php`, troisième
   argument facultatif) : un geste du tampon de paiement ne se rejoue pas par les routes. Les fixtures de la tranche 1
   et de `trigger-ranks` sont relevées sans cette coupe.
10. **Tranche 2 — trois affirmations ajoutées et quatre lectures de rang rendues relatives** au point repris
    ([`#conversion`](#conversion)) ; `end-turn` perd son étiquette `@long` et son titre dit « depuis son tour 13 ».
11. **Tranche 2 — le garde de relecture écrit la ligne de déclaration** de chaque point, comme la porte de copie : un
    point d'ouverture projette les mélanges qu'il va tirer et levait `Undeclared` sans elle (T10, un test seul, aucune
    ligne sous `src/`). Un garde JS de plus : seuls `session-new-onepiece`, `-board`, `-rewind` et `-journal` montent
    une partie.

## Questions

<a id="questions"></a>

1. **Comment « réservée à l'e2e » se tient.** Rien ne distingue l'e2e du développement que sa base : le serveur tourne en
   `dev` (Makefile `db-e2e`).
   - **A (livrée)** : la porte refuse toute base dont le nom ne finit pas par `_e2e` ; aucun environnement inventé,
     mais un nom de base est surchargeable (`E2E_DB ?=`) et la porte existe dans le conteneur de `dev`.
   - **B** : un environnement `e2e` à part (`APP_ENV=e2e`, son stockage de session, `make db-e2e` et le serveur de
     l'e2e sous lui) ; la porte n'est enregistrée que `when@e2e`, et « elle n'existe dans aucun autre environnement » se
     lit au conteneur.
   *Tranchée (ADR 0508, A).*
2. **La forme d'une partie de fixture.**
   - **A (livrée)** : les points nommés seuls, chacun ouvrant sa session — 0,7 Mo pour le pilote ; le journal et les
     `?sequence=` ne remontent pas avant le point.
   - **B** : tous les rangs jusqu'au dernier point, et leurs lignes de journal — 50,7 Mo pour le pilote ; nécessaire aux
     scénarios qui lisent le journal depuis le rang 0 (`journal` « scroll » et « pages ») ou un rang antérieur à leur
     point, que la tranche 2 relèvera un par un.
   *Tranchée (ADR 0508, A). La tranche 2 en a relevé deux : la [question 6](#questions).*
3. **Quand la relecture par rejeu tourne.**
   - **A (livrée)** : à la main, `make e2e-fixtures` ; le garde de chaque `make test` est l'empreinte, qui ne voit pas
     qu'un changement du moteur déplace une position.
   - **B** : `make e2e-fixtures` (47 s) au merge de chaque task du moteur One Piece, ou dans `make test`, comme garde
     qu'un changement de moteur ou de CPU n'a pas déplacé un point.
   *Tranchée (ADR 0508, A). Mesure de la tranche 2 : `make e2e-fixtures` rejoue désormais 152 parties en 385 s.*
4. **Les 54 scénarios partis de l'ouverture.** Leur partie est déclarée, mais leur page joue toujours la mise en place,
   le mulligan et les premiers tours à l'écran : 1 799 à 1 807 s sommées pour onze de leurs fichiers, contre 1 866 avant.
   - **A (livrée)** : l'ouverture ; chaque scénario garde ses gestes de mise en place (`keep`, `setUp`, `untilMain`),
     qui ne sont pas son objet mais restent joués.
   - **B** : un point avancé par scénario (la demande `main` où son premier geste propre commence, comme `attack` au
     tour 3), les aides de mise en place retirées de ces scénarios ; la mise en place reste couverte par `setup`. Une
     lecture fichier par fichier, et le gain le plus gros qui reste (`engage`, `damage`, `attacked`, `drag-don`,
     `journal`, `play` : 1 300 s sommées).
5. **Une partie par scénario, ou des parties partagées.**
   - **A (livrée)** : une par scénario, relevée sur sa partie — 152 parties, 5,9 Mo, `make e2e-fixtures` en 385 s.
   - **B** : fusionner les parties dont la suite de l'une prolonge celle de l'autre (mêmes listes, mêmes sièges, mêmes
     tirages, gestes et réponses en préfixe) en une partie à plusieurs points — la carte en déduisait ~66.
6. **Les deux lecteurs de l'historique de leur session** (`rewind` ×3, `journal` « pages »).
   - **A (livrée)** : ils montent toujours leur partie à graine, nommés par le garde JS.
   - **B** : une copie neuve par scénario et par passage (une porte qui recopie au premier scénario d'un worker, ou
     `make db-e2e` avant chaque passe), pour que le retour au point n'ajoute rien qu'ils lisent.

## Ce qui n'a pas été vérifié

<a id="non-verifie"></a>

- `make js-e2e-full` n'a pas été rejoué : le pilote est dans `make js-e2e` (joué ici, fichier par fichier), Riftbound
  n'est pas touché (`app:e2e:stage` et ses scénarios inchangés).
- La forme « tous les rangs » n'est que mesurée : ni chargée, ni jouée.
- La carte des 37 fichiers est déduite du relevé ; aucune de ses parties n'est relevée ni rejouée.
- `make db-e2e` avant et après n'est pas à machine égale (cache froid contre chaud).
- **Tranche 2** : l'ordre mélangé n'a pas été rejoué scénario par scénario comme pour le pilote ; ce qui le remplace
  est que chaque lot a passé deux fois, le second passage sur des copies déjà rejouées (c'est là que `rewind`,
  `journal` « pages », `setup` et `end-turn` ont rougi, puis ont été corrigés ou laissés). La partie entière n'a été
  jouée que sous la graine 4242, qu'elle avait déjà : aucune autre graine n'a été essayée. Pourquoi `journal` « pages »
  ne trouve pas son journal entier sur une copie rejouée n'est pas instruit (constaté, pas expliqué).
  `make js-e2e-full` n'a pas été joué.

## Journal des .agent

<a id="journal-des-agent"></a>

- `src/Plugin/OnePieceCardGame/.agent/database.md#declaration` : une phrase — dans la base de l'e2e, la porte de copie
  recopie la ligne de déclaration avec chaque point.
- Aucun fichier `@`-importé n'est touché ; aucun ADR écrit.

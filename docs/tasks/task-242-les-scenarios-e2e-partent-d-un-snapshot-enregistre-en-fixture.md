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

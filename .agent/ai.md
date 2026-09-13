# Domaine IA et Optimiseur

Toutes les classes de ce domaine respectent les limites de `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). `AiEngine` en particulier, qui orchestre plusieurs
services, doit rester un point d'entrée fin — déléguer, ne pas accumuler de logique.

## Architecture de l'IA

**LA MÉCANIQUE DE JEU ET LA PRISE DE DÉCISION SONT DEUX CHOSES, DÉCOUPLÉES ET BALISÉES**
([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md),
décision Raulnet 2026-09-14). La mécanique (`Game/` hors `Decision/`) reçoit des DÉCISIONS — des
valeurs — et les applique en les vérifiant ; la décision (`Game/Decision/`) lit une VUE, jamais le
plateau ; `Service/GameSetup/` est le seul point de rencontre, l'arbitre qui pose la question et
transmet la réponse. Une task de politique CPU livre le MÉCANISME (un contrat, un aveu qui joue) ;
ce qu'un siège DÉCIDE est un produit du plan de jeu et des simulations. Un test tient la frontière
(à écrire par la task-112, sur le modèle de `CoreKnowsNoPluginTest`).


L'IA est composée de trois couches qui communiquent :

### 1. BehaviorTree (`Core/AI/BehaviorTree/`)

Arbre hiérarchique de nœuds qui structure la prise de décision :

- `SelectorNode` — essaie ses enfants jusqu'au premier succès
- `SequenceNode` — tous les enfants doivent réussir (logique ET)
- `ConditionNode` — évalue une condition sur le `GameState`
- `ActionNode` — exécute une action et retourne succès/échec

Priorité de l'arbre (de haut en bas) :
1. Coup létal disponible → attaque létale
2. Danger de mort → action défensive
3. Combo activable → séquence de combo
4. Action selon archétype de deck
5. Coup par défaut (meilleur score disponible)

### 2. CardScorer (`Core/AI/Scoring/`)

Calcule la valeur contextuelle d'une carte selon la formule :
```text
score = base_score × phase_modifier (early / mid / late) × board_modifier (board vide, board adverse menaçant...) × combo_modifier (combo partielle en main) × ai_profile_modifier (agressif, défensif, combo...)
```
Les modificateurs sont stockés dans `heuristic_weights` en base.
Ils sont lus au démarrage de chaque partie et cachés en mémoire pour la durée de la session.

**ÉTAT — la couche EXISTE, sous un autre nom et sous une autre forme, et les deux écarts sont
nommés plutôt que corrigés en silence** (`docs/tasks/task-31-card-scorer.md`).

**Le NOM** : ce qui est écrit est `Core/Contract/FeatureScorerInterface`, parce que ce moteur note
une **action** et pas une carte. Une carte en main n'a pas de valeur tant qu'on n'a pas dit ce qu'on
en fait, et deux des trois genres notés (une cible désignée, une carte défaussée) ne sont pas des
coups de carte du tout.

**La FORME : une SOMME et non un produit**, et le motif est mesurable plutôt qu'esthétique. Sous des
poids **uniformes** — le seul jeu de poids qu'on ait le droit d'écrire sans mesure — un produit rend
la **même** valeur pour toutes les actions : la politique dégénérerait en « la première de la
liste », c'est-à-dire en l'aveu qu'elle est censée pouvoir concurrencer.

**Une FEATURE est une LECTURE, un POIDS est une OPINION** — c'est la frontière qui décide de ce qui
a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas. Les **neuf**
lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant sa règle :
`might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1), `exhausted`
(414.1), `in_combat` (464.2.c), `energy_cost` (163.1), `on_board` (106), `might_bonus` (137) et
`answers_opponent` (338.1.b).

**Trois entrées récentes disent ce que le vocabulaire sert à EXPRIMER** : `on_board` porte ce que
`ORDER = [Play, Move]` codait en dur — un poids négatif dit « poser avant bouger », un poids positif
le contraire, et aucune politique n'avait jamais pu dire ni l'un ni l'autre —, `might_bonus` rend
distinguables deux actions du **même** genre portées par la même carte, qui présentaient jusque-là un
vecteur identique, et `answers_opponent` est la seule qui décrive la **fenêtre** au lieu de l'objet :
sans elle, une Reaction notait exactement comme en Main Phase. Elle ne départage aucune réponse entre
elles — il n'y a qu'un item au dessus de la Chain —, elle déplace le rang de la **passe**, qui vaut
zéro. **La polarité d'une lecture n'est jamais choisie pour son effet** : nommer
`on_board` « `in_hand` » aurait amélioré la mesure sous des poids uniformes en cachant une opinion
dans le nom d'une lecture.

**Les poids sont INJECTÉS et jamais écrits dans une politique**, et le Core ne connaît aucune notion
de jeu. **Le profil `uniform` est le seul comparable** : tous ses poids valent 1, ce qui n'est pas un
défaut mais une **absence de choix**.

### 3. DecisionLogger (`Core/AI/Decision/`)

**ÉTAT — la table existe sous un autre nom, et elle est complète.** `session_decisions`
(`src/Core/Session/`) consigne chaque décision — l'action retenue, les alternatives offertes, la
stratégie qui a répondu, et depuis la task-31 le **score** de chaque alternative avec sa lecture
déterminante (`detail.scores`). Elle porte les sièges **CPU comme humains**, d'où son nom : une
table nommée `ai_decision_logs` dont un rang sur deux vient d'un humain serait un nom faux. Le
contrat complet est dans `.agent/database.md`.

## Profils de comportement (AiProfile)

Chaque profil modifie le comportement global de l'arbre :

| Profil    | attack_threshold | risk_tolerance | preferred_phase |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

**ÉTAT — ces quatre profils sont en BASE, étiquetés `design`, et ils ne pondèrent que DEUX des neuf
lectures.** Ce tableau publie trois valeurs par profil dont **deux seulement sont des nombres** :
`attack_threshold` est posé sur `in_combat` (464.2.c, « à quel point ce profil engage »),
`risk_tolerance` sur `contested_battlefield` (190.3.a.1, le seul lieu où un coup puisse être puni),
et `preferred_phase` sur **rien** — « early » n'est pas un nombre, et en fabriquer un serait le seuil
choisi que ce fichier interdit deux sections plus bas.

**Les SEPT autres lectures leur sont ABSENTES, et l'absence est la réponse** : ce tableau n'en dit
rien, donc elles ne contribuent pas. En dériver sept par une formule aurait été de l'invention
habillée en dérivation — et c'est ce qui fait qu'une lecture de PLUS au vocabulaire ne les touche
pas. **La conséquence est assumée** : ces profils jugent peu et produiront beaucoup d'ex æquo, donc
beaucoup de départages par l'ordre de l'offre — c'est-à-dire beaucoup de `first_*` déguisé. C'est ce
que « de conception » veut dire, et c'est pourquoi **seul `uniform` est comparable**.

**Les trois colonnes ci-dessus n'existent PAS en base**, et c'est une décision : elles règlent le
`BehaviorTree`, qui n'a aucune implémentation, donc personne ne les lirait. `risk_tolerance` est la
plus tentante — `.agent/plan-de-deck.md` lui confie « jusqu'où creuser » au mulligan — et reste
dehors pour la même raison ; ce qui la débloquerait est un `--criterion` sur
`riftbound:mulligan:oracle`. Détail : `src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`.

## DeckProfile

Calculé une fois avant la partie par `DeckAnalyzer` (implémenté par chaque plugin).
Contient : archétype, vitesse (0.0→1.0), courbe de mana, couleurs dominantes, combos détectées.

Le profil IA et le profil de deck interagissent — un deck aggro joué par une IA défensive
produira un comportement sous-optimal intentionnel (simulation d'un joueur "mal aligné").

## Valeur dynamique des cartes

La valeur d'une carte n'est JAMAIS statique. Elle dépend de :
- La phase de jeu (early/mid/late, déterminée par le numéro de tour)
- L'état du plateau (board vide, créatures menaçantes en face...)
- Les cartes en main (combos partielles)
- Le profil IA actif

Ne jamais coder de score en dur dans le code PHP — toujours passer par `HeuristicWeight`.

> **Tenu depuis le 2026-08-25, et vérifiable au grep** : les trois politiques `best_score` ne
> contiennent aucun littéral numérique, leurs poids sont **injectés** (`SeatWeights`), et la source
> de ces poids est `heuristic_weights`. Ce que la table ajoute à la règle est la colonne
> `provenance` : un poids qui n'a pas été réglé contre un taux de victoire le **dit**, plutôt que de
> se faire passer pour un qui l'aurait été (`.agent/database.md`).

## Optimiseur génétique (`Core/Optimizer/`)

Processus offline, déclenché via Symfony Messenger.

**ÉTAT — il EXISTE et il est SYNCHRONE** (`docs/tasks/task-36-poids-mesures-optimiseur.md`).
`riftbound:ai:optimize` écrit un `OptimizerRun`, sa courbe (`heuristic_snapshots`) et un `AiProfile`
dont chaque poids porte `provenance: measured` — le premier du dépôt. Les sept points de
l'algorithme ci-dessous sont écrits, à **trois écarts près**, tous nommés :

- **Messenger n'est PAS là** (⚖️ n°2 de la task-36, option A) : un run par défaut coûte 576 parties,
  soit ~3,5 min, c'est-à-dire une commande qu'on lance et qu'on regarde. **Ce qui le débloque est un
  chiffre** — le jour où un run dépassera une session de travail. Une infrastructure sans mesure de
  son besoin est ce que ce dossier refuse partout ailleurs ;
- **le point 2 dit « chaque individu contre les autres » et ce n'est PAS ce qui est écrit** : chaque
  individu joue contre le **profil par défaut du plugin**, jamais contre ses pairs. Un tournoi entre
  individus aurait répondu par un classement relatif dont rien ne dirait s'il vaut mieux que l'aveu ;
  le jour où un round-robin arrivera, ce sera une seconde aptitude et non un remplacement ;
- **le point 3 est le taux de victoire SEUL** (⚖️ n°3, option A). La longueur est mesurée et publiée
  à côté (`heuristic_snapshots.average_turns`), et elle ne pèse dans **aucun** tri : « une victoire
  plus courte vaut mieux » est une opinion que rien n'a mesurée.

**Ce qui fait jouer les individus est un simulateur SANS BASE**, écrit à côté de `{jeu}:game:measure`
et non à sa place (⚖️ n°1, option A) : il traverse le **même** `advance()`, avec deux collaborateurs
d'écriture remplacés par configuration. Ce qu'il **renonce** à savoir est ce qui l'empêche de
remplacer la mesure — aucun snapshot, aucun journal, donc aucune des colonnes que `game:measure` en
tire.

**⚠️ `--mutation` DÉCIDE DE CE QUE LA RECHERCHE PEUT ATTEINDRE.** La population part d'`uniform`
(poids à +1), donc un pas trop court ne franchit jamais zéro et la région où un poids **négatif**
exprime « poser avant bouger » reste hors d'atteinte : une courbe plate n'y est pas un manque de
générations mais un **pas trop court**. C'est le réglage à regarder avant de conclure qu'un run n'a
rien trouvé.

**Le résultat est publié tel quel, et le DÉFAUT ne change pas** : un vecteur mesuré a battu la
politique d'aveu sur les deux paires, et le défaut du plugin reste `deck_plan` — pour une raison
**structurelle** et non une mesure. Un défaut ne peut pas nommer un profil `measured`, qu'aucune base
fraîche ne porte : `make db` ne rejoue aucun run, et un `behaviour` dont le profil n'existe pas est
refusé en `422` à la création. **Ce qui débloquerait le changement est un chemin par lequel un
`measured` existe dans une base fraîche**, et les deux formes possibles se contredisent chacune avec
une doctrine de ce dépôt — c'est donc un ⚖️ à part, pas une ligne de code
(`.agent/roadmap.md`, phase 5).
### Algorithme :
1. Générer N individus (chacun = un jeu de poids `HeuristicWeight`)
2. `GameSimulator` fait jouer chaque individu contre les autres
3. Mesurer le taux de victoire de chaque individu
4. Garder les K meilleurs, générer N-K nouveaux par croisement/mutation
5. Répéter pour G générations
6. Appliquer les meilleurs poids via `WeightUpdater`
7. Archiver dans `HeuristicSnapshot`

### Important :
- L'optimiseur utilise des effets PHP pré-compilés, PAS les scripts Lua, pour la performance
- Chaque run est tracé dans `OptimizerRun` avec le taux de victoire par génération — **écrit**
- On peut revenir à n'importe quelle génération via `HeuristicSnapshot` — **écrit**, et ce n'est pas
  de l'archivage : un run dont on ne verrait que la fin ne dirait pas si le vecteur retenu est le
  fruit de huit générations ou le premier tirage que rien n'a battu
- Les runs sont isolés par `game_id` + `name`, et portent la **paire de decks** contre laquelle ils
  ont réglé. `ai_profile_id` y est aussi (le profil qu'ils écrivent) ; `deck_archetype` **non** —
  rien ne dérive d'archétype aujourd'hui (`.agent/plan-de-deck.md`, la taxonomie à cinq axes), et
  une colonne qui nommerait un fait que personne ne produit serait un champ toujours vide
- **Le déterminisme est une propriété testée** : tout le hasard vient d'un `Randomizer` dérivé de la
  graine du run par opération nommée, donc deux runs de même graine sont le même run — sans quoi
  `provenance: measured` certifierait un nombre que personne ne sait refaire

## Replay et What-If

`ReplayEngine` peut recharger n'importe quel `GameSnapshot` et rejouer depuis ce point.
Utilisé pour :
- Analyser les décisions de l'IA (interface joueur)
- Cibler l'entraînement de l'optimiseur sur les moments critiques
- Permettre au joueur de tester des décisions alternatives

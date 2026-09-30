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

**ÉTAT — la couche existe sous le nom `Core/Contract/FeatureScorerInterface`** : ce moteur note une ACTION, pas une
carte, par une SOMME pondérée et non un produit — sous des poids uniformes, un produit rendrait la même valeur à
toutes les actions — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Une FEATURE est une LECTURE, un POIDS est une OPINION** — c'est la frontière qui décide de ce qui
a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas. Les **neuf**
lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant sa règle :
`might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1), `exhausted`
(414.1), `in_combat` (464.2.c), `energy_cost` (163.1), `on_board` (106), `might_bonus` (137) et
`answers_opponent` (338.1.b).

Le vocabulaire sert à EXPRIMER des postures qu'aucune politique ne pouvait dire (`on_board` : poser avant bouger ;
`answers_opponent` : la fenêtre plutôt que l'objet), et **la polarité d'une lecture n'est jamais choisie pour son
effet** — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Les poids sont INJECTÉS et jamais écrits dans une politique**, et le Core ne connaît aucune notion
de jeu. **Le profil `uniform` est le seul comparable** : tous ses poids valent 1, ce qui n'est pas un
défaut mais une **absence de choix**.

### 3. DecisionLogger (`Core/AI/Decision/`)

**ÉTAT — c'est `session_decisions`** (`src/Core/Session/`) : chaque décision, CPU comme humaine, avec les
alternatives offertes, la stratégie qui a répondu et le score de chaque alternative — contrat dans
`.agent/database.md`.

## Profils de comportement (AiProfile)

Chaque profil modifie le comportement global de l'arbre :

| Profil    | attack_threshold | risk_tolerance | preferred_phase |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

**ÉTAT — ces quatre profils sont en base, étiquetés `design`, et ne pondèrent que DEUX lectures** :
`attack_threshold` sur `in_combat`, `risk_tolerance` sur `contested_battlefield`, `preferred_phase` sur rien
(« early » n'est pas un nombre). Les autres lectures leur sont ABSENTES, donc seul `uniform` est comparable ; les
trois colonnes n'existent pas en base, faute de `BehaviorTree` pour les lire
(`src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`) — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Un profil de plus regarde un pas plus loin** : `plays_everything` joue chaque réponse offerte sur une copie de la
partie et la note par des lectures d'état, poids `uniform` — [ADR 0103](../docs/adr/0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md).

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

**ÉTAT — il EXISTE et il est SYNCHRONE** : `riftbound:ai:optimize` écrit un `OptimizerRun`, sa courbe et un
`AiProfile` `measured`, à trois écarts près (pas de Messenger, chaque individu contre le défaut du plugin, taux de
victoire seul) et par un simulateur SANS BASE ; `--mutation` décide de ce que la recherche peut atteindre
([ADR 0091](../docs/adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md)).

**Le défaut ne change pas** même quand un vecteur mesuré bat l'aveu : un défaut ne peut pas nommer un profil
`measured` ([ADR 0090](../docs/adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md)).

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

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


### 1. La décision — une chaîne à quatre étages

Un siège CPU décide par la chaîne de la [guideline §7](../docs/guideline-ia-coach.md#7-la-decision--une-chaine-a-quatre-etages)
([ADR 0163](../docs/adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md)) :

1. **les portes** — victoire forcée, défaite à empêcher, légalité et arithmétique, audit de réponse (§7.1) ;
2. **l'espace de décision** `D(S)` — les options dont la valeur atteint `θ` (§7.2) ;
3. **la comparaison des lignes** — dominance, alignement, priorité des coûts, profil de l'IA, mémoire du deck, puis un
   tirage à graine (§7.3) ;
4. **le profil de qualité** — il explique, il ne décide pas (§7.4).

La chaîne est une politique de phase principale résolue par `RiftboundSeatPolicyResolver` depuis le `behaviour` du siège
([§7.5](../docs/guideline-ia-coach.md#75-ou-cela-vit)).

Un siège décide depuis le contexte de jeu `PlayGame`, jamais depuis le contexte d'analyse `AnalyseGame`, qui lit l'état
complet hors du chemin de décision (RFT-IA-001, `DecisionAnalysisBoundaryTest`) —
[fiche 3.4](../docs/tasks/phase-3/E1-etage-information/3.4-riftboundanalysegame.md).

La Connaissance d'un siège est produite par `BeliefService` depuis son historique public et ses cases, l'incrémental
égal au recalcul, et n'est jamais stockée dans le snapshot —
[fiche 3.9](../docs/tasks/phase-3/E1-etage-information/3.9-playgamecontextfactory-porte-la-connaissance.md).

### 2. Le scorer — l'étage 4 de la comparaison (`Core/Contract/FeatureScorerInterface`)

Le scorer note une ACTION par une **somme pondérée de lectures**, poids `heuristic_weights` : c'est l'étage 4 de la
comparaison (le profil départage, [§7.3](../docs/guideline-ia-coach.md#73-etage-3--la-comparaison-des-lignes)) et rien
d'autre — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Une FEATURE est une LECTURE, un POIDS est une OPINION** — c'est la frontière qui décide de ce qui
a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas. Les **neuf**
lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant sa règle :
`might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1), `exhausted`
(415.1), `in_combat` (466.2.c), `energy_cost` (163.1), `on_board` (106), `might_bonus` (137) et
`answers_opponent` (338.1.b).

Le vocabulaire sert à EXPRIMER des postures qu'aucune politique ne pouvait dire (`on_board` : poser avant bouger ;
`answers_opponent` : la fenêtre plutôt que l'objet), et **la polarité d'une lecture n'est jamais choisie pour son
effet** — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Les poids sont INJECTÉS et jamais écrits dans une politique**, et le Core ne connaît aucune notion
de jeu. **Le profil `uniform` est le seul comparable** : tous ses poids valent 1, ce qui n'est pas un
défaut mais une **absence de choix**.

### 3. Le journal des décisions (`session_decisions`)

`session_decisions` (`src/Core/Session/`) garde chaque décision, CPU comme humaine, avec les alternatives offertes, la
stratégie qui a répondu et le score de chaque alternative — contrat dans `.agent/database.md`.

## Profils de comportement (AiProfile)

Cette table est la **source des deux poids `design`** que l'import des profils écrit en base (`.agent/database.md`) :
`attack_threshold` pondère `in_combat`, `risk_tolerance` pondère `contested_battlefield`, et les autres lectures leur
sont absentes, donc seul `uniform` est comparable ([ADR 0163](../docs/adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md)).

| Profil    | attack_threshold | risk_tolerance | preferred_phase (ne règle rien) |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

Aucune des trois colonnes n'existe en base (`src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`) ;
`preferred_phase` ne règle rien, la phase étant une lecture de la position (guideline §6.3) —
[task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Un profil de plus regarde un pas plus loin** : `plays_everything` joue chaque réponse offerte sur une copie de la
partie et la note par des lectures d'état, poids `uniform` — [ADR 0103](../docs/adr/0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md).

## DeckProfile

Calculé une fois avant la partie par `DeckAnalyzer` (implémenté par chaque plugin).
Contient : archétype, vitesse (0.0→1.0), courbe de mana, couleurs dominantes, combos détectées.

Le profil IA et le profil de deck interagissent — un deck aggro joué par une IA défensive
produira un comportement sous-optimal intentionnel (simulation d'un joueur "mal aligné").

## Valeur dynamique des cartes

La valeur d'une carte n'est JAMAIS statique. Elle dépend de :
- La phase de jeu, dérivée de la position et de l'horloge du mode ([guideline §6.3](../docs/guideline-ia-coach.md#63-phase-et-horloge-du-mode))
- L'état du plateau (board vide, créatures menaçantes en face...)
- Les cartes en main (combos partielles)
- Le profil IA actif

Ne jamais coder de score en dur dans le code PHP — toujours passer par `HeuristicWeight`. Les politiques `best_score`
ne contiennent aucun littéral numérique, leurs poids sont **injectés** (`SeatWeights`) depuis `heuristic_weights`, et
la colonne `provenance` dit d'un poids qu'il n'a pas été réglé contre un taux de victoire (`.agent/database.md`).

## Optimiseur génétique (`Core/Optimizer/`)

`riftbound:ai:optimize` est un processus offline **synchrone** : il écrit un `OptimizerRun`, sa courbe et un
`AiProfile` `measured`, sans Messenger, chaque individu contre le défaut du plugin, au taux de victoire seul et par un
simulateur SANS BASE ; `--mutation` décide de ce que la recherche peut atteindre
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

# Domaine IA et Optimiseur

Toutes les classes de ce domaine respectent les limites de `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). `AiEngine` en particulier, qui orchestre plusieurs
services, doit rester un point d'entrée fin — déléguer, ne pas accumuler de logique.

## Architecture de l'IA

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

> **État depuis le 2026-08-25 (task-31) : la couche EXISTE, sous un autre nom et sous une autre
> forme, et les deux écarts sont datés plutôt que corrigés en silence.**
>
> **Le nom.** Ce qui est écrit est `Core/Contract/FeatureScorerInterface` et non
> `CardScorerInterface` : ce que ce moteur note est une **action**, pas une carte. Une carte en main
> n'a pas de valeur tant qu'on n'a pas dit ce qu'on en fait, et deux des trois genres notés (une
> cible désignée, une carte défaussée) ne sont pas des coups de carte du tout. Un contrat nommé
> `CardScorer` dont un appel sur trois ne parle d'aucune carte serait un nom faux, et ce dépôt en a
> déjà renommé un pour cette raison (`ai_decision_logs` → `session_decisions`).
>
> **La forme : une SOMME et non un produit**, et le motif est mesurable plutôt qu'esthétique. Sous
> des poids **uniformes** — le seul jeu de poids qu'on ait le droit d'écrire sans mesure — un produit
> rend `base × 1 × 1 × 1 × 1`, c'est-à-dire **la même valeur pour toutes les actions** : la politique
> dégénérerait en « la première de la liste », l'aveu qu'elle est censée pouvoir concurrencer, et le
> ⚖️ n°1 (« le défaut ne changera que sur un chiffre ») n'aurait aucun chiffre à produire. En prime,
> un produit demande un `base_score` par carte que rien ne produit, et un modificateur à zéro
> annulerait quatre lectures non nulles.
>
> **Ce qui est fidèle**, en revanche : les poids sont **injectés** et jamais écrits dans une
> politique (« ne jamais coder de score en dur »), et le Core ne connaît **aucune** notion de jeu —
> les six lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant sa
> règle : `might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1),
> `exhausted` (414.1), `in_combat` (464.2.c), `energy_cost` (163.1). ⚖️ n°3 de la task-31, option A.
>
> **Une feature est une LECTURE, un poids est une OPINION** — c'est la frontière qui décide de ce qui
> a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
> lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas.
>
> **Le profil `uniform` est le seul comparable aujourd'hui** : tous ses poids valent 1, ce qui n'est
> pas un défaut mais une **absence de choix**. Les quatre profils ci-dessous ne le sont pas — voir
> l'encadré qui les accompagne.

### 3. DecisionLogger (`Core/AI/Decision/`)

> **État : la table existe, sous un autre nom, et n'a que la moitié de ces champs.**
> `session_decisions` (`src/Core/Session/`) consigne déjà chaque décision — l'action retenue, les
> alternatives offertes, et la stratégie qui a répondu — pour les sièges **CPU comme humains**,
> d'où son nom : le tiroir de la vue de jeu suit les deux. Ce qui manque est ce qui suppose un
> moteur de score : le **score** de chaque alternative et le modificateur déterminant, qui
> arriveront avec `CardScorer` et `HeuristicWeight`. Voir `.agent/database.md`.
>
> **⚠️ LA SECONDE MOITIÉ EST ARRIVÉE LE 2026-08-25 (task-31, ⚖️ n°2)** : `session_decisions.detail`
> porte `scores`, une entrée par alternative avec son score et sa lecture déterminante. La clef est
> **absente** — jamais `{}` — quand la politique ne note pas, donc le profil par défaut n'écrit rien
> et une partie antérieure se relit à l'octet près. Mesuré : ~366 octets pour la décision la plus
> large d'une partie. Le contrat complet est dans `.agent/database.md`.

Produit un `AiDecisionLog` pour chaque action, contenant :
- l'action choisie et son score final
- toutes les alternatives évaluées et leur score
- la raison principale du choix (quel modificateur a été déterminant)
- le contexte complet au moment de la décision

## Profils de comportement (AiProfile)

Chaque profil modifie le comportement global de l'arbre :

| Profil    | attack_threshold | risk_tolerance | preferred_phase |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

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

## Optimiseur génétique (`Core/Optimizer/`)

Processus offline, déclenché via Symfony Messenger.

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
- Chaque run est tracé dans `OptimizerRun` avec le taux de victoire par génération
- On peut revenir à n'importe quelle génération via `HeuristicSnapshot`
- Les runs sont isolés par `game_id` + `ai_profile_id` + `deck_archetype`

## Replay et What-If

`ReplayEngine` peut recharger n'importe quel `GameSnapshot` et rejouer depuis ce point.
Utilisé pour :
- Analyser les décisions de l'IA (interface joueur)
- Cibler l'entraînement de l'optimiseur sur les moments critiques
- Permettre au joueur de tester des décisions alternatives

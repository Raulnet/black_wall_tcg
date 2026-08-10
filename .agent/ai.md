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

### 3. DecisionLogger (`Core/AI/Decision/`)

> **État : la table existe, sous un autre nom, et n'a que la moitié de ces champs.**
> `session_decisions` (`src/Core/Session/`) consigne déjà chaque décision — l'action retenue, les
> alternatives offertes, et la stratégie qui a répondu — pour les sièges **CPU comme humains**,
> d'où son nom : le tiroir de la vue de jeu suit les deux. Ce qui manque est ce qui suppose un
> moteur de score : le **score** de chaque alternative et le modificateur déterminant, qui
> arriveront avec `CardScorer` et `HeuristicWeight`. Voir `.agent/database.md`.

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

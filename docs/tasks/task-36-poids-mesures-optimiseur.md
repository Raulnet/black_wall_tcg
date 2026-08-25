# Task 36 — des poids MESURÉS : le premier pas de l'optimiseur (phase 5)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Couche IA, **trois tranches + une mesure**,
zéro règle de jeu, zéro CSS. La task-31 a rendu la chose possible **et** nécessaire : la table
`heuristic_weights` existe avec sa colonne `provenance` et **0 poids `measured`** ;
`riftbound:game:measure --behaviour1/2` compare deux profils graine par graine ; et
`best_score:uniform` fait **pire** que l'aveu (13-17 contre 20-10 sur Lux/Garen). La première
question d'un optimiseur est donc écrite par la mesure elle-même : *quel vecteur bat
`first_play_then_first_move` ?*

## Le fait

`.agent/ai.md` décrit l'optimiseur génétique (`Core/Optimizer/`) : N individus (un jeu de poids
chacun), un `GameSimulator` qui les fait jouer, le taux de victoire, sélection, croisement,
mutation, G générations, `WeightUpdater`, `HeuristicSnapshot` — déclenché par Messenger. Rien
n'existe. Ce qui existe est le **simulateur** (`riftbound:game:measure`, 30 parties en ~90 s sur
base jetable — ~24 000 snapshots) et le **vecteur** (six lectures, `SeatWeights` injecté).

**Une contrainte de doctrine avant une ligne** : un poids mesuré est le résultat d'une boucle de
confrontation, jamais d'un choix — c'est ce que la colonne `provenance` existe pour dire, et ce que
`resources/deck-baseline/` impose partout ailleurs. Le résultat peut être « aucun vecteur ne bat
l'aveu », et il se publie.

## Références

- `.agent/ai.md` (l'algorithme, l'état depuis la 31 : somme, `FeatureScorerInterface`, `uniform`
  seul comparable), `.agent/database.md` (`heuristic_weights`, `provenance`, `ai_profiles`).
- `src/Core/AI/` (`HeuristicWeight`, `WeightProvenance`, `Scoring/`), `Game/Decision/Scoring/`
  (les six `ActionFeature`, `SeatWeights`, les trois `BestScorePolicy`).
- `RiftboundMeasureGameCommand` (le simulateur ; il écrit en base — ⚖️ n°1), `RiftboundGameSetup`
  (le dry-run 7 000 matches/s du mulligan — mais il s'arrête à la 117), `docs/tasks/task-31-…`
  (la mesure, la cause : « le siège bouge au lieu de poser »).
- `.agent/roadmap.md` phase 5, `.agent/architecture.md` (`Core/Optimizer/`, `MessageHandler/`).

## Existant / manquant

| Existe | Manque |
|---|---|
| le simulateur réel (`game:measure`), ~0,3 partie/s | un simulateur **sans base** (chaque partie écrit ~800 snapshots ; 30 parties = 90 s, une génération de 20 individus = 30 min) |
| six features, `uniform` | une feature qui porte l'**ordre de genre** que l'aveu code (poser avant de bouger) — sans elle, l'optimiseur cherchera à retrouver `first_play_then_first_move` |
| `heuristic_weights.provenance` | un écrivain `measured`, `OptimizerRun`, `HeuristicSnapshot` |

## Spécification

### Tranche 1 — le simulateur sans base, et la feature manquante

1. `GameSimulator` (Core, contrat) / `RiftboundGameSimulator` : monte et déroule une partie par
   le **même** chemin (`RiftboundStartGameSession` puis `advance()` en boucle) **sans écrire** —
   la mesure de la task-07 disait « le dry-run n'écrit rien », et c'est ce contrat étendu au tour
   entier. Il rend l'issue, la longueur, et rien d'autre. Mesure : parties/s, à comparer aux 0,3.
   **⚖️ n°1** dit s'il remplace ou double `game:measure`.
2. Une feature `in_hand` (ou `origin`) — « l'action pose une carte / déplace un objet du Board » —
   fondée sur la 353 vs 144 : c'est la connaissance que `ORDER = [Play, Move]` portait. Avec elle,
   un vecteur peut **exprimer** l'aveu, et l'optimiseur a un point de départ qui ne perd pas.
   Re-mesure `best_score:uniform` avec sept lectures — publiée.

### Tranche 2 — l'optimiseur

`OptimizerRun` / `HeuristicSnapshot` (entités, migration), `GeneticOptimizer` (N individus, G
générations, sélection / croisement / mutation — les **paramètres N, G, taux** sont des choix : les
nommer `design` comme les quatre profils, et publier leur effet), `WeightUpdater` qui écrit des
poids `measured` avec leur run, une commande `riftbound:ai:optimize --deck1 --deck2 --generations
--population --seed` — synchrone d'abord (⚖️ n°2), isolée par `game_id` + profil + paire.
Déterminisme : graines dérivées, deux runs = deux résultats identiques.

### Tranche 3 — la mesure

Un run sur Lux/Garen puis sur une seconde paire ; le vecteur retenu contre `deck_plan` par
`game:measure --behaviour1=best_score:{run}` sur **des graines que l'optimiseur n'a pas vues**
(sinon on mesure l'ajustement, pas la stratégie). Le tableau graine par graine. Le résultat peut
être « pas mieux », et le défaut ne change **pas** dans cette task (⚖️ n°1 de la 31 tient : il
changera sur ce chiffre, dans une task qui ne fait que ça).

## Décisions ⚖️

### ⚖️ n°1 — un simulateur sans base : remplace-t-il `game:measure` ?

**Option A** : les deux — `game:measure` reste la mesure **publiée** (snapshots relisibles, journal),
le simulateur est l'**intrant** de l'optimiseur ; ils traversent le même `advance()`, un test
affirme qu'ils rendent la même suite graine par graine. **Option B** : `game:measure` gagne un
`--dry-run`. **Recommandation : A** — une seconde façon de jouer un pas est interdite, mais une
seconde façon de **ne pas écrire** ne l'est pas, tant que le pas est le même.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — Messenger dès maintenant ?

`.agent/ai.md` le prévoit. **Option A** : synchrone (une commande, des heures possibles), Messenger
quand un run dépassera la session ; **Option B** : `RunOptimizerMessage` + handler dès la tranche 2.
**Recommandation : A** — une infrastructure sans mesure de son besoin.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°3 — la fonction d'aptitude

Le taux de victoire seul, ou victoire + longueur (une victoire plus courte vaut plus) ?
**Recommandation : le taux de victoire seul** dans cette task — la longueur est une seconde
opinion ; elle se mesure et se publie à côté, sans peser.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Parties/s du simulateur ; `best_score:uniform` à sept lectures vs six ; un run publié (générations,
meilleur vecteur, `provenance: measured`) ; le vecteur retenu vs `deck_plan` sur graines vierges,
deux paires ; `make test` +N ; tout le reste inchangé.

## Hors périmètre — nommé

Changer le défaut (une task à part, sur ce chiffre), `BehaviorTree`, `SearchEngine`, les profils
`design` (ils restent `design`), Messenger (⚖️ n°2).

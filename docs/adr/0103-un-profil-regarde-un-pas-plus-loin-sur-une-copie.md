# ADR 0103 — Un profil de plus regarde un pas plus loin, sur une copie de la partie

**Date** : 2026-09-30
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 et n°2 de la task-176, tranchés en A au cadrage)
**Task** : `docs/tasks/task-176-un-cpu-qui-joue-tout.md`

## Contexte

Le moteur offre au siège CPU des gestes qu'aucune politique ne prend (coût optionnel, coût additionnel déclaré,
Reactions, cacher, prédiction, cible, mode, case) ; il fallait un profil qui les prenne sans changer le défaut et
sans seuil choisi.

## Décision

Un profil nommé de plus, `plays_everything`, dont chaque réponse offerte est jouée sur une COPIE de la partie
(le chemin de `POST /action` puis `advance`, en mémoire) et notée par des lectures d'état ; le défaut `deck_plan`
ne change pas.

## Conséquences

- La politique est UNE (`best_after:{profil}`), pour tous les genres de question qu'on lui tend ; `kind` dit le
  genre, `decided_by` ce qui a répondu.
- Dans la copie, les deux sièges jouent le défaut du plugin : un regard plus loin ne se regarde pas lui-même.
- Les lectures d'état (`StateReading`) sont des différences citant chacune sa règle ; aucune n'a de poids
  `measured`, le profil lit `uniform`.
- Faire de `plays_everything` le défaut est un ⚖️ à part, posé avec la mesure de sortie de la task.

## Corps

**⚖️ n°1** — le profil qui porte ces politiques : **A**, un profil nommé de plus
(`plays_everything`), sélectionnable par `--seat2=cpu:plays_everything` et à l'écran de création,
le défaut `deck_plan` inchangé ; B, changer le défaut. **A** — B ne se décide que sur mesure, et
c'est Raulnet qui tranche.

**⚖️ n°2** — le score d'un état « après » : **A**, simuler le pas sur une **copie** de l'état
(le simulateur sans base de la 36) et lire les lectures existantes ; B, des heuristiques par genre
de question. **A** — B ferait des seuils choisis, que `PROJECT_GUIDELINES.md` interdit.

## Origine

`docs/tasks/task-176-un-cpu-qui-joue-tout.md`, section « Ce qui s'écrit », cadrage du 2026-09-30 (commit
`8f0ab3fd` pour la base de la task).

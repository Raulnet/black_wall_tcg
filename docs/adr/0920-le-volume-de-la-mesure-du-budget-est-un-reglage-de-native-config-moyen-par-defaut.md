# ADR 0920 — Le volume de la mesure du budget est un réglage de `native_config.json`, moyen par défaut

**Date** : 2026-12-27
**Statut** : acceptée
**Décideur** : Raulnet — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md`](../tasks/cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md)

## Contexte

La mesure du budget de la recherche joue sept séries : `mcts` contre `baseline` à 50, 200, 1 000 et 5 000 tirages, et `mcts` contre `mcts` au budget voisin (50/200, 200/1 000, 1 000/5 000). Son volume attendait l'accord de Raulnet (ADR 0913, point 8). Trois volumes lui ont été soumis, avec leur temps de calcul estimé.

## Décision

Le nombre de parties de chaque série est un réglage de `native_config.json`. Son défaut est le volume moyen, et la mesure du rapport se joue à ce défaut.

## Conséquences

- **Défaut, le volume moyen** : contre `baseline`, 360 parties à 50 tirages, 360 à 200, 90 à 1 000, 36 à 5 000 ; entre voisins, 180, 90 et 36. Soit 1 152 parties, environ 6 h 20 de calcul estimées.
- **La mesure du rapport se joue à ce défaut** ; un volume plus large se joue en changeant le réglage.
- Le rapport publie le volume joué, série par série, avec les réglages lus.
- Les temps par décision se mesurent sur un fil ; les taux de victoire peuvent se jouer sur plusieurs.

## Corps

À la question « Quel volume ? », Raulnet a choisi « Large : 2 304 parties », avec la note : « moyen par default mais on doit pouvoir le modifier dans », complétée aussitôt : « on doit pouvoir la modiifer dans la native_config.json ». Fable l'ayant lu comme une première mesure au volume large, Raulnet a corrigé : « non, je voulais moyen pas defaut, et avec le parametre modifiable dans la config ».

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.

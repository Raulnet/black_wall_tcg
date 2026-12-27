# ADR 0922 — L'étude du siège MCTS a 32 parties par paire par défaut, réglables, et se livre sur trois parties

**Date** : 2026-12-27
**Statut** : acceptée
**Décideur** : Raulnet — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/5.1-les-trois-scenarios.md`](../tasks/cyberpunk/E15-siege-mcts/5.1-les-trois-scenarios.md)

## Contexte

L'étude finale d'E15 joue trois scénarios sur les mêmes decks et les mêmes graines : `mcts` contre `mcts`, `baseline` contre `mcts`, `mcts` contre `baseline`, à 200 tirages, les neuf listes contre les neuf listes, les deux positions et les huit variantes. Son volume attendait l'accord de Raulnet (ADR 0912). À 32 parties par paire, elle demande environ 18 h de calcul estimées, 3 h 40 réelles sur 8 fils.

## Décision

Le volume de l'étude est un réglage de `native_config.json`, de 32 parties par paire par défaut. La fiche se livre sans jouer ce volume : une seule partie de chaque scénario, soit trois parties, pour valider le comportement.

## Conséquences

- L'étude entière se joue plus tard, par sa commande, quand Raulnet le décide.
- Ce que la livraison publie est dit pour ce qu'il est : trois parties de validation, jamais des tables d'étude *(lecture de Fable)*.
- Les cibles `make`, la reprise d'une étude interrompue, le rejeu d'une campagne et la régénération des tables avec `--check` sont livrés et tenus par ces trois parties et par des tests.

## Corps

À la question « Quel volume ? », Raulnet : « 32 parties par paire par default, Configurable dans le config.json, et pour la livraion on ne lance q'une simulation de chaque pour valider le comportement sois 3 partie ».

## Amendement du 2026-12-27 — le temps estimé

La fiche 5.1 a recalculé le temps du volume par défaut depuis le rapport du budget : environ 19 h 20 de calcul, et 6 h 40 à 8 h réelles sur 8 fils, non 3 h 40. À huit parties à la fois chacune dure 2,6 fois plus longtemps, la machine n'allant donc que trois fois plus vite qu'un fil ; l'estimation du contexte en supposait cinq.

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.

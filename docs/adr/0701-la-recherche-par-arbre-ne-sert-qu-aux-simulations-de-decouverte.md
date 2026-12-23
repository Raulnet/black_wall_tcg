# ADR 0701 — La recherche par arbre ne sert qu'aux simulations de découverte

**Date** : 2026-12-12
**Statut** : acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline`
**Décideur** : Raulnet (conversation du 2026-12-12, relecture du handoff `docs/Mistral/2026-12-11-handoff-session-cadrage-ia.md`) — rédigé par Fable
**Task** : aucune — précise l'axe C du handoff avant tout cadrage

## Contexte

Le handoff du 2026-12-11 propose une recherche de coup par simulation (expectimax, MCTS) « au-dessus de la chaîne existante », jusqu'à la partie locale contre un CPU, ce qui se lit comme un changement de la décision du CPU que l'ADR 0163 fixe en chaîne à quatre étages.

## Décision

Expectimax et MCTS ne servent qu'à des simulations de découverte : mettre en évidence des plans de jeu et des combinaisons efficaces ou non selon le contexte, pour établir ensuite le plan de jeu et le playbook de l'IA ; ils ne décident jamais un coup en partie.

## Conséquences

- **L'ADR 0163 n'est pas amendé** : la décision du CPU reste la chaîne à quatre étages, explicable par ses lectures.
- **Ce que la recherche produit est une matière pour le playbook**, qui reste dérivé puis confronté ; un résultat de recherche n'entre dans un plan que par cette voie.
- **La recherche est un travail hors ligne, de volume** : c'est elle qui demande le débit de simulation que l'ADR 0700 vise.
- **Les tasks C3 du handoff (recherche en partie locale) sont hors de cette décision.**

## Corps

Raulnet, 2026-12-12 :

> « Ok, je comprend la confusion, pour moi (expectimax, MCTS) devait servir à mettre en évidene certain plan de jeux et allimenter le playbook, afin découvrir plus facilement des combinaison de jeux efficace, ou pas, en fonction du context, pour ensuite pouvoir etablir un plan dejeux et un playbook pour l'IA. (expectimax, MCTS)de doit servir que pour des simualtion de decouverte »

## Origine

Conversation du 2026-12-12, sans texte antérieur à recopier.

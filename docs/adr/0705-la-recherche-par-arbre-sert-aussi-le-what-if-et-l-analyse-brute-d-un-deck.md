# ADR 0705 — La recherche par arbre sert aussi le « What if » et l'analyse brute d'un deck

**Date** : 2026-12-12
**Statut** : acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline`
**Décideur** : Raulnet (conversation du 2026-12-12, « après réflexion ») — rédigé par Fable
**Task** : aucune — élargit l'ADR 0701

## Contexte

L'ADR 0701 réserve expectimax et MCTS aux simulations de découverte qui alimentent le playbook ; Raulnet leur voit deux autres usages hors ligne.

## Décision

Expectimax et MCTS servent trois usages, tous hors ligne : la découverte (ADR 0701), le « What if » — rejouer une partie avec la recherche pour voir si le playbook est pertinent —, et l'analyse brute d'un deck, c'est-à-dire son résultat brut contre d'autres decks.

## Conséquences

- **Le « What if » confronte le playbook** : la partie rejouée par la recherche se compare à celle que le plan a jouée, et l'écart dit si le plan tient.
- **L'analyse brute joue des parties entières par la recherche** : dans ces parties simulées, c'est elle qui choisit les coups des deux sièges — ce que l'ADR 0701 ne prévoyait pas.
- **La limite de l'ADR 0701 se lit donc ainsi** *(lecture de Fable, confirmée par Raulnet le même jour)* : la recherche est un outil d'analyse hors ligne ; le siège CPU d'une partie jouée contre un humain reste décidé par la chaîne à quatre étages (ADR 0163).
- **Un résultat brut est une mesure sur son propre axe** : il ne s'écrit ni dans un KPI de deck ni dans un poids `measured`, qui restent réglés sans recherche.
- **Les trois usages sont de volume** : ils demandent le débit de simulation que l'ADR 0700 vise.

## Corps

Raulnet, 2026-12-12 :

> « Après reflexion, les (expectimax, MCTS), pourrait être utile lors de simualtion de "What if", en gros rejouer une partie mais avec (expectimax, MCTS) pour voir si le, playbook est pertinent, de plus les (expectimax, MCTS) seront aussi utile pour l'analyse brut d'un deck, pour voir leur resultat brut contre d'autre deck »

puis, à la question « le CPU d'une partie jouée contre un humain reste-t-il décidé par la chaîne à quatre étages ? » :

> « Oui, le CPU contre un humain reste la chaîne à quatre étages »

## Origine

Conversation du 2026-12-12, sans texte antérieur à recopier.

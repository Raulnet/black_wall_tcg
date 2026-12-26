# ADR 0914 — Une suite de combo écrit le tour entier, et les suites du graphe ont la même limite que les autres

**Date** : 2026-12-26
**Statut** : acceptée ; amende le point 10 de l'[ADR 0913](0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)
**Décideur** : Raulnet (deux réponses du 2026-12-26, à la livraison de la fiche E15/1.2) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md`](../tasks/cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md)

## Contexte

La fiche 1.2 a écrit le contrat des combos et mesuré, sur 2 000 parties par deck sous `baseline`, ce que ses choix donnent. Deux questions en sortaient : ce qu'un tour contient dans une suite, et si les suites du graphe d'interaction, toutes écrites selon l'ADR 0913, devaient avoir une limite.

## Décision

Un tour d'une suite s'écrit avec toutes les cartes jouées ce tour-là ; les suites du graphe ont la même limite que les suites hors du graphe, les 100 les plus jouées par signature adverse, position et longueur.

## Conséquences

1. **Le tour est entier** : une carte de plus fait une autre suite. Une longue suite revient rarement à l'identique (178 suites de quatre tours sur 6 550 se répètent, pour *yyr_river*) ; c'est à revoir sur la première campagne MCTS.
2. **Les suites du graphe sont limitées à 100 par signature, position et longueur**, les plus jouées d'abord ; le reste est publié en un compte, comme pour les suites hors du graphe. Le point 10 de l'ADR 0913 disait « les suites du graphe », sans limite : sans elle, une seule signature et une seule position pesaient 4 à 7 Mo.
3. **Le début d'une suite écrite reste écrit**, même au-delà de la limite *(lecture de l'agent de la 1.2, gardée)*.

## Corps

Le 2026-12-26, à la livraison de la fiche 1.2, deux questions posées une à la fois ; la réponse de Raulnet est le libellé de l'option choisie.

« Que contient un tour dans une suite ? Mesuré sur 2 000 parties de yyr_river sous baseline : avec le tour entier, 178 suites de quatre tours sur 6 550 se répètent dans plus d'une partie ; avec une carte par tour, 22 400 sur 45 638 se répètent, mais il y a sept fois plus de suites. »

> « Le tour entier »

« Les suites que le graphe d'interaction propose sont toutes écrites, sans limite. Mesuré sur 2 000 parties : 9 077 lignes (environ 4 Mo) pour yyr_river et 16 262 (environ 7 Mo) pour hanako_control_bbg, par signature adverse et par position. Leur met-on une limite, comme aux suites hors du graphe (les 100 plus jouées par longueur) ? »

> « Oui, 100 par longueur »

## Origine

Rédigé le 2026-12-26 depuis la conversation, sans texte antérieur à recopier.

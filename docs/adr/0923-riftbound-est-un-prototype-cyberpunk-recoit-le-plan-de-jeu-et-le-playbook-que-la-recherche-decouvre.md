# ADR 0923 — Riftbound est un prototype : Cyberpunk reçoit le plan de jeu et le playbook, que la recherche découvre

**Date** : 2026-12-27
**Statut** : acceptée ; précisée par l'[ADR 0926](0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md) — le raccord reçoit ses étapes, cadrées avant E10
**Décideur** : Raulnet (conversation du 2026-12-27, à la relecture d'une étude sur la pertinence d'une décision) — rédigé par Fable
**Task** : aucune — l'étape qui portera le raccord dans Cyberpunk reste à cadrer avec Raulnet

## Contexte

Les ADR 0701, 0705, 0706, 0883, 0886 et 0887 font du plan de jeu et du playbook ce que la recherche par arbre doit découvrir et consolider. Un inventaire des trois jeux, dressé le 2026-12-27, montre que le dépôt les a construits à deux endroits : Riftbound a 34 playbooks dont aucun ne contient un coup, et un plan qui ne pilote que le mulligan ; Cyberpunk a la recherche (E15), les campagnes (E14) et les combos comptées, sans plan ni playbook. Les étapes E14, E15 et E16 de Cyberpunk renvoient le plan de jeu à E10, qui n'est pas cadrée et dont la section de la feuille de route ne parle que de la chaîne à quatre étages. Les ADR 0913 à 0922, qui définissent une combo, ne disent rien du playbook.

## Décision

Le plan de jeu et le playbook sont des concepts généraux, implémentés avec la même logique dans chaque jeu ; les simulations MCTS découvrent les plans de jeu, et les combos sont liées au playbook. Riftbound a été un premier prototype, incomplet, qui sera refactoré plus tard : c'est Cyberpunk, qui a moins de cartes et se mesure plus facilement, qu'on fait évoluer pour qu'il reçoive les concepts qui lui manquent et que Riftbound a.

## Conséquences

- **Le raccord entre la recherche et le playbook se cadre dans Cyberpunk** : ni dans Riftbound, qu'on ne complète pas pour fermer cette boucle, ni au Core.
- **« concept until » se lit « concepts utiles »** *(lecture de Fable, non démentie)* : Cyberpunk ne reprend pas tout Riftbound, il reprend ce qui sert la boucle.
- **On reprend la logique d'un concept, jamais son code ni ses colonnes** *(lecture de Fable)* : un plugin ne partage aucun outil avec un autre (ADR 0064), la chaîne de décision vit dans chaque plugin et celle de Cyberpunk s'écrit en Rust (ADR 0890).
- **Ce que Cyberpunk reprend d'abord** *(lecture de Fable, liste présentée à Raulnet et non contredite)* : le coup appris et son cycle de vie (le Play de Riftbound, de `discovered` à `integrated`, avec son origine), le playbook d'un deck, le plan de jeu, la réponse au mulligan, et un siège qui suit son livre.
- **Ce qu'il reprend ensuite** *(lecture de Fable)* : la croyance sur l'adversaire, la chaîne à quatre étages avec son évaluateur et ses profils (le contenu actuel d'E10), les positions de référence.
- **Ce qu'il ne reprend pas** *(lecture de Fable)* : les chaînes dérivées des textes, dont le graphe d'interaction et les combos observées de Cyberpunk tiennent lieu ; l'archétype d'un deck, que l'ADR 0910 laisse « non déterminé » ; l'optimiseur génétique.
- **Le premier consommateur de la racine `deck_plan` de l'ADR 0883 serait Cyberpunk** *(lecture de Fable)* : cet ADR dit qu'elle se cadre avec lui, pas avant.
- **Les renvois « attend les plans d'E10 » restent en l'état** : l'étape qui porte le raccord n'est pas tranchée. Fable recommande une étape propre, placée avant E10, plutôt qu'un élargissement d'E10.
- **Le passage d'une combo à un coup du playbook n'est pas tranché** : une combo de Cyberpunk est une suite de cartes (ADR 0915), le Play de Riftbound porte en plus des préconditions, des réservations et des réponses.
- **Ce que devient la phase 3 de Riftbound n'est pas tranché** : son étape des plans (E4) est cadrée et n'a aucune task livrée ; cet ADR ne la ferme ni ne la met en pause.
- **L'ADR 0924 dit ce qu'est un plan découvert et sa clef ; l'ADR 0925, ce que la découverte produit pour le mulligan.**

## Corps

Raulnet, 2026-12-27, apprenant que Cyberpunk n'a ni plan de jeu ni playbook :

> « Ok, donc on à manquer quelque choses, Car justement c'est concepte de "Plan de jeux" et "Playbook", sont des concepte généraux qui devais être implémenter avec la même logique et les Simulation "MCTS" devait justement découvre ces "plan de jeux" et les combo devait être lier au "play book" »

Puis, à la lecture de l'inventaire des concepts des trois jeux :

> « Alors riftbound à été un premier prototype et est donc incomplé et sera refacto plus tard. Cyberpunk a moins de carte donc plus facile à mesurer. Il faut donc faire évoluer Cyberpunk pour qu'il récupère les concept manquand de Riftbound (concept until) »

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.

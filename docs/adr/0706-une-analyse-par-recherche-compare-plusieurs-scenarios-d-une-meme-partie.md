# ADR 0706 — Une analyse par recherche compare plusieurs scénarios d'une même partie

**Date** : 2026-12-12
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-12) — rédigé par Fable
**Task** : aucune — précise le protocole des usages de l'ADR 0705

## Contexte

Les ADR 0701 et 0705 disent à quoi sert la recherche par arbre (expectimax, MCTS), pas comment une analyse ou un comparatif s'en sert.

## Décision

Une analyse joue la même partie sous plusieurs scénarios — les deux sièges en recherche, puis le siège 1 avec un plan de jeu contre le siège 2 en recherche, puis l'inverse — et compare les « drifts » entre eux, pour renforcer, améliorer ou consolider un plan de jeu et son playbook.

## Conséquences

- **« La même partie » veut dire les mêmes decks et la même graine** *(lecture de Fable)* : sans cela deux scénarios ne se comparent pas coup à coup.
- **Le scénario à deux sièges en recherche est la référence** ; les deux scénarios à plan mesurent chacun ce que le plan fait d'un siège contre elle.
- **Le « drift » est l'écart entre deux scénarios** — où le plan quitte la ligne de la recherche, et ce que cela coûte ou rapporte ; sa mesure exacte reste à définir au cadrage.
- **Ce que l'analyse produit sert le plan** : renforcer, améliorer ou consolider un plan de jeu et un playbook, qui restent dérivés puis confrontés.
- **Trois parties par graine au moins** : un coût de simulation de plus pour le débit visé par l'ADR 0700.

## Corps

Raulnet, 2026-12-12 :

> « Important pour une analyse/comparatif, one très bien avoir de pultiple scenario. une même parties avec les 2 sièges en (expectimax, MCTS), puis le siége 1 avec un plan de jeux et le siège 2 (expectimax, MCTS) et ensuite l'inverse est on compare les "DRIFT" pour ensuite renforcer, ameliorer ou consoide un plan de jeux et playbook »

## Origine

Conversation du 2026-12-12, sans texte antérieur à recopier.

# ADR 0953 — Les douze lectures du relevé des Units et des vols possibles sont validées

**Date** : 2026-12-30
**Statut** : acceptée ; précise l'[ADR 0952](0952-le-nombre-d-units-et-les-vols-possibles-se-relevent-a-cote-de-la-value-qui-ne-change-pas.md)
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md`](../tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md)

## Contexte

La fiche E17/2.10 a écrit le relevé des Units qui peuvent attaquer et des vols possibles, à côté de la Power. Son agent a posé douze lectures. Raulnet les a gardées toutes.

## Décision

Les douze lectures sont gardées :

1. La demande s'appelle `units` ; ses clefs sont `attackUnits`, `possibleSteals`, `unitsGained`, `stealsGained`, `rivalUnitsGained`, `rivalStealsGained`, `unitsRemoved` et `stealsRemoved`.
2. Les deux nombres entrent aussi dans `values`, tour par tour.
3. `units` est refusée sans `values` ni `combos`.
4. La synthèse est en `3.5` dès que `units` est demandée, même avec `values` seule.
5. Ce qu'une chaîne gagne se lit sur la même fenêtre et aux mêmes moments que sa value.
6. Les vols possibles restent un plafond, sans lire les Gigs que l'adversaire a encore ni les cartes qui font voler moins.
7. Une Unit de Power 0 compte comme une Unit, avec aucun vol.
8. Retirer ou retenir une Unit de Power 0 reste sans counter.
9. Une Unit vaincue compte comme retirée même si elle ne pouvait pas attaquer ce tour-là.
10. Baisser la Power d'une Unit qui reste compte des vols retirés, sans Unit retirée.
11. Un blocage laisse les deux nombres à zéro.
12. La trace montre les deux nombres même si la campagne ne les demande pas.

## Conséquences

- **Une chaîne qui pose ses Units à son dernier tour reste sous-pesée** (lecture 5) : sous Lag, elles ne sont pas comptées. C'est le filtre de la Power, gardé par l'ADR 0952.
- **Une Unit de Power 0 retirée à l'adversaire n'est écrite nulle part** (lecture 8), alors qu'elle peut être son leurre ([ADR 0954](0954-une-unit-de-power-0-posee-en-leurre-est-un-counter-qui-prend-du-tempo-le-tempo-est-un-kpi-mesure-contre-le-plan-de-jeu-par-le-moteur-de-decouverte.md)).
- **La value, l'ordre et le nombre des chaînes gardées ne bougent pas** avec `units` : vérifié sur 96 parties par l'agent.
- **Non vérifié à la livraison** : le formulaire dans un navigateur, l'e2e, une campagne `mcts` avec `units`, la mémoire (calculée seulement). L'exemple relevé à la main l'a été, pour deux de ses trois parties, après que l'agent a vu les totaux du moteur.

## Corps

Raulnet, 2026-12-30 :

> « oui aux douze lectures, merge la 2.10, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable.

# ADR 0674 — Le premier joueur dépense ses deux Legends après les mulligans

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 3 sur 16 du palier A, 2026-12-09, réponse « *Après les mulligans* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md`, doute ouvert n°3

## Contexte

La fiche 2.3 dépense les deux Legends de gauche du premier joueur (`7.7.4`) dans le pas du mélange, avant la pioche. Rien ne lit les Legends entre ce pas et le tour 1.

## Décision

Les deux Legends se dépensent après les mulligans, juste avant le début du premier tour.

## Conséquences

- **Le pas `shuffle_and_place` ne dépense plus rien** ; la dépense vient après le dernier mulligan.
- **La mesure, la fixture de la mise en place et la vue d'un pas sont à reprendre** par une task corrective.
- **L'écran s'écarte de la séquence B1 du kit**, qui dépense avant la main de départ : l'ordre de cet ADR prime.

## Corps

Voir la fiche E8/5.1, section « Doutes de règle du palier A », n°3.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.

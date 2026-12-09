# ADR 0676 — La limite d'exemplaires compte le deck principal et le sideboard, dans le moteur comme dans le constructeur

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 5 sur 16 du palier A, 2026-12-09, réponse « *Deck principal et sideboard* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md`, doute ouvert n°5

## Contexte

`7.3.3` limite à trois les exemplaires d'une carte. Le moteur ne comptait que le deck principal (lecture littérale, ADR 0664) ; le constructeur compte deck principal et sideboard ensemble (ADR 0569).

## Décision

Le moteur compte comme le constructeur : deck principal et sideboard ensemble.

## Conséquences

- **Une liste refusée par la checklist l'est aussi par le moteur**, pour la même règle.
- **La lecture du deck d'une partie (2.2) est à reprendre** par une task corrective ; aucune des huit listes n'est concernée.
- **Le sideboard reste hors de la partie** (ADR 0664) : il n'est lu que pour ce compte.

## Corps

Voir la fiche E8/5.1, section « Doutes de règle du palier A », n°5.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.

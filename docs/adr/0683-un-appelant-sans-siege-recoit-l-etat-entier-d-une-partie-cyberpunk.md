# ADR 0683 — Un appelant sans siège reçoit l'état entier d'une partie Cyberpunk

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 12 sur 16 du palier A, 2026-12-09, réponse « *L'état entier* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md`, doute ouvert n°12

## Contexte

Le Core passe `forSeat: null` pour un compte sans siège et pour une partie sans humain. La fiche 4.3 sert alors l'état entier ; le docblock du Core parle d'un spectateur qui ne voit aucune main.

## Décision

Sans siège, l'état entier est servi.

## Conséquences

- **Rien ne change**, et le Core n'a pas à distinguer appelant interne et spectateur pour Cyberpunk.

## Corps

Voir la fiche E8/5.1, section « Doutes de règle du palier A », n°12.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.

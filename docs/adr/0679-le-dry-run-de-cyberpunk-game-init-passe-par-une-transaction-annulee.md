# ADR 0679 — Le dry-run de cyberpunk:game:init passe par une transaction annulée

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 8 sur 16 du palier A, 2026-12-09, réponse « *Transaction annulée* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md`, doute ouvert n°8

## Contexte

La fiche 4.4 joue `--dry-run` par le service de la route dans une transaction annulée ; la séquence des identifiants de partie avance d'un cran. L'autre lecture appelait le service de règles seul.

## Décision

`--dry-run` reste une transaction annulée : un seul chemin, les mêmes refus et le même snapshot 0 que la création.

## Conséquences

- **Rien ne change dans la commande.**
- **La séquence qui avance est acceptée.**

## Corps

Voir la fiche E8/5.1, section « Doutes de règle du palier A », n°8.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.

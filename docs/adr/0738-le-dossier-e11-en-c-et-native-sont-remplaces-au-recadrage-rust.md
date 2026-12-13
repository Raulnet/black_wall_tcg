# ADR 0738 — Le dossier E11 en C++ et native/ sont remplacés au recadrage Rust

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Le dossier non suivi `docs/tasks/cyberpunk/E11-moteur-natif/` et `native/` ne sont pas touchés maintenant ; ils sont remplacés quand l'étape native est recadrée en Rust.

## Conséquences

- `make tasks-index` ne se rejoue pas sur `main` tant que ce dossier n'est pas suivi : l'index se régénère dans les worktrees.

## Corps

La question posée par Fable :

> « Question 12 — le dossier non suivi `docs/tasks/cyberpunk/E11-moteur-natif/` (le découpage du moteur natif en C++, 29 fiches, écrit hors de cette session) et le squelette C++ `native/`. Tu as décidé Rust (ADR 0709). Tant que ce dossier est là sans être suivi, l'index des tasks est rouge sur `main`. Qu'en fait-on ? »

La réponse de Raulnet :

> « Le remplacer au recadrage Rust »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

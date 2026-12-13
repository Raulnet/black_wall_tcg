# ADR 0815 — Le moteur Rust est compilé par son conteneur, jamais suivi

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la quatrième.

## Décision

Seul le code source Rust est dans git ; l'image Docker du service installe l'outillage et compile. Aucun exécutable n'est commité.

## Conséquences

- Rien à installer sur la machine de Raulnet.
- Chaque worktree d'agent compile la sienne.

## Corps

La question posée par Fable :

> « Rust, question 4 sur 6 — le programme compilé est-il suivi dans git ? Le code Rust se compile en un exécutable de quelques Mo ; la compilation demande l'outillage Rust (cargo) et prend de quelques secondes à quelques minutes. »

Les réponses proposées : « Compilé par son conteneur, jamais suivi », « L'exécutable suivi dans git ».

La réponse de Raulnet :

> « Compilé par son conteneur, jamais suivi »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

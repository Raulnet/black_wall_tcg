# ADR 0812 — Le moteur Rust est un service qui tourne à côté du PHP

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la première.

## Décision

Le moteur Rust tourne dans son propre conteneur, reste allumé et répond en HTTP ; Symfony lui parle comme à un service.

## Conséquences

- Un service de plus à démarrer dans la pile principale et dans chaque worktree d'agent.
- Le contrat HTTP (ce que PHP envoie, ce que le Rust rend) est une fiche de contrat du cadrage.

## Corps

La question posée par Fable :

> « Rust, question 1 sur 6 — comment le PHP appelle-t-il le moteur Rust ? Un moteur Rust est un programme compilé à part ; Symfony (les parties à l'écran, les commandes de mesure) doit lui parler. Trois façons existent. »

Les réponses proposées : « Un programme lancé à chaque appel », « Un service qui tourne à côté », « Une bibliothèque chargée dans PHP ».

La réponse de Raulnet :

> « Un service qui tourne à côté »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

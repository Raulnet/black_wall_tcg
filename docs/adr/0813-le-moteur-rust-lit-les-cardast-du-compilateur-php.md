# ADR 0813 — Le moteur Rust lit les CardAst du compilateur PHP

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la deuxième.

## Décision

Le compilateur du texte des cartes reste en PHP, hors ligne ; le moteur Rust lit les mêmes fichiers CardAst que le moteur PHP.

## Conséquences

- La comparaison des deux moteurs ne porte que sur l'exécution.
- Le schéma du CardAst devient un contrat entre PHP et Rust : une montée de version touche les deux.

## Corps

La question posée par Fable :

> « Rust, question 2 sur 6 — que lit le moteur Rust pour connaître les cartes ? Aujourd'hui le compilateur PHP transforme le texte anglais de chaque carte en un fichier JSON (le CardAst), et le moteur PHP exécute ces fichiers. La décision prise ne supprime que le MOTEUR PHP. »

Les réponses proposées : « Les CardAst du compilateur PHP », « Le compilateur passe aussi en Rust », « CardAst d'abord, compilateur plus tard ».

La réponse de Raulnet :

> « Les CardAst du compilateur PHP »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

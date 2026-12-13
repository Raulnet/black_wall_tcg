# ADR 0817 — La migration Rust suit l'ordre d'une partie

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la sixième.

## Décision

La migration commence par le socle (état, tirage au sort identique, lecture des CardAst), puis la mise en place, puis chaque pas du tour, puis les actions du joueur, puis les effets.

## Conséquences

- À chaque fiche, une partie se rejoue un peu plus loin en Rust. Précise l'ADR 0725.

## Corps

La question posée par Fable :

> « Rust, question 6 sur 6 — par quoi la migration commence-t-elle ? Chaque fiche portera une action du moteur et son test de parité contre le PHP. »

Les réponses proposées : « Dans l'ordre d'une partie », « Dans l'ordre des fiches du plateau », « À décider au cadrage ».

La réponse de Raulnet :

> « Dans l'ordre d'une partie »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

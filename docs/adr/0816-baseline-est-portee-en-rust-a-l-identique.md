# ADR 0816 — `baseline` est portée en Rust, à l'identique

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la cinquième.

## Décision

La politique `baseline` est réécrite en Rust et rend les mêmes réponses que celle du PHP.

## Conséquences

- Une partie CPU contre CPU se joue entièrement en Rust, ce qui permet la comparaison à l'octet et la vitesse des simulations (ADR 0700).

## Corps

La question posée par Fable :

> « Rust, question 5 sur 6 — qui décide pour le CPU quand le moteur est en Rust ? La politique `baseline` (en PHP) répond à chaque demande du moteur : première cible offerte, fermer la React Step, etc. Pour qu'une partie CPU contre CPU se joue entièrement en Rust (le but : la vitesse des simulations), il faut une politique côté Rust. »

Les réponses proposées : « `baseline` portée en Rust, à l'identique », « Le PHP décide, le Rust applique », « Les deux, PHP d'abord ».

La réponse de Raulnet :

> « `baseline` portée en Rust, à l'identique »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

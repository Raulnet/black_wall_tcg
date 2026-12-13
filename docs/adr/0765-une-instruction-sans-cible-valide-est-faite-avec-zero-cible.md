# ADR 0765 — Une instruction sans cible valide est faite avec zéro cible

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Sans cible valide, l'instruction se résout avec zéro cible et n'est pas redemandée.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.

## Corps

La question posée par Fable :

> « Doute de règle 21 sur 53 — choisir « aucune cible ». Règle 10.31.2 : « If an effect requires you to choose a specific number of targets, you must choose that number of targets. If you can't, choose as many valid targets as possible up to that number instead. » Quand il n'y a aucune cible valide, l'instruction est-elle quand même « faite » (avec zéro cible), ce qui compte pour un « If you do » qui suit ? »

La réponse de Raulnet :

> « A : faite avec zéro cible »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

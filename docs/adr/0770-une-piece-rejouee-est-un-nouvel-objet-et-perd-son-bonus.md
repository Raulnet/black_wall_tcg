# ADR 0770 — Une pièce rejouée est un nouvel objet et perd son bonus

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Une Unit qui quitte le field puis y revient n'a plus le bonus qu'elle avait reçu.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.

## Corps

La question posée par Fable :

> « Doute de règle 30 sur 53 — Japantown Jonin : « {Play} Give a friendly Unit +2 power this turn. » La Unit qui a reçu le +2 quitte le field puis y revient dans le même tour (rejouée depuis le trash par un effet, par exemple). A-t-elle encore le +2 ? »

La réponse de Raulnet :

> « A : non, c'est un nouvel objet »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

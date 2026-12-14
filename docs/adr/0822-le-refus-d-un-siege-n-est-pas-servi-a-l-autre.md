# ADR 0822 — Le refus d'un siège n'est pas servi à l'autre

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md`

## Contexte

Deuxième question ouverte de la fiche E9/4.3 : une action refusée par une règle laisse une ligne au journal.

## Décision

La ligne d'un refus n'est servie qu'au siège refusé ; l'autre siège ne la reçoit pas. Un compte qui n'est aucun siège lit toujours le journal entier.

## Conséquences

- L'agent servait la ligne à l'autre siège sans son contenu : elle est retirée de ce qu'il reçoit.
- Le journal stocké ne change pas (ADR 0730 : le masquage est à la lecture).

## Corps

La question posée par Fable :

> « Journal masqué, question 2 sur 3 — le refus de l'autre siège. Quand une action de l'adversaire est refusée par une règle, le journal en garde une ligne. Que lit le siège qui n'a pas tenté l'action ? »

Les réponses proposées : « La ligne, sans son contenu (en place) », « Rien du tout », « La ligne entière ».

La réponse de Raulnet :

> « Rien du tout »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

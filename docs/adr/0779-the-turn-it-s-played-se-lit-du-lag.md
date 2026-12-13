# ADR 0779 — « The turn it's played » se lit du Lag

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Une Unit est « jouée ce tour » tant qu'elle porte la condition Lag.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.

## Corps

La question posée par Fable :

> « Doute de règle 39 sur 53 — « the turn it's played ». Nadia : « … this Unit can attack their Gig area the turn it's played. » Sandayu Oda : « This Unit can attack rival Units the turn it's played. » MaxTac Suppression Team : « Rival Units can't attack the turn they're played. » Règle 11.3.1 : « Lag is a condition applied to Units when they enter the field. » Règle 11.3.2 : « At the end of each turn, all Units lose the “Lag” condition. » Comment le moteur sait-il qu'une Unit a été « jouée ce tour » ? »

La réponse de Raulnet :

> « A : elle a le Lag »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

# ADR 0751 — Le choix des dés à voler attend les effets en attente

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Le choix des dés à voler est une action de jeu : il n'est pas demandé tant qu'un effet attend.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.

## Corps

La question posée par Fable :

> « Doute de règle 3 sur 53 — un effet en attente pendant un vol. Règle 10.11.1 : « You cannot take any game actions until all pending effects are resolved. » Règle 11.5.1.4 : « Before moving any Gigs, select all the Gigs the actor steals from the rival Gig area. » Le moteur ne pose aucune demande du tour (y compris le choix des dés à voler) tant qu'un effet attend. Le choix des dés à voler est-il une « game action » ? »

La réponse de Raulnet :

> « A : oui, il attend les effets »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

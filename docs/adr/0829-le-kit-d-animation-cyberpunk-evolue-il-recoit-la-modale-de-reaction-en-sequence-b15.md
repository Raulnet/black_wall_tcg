# ADR 0829 — Le kit d'animation Cyberpunk évolue : il reçoit la modale de réaction, en séquence B15

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (dit en conversation le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/3.4-le-kit-d-animation-recoit-la-modale-de-reaction-b15.md`

## Contexte

L'ADR 0828 fait passer les déclenchements (Blocker, Quick, événements) par une modale que le kit d'animation ne montre pas : le kit, qui fait foi pour chaque geste, peint ces réponses dans la boîte du bas.

## Décision

Le kit d'animation peut évoluer : il intègre la modale de réaction, par exemple en une séquence B15.

## Conséquences

- Le kit reste la référence de forme : la modale s'y dessine d'abord, le plateau la reprend ensuite.
- La copie `public/cyberpunk/night-city/` reste à l'octet celle du kit : elle est recopiée après son évolution, jamais retouchée à part.
- La fiche E9/5.26 dépend de la fiche qui ajoute B15.

## Corps

> « Je pense qu'on peu même faire évoluer le kit d'animation pour lui intégrer la modal de reaction, example animation B15 »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

# ADR 0843 — « Annuler », dans la modale d'ajustement d'un Gig, envoie 0

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/3.5-le-kit-d-animation-recoit-la-modale-d-ajustement-d-un-gig.md`

## Contexte

L'ADR 0841 donne à l'ajustement d'un Gig une modale avec « + », « − », « OK » et « Annuler ». Le moteur ne sert aucune réponse qui revienne au choix du Gig ; il sert le 0 quand la carte dit « by up to N ».

## Décision

« Annuler » envoie 0 : rien n'est ajusté, la suite de l'effet se résout. Il est éteint, avec sa raison, quand la carte impose l'ajustement.

## Conséquences

- Aucune fiche côté moteur. La fiche E9/5.34 branche cette forme sur le plateau.

## Corps

La question posée par Fable :

> « Modale d'ajustement d'un Gig (3.5, visible dans `.local/design/cyberpunk/cp-anim-kit.html`, séquences B8, B11, B15). Elle montre le Gig, « − », « 5 → 8 +3 », « + », puis « Annuler » et « OK ». Ce que le moteur offre : une fois le Gig choisi, une réponse par nombre (+3, +2, +1) et le 0 seulement quand la carte dit « by up to N » ; aucune réponse ne permet de revenir au choix du Gig. Dans le kit, « Annuler » envoie donc 0 (rien n'est ajusté, la suite de l'effet se résout), et il est éteint quand l'ajustement est obligatoire. Que doit faire « Annuler » ? »

Les réponses proposées : « Envoyer 0 (en place) », « Revenir au choix du Gig », « Retirer « Annuler » ».

La réponse de Raulnet :

> « Envoyer 0 (en place) »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.

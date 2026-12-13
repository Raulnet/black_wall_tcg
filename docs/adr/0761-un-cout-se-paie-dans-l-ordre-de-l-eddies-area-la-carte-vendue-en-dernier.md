# ADR 0761 — Un coût se paie dans l'ordre de l'Eddies area, la carte vendue en dernier

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Le paiement dépense les Eddies dans l'ordre de la zone, la carte vendue ce tour en dernier, sans choix du joueur.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.
- Le doute 2.7 n°1 (les effets qu'un appel saute) est sans objet depuis que les effets sont exécutés.

## Corps

La question posée par Fable :

> « Doute de règle 15 sur 53 — quelles cartes paient un coût. (Le 14, « quels effets un appel saute », n'a plus d'objet : le moteur exécute maintenant tous les effets.) Règle 11.11.1 : « “Pay” is a game action in which you spend a number of Eddies and/or Legends in the Legends area equal to a cost. » Aucune règle ne dit lesquels. Le moteur dépense les Eddies dans l'ordre de l'Eddies area, la carte vendue ce tour (face visible) en dernier ; le joueur ne choisit pas. Que veut-on ? »

La réponse de Raulnet :

> « A : ordre de la zone, la vendue en dernier »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

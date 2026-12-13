# ADR 0776 — Le {Quick} d'une Legend du Legends area ne s'active pas en React Step

**Date** : 2026-12-13
**Statut** : remplacée par ADR-0801
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

« on the field » se lit à la lettre : l'effet s'active en phase principale seulement.

## Conséquences

- Le moteur exécute déjà cette lecture : rien ne change dans `Game/`.

## Corps

La question posée par Fable :

> « Doute de règle 36 sur 53 — le {Quick} d'une Legend restée dans le Legends area. Dum Dum (Maelstrom Triggerman, Legend de coût nul, jamais au field) : « {Quick} 1 €$, {Spend} Give a friendly Unit +1 power this turn for each of its equipped Gear. » Règle 11.30.1.2 : « A card with the {QUICK} keyword alongside other effect text means “While this card is face-up on the field, you can use this effect during the React Step by paying its cost.” » Peut-on activer cet effet pendant la React Step alors que Dum Dum est dans le Legends area ? (Même question pour Goro Takemura: Vengeful Bodyguard.) »

La réponse de Raulnet :

> « A : non, phase principale seulement »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

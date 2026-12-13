# ADR 0763 — Le {Defeated} d'un Gear ne se déclenche que si le Gear est visé

**Date** : 2026-12-13
**Statut** : remplacée par ADR-0798
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

Un Gear qui part au trash avec son porteur vaincu ne déclenche pas son `{Defeated}` ; seul un effet qui vainc le Gear lui-même le déclenche.

## Conséquences

- **Le moteur exécute l'autre lecture** (le `{Defeated}` lu sur le porteur vaincu) : une fiche de correction du moteur est à cadrer, avec sa mesure rejouée.
- Carte du corpus concernée : `the-relic-experimental-biochip`.

## Corps

La question posée par Fable :

> « Doute de règle 17 sur 53 — The Relic (Experimental Biochip, Gear, coût 5, +3) : « {Defeated} Play another Unit with cost 9 or less from your trash for free. Then, bottom-deck this Unit. » Règle 11.23.1 : « The {DEFEATED} trigger is shorthand for “When this Unit, Legend, or Gear is defeated, [...]” » Règle 11.6.3 : « When a Unit or Legend is defeated, all of its equipped Gear moves with it to the trash. » Quand le PORTEUR est vaincu (et non le Gear visé lui-même), le {Defeated} du Gear se déclenche-t-il ? »

La réponse de Raulnet :

> « B : seulement si le Gear est visé »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.

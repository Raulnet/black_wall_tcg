# ADR 0658 — Un relevé s'ouvre pour les chaînes de One Piece et de Cyberpunk

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/ecrans/E3-chaines-de-deck/0.1-ce-que-les-chaines-de-one-piece-et-de-cyberpunk-demandent.md`

## Contexte

Raulnet a demandé si One Piece et Cyberpunk ont, comme Riftbound, un tableau des cartes qui s'enchaînent, et s'ils passent par un contrat du Core. Fable a répondu : le contrat `DeckChainsInterface` existe et seul Riftbound l'implémente ; One Piece mesure ses chaînes comme un KPI de son analyse (`effect_chains`), hors du contrat ; Cyberpunk n'a pas de chaîne carte → carte, son graphe relie les cartes à travers des clefs. Fable a proposé d'ouvrir un relevé.

## Décision

Raulnet, le 2026-12-08 : « Oui, ouvre un relevé pour les chaînes de One Piece et Cyberpunk ».

## Conséquences

- Une étape s'ouvre au chantier des écrans, par un relevé qui n'écrit aucun code : ce que le contrat attend, ce que One Piece mesure déjà, ce qu'une chaîne serait pour Cyberpunk, et les questions pour Raulnet.
- Rien n'est décidé sur la forme : ni que One Piece ou Cyberpunk implémentent le contrat, ni où le tableau s'affiche.
- Lecture de Fable, marquée comme telle : le relevé part dès qu'un des deux agents de la cyberpunk E7 a rendu sa task (deux agents de front au plus).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

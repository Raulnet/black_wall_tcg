# ADR 0350 — Une carte One Piece qui arrive épuisée ne « devient » pas épuisée

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.25
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md`

## Contexte

`OP14-032` : « [Your Turn] When this Character becomes rested, rest up to 1 of your opponent's Characters with a cost
of 4 or less. » La FAQ ne porte aucune des huit cartes à cette fenêtre sur ce point. L'ADR 0344 n'ouvre la fenêtre que
sur le passage de redressée à épuisée et avait enregistré la question.

Deux lectures étaient posées : **A** — une carte jouée épuisée (« play … rested ») ne le devient pas, la fenêtre ne
s'ouvre pas ; **B** — la carte « devient » épuisée en entrant, la fenêtre s'ouvre.

## Décision

Lecture **A**. « becomes rested » est un passage de redressée à épuisée. Une carte qui arrive épuisée sur le terrain
n'ouvre pas la fenêtre.

## Conséquences

- Le moteur fait déjà cela (ADR 0344) : aucun code ne change.
- La question 2 de la fiche E5/3.6.25 est close.

## Corps

Une carte qui arrive épuisée ne « devient » pas épuisée.

## Origine

Réponse de Raulnet du 2026-11-23 à la question enregistrée par la fiche E5/3.6.25.

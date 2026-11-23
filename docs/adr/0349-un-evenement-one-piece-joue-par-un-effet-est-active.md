# ADR 0349 — Un Événement One Piece joué par un effet est activé

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.25
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md`

## Contexte

`OP04-053` *Page One* : « [DON!! x1] [Once Per Turn] When you activate an Event, draw 1 card. Then, place 1 card from
your hand at the bottom of your deck. » (aussi `OP10-003` *Sugar*). La FAQ (`qa_op04`, `qa_op10`) dit seulement
qu'activer un `[Trigger]` n'est pas activer un Événement. Le moteur n'ouvrait la fenêtre qu'en phase Principale et en
`[Contre]`.

Deux lectures étaient posées : **A** — un Événement qu'un effet joue (« play up to 1 card … », ADR 0254) est activé
(`2.7.3`, `4.7.1`), la fenêtre s'ouvre ; **B** — `2.7.3` décrit l'activation d'un Événement de la main en payant
son coût, un Événement joué par un effet n'est pas « activé ».

## Décision

Lecture **A**. Un Événement joué par un effet est activé : il ouvre la fenêtre « When you activate an Event », comme
un Événement activé de la main. Activer un `[Trigger]` n'est toujours pas activer un Événement (FAQ).

## Conséquences

- La fenêtre « quand tu actives un Événement » s'ouvre aussi là où un effet joue un Événement ; à écrire dans un lot
  du moteur.
- La question 1 de la fiche E5/3.6.25 est close.

## Corps

Un Événement joué par un effet est activé et ouvre « When you activate an Event ».

## Origine

Réponse de Raulnet du 2026-11-23 à la question enregistrée par la fiche E5/3.6.25.

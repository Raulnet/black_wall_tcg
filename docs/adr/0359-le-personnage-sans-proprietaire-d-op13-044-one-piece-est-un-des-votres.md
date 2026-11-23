# ADR 0359 — Le « 1 Character » sans propriétaire d'`OP13-044` (One Piece) est un de vos Personnages

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.28
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.28-le-moteur-lit-le-schema-1-10.md`

## Contexte

`OP13-044` : « Give up to 1 rested DON!! card to your Leader with a type including "Whitebeard Pirates" or 1 Character
with a type including "Whitebeard Pirates". » La seconde branche du destinataire n'imprime pas de propriétaire ;
l'artefact 1.10 la laisse sans `owner`, comme imprimé (ADR 0353). La FAQ n'a aucune entrée pour cette carte. Le moteur
sautait l'effet, avec un manque nommé.

Deux lectures étaient posées : **A** — seulement un de vos Personnages (`6.5.5.1`, et toutes les autres formes du
moteur) ; **B** — n'importe quel Personnage de ce type, y compris un Personnage adverse.

## Décision

Lecture **A**. Le destinataire d'une DON!! donnée par un effet, quand une branche n'imprime pas de propriétaire, est une
carte du joueur de l'effet.

## Conséquences

- À écrire dans un lot du moteur : le destinataire sans propriétaire d'un `give_don` se lit comme `your`. L'artefact
  n'est pas changé, il reste ce que la carte imprime.
- La question de la fiche E5/3.6.28 est close.

## Corps

Le destinataire sans propriétaire d'une DON!! donnée par un effet est une carte du joueur de l'effet.

## Origine

Réponse de Raulnet du 2026-11-23 à la question « OP13-044 » de la fiche E5/3.6.28.

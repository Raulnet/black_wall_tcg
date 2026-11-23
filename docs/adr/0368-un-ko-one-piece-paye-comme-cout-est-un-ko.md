# ADR 0368 — Un K.O. One Piece payé comme coût est un K.O.

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur la question enregistrée par la fiche E5/3.6.29
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.29-le-corpus-entier-neuvieme-lot.md`

## Contexte

`OP14-080` : « [Activate: Main] [Once Per Turn] You may K.O. 1 of your {Thriller Bark Pirates} type Characters: … ». La
FAQ ne porte aucune carte sur ce point ; elle dit seulement que l'`[En cas de KO]` du Personnage s'active, après l'effet.
Le moteur sautait l'effet, avec un manque nommé, quand une protection imprimée en jeu pouvait concerner ce K.O.

Deux lectures étaient posées : **A** — c'est un K.O. (`10.2.1.2`) : un Personnage que « cannot be K.O.'d » protège ne
peut pas payer le coût (`1.3.3`, `8.3.1.3`), et un remplacement peut s'appliquer, le coût n'étant alors pas payé tel
qu'imprimé (`8.3.1.7`) ; **B** — le coût est une action du joueur, hors des protections et des remplacements.

## Décision

Lecture **A**. Un K.O. payé comme coût est un K.O. : les protections du K.O. écartent le Personnage des candidats du
coût, et un remplacement de K.O. peut s'y appliquer.

## Conséquences

- À écrire dans un lot du moteur : les protections imprimées lues sur les candidats du coût, et le remplacement offert
  pendant le paiement ; un coût dont le K.O. a été remplacé n'est pas payé tel qu'imprimé (`8.3.1.7`).
- La question 2 de la fiche E5/3.6.29 est close.

## Corps

Un K.O. payé comme coût est un K.O. : protections et remplacements s'y appliquent.

## Origine

Réponse de Raulnet du 2026-11-23 à la question 2 de la fiche E5/3.6.29.

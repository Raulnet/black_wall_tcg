# ADR 0292 — Une instruction différée One Piece s'applique même si la carte a quitté le terrain

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, l'obligation reste* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.15-le-moteur-lit-le-schema-1-8.md` (la question enregistrée)

## Contexte

`OP08-074` imprime « [Activate: Main] [Once Per Turn] If you have no other [Black Maria] Characters, add up to 5 DON!! cards
from your DON!! deck and rest them. Then, at the end of this turn, return DON!! cards from your field to your DON!! deck
until you have the same number of DON!! cards on your field as your opponent. » Le règlement ne dit rien de la partie
différée d'un effet déjà résolu. Si la carte quitte le terrain avant la fin du tour, l'obligation pouvait rester (lecture
A, celle que le moteur écrit) ou tomber avec la carte (lecture B).

## Décision

Lecture **A** : l'effet résolu a créé l'obligation ; elle **s'applique à la fin du tour même si la carte a quitté le
terrain**.

## Conséquences

- Le moteur ne change pas.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
- La règle vaut pour toute instruction différée d'un effet résolu, pas pour une carte.

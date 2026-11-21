# ADR 0280 — « place them at the top or bottom of the deck in any order » One Piece se lit comme l'ADR 0277, pour tout nombre de cartes

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, comme Streusen* », « *Comme Vision poour riftbound en Gros Vsion2 pour 2 carten ,Vision 1
carte Vision5 5 cartes, etc...* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `reorganized_order`, et le `top_or_bottom` des
vingt-quatre cartes)

## Contexte

L'[ADR 0277](0277-reorganize-them-and-place-them-at-the-top-or-bottom-one-piece-se-fait-carte-par-carte.md) a tranché
« reorganize them in any order and place them at the top or bottom of your deck » (`OP17-050`, `OP18-053`) : carte par
carte. Vingt-quatre cartes du corpus impriment l'autre tournure, « Look at N cards from the top of your deck and place
them at the top or bottom of the deck in any order ». Il restait à confirmer qu'elle se lit de même.

## Décision

Les deux tournures se lisent **de même** : le joueur regarde les N cartes, en place autant qu'il veut sous le deck, et
place le reste au-dessus dans l'ordre qu'il veut.

C'est une même mécanique à valeur N : 1 carte, 2 cartes, 5 cartes, etc.

## Conséquences

- La lecture s'écrit pour N, jamais pour le nombre imprimé sur une carte.
- L'artefact des vingt-quatre cartes et celui de `OP17-050` et `OP18-053` portent la même forme.

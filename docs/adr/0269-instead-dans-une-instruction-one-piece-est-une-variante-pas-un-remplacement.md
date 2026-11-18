# ADR 0269 — « Instead » dans une instruction One Piece est une variante, pas un effet de remplacement

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, c'est une variante la carte dit chosis un ennemis qui a 4 ou moins MAIS si tu as 15 cartes en trash
Choisie une carte ennemies avec 6 ou moins* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `instead_of_instruction`, montée du schéma)

## Contexte

`OP04-094` imprime « [Main] Choose up to 1 of your opponent's Characters with a cost of 4 or less and K.O. it. If you have
15 or more cards in your trash, choose up to 1 of your opponent's Characters with a cost of 6 or less instead of a
Character with a cost of 4 or less. » ; `OP12-096` et `OP04-040` portent la même construction. Le mot « instead » pouvait
en faire un effet de remplacement au sens de `8.1.3.4`, comme le remplacement d'un K.O. ou d'un dégât.

## Décision

C'est une **variante** de l'instruction : la carte dit de choisir une cible de coût 4 ou moins, MAIS, si la condition
tient, de choisir une cible de coût 6 ou moins. Il n'y a pas d'effet de remplacement.

## Conséquences

- L'artefact porte une instruction et sa variante sous condition, pas un `Effect.replaces`.
- Une carte qui parlerait des effets de remplacement ne touche pas ces cartes.
- Quand la variante est écrite « you may … instead », le joueur choisit laquelle des deux versions il applique.

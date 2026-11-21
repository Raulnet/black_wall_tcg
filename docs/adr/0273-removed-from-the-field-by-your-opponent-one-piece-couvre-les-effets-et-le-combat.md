# ADR 0273 — « removed from the field by your opponent » One Piece couvre les effets adverses et le combat

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *B, effets et combat* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `player_cause`, montée du schéma)

## Contexte

`OP15-098` imprime « If your {Sky Island} type Character with 6000 base power or more would be removed from the field by
your opponent, you may add 1 card from the top of your Life cards to your hand instead. » ; `EB05-061` porte la même forme.
Les cinquante-six autres cartes du corpus impriment « by your opponent's effect(s) ». Sans le mot « effect », la cause
pouvait se lire comme la forme courte de « by your opponent's effect » (lecture A), ou comme tout ce que l'adversaire fait
au Personnage, ses effets et le K.O. d'un combat (lecture B).

## Décision

Lecture **B** : « by your opponent » couvre les **effets** de l'adversaire **et le combat**.

## Conséquences

- Un Personnage que la phrase désigne et qui perd un combat contre une attaque adverse est protégé par le remplacement.
- Un Personnage retiré par un effet de son propre contrôleur ne l'est pas.
- L'artefact porte une cause qui est un joueur, et non la seule cause « effet de carte adverse ».
- « by your opponent's effect(s) », imprimé ailleurs, garde sa lecture : les effets seulement.

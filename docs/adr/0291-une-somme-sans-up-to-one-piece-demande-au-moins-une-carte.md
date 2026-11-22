# ADR 0291 — Une somme sans « up to » One Piece demande au moins une carte, tant qu'une carte est désignable

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *B, au moins un* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.15-le-moteur-lit-le-schema-1-8.md` (la question enregistrée)

## Contexte

`OP17-119` imprime « [On Play] K.O. your opponent's Characters with a total cost of 4 or less. » L'[ADR 0229](0229-un-cout-total-sans-quantite-imprimee-one-piece-le-joueur-choisit-les-cartes.md)
dit que le joueur choisit les cartes de la somme. La carte n'imprime pas « up to » ; `8.4.4.1` ne permet de ne rien
choisir que si « jusqu'à » est précisé. Trois lectures : le joueur peut ne rien désigner (A) ; il désigne au moins une
carte tant qu'une carte est désignable, puis s'arrête quand il veut (B, celle que le moteur écrit) ; il désigne autant de
cartes que possible (C).

## Décision

Lecture **B** : tant qu'une carte est désignable, le joueur en désigne **au moins une** ; ensuite il termine quand il
veut.

## Conséquences

- Le moteur ne change pas : la première demande n'offre pas « Ne rien choisir » tant qu'une carte est désignable.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.
- La règle vaut pour toute somme sans « up to », pas pour une carte.

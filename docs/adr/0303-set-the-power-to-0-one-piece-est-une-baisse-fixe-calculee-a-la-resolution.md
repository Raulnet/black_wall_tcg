# ADR 0303 — « Set the power to 0 » One Piece est une baisse fixe, calculée à la résolution

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Réponse confirmée par Bandai : le Personnage passe à 2000 de puissance. L'effet « Set the power to 0 » n'impose pas une puissance de 0 en permanence. Il crée une réduction de puissance fixe, calculée au moment de sa résolution.* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 15 du bilan)

## Contexte

`OP07-002` et `EB04-010` impriment « [On Play] Set the power of up to 1 of your opponent's Characters to 0 during this
turn. » `4.12.1` dit que la puissance « est réduite au nombre de points de puissance stipulé au moment de l'activation
de cet effet ». La question : un Personnage à 6000 passé à 0, puis qui reçoit +2000, vaut-il 2000 (lecture A, une baisse
calculée une fois, celle que le moteur écrit) ou 0 (lecture B, une puissance verrouillée) ?

## Décision

Lecture **A**, confirmée par Bandai : le Personnage passe à 2000. L'effet n'impose pas une puissance de 0 en permanence ;
il crée une **réduction de puissance fixe, calculée au moment de sa résolution**.

## Conséquences

- Le moteur ne change pas : la baisse est fixée quand l'effet s'applique, les hausses et les baisses suivantes s'y
  ajoutent.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.

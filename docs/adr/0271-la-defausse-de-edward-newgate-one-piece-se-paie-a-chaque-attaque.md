# ADR 0271 — « unless your opponent trashes 2 cards … whenever they attack » One Piece se paie à chaque attaque

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui On defausse 2 cartes pour Chaque Attaque* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `attack_tax`, montée du schéma)

## Contexte

`OP08-043` imprime « [On Play] If your Leader's type includes "Whitebeard Pirates" and you have 2 or less Life cards,
select all of your opponent's Characters on their field. Until the end of your opponent's next turn, none of the selected
Characters can attack unless your opponent trashes 2 cards from their hand whenever they attack. » La défausse pouvait se
lire comme un paiement à chaque attaque (lecture A), ou comme une condition qui, remplie une fois, lève l'interdiction
pour la durée restante (lecture B).

## Décision

Lecture **A** : l'adversaire défausse 2 cartes de sa main pour **chaque** attaque d'un Personnage choisi.

## Conséquences

- Deux Personnages choisis qui attaquent dans le même tour coûtent 4 cartes à l'adversaire.
- Une attaque d'un Personnage choisi sans défausse est interdite, que l'adversaire ait déjà défaussé pour une attaque
  précédente ou non.
- L'artefact porte un coût répété par attaque sous l'interdiction, et non une condition passée.
- Lecture de Fable : la défausse se règle à la déclaration de l'attaque (`7.1.1.1`), et l'adversaire décide à chaque
  déclaration.

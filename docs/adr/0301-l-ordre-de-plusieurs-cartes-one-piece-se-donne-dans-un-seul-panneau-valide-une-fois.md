# ADR 0301 — L'ordre de plusieurs cartes One Piece se donne dans un seul panneau, validé une fois

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *On peut utiliser le panel du muligan, le panel s'ouvre pour X cards, on selectionnne cette qu'on garde, puis ont classe les carte avec le drague and drop et on valid* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md` (question 12 du bilan), à cadrer

## Contexte

`3.1.7` laisse au propriétaire l'ordre des cartes placées ensemble dans une zone, `3.1.8` le cache à l'adversaire. Le
moteur en Draft offre une réponse par permutation (`place_in_order`, jusqu'à 120 réponses pour cinq cartes). L'autre
forme proposée était une carte à la fois.

## Décision

Le joueur répond dans **un seul panneau**, celui du mulligan : il s'ouvre pour les X cartes, le joueur sélectionne
celles qu'il garde, classe les autres par glisser-déposer, puis **valide une fois**.

## Conséquences

- La forme « une carte à la fois » n'est pas retenue.
- Lecture de Fable : côté moteur, c'est une seule demande dont la réponse porte la sélection et l'ordre complet ; le
  moteur vérifie la réponse au lieu d'énumérer chaque permutation. Le fait enregistré reste l'ordre final.
- Lecture de Fable : le même panneau sert à « place them at the top or bottom of the deck in any order »
  ([ADR 0280](0280-place-them-at-the-top-or-bottom-of-the-deck-in-any-order-one-piece-se-lit-comme-l-adr-0277.md)), chaque
  carte y étant rangée dessus ou dessous.
- La ligne correspondante de la table des questions de règle ouvertes du moteur est close.

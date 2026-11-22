# ADR 0316 — Les cartes One Piece servies par la liste asia-en gardent leurs propres Sets

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui pour 1 et 3* », en réponse à « je recommande de les laisser à part : on voit ainsi d'où vient la carte ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md`

## Contexte

La fiche E1/4.1.2 a fait entrer 32 numéros par la liste asia-en ([ADR 0314](0314-le-corpus-one-piece-prend-a-la-liste-asia-en-les-numeros-qu-aucune-autre-ne-sert.md)).
Elle les a laissés dans les Sets de cette liste, « Promotion card » (`556901`) et « Limited Product Card » (`556801`),
au lieu de les rattacher à « Carte promo » comme le supplément anglais le fait pour ses pages sans code.

## Décision

Les cartes servies par la liste asia-en **gardent leurs propres Sets**. `/cards` montre « Promotion card » et « Limited
Product Card » à côté de « Carte promo ».

## Conséquences

- Le corpus et l'écran disent quelle liste a servi une carte.
- Rien ne change dans le code livré par la 4.1.2.

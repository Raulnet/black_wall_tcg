# ADR 0433 — Une carte One Piece porte le même nom dans le panneau et dans le journal, dans la langue de la page

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.7-jouer-un-personnage-a-l-ecran-et-le-tampon-de-paiement.md`

## Contexte

La Demande du panneau nomme une carte par le catalogue que la page sert (« To play Namur ») ; le journal la nomme par
`cardname`, que le serveur compose (« play Namule (1) »). La même carte porte deux noms à l'écran. Relevé par les
E6/4.7 et 4.20.

## Décision

Raulnet retient **le nom français partout en français, l'anglais en anglais** : le panneau et le journal affichent le
même nom, dans la langue de la page.

## Conséquences

- Les deux sources s'alignent : une fiche relève d'où vient l'écart (le catalogue de la page ou `JournalCardNames`) et
  corrige celle qui ne suit pas la langue rendue.
- La langue de référence pour compiler le texte des cartes reste l'anglais (ADR 0206) ; cette décision ne touche que
  le nom affiché.

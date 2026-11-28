# ADR 0454 — Quatre réponses de Raulnet sur les cartes déplacées par un effet One Piece : la carte révélée par une recherche se montre

**Date** : 2026-11-28
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.20-les-cartes-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes-de-journal.md`

## Contexte

La E5/4.20 a enregistré quatre questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option B de la première et l'option A des trois autres.

1. **La carte révélée par une recherche est montrée aux deux joueurs** (« reveal up to 1 … and add it to your hand »,
   `OP17-089`, `OP09-095`) : un mouvement `reveal` de la carte que l'instruction désigne, son numéro servi aux deux
   sièges le temps du rang. L'écrit (aucun `reveal`, la carte nommée par sa place à l'autre siège) est à reprendre.
2. **Un rang dont seule la résolution change est dit en entier** par ses mouvements `effect` : il n'est pas `partial`.
3. **Les treize gabarits de journal sont validés tels qu'écrits**, dont les deux ajoutés, `effect.search` et
   `effect.to_deck_count`.
4. **Une carte posée seule dans un deck ou une Vie vide est servie `position: bottom`.**

## Conséquences

- Le point 1 demande une reprise du moteur : le `reveal` d'une recherche, et le masquage d'`OnePieceHiddenCards` étendu
  à la carte révélée le temps du rang. Elle fait l'objet d'une fiche insérée, E5/4.20.1.
- Rien à reprendre pour les points 2 à 4.

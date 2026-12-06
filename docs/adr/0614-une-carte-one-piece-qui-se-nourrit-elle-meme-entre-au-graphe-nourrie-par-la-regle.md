# ADR 0614 — Une carte One Piece qui se nourrit elle-même entre au graphe, nourrie par la règle

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 7 du relevé de la one-piece E8/0.1 : 432 cartes du corpus portent une demande sur elles-mêmes — `[DON!! xN]` (223, nourri par le joueur qui donne ses DON!!) et `[On K.O.]` (209, nourri par le combat ou par un effet adverse). Fable a proposé : A, hors du graphe, nommées dans les limites ; B, dans le graphe, nourries par la règle, comme Cyberpunk ([ADR 0600](0600-une-carte-qui-se-nourrit-elle-meme-est-dans-le-graphe-nourrie-par-la-regle.md)). La règle compte déjà comme fournisseur ([ADR 0610](0610-la-regle-du-jeu-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece.md)).

## Décision

Raulnet, le 2026-12-06 : « B — dans le graphe, nourries par la règle ».

## Conséquences

- Une carte dont la demande porte sur elle-même (`[DON!! xN]`, `[On K.O.]`) entre au graphe d'interaction, reliée au nœud « règle » qui la nourrit.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

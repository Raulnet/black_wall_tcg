# ADR 0610 — La règle du jeu compte comme fournisseur dans le graphe d'interaction One Piece

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 3 du relevé de la one-piece E8/0.1 : sept clefs sont nourries par le règlement sans aucune carte — les DON!! de la Phase DON!!, donner une DON!!, la Défausse remplie par un K.O. ou un Événement, la Vie de départ, les dégâts qui font perdre une Vie, le K.O. du perdant d'un combat, l'attaquant qui se repose (les numéros de règle sont dans le relevé). Fable a proposé : A, oui, un nœud « règle » par clef ; B, non, des cartes seules. Cyberpunk a retenu le nœud règle ([ADR 0597](0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)).

## Décision

Raulnet, le 2026-12-06 : « A — oui, un nœud « règle » par clef ».

## Conséquences

- Le graphe d'interaction d'un deck One Piece porte un nœud « règle » pour chaque clef que le règlement nourrit.
- Une demande que seule la règle nourrit apparaît dans le graphe même quand aucune carte de la liste ne la fournit.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

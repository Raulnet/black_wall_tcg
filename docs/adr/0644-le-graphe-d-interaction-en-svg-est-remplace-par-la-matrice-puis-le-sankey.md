# ADR 0644 — Le graphe d'interaction en SVG est remplacé par la matrice puis le Sankey

**Date** : 2026-12-07
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : —

## Contexte

Raulnet a déposé un brief de refonte de l'analyse de deck (`.local/design/deck-analysis/deck-analysis-brief.md`, hors dépôt). Pour les interactions, il demande trois vues, dans cet ordre : la liste offre / demande, une matrice cartes × clefs en tableau HTML, un Sankey cartes → clef → cartes dont l'épaisseur est le nombre d'exemplaires ; « pas de réseau à ressorts ». Le graphe livré est un SVG avec repli à six et aperçu de carte ([ADR 0605](0605-le-graphe-d-interaction-cyberpunk-garde-son-dessin-svg.md), [ADR 0606](0606-le-seuil-de-repli-du-graphe-d-interaction-cyberpunk-reste-a-six.md)), ouvert par le bouton de l'onglet « Interactions » ([ADR 0637](0637-l-onglet-interactions-cyberpunk-montre-la-table-le-graphe-s-ouvre-par-un-bouton.md)). Fable a proposé : A, il est remplacé par la matrice puis le Sankey ; B, il reste, et les nouvelles vues s'ajoutent.

## Décision

Raulnet, le 2026-12-07 : « A — il est remplacé par la matrice puis le Sankey ».

## Conséquences

- Les interactions d'un deck se lisent en trois vues : la liste offre / demande, la matrice cartes × clefs, le Sankey.
- Le graphe en SVG, son repli à six et son module se retirent une fois les nouvelles vues livrées ; d'ici là il reste en place.
- Les ADR 0605 et 0606 ne valent plus à ce moment-là ; l'ADR 0637 se relit ainsi : le bouton ouvre les nouvelles vues.
- Lecture de Fable, marquée comme telle : l'aperçu de carte se garde sur les cartes nommées dans les nouvelles vues ; la décision vaut pour Cyberpunk, et pour One Piece quand son analyse suivra son design.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

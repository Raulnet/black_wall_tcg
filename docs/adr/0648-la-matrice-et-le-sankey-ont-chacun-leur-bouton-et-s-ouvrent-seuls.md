# ADR 0648 — La matrice et le Sankey ont chacun leur bouton et s'ouvrent seuls

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`

## Contexte

Question 1 du relevé de la cyberpunk E7/0.1 : le bouton sous la table offre / demande ouvre une fenêtre en grand, par-dessus la page, sur la fiche d'un deck comme dans le constructeur ; elle montrera la matrice cartes × clefs et le Sankey au lieu du graphe actuel ([ADR 0644](0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md)). Fable a proposé : A, les deux vues dans la même fenêtre, la matrice puis le Sankey dessous, un seul bouton ; B, deux boutons, chacun ouvre sa vue seule.

## Décision

Raulnet, le 2026-12-08 : « B ».

## Conséquences

- Sous la table offre / demande, deux boutons côte à côte : l'un ouvre la matrice, l'autre le Sankey ; la fenêtre par-dessus la page ne montre qu'une vue à la fois.
- Lecture de Fable, marquée comme telle : la fenêtre livrée en cyberpunk E6 (titre, « Close », Échap, retour du focus) se garde pour les deux vues ; les libellés des boutons se proposent à la livraison.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

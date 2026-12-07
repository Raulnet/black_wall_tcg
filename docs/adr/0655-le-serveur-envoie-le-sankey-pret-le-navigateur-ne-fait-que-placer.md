# ADR 0655 — Le serveur envoie le Sankey prêt, le navigateur ne fait que placer

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`

## Contexte

Question 8 du relevé de la cyberpunk E7/0.1 : le placement du Sankey se calcule dans le navigateur ([ADR 0646](0646-d3-sankey-est-servi-en-local-le-sankey-se-dessine-au-navigateur.md)) ; une carte qui fournit et demande doit y être deux nœuds, un de chaque côté ; la fenêtre actuelle relit les interactions du deck à chaque ouverture. Fable a proposé : A, la même lecture qu'aujourd'hui, le navigateur en tire les nœuds et les liens ; B, le serveur envoie le Sankey prêt (nœuds, liens) avec le dessin de l'analyse, le navigateur ne fait que placer — et a recommandé B.

## Décision

Raulnet, le 2026-12-08 : « B — le serveur envoie le Sankey prêt ».

## Conséquences

- Le plugin prépare les nœuds et les liens du Sankey (le dédoublement d'une carte qui fournit et demande, les règles, les fournitures imprimées, les clefs sans fournisseur, les étiquettes) et les sert avec le dessin de l'analyse.
- Le navigateur passe ces données à `d3-sankey` et dessine ; il ne dérive rien du graphe.
- Dans le constructeur, le Sankey suit le deck à la relecture du dessin, comme la table offre / demande ; aucune requête ne part à l'ouverture de la fenêtre.
- Lecture de Fable, marquée comme telle : la matrice, dessinée au serveur, vient avec le même dessin ; la route `/interactions` reste tant que le graphe en SVG la lit.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

# ADR 0657 — Le graphe en SVG quitte l'écran dès la matrice livrée

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md`

## Contexte

Question 10 du relevé de la cyberpunk E7/0.1 : le graphe en SVG se retire une fois les nouvelles vues livrées ([ADR 0644](0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md)), et la matrice sera livrée avant le Sankey. Fable a proposé : A, dès la matrice livrée, le bouton ouvre les nouvelles vues, le graphe n'est plus visible et son code part à la dernière task ; B, le bouton garde le graphe jusqu'au Sankey, un second bouton ouvre la matrice en attendant.

## Décision

Raulnet, le 2026-12-08 : « A — dès la matrice livrée ».

## Conséquences

- À la livraison de la matrice, son bouton remplace celui du graphe ; entre la matrice et le Sankey, la fenêtre ne montre que la matrice.
- Le bouton du Sankey arrive à sa livraison ([ADR 0648](0648-la-matrice-et-le-sankey-ont-chacun-leur-bouton-et-s-ouvrent-seuls.md)).
- Le code du graphe en SVG (modules, règles de style, tests, documents) se retire à la dernière task de l'étape.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

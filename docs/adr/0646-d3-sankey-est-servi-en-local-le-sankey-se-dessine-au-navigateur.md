# ADR 0646 — `d3-sankey` est servi en local, le Sankey se dessine au navigateur

**Date** : 2026-12-07
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : —

## Contexte

Le Sankey des interactions ([ADR 0644](0644-le-graphe-d-interaction-en-svg-est-remplace-par-la-matrice-puis-le-sankey.md)) demande, d'après le brief de refonte, la bibliothèque `d3-sankey` chargée par CDN. Tout le tiers du dépôt vient aujourd'hui d'un CDN (`.agent/frontend.md`), et l'analyse d'un deck Cyberpunk est dessinée au serveur ([ADR 0633](0633-l-analyse-d-un-deck-cyberpunk-se-dessine-sur-le-serveur.md)). Raulnet a demandé si la bibliothèque pouvait s'importer en local. Fable a proposé : A, par CDN ; B, au serveur, sans bibliothèque ; C, `d3-sankey` en local — les fichiers dans le dépôt, le dessin dans le navigateur, aucune requête extérieure.

## Décision

Raulnet, le 2026-12-07 : « C — d3-sankey en local, tu peux télécharger les fichiers ».

## Conséquences

- `d3-sankey` et ses trois dépendances (`d3-array`, `d3-path`, `d3-shape`) sont suivis dans le dépôt, sous `public/lib/d3-sankey/`, non modifiés, avec leur version, leur licence et leur empreinte ; aucune requête extérieure ne part à l'ouverture de la page.
- Le Sankey est dessiné dans le navigateur : le serveur fournit les cartes, les clefs et les exemplaires, la bibliothèque calcule le placement. C'est l'exception au dessin au serveur de l'ADR 0633, pour ce seul morceau.
- Une mise à jour de la bibliothèque est un geste manuel.
- Lecture de Fable, marquée comme telle : le dossier est `public/lib/` et non `public/vendor/`, que `.gitignore` écarte ; la ligne de `.agent/frontend.md` qui dit « tout le tiers par CDN » se réécrit au présent par la task qui câble le Sankey ; `cytoscape-dagre`, que le brief demande pour les chaînes de One Piece, n'est pas tranché ici.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

# ADR 0605 — Le graphe d'interaction Cyberpunk garde son dessin SVG

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/5.4-l-onglet-interactions-du-tiroir-d-analyse.md`

## Contexte

La cyberpunk E5/5.4 a livré le graphe d'interaction en SVG écrit pour le plugin : aucun appel extérieur, ni zoom ni déplacement des nœuds. La vue de Riftbound charge Cytoscape depuis son CDN. Fable a demandé à Raulnet, après qu'il a vu l'écran : garder le SVG du plugin, ou charger Cytoscape comme Riftbound.

## Décision

Raulnet, le 2026-12-06 : « Garde le SVG, seuil à 6, ajoute l'aperçu de carte ». Cet ADR consigne la première des trois réponses : « Garde le SVG ».

## Conséquences

- Le graphe d'interaction de Cyberpunk reste dessiné en SVG par le module du plugin ; Cytoscape n'est pas chargé sur le constructeur Cyberpunk.
- Le graphe n'a ni zoom ni déplacement des nœuds.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

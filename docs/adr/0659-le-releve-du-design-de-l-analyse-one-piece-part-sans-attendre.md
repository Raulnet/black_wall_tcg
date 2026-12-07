# ADR 0659 — Le relevé du design de l'analyse One Piece part sans attendre

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`

## Contexte

Raulnet a relevé que la fiche d'un deck One Piece n'a pas son analyse : elle affiche « No analysis for this game ». C'est la suite de l'[ADR 0631](0631-one-piece-attend-son-propre-design-pour-l-analyse-sur-la-fiche-du-deck.md) (One Piece attend son design) et de l'[ADR 0647](0647-les-nouvelles-vues-des-interactions-commencent-par-cyberpunk.md) (les vues des interactions de Cyberpunk d'abord). Le design One Piece est déposé depuis (`.local/design/onepiece/deck/`, hors dépôt). Fable a proposé : A, le relevé One Piece part dès qu'un agent est libre, après celui des chaînes, le code de One Piece attendant la fin de la cyberpunk E7 ; B, on garde l'ordre, One Piece s'ouvre une fois la matrice et le Sankey livrés.

## Décision

Raulnet, le 2026-12-08 : « A ».

## Conséquences

- L'étape one-piece E9 s'ouvre par son relevé, qui n'écrit aucun code ; ses questions se posent à Raulnet pendant que la cyberpunk E7 avance.
- L'ADR 0631 ne vaut plus : One Piece a son design.
- Le code de One Piece (dessin, route, tiroir, fiche) attend la fin de la cyberpunk E7 (ADR 0647).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

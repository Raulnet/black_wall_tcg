# ADR 0660 — One Piece reprend le design de l'analyse Cyberpunk, avec ses propres KPI

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md`

## Contexte

L'étape one-piece E9 s'ouvre par un relevé de l'écart entre le design déposé pour One Piece et ce qui est livré ([ADR 0659](0659-le-releve-du-design-de-l-analyse-one-piece-part-sans-attendre.md)). Le design de l'analyse Cyberpunk est livré sur la fiche du deck et dans le tiroir du constructeur (cyberpunk E6). Avant que le relevé parte, Raulnet a précisé ce qu'il attend.

## Décision

Raulnet, le 2026-12-08 : « OnePiece peu utiliser le même design que cyberpunk. Evidement les KPI ne devrais pas être les même ».

## Conséquences

- L'analyse d'un deck One Piece a la même forme que celle de Cyberpunk : la fiche (barre des familles, analyse sous la liste, colonne de synthèse, légalité repliée) et le tiroir (Summary, familles, Legality), les mêmes composants (jauge, courbes, barres, blocs, « What stands out »).
- Les KPI, leurs familles et leurs blocs sont ceux de One Piece.
- Le relevé de l'étape ne mesure plus l'écart à un design à part : il dit, composant par composant, ce qui se reprend de Cyberpunk et ce que les KPI de One Piece demandent en propre.
- Lecture de Fable, marquée comme telle : le gabarit One Piece déposé (`.local/design/onepiece/deck/`) reste la référence pour ce qui est propre au jeu (ses familles, la piste de DON!!, la triple barre d'effets) ; les décisions de forme prises pour Cyberpunk (ADR 0629 à 0643) se reprennent pour One Piece sans être reposées, sauf là où un KPI de One Piece ne s'y prête pas ; ce qui est le même dans les feuilles de style va dans `core_*.css` ([ADR 0645](0645-les-composants-d-ecran-communs-a-deux-jeux-vivent-dans-une-feuille-du-socle.md)) ; le partage des gabarits Twig et des modules JS entre les deux jeux reste à trancher par Raulnet, sur les formes que le relevé mesurera.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

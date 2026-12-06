# ADR 0633 — L'analyse d'un deck Cyberpunk se dessine sur le serveur

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md`

## Contexte

Question 5 du relevé de la cyberpunk E6/0.1 : le panneau d'analyse du constructeur Cyberpunk est dessiné par le navigateur, qui reçoit les chiffres et construit les tables ; le design demande des courbes, des jauges et des barres sur la fiche et dans le panneau. Fable a proposé : A, dans le navigateur avec les modules actuels — l'analyse apparaît après la fiche, un seul dessin ; B, sur le serveur — la fiche arrive dessinée, le panneau reçoit le même dessin préparé par le serveur, et la règle « pas de style écrit dans les gabarits » cède pour les hauteurs de barres et les positions des repères.

## Décision

Raulnet, le 2026-12-06 : « B — sur le serveur ».

## Conséquences

- Les blocs de l'analyse d'un deck Cyberpunk sont dessinés par le serveur ; la fiche arrive avec ses chiffres dessinés et le panneau du constructeur reçoit le même dessin.
- La règle « pas de style écrit dans les gabarits » cède pour les géométries portées par une donnée — la hauteur ou la largeur d'une barre, la position d'un repère — comme pour l'analyse de Riftbound.
- Lecture de Fable, marquée comme telle : c'est le rendu R3 du relevé, un seul dessin pour la fiche et le panneau, le panneau recevant un fragment HTML ; le rendu des tables par le JS du panneau est remplacé ; ce que le JS garde (bascule de siège, relance, onglets, graphe) se dit à la task qui le touche.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

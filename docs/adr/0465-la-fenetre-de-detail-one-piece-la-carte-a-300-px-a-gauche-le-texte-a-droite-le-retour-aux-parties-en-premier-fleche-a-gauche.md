# ADR 0465 — La fenêtre de détail One Piece : la carte à 300 px à gauche, le texte à droite ; le retour aux parties en premier, flèche à gauche

**Date** : 2026-11-29
**Statut** : acceptée — remplace le point 1 de l'ADR 0464
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.37.1-la-fenetre-de-detail-la-carte-a-gauche-le-texte-a-droite-un-menu-sans-contour-le-retour-en-premier.md`

## Contexte

L'ADR 0464 demandait la carte de la fenêtre de détail « à sa hauteur max ». Le bouton de retour à la liste des parties (E6/4.35, 4.36.1) est le dernier de la barre d'outils, et sa flèche de sortie pointe vers la droite.

## Décision

Raulnet, le 2026-11-29 : « c'est une erreur, la carte en hauteur max fait 838 px, c'est trop, 300 est suffisant, et comme dans la vue `/cards/{id}`, la carte à gauche et le texte à droite ; autre point, le bouton de retour `/games` devrait être placé en premier dans le panel tools, et son icône, la flèche, va vers la droite, elle devrait aller vers la gauche ».

1. **La carte de la fenêtre de détail fait 300 px de haut**, pas la hauteur maximale.
2. **La fenêtre se dispose comme la fiche d'une carte (`/cards/{id}`)** : la carte à gauche, le texte à droite.
3. **Le bouton de retour à la liste des parties est le premier de la barre d'outils.**
4. **Sa flèche pointe vers la gauche.**

Le point 2 de l'ADR 0464 (le menu sans contour) tient.

## Conséquences

- La fiche E6/4.37.1, cadrée et non lancée, est réécrite sur ces quatre points.

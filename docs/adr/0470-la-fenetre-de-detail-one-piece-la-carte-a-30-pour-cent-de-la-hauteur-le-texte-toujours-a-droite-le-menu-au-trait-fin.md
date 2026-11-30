# ADR 0470 — La fenêtre de détail One Piece : la carte à 30 % de la hauteur, le texte toujours à droite, le menu au trait fin

**Date** : 2026-11-30
**Statut** : acceptée — remplace le point 1 de l'ADR 0465
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.37.2-la-carte-de-la-fenetre-a-30-pour-cent-de-la-hauteur-le-texte-toujours-a-droite-le-menu-au-trait-fin.md`

## Contexte

La E6/4.37.1 a livré la fenêtre de détail en fiche (la carte à gauche, 300 px de haut, ADR 0465) et le menu du clic droit à un seul trait, et rendu deux questions, l'option A de chacune écrite : le trait du menu à 3 px, le texte qui passe sous la carte sous une colonne de plateau de 600 px.

## Décision

Raulnet, le 2026-11-30 :

1. **Le trait du menu** : « B » — le trait fin, 1,5 px, celui d'une carte ou d'une puce.
2. **La hauteur de la carte** : « est-ce qu'on peut changer la hauteur de la carte dans la fiche détaillée à 300 px, ça ne fonctionne plus sur les écrans 4K, il faudrait 30 % de la hauteur totale ». **La carte de la fenêtre de détail fait 30 % de la hauteur**, plus 300 px fixes. Lu par Fable, dit à Raulnet et non contredit : la hauteur est celle de la fenêtre du navigateur (216 px à 720, 324 px à 1 080, 648 px à 2 160).
3. **Le texte sous la carte** : « B » — jamais ; la carte reste à gauche à toute largeur, le texte se resserre.

## Conséquences

- La fiche E6/4.37.2 écrit les trois points et remesure la fenêtre, un écran 4K compris.
- Les points 2, 3 et 4 de l'ADR 0465 tiennent (la disposition en fiche, le retour en premier, la flèche à gauche).

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.

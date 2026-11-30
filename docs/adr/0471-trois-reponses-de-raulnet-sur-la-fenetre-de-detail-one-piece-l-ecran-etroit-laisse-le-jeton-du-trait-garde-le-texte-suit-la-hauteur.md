# ADR 0471 — Trois réponses de Raulnet sur la fenêtre de détail One Piece : l'écran étroit laissé, le jeton du trait gardé, le texte suit la hauteur

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.37.3-le-texte-de-la-fenetre-de-detail-suit-la-hauteur-de-l-ecran.md`

## Contexte

La E6/4.37.2 a livré la carte de la fenêtre de détail à 30 % de la hauteur du navigateur (ADR 0470) et rendu trois questions, l'option A de chacune écrite.

## Décision

Raulnet, le 2026-11-30 : « A, A, B ».

1. **Le texte d'une colonne très étroite** (16 px de large à 640 px d'écran) : A — on laisse ; c'est sous 1 280 px, hors du périmètre de l'étape.
2. **Le trait de 1,5 px que Chromium rend à 1 px** : A — on garde le jeton `--op-stroke-sm`, le trait d'une carte.
3. **Le texte à 4K** : B — la taille du texte de la fenêtre suit aussi la hauteur de l'écran, comme la carte.

## Conséquences

- Les points 1 et 2 ne changent rien au code livré.
- La fiche E6/4.37.3 écrit le point 3.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.

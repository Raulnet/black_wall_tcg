# ADR 0387 — Le bouton du journal One Piece est traduit par le plateau, sans éditer l'épreuve

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« Je valide le journal, option A ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.6.2-le-journal-qui-defile.md`

## Contexte

Le journal de l'épreuve Ink Panel défile depuis le 2026-11-24. Remonté, il affiche un bouton « ↓ N nouveaux », dont le
texte est écrit en français dans `op-anim.js`. Ce fichier est rapatrié tel quel et n'est jamais édité dans le dépôt ; le
plateau, lui, est traduit en anglais et en français (ADR 0370). Deux options étaient posées dans la fiche E6/4.6.2 :

- **Option A** : le plateau réécrit le libellé du bouton depuis le pool `onepiece_board`, sans toucher au fichier.
- **Option B** : l'épreuve porte le libellé par une option, et le fichier est rapatrié de nouveau.

## Décision

**Option A.** Le plateau réécrit le libellé du bouton depuis ses textes traduits après chaque ligne ajoutée.
`op-anim.js` reste la copie exacte de l'épreuve.

## Conséquences

- Le pool `onepiece_board` gagne le libellé, au singulier et au pluriel, dans les deux langues.
- Si l'épreuve change la forme de ce bouton, le plateau doit suivre : le lien est tenu par un test.

## Corps

Je valide le journal, option A.

## Origine

Décision de Raulnet du 2026-11-25, en conversation, sur l'écart 1 de la fiche E6/4.6.2.

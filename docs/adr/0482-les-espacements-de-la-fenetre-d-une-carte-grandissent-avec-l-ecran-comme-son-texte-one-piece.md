# ADR 0482 — Les espacements de la fenêtre d'une carte grandissent avec l'écran, comme son texte (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.37.4` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La fenêtre qui montre une carte en grand suit la taille de l'écran : son texte et son en-tête se comptent dans une unité (`--op-window-u`) qui double entre 720 et 2 160 pixels de haut. La E6/4.37.4 a laissé en pixels fixes le cadre (20 px de marge, 3 px de trait), l'écart entre la carte et le texte (24 px), l'écart sous l'en-tête (12 px), celui entre le titre et la croix, et les 70 px de la largeur de la feuille : à 4K, la fenêtre est plus serrée autour de son contenu qu'à 720.

La question posée : A — ces espacements restent fixes, comme écrit ; B — ils se comptent aussi dans l'unité de la fenêtre, largeur comprise, pour que la feuille entière soit celle de 720 agrandie du même rapport.

## Décision

Raulnet, le 2026-11-30 : « B ».

## Conséquences

- Le cadre, les écarts et la part fixe de la largeur de la feuille se comptent dans l'unité de la fenêtre : à toute taille d'écran, la fenêtre garde les proportions de celle de 720.
- Une task E6 l'applique ; l'épreuve ne s'édite pas, la règle vit dans la feuille du plateau.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.

# ADR 0474 — Deux réponses de Raulnet sur la fenêtre de détail One Piece : la croissance amortie de moitié, l'en-tête grandit aussi

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.37.4-la-fenetre-de-detail-grandit-de-moitie-son-en-tete-aussi.md`

## Contexte

La E6/4.37.3 a fait suivre la hauteur de l'écran au texte de la fenêtre de détail (ADR 0471), par un rapport linéaire `max(1, hauteur / 720)` : 39 px de texte et une feuille de 1 841 px à 3 840 × 2 160. L'en-tête de la feuille (le titre et la croix) gardait la taille du thème. Deux questions étaient rendues, l'option A écrite.

## Décision

Raulnet, le 2026-11-30 : « B, B ».

1. **Le rapport de croissance** : B — amortie de moitié : × 1,25 à 1 080 de haut, × 2 à 2 160 (26 px de texte, une feuille d'environ 1 405 px à 4K), × 1 à 720 et en dessous.
2. **L'en-tête de la feuille** : B — le titre et la croix grandissent avec le reste.

La carte reste à 30 % de la hauteur (ADR 0470).

## Conséquences

- La fiche E6/4.37.4 écrit les deux points.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.

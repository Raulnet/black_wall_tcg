# ADR 0480 — Le bouton d'une option d'effet porte le texte de cette option, servi par la projection (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md`

## Contexte

Quand un effet propose plusieurs options, la E6/4.16 écrit « Option 1 », « Option 2 » sur les boutons de la fenêtre, sous le texte entier de l'effet (`awaiting.source.text`, en anglais) : le joueur fait lui-même le lien entre un numéro et une branche du texte. La projection ne sert pas le texte de chaque option.

La question posée (question 3 de la fiche) : A — « Option N », comme écrit ; B — la projection sert le texte de chaque option (le morceau de `source.text` que l'artefact découpe pour chaque branche), et la fenêtre l'écrit dans son bouton.

## Décision

Raulnet, le 2026-11-30 : « B ».

## Conséquences

- Le bouton d'une option porte le texte de cette option, pas un numéro.
- Le serveur sert ce texte avec chaque option : une task E5 l'ajoute à la projection, découpé par l'artefact compilé, jamais par l'écran.
- Une task E6 l'écrit ensuite dans les boutons ; d'ici là, « Option N » reste ce que le joueur voit.
- Le texte servi est celui de la langue de référence des cartes, l'anglais (ADR 0206).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.

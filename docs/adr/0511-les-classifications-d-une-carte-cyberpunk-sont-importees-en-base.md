# ADR 0511 — Les classifications d'une carte Cyberpunk sont importées en base

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md`

## Contexte

La cyberpunk E1/1.1 garde les classifications d'une carte (`Corpo`, `Merc`, …) en JSON dans `card_cyberpunk.printed_classifications`. Le Core porte un vocabulaire commun, `classification`, lié aux cartes par `card_classification` (types, super-types et étiquettes, distingués par leur catégorie) ; seul l'import de Riftbound l'écrit.

## Décision

Raulnet, le 2026-12-02, pendant que la 1.2 s'écrit : « Autre point la classification, n'est pas impoorté en DB ».

## Conséquences

- L'import Cyberpunk écrit les classifications d'une carte en base, par la relation commune du Core, pour chaque impression de la carte.
- Lecture de Fable, à confirmer : il s'agit des lignes `classification` et `card_classification` du Core, comme pour Riftbound, et non de la seule colonne JSON du plugin.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.

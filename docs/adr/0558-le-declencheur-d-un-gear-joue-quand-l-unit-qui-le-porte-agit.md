# ADR 0558 — Cyberpunk : le déclencheur d'un Gear joue quand l'Unit qui le porte agit

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.5-le-texte-herite-d-un-gear.md`

## Contexte

L'[ADR 0556](0556-l-unit-herite-du-texte-d-un-gear-quand-ce-texte-dit-this-unit.md) dit que l'Unit hérite du texte d'un Gear quand ce texte dit « this Unit… ». Quatre Gears portent une ligne qui ne l'écrit pas mais commence par un mot-clef : 061 Kiroshi Optics (« {Attack} Look at a friendly face-down Legend. »), 062 Mandibular Upgrade et 094 Riot Shield (« {Blocker} »), 093 Overwatch (« {Quick} 1 €$, {Spend} Discard 1. … »). Fable a proposé deux lectures : A, un mot-clef en tête vaut « this Unit », la ligne est héritée par l'Unit équipée ; B, sans « this Unit » écrit, rien n'est hérité.

## Décision

Raulnet, le 2026-12-05 : « 061 oui le text s'applqiue à l'unit car le gear est attaché à l'unit, donc si l'unit attck elle declenche le trigger du gear ».

## Conséquences

- Sur Kiroshi Optics, quand l'Unit équipée attaque, le déclencheur {Attack} du Gear joue.
- Lecture de Fable, tirée de la raison que Raulnet donne (« car le gear est attaché à l'unit ») : il en va de même des autres lignes d'un Gear qui commencent par un mot-clef — l'Unit équipée a {Blocker} avec Mandibular Upgrade et Riot Shield, et la capacité activée d'Overwatch se paie en dépensant l'Unit. À confirmer par Raulnet.
- La phrase de 094 Riot Shield « Rivals must pay +2 €$ to use {Go Solo}. » n'a pas été tranchée.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.

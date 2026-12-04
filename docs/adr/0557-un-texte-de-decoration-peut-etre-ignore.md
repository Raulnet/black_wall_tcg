# ADR 0557 — Cyberpunk : un texte de décoration peut être ignoré

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.5-le-texte-herite-d-un-gear.md`

## Contexte

En relevant les 18 Gears pour la règle du texte hérité ([ADR 0556](0556-l-unit-herite-du-texte-d-un-gear-quand-ce-texte-dit-this-unit.md)), Fable a rangé à part 025 Mantis Blades, dont la seule ligne hors parenthèses est « "One cut, one kill." ». Cinq cartes du corpus portent un texte d'ambiance dans leur champ de règle ; le compilateur les marque `flavour` et n'en tire rien.

## Décision

Raulnet, le 2026-12-05 : « Même chose pour Mantis Blade le text "One cut, one kill." est un text de decoration il peut être ignoré ».

## Conséquences

- Un texte de décoration (une citation, une ligne d'ambiance) n'est pas compilé et ne crée aucun effet, comme un texte entre parenthèses ([ADR 0554](0554-un-texte-entre-parentheses-peut-etre-ignore.md)).
- Mantis Blades ne donne à la carte équipée que son bonus de puissance.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.

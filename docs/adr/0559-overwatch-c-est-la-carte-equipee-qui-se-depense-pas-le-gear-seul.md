# ADR 0559 — Cyberpunk : sur Overwatch, c'est l'Unit ou la Legend équipée qui se dépense, pas le Gear seul

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.5-le-texte-herite-d-un-gear.md`

## Contexte

093 Overwatch — Panam's Gift (Gear) imprime « {Quick} 1 €$, {Spend} Discard 1. Defeat a spent rival Unit with cost equal to or less than the discarded card's cost. » L'[ADR 0558](0558-le-declencheur-d-un-gear-joue-quand-l-unit-qui-le-porte-agit.md) tranchait Kiroshi Optics ; Fable en avait étendu la raison aux autres Gears à mot-clef en tête, dont Overwatch, en le notant comme sa lecture à confirmer.

## Décision

Raulnet, le 2026-12-05 : « Autre cas Overwatch: Panam's Gift, son text QUICK, veux dire que en cas d'attack adverse, je peux spend mon unit/legend equiper du gear payer 1€$ discard une carte de ma main, ce n'est pas le gear qui spend mais l'unit/legend + le gear ».

## Conséquences

- La capacité activée d'un Gear est celle de la carte équipée : `{Spend}` dépense l'Unit ou la Legend qui porte le Gear, et le Gear avec elle.
- `{Quick}` permet de l'activer en réaction à une attaque adverse.
- Sur Overwatch : dépenser la carte équipée, payer 1 €$, défausser une carte de sa main, puis vaincre une Unit adverse dépensée de coût inférieur ou égal à celui de la carte défaussée.
- La lecture de Fable de l'ADR 0558 est confirmée pour Overwatch.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.

# ADR 0131 — Schéma 1.91 — le coût de base d'une capacité activée, porté par son fait

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-205 (plan 31, regroupement n°3 de la 201), sans ⚖️ — la 206.1 dit quel coût lire, et
`Curator of the Sands` en est l'exemple même ; un seul numéro de schéma d'état pour la task.
**Task** : `docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md`

## Contexte

```
206.   Effects that need to determine a card's cost for any purpose always use its printed or copied cost,
       even if that cost is increased, decreased, or ignored as the card is played.
206.1. Effects that need to determine an ability's cost for any purpose use its base cost, ignoring any
       alterations to that base cost unless otherwise specified. Example: A card reads "When you play an
       activated ability with Energy cost [7] or more, you may exhaust me to ready up to 2 runes." …
377.2.a. If "using" or "playing" an Activated Ability is part of a trigger condition, that condition is
         fulfilled when the Activated Ability resolves.
```

`Curator of the Sands` (VEN 145, 192, 192★) écoute deux natures : une CARTE jouée, bornée par son coût imprimé
(206), et une CAPACITÉ activée, bornée par son coût de base (206.1). La première se relit au corpus sur l'objet du
fait. La seconde non : l'objet d'un fait `ability_activated` est la SOURCE de la capacité, dont l'imprimé n'est pas le
coût de la capacité, et une capacité n'a plus aucun chiffre quand elle résout — l'offre a remplacé son coût par le prix
remisé du plateau (`RiftboundActivation::withCost()`), et une remise n'est pas une altération que la 206.1 laisse lire.

## Décision

**Schéma d'état 1.91**, une chose qu'un payload peut désormais PORTER : **la clef de fait `base_energy_cost`**
(`EventFact::BaseEnergyCost`, 206.1) — l'Energy du coût de BASE d'une capacité activée, un entier positif ou nul.

- Elle naît à l'activation : `PlayCard::activate()` la reçoit en VALEUR (`Game/` ne lit aucun corpus) de
  `RiftboundActivation::baseEnergy()`, l'imprimé de la capacité que `withCost()` garde à côté du prix remisé, et la
  pose sur l'item de la Chain ;
- elle voyage avec l'item jusqu'à sa résolution, où le fait `ability_activated` (377.2.a) la recopie ;
- le seuil d'un sujet filtré la lit sur ce fait (`RiftboundTriggerDetector` `#le-cout-de-base-dune-capacite`),
  jamais le total payé (356.4) ; un fait qui ne la porte pas n'admet rien.

Un payload 1.90 se lit « ***aucune capacité activée n'a dit son coût de base*** », lecture EXACTE : le compilateur
refusait la seule carte qui la lit (`unsupported_trigger: filter:none`). La relecture **LÈVE** sur une clef de fait
inconnue et sur une valeur qui n'est pas un entier positif ou nul (`EventFacts`).

## Conséquences

- La grammaire écrit le sujet à deux natures comme DEUX clauses d'une même Condition (383.2.a) : la tête
  `card_played` (une unité ou un gear à « *[7] or more* ») et une `alternatives` `ability_activated` (une capacité, sans
  type de carte, au même seuil) — la forme de la 2.159, sans montée de CardAst.
- Seule l'Energy est portée : un seuil en Power sur une capacité activée est refusé par son nom
  (`stat_of_ability:power_cost`) — zéro occupant au corpus.
- Une capacité d'`[Add]` ne crie toujours pas `ability_activated` (429.2, `GameEvent` `#pas-un-add`), donc ne porte
  pas la clef.

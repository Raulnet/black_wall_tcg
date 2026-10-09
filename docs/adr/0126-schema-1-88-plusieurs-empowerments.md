# ADR 0126 — Schéma 1.88 et CardAst 2.175 — un objet Empowered plusieurs fois, sous permission

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-200 (plan 30, VEN rangs 134 à 156), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma d'état et un seul de CardAst pour la task.
**Task** : `docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md`

## Contexte

```
441.1.a.   Empowered is a binary state. A Game Object is Empowered or it isn't.
441.1.b.   An Empowered Game Object can not be Empowered.
441.1.c.1. Some effects may grant a Game Object permission to be Empowered multiple times. Such an effect ignores
           this restriction.
827.1.c.1. Empower is functionally short for "[Cost]: Empower this. Play only if not Empowered."
206.       Effects that need to determine a card's cost for any purpose always use its printed or copied cost …
```

`Kayle, Justified` (ven-134-166, ven-185-166) — « *[Empower] [3]. I can be [Empowered] up to three times. I have +2 [M]
for each time I'm [Empowered]. While I'm [Empowered] three times, I have [Deflect 3] and [Ganking].* » Le moteur
portait l'état de la 441.1.a en booléen (`CardInstance::$empowered`, task-41), et refusait la permission
(`static:granted_permission:be_empowered_again`) faute de lecteur. La grammaire écrivait « *three times* » en
`is_empowered` — la condition aurait accordé les deux mots-clefs au premier Empower.

`Rebuttal` (ven-152-166) — « *Choose a spell with Energy cost no more than [4].* » La grammaire avouait la borne
(`unrecordedRestriction`) au lieu de la relever.

## Décision

**Schéma d'état 1.88** : l'instance porte un COMPTE d'Empower (`CardInstance` `#un-compte-sous-permission`) ; le
booléen de la 441.1.a se lit dessus (au moins une fois). Le payload garde la clef `empowered` (le booléen, que les
vues servent) et n'écrit la clef `empowerments` que quand le compte dépasse un. La borne n'est pas stockée : elle
vient de la permission (`PassiveGrant::$times`, « *up to three times* »), lue par la Game Action
(`Empower` `#sous-permission`) et par la restriction d'usage de `[Empower]` (827.1.c.1,
`ActivationRestriction::NotEmpowered`) au même compte (`PermissionGrants::empowermentBound()`). Disempower (442.1)
retire le statut entier.

Un payload 1.87 se lit « ***Empowered au plus une fois*** », lecture EXACTE : rien n'accordait la 441.1.c.1. La
relecture **LÈVE** sur un compte qui n'est pas un entier supérieur à un porté par un objet Empowered.

**CardAst 2.175**, aucun champ ne s'ajoute : « *While I'm [Empowered] three times* » s'écrit en `comparison` sur le
`stat_ref empowered` de la source (le compte, ≥ 3) ; « *with Energy cost no more than [4]* » sur un `choose` s'écrit
en `statComparisons` (`energy_cost` ≤ 4), la forme que « *Counter a spell that costs no more than [4]* » écrit déjà.
Trois artefacts changent (`ven-134-166`, `ven-185-166`, `ven-152-166`).

## Conséquences

- Les autres pièces de la task (l'activée sous l'enveloppe `[Empowered]`, « *a card you own* » sur un déclencheur,
  « *If it's your turn* », « *in a showdown* », l'activée accordée par un effet pour le tour, le reste d'un lot au
  Trash, la branche « *Otherwise* » d'une porte déclinée) ne stockent rien de nouveau : un effet actif
  `grant_ability` (schéma 1.73) adresse déjà une capacité accordée, et l'item de Chain porte déjà sa section.
- Un objet Empowered plusieurs fois reste « Empowered » pour tout autre lecteur (états de cible, Dependent
  Abilities, coûts `disempower`) : la 441.1.a ne connaît qu'un statut, le compte n'est lu que par ce qui le nomme.
- Aucune vue ne sert le compte : l'écran affiche « empowered » sans nombre (remontée consignée dans `plateau.md`).

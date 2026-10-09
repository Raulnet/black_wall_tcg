# ADR 0120 — Schéma 1.84 — la liaison de pas : ce qu'un pas lit d'un pas antérieur qui n'est pas une cible

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-191 (plan 29, reliquat d'UNL 1/3), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md`

## Contexte

```
355.10.c.  It is included only as part of a cost, trigger condition, or replacement effect.
357.2.     In addition, pay any non-standard Cost summed in step 3 in any order.
355.16.    A player may not make choices during this step that will deterministically result in illegal
           choices or actions later in this process unless they have no choice.
387.1.     Reflexive Triggers can be recognized by the phrase "Do this:" or "Do one of the following:".
388.1.     A new ability is created and added to the chain as a Pending Item.
424.1.     Revealing is the act of presenting a card to all players …
```

Trois cartes d'UNL butaient sur le même manque — un pas qui doit lire ce qu'un pas antérieur a désigné ou produit
sans que ce soit une cible figée à l'étape 2 :

- `Forgotten Signpost` — « *Move a different unit you control to the location of THE UNIT YOU EXHAUSTED TO PAY FOR
  THIS ABILITY* » : l'objet d'un coût n'est pas une cible (355.10.c) et se désigne au paiement (357.2) ;
- `Heedless Resurrection` — « *Play a unit from your trash that costs no more … than THE KILLED UNIT* » : la cible se
  choisit à l'étape 2, l'objet du Kill au paiement — la 355.16 les borne l'un par l'autre ;
- `Ivern, Nurturer` — « *Then if YOU REVEALED a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit* » : la
  carte révélée par CETTE résolution, et non une révélation quelconque du tour.

Rien ne redérive ces deux faits une fois l'instant passé : l'objet payé n'est plus distinguable des autres unités
épuisées, la carte révélée est en main comme les autres.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.83 à 1.84**, un seul numéro pour la task :

- **`paid_designation`** sur l'item (`ChainItem` `#lobjet-du-cout`) — l'objet que le premier Exhaust ou Kill d'un coût
  a désigné en se payant, écrit par `PlayCard::exhaustForCost()` / `killForCost()` ;
- **`revealed:{rang}`** sur l'item (`ChainItem` `#la-carte-revelee`) — la carte qu'un rang a révélée par cette
  résolution, écrite par `PlayCard::takeRevealed()` (et `takeFromPool()` pour un lot public).

Et sans champ d'état : **la liaison de pas** (`Game/Effect/StepBinding`) — un rang source et ce qu'on y lit
(la désignation, la carte révélée, la Might notée), lue en UN endroit. L'objet d'un coût a son rang,
`StepBinding::PAID_COST` (−1, avant le premier pas), que la table des désignations d'une résolution porte : la
destination d'un Move, une exclusion, un plafond de coût le lisent sans une ligne de plus. La cible et le coût se
bornent mutuellement par la 355.16 (`TargetRequirement` `#au-plus-le-cout-du-designe`, `RiftboundEffectCompiler`
`#la-cible-et-le-cout`).

Côté CardAst, **2.169** : la liaison `paid_exhaust_1` posée sur l'objet du coût que l'effet nomme
(`PaidCostBinding`), et le drapeau `doThis` (387.1) sur un `conditional` ou un `for_each` dont le corps suit « *do
this:* » — un Reflexive Trigger, posé en item Pending (`ReflexiveTriggerInstruction` `#les-tags-du-revele`).

Un payload 1.83 se lit « ***aucun coût n'a rien désigné, aucune carte révélée notée*** », lecture EXACTE : le
compilateur refusait les trois cartes. La relecture **LÈVE** sur une valeur qui n'est pas un identifiant.

## Conséquences

- Tout coût d'activation ou additionnel qui tue ou épuise un objet désigné inscrit désormais `paid_designation` sur
  son item — une clef de plus dans les payloads de ces parties, qu'aucun lecteur d'avant ne lit.
- La réponse à « *you may reveal one from among them* » inscrit `revealed:{rang}` sur l'item qui résout.
- `Alpha Strike` porte `doThis` sur son `for_each` et l'exécute encore au rang : le Reflexive Trigger d'un SORT
  demande une adresse d'item sur une capacité `spell_effect`, que `reflexiveBranchAt()` ne connaît pas (écart nommé).

# ADR 0138 — Schéma 1.96 — l'épuisement crié, et la retardée à N occurrences

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-09
**Statut** : acceptée
**Décideur** : la task-211 (plan 32, la deuxième), sans ⚖️ — le cadrage annonçait « *un numéro (1.96), un ADR (0138) ;
CardAst 2.180 si la grammaire gagne une forme* », chaque carte suivant une règle lue.
**Task** : `docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md`

## Contexte

```
414.1.   Exhausting is an action that marks a non-spell Game Object on the board as "spent."
414.1.c. If a Game Object is instructed to be Exhausted while it is already Exhausted, nothing additional happens.
414.2.   "Exhausted" is a state for Game Objects on the board that other game effects and rules can reference.
414.3.a. Most Exhaust actions will be costs for Activated Abilities or Discretionary Actions.
390.2.   Delayed Triggers are Triggered Abilities that can be recognized by describing a specific time of the turn,
         or by structuring a Triggered Ability with a specific frame of time as a restriction.
```

`Riven, Broken Blade` (rad-043-167, rad-043a-167), `Resplendent Rostrum` (rad-046-167) et `Seraphine, Not Alone`
(rad-138-167, rad-138a-167, rad-sp5-005) se déclenchent « *When I become exhausted* ». Aucun fait du vocabulaire fermé
ne nommait la transition — `EffectEventMap.json` le disait en toutes lettres, « *à rouvrir si une carte du corpus se
déclenche sur un Exhaust* » —, et neuf sites du moteur épuisaient un objet sans rien crier : le coût d'une activée
(celle de `Resplendent Rostrum` fait partir sa propre capacité), le Standard Move, un coût désigné, un Replacement,
l'instruction `exhaust` d'une carte — et le coût d'un `[Add]`, qui reste muet.

`Fanfare` (rad-047-167) — « *The next three times you play a unit this turn, draw 1.* » — est une capacité retardée
qui part TROIS fois puis s'épuise. Une entrée retardée ne connaissait que deux cycles de vie : `each` (tant que la
fenêtre dure) et `first` (une fois, puis retirée).

## Décision

**Schéma d'état 1.96**, ce qu'un payload peut désormais PORTER :

- **la valeur `unit_exhausted` d'un fait** (`GameEvent::UnitExhausted`), criée par un point de passage unique
  (`Game/Action/Exhaust`, `#le-jumeau-de-ready`) sur la seule transition (414.1.c), un cri par objet, le siège étant
  son contrôleur. Le registre du tour et un déclenchement en attente la portent comme tout autre fait. Une carte qui
  ENTRE épuisée ne crie rien : aucune Game Action ne l'a marquée ;
- **la clef d'entrée retardée `remaining`** (`DelayedAbility` `#n-fois`) — les départs qui restent à un « *the next N
  times* », recopiés à l'inscription depuis le `times` de l'instruction et décrémentés à chaque départ ; l'entrée
  quitte le plateau à zéro, ou à la fin du tour par sa fenêtre (317.2.c).

Un payload 1.95 se lit « ***rien ne criait un épuisement, et toute entrée `first` partait une fois*** », lecture EXACTE :
le compilateur refusait `trigger clause: unknown_verb` et `unresolved`. La relecture **LÈVE** sur un fait inconnu,
comme pour toute valeur de `GameEvent`.

**CardAst 2.180**, ce qu'un artefact peut désormais PORTER : l'`EventId` `unit_exhausted` (« *become / is exhausted* ») ;
la clef `times` d'un `delayed` (« *the next three times* ») ; les valeurs `assault`, `deflect`, `shield`, `hunt` de
l'`attribute` d'une action (la valeur d'un mot-clef à valeur, que « *double the [Shield] of …* » double, 432.1) ; les
clefs `useRestriction` et `optional` d'un `cost_modifier` (« *Once each turn, … you may pay [1][C] less …* »). Les
formes « *–[M] … equal to the number of …* », « *equal to its Energy cost* » et « *have <X>'s base Might become …* »
réemploient des nœuds existants.

## Conséquences

- `Riven, Broken Blade` ×2, `Resplendent Rostrum` et `Seraphine, Not Alone` ×3 entrent ; « *Spend my buff to X* » est
  une porte imposée sur la SOURCE (204.3.b, 702.2.b.1 — `CostGatedInstruction` `#ma-propre-amelioration`), inerte sans
  buff.
- `Fanfare` entre : trois départs, puis l'entrée est retirée.
- Un `[Add]` ne crie PAS : son coût est un Exhaust, mais la 444.2.a laisse défaire le paiement qu'il sert, et un fait
  que la règle reprend ne doit rien faire partir (`Exhaust` `#pas-un-add`, la stance de `GameEvent::AbilityActivated`
  `#pas-un-add`). Rien du corpus n'écoute l'épuisement d'une rune ; c'est ce silence qu'il faudra rouvrir le jour où
  une carte l'écoutera.
- `Orianna, Mechanical Marvel` garde un refus nommé (`static:cost_modifier:optional`) : la grammaire écrit la remise
  offerte et bornée au tour, et le moteur ne l'applique pas comme une remise ordinaire (`CostModifierShape`
  `#une-remise-offerte`).

## Corps

*(rédigé directement pour la task-211, sans texte antérieur à recopier.)*

## Origine

Rédigé pour la task-211, le 2026-10-09.

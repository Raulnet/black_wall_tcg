# ADR 0133 — CardAst 2.177 — les instances de `[Repeat]` et l'idiome qui les borne

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-206 (plan 31, les coûts offerts hors de la carte jouée), sans ⚖️ — chaque pièce suit une règle
lue ; un seul numéro de schéma CardAst pour la task, à côté du schéma d'état 1.92 (ADR 0132).
**Task** : `docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md`

## Contexte

```
820.1.c.   Repeat is formatted as "Repeat [Cost]"
820.1.c.2. If a spell or ability has more than one instance of Repeat, each Cost may be paid or not paid individually.
820.2.     When a spell or ability's effect is performed an additional time with Repeat, choices must be made at the
           usual time during the Make Relevant Choices step of Playing a Card.
820.3.     Multiple instances of Repeat can be paid for separately.
```

Trois pertes de grammaire tenaient deux cartes dehors et en faussaient d'autres sans bruit :

- `Curtain Call` (unl-182-219) — « *[Repeat] [1] / [A] / [1][A]* » : la troisième instance perdait son `[A]`
  (`KeywordAbilityResolver` ne gardait que le premier coût d'une instance), et la même perte frappait **toute** instance
  à deux ressources — `Piercing Light` (« *[2][Fury]* »), `Rocket Barrage` (« *[4][Mind]* »), `Bellows Breath`
  (« *[1][Mind]* »), `Danger Zone` (« *[1][A]* ») payaient leur `[Repeat]` sans son Power ;
- `Curtain Call` — « *Choose one you haven't already chosen* » restait sous l'aveu `modeRestriction: unrecorded`
  (2.153), l'idiome du `[Repeat]` n'ayant pas de nom ;
- `Syndra, Transcendent` (unl-146-219) — « *your spells have [Repeat] [2][Chaos]* » perdait le coût du mot-clef
  accordé (`grantedCost: null`).

## Décision

**CardAst 2.177**, sans champ nouveau :

- `ChoiceEffectNode.modeRestriction` gagne la valeur **`not_already_chosen`** — un mode qu'une exécution précédente du
  même item a pris n'est pas offert (820.2, 355.3) ; l'aveu `unrecorded` n'a plus d'occupant ;
- les entrées de `costChoices` d'un nœud à mot-clef sont ses **instances** (820.1.c.2), et une instance à deux
  ressources s'écrit en liste (la forme AND déjà admise depuis la 2.131) ;
- le coût imprimé d'un `[Repeat]` accordé est relevé en `grantedCost` (une ressource, ou une liste de 2+).

Le diff du corpus entier (liaisons canonisées) touche **six artefacts** : `unl-182-219`, `unl-146-219`, `sfd-023-221`,
`sfd-077-221`, `sfd-080-221`, `sfd-182-221` — aucun hors des formes nommées.

## Conséquences

- Le moteur lit les trois (task-206) : les instances en combinaisons (`RiftboundPlayableCards`
  `#les-combinaisons-de-repeat`), un mode par exécution (`RiftboundEffectCompiler` `#un-mode-par-execution`), le
  `[Repeat]` accordé par une passive du Board (`#un-repeat-accorde-par-une-passive`).
- Les quatre `[Repeat]` à deux ressources coûtent désormais leur imprimé ; deux sont dans des listes jouées
  (`Danger Zone`, `Bellows Breath`), mesurées par la task-206.

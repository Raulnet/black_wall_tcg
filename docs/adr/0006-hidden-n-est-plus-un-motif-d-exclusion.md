# ADR 0006 — `[Hidden]` n'est plus un motif d'exclusion

**Date** : 2026-08-13
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-04-effets-et-triggers.md`

## Contexte

Le compilateur refusait toute carte portant `[Hidden]`, alors que la 811.3 dit qu'elle peut être jouée normalement.

## Décision

Le mot-clef est IGNORÉ et la carte reste jouable normalement.

## Conséquences

- `Pakaa Cub` entre dans la liste jouable.
- La mécanique elle-même reste à écrire : le Hide (811.1.c), le `[Reaction]` gagné (811.6), les restrictions de la 811.1.d.
- Aujourd'hui le moteur offre MOINS que la règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses restrictions.

## Corps

- **`[Hidden]` n'est plus un motif d'exclusion, et c'est une décision (Raulnet, 2026-08-13).**
  La 811.3 est explicite : « *Instead of being hidden, a card with Hidden may be played for
  its cost as normal, at its normal timing with no restrictions on targeting.* » Le mot-clef
  est donc **ignoré** et la carte reste jouable normalement — ce qui a fait entrer `Pakaa Cub`.
  **Ce qui reste à écrire est la mécanique elle-même** : l'action discrétionnaire **Hide**
  (811.1.c, payer pour cacher une carte face cachée à un battlefield contrôlé), le fait qu'une
  carte cachée gagne `[Reaction]` (811.6), et les restrictions de la 811.1.d quand elle est
  jouée *depuis* la face cachée — un permanent caché doit entrer à CE battlefield (811.1.d.1),
  et les cibles d'un sort caché s'y limitent (811.1.d.2). **La seconde moitié de ce qui le
  débloquait est tombée** : le producteur de la 355.8 existe depuis la task-16, donc la
  811.1.d.2 est désormais une restriction *écrivable* — elle se poserait sur la
  `TargetRequirement` que `RiftboundEffectCompiler` construit, à côté d'`atBattlefield` et pour
  la même raison de règle. Ne reste que la `FacedownZone` comme zone réellement peuplée. Ne
  pas l'oublier est le point de cette entrée — aujourd'hui le moteur offre *moins* que la
  règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses restrictions, ce

## Origine

`.agent/moteur.md` (lignes 1204–1218), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.

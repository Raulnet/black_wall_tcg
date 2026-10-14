# ADR 0154 — CardAst 2.193 — trois grammaires sur des mécaniques prêtes, sans schéma d'état

**Date** : 2026-10-15
**Statut** : acceptée
**Décideur** : la task-231 (deuxième du plan 34), sur trois ⚖️ tranchés A par Raulnet (2026-10-14, au merge de la 230 ;
numérotation RUP5).
**Task** : `docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md`

## Contexte

```
355.9.b.     It meets all targeting restrictions.
355.13.      If a card specifies that a player chooses "any number" or "up to" some number of Game Objects to be
             affected, they may choose any number of available targets, including zero.
420.3.b.     Treat all steps of Play as normal, except as noted by the game effect instructing this Limited Play Effect.
356.1.b.1.   If a card allows a player to play a card "ignoring its cost," its base Energy cost and base Power cost are
             set to zero.
359.3.e.6.   Instructions that can't be followed because of illegal targets, or because they reference information
             that is unavailable, are considered Ignored.
```

Trois impressions de Radiance butaient sur une grammaire alors que le moteur savait faire la mécanique pour une carte
voisine : `Burn Away` (« *Banish a unit with 3 [M] or less or a gear* ») — une disjonction de FILTRES, que
`SelectorFilterNode` ne savait dire que pour des relations (`Decree of Focus`, 2.178) et que `Fading Memories` résolvait en
jetant sa Location ; `Remember the Fallen` (« *Play up to 3 units and/or gear from your trash, each with Energy cost no more
than [3] and Power cost no more than [A], ignoring their costs* ») — un postnominal distributif et un second plafond sans
« *with* », puis un moteur qui ne jouait que la PREMIÈRE désignation ; `Angler Wyrm` (« *Choose an opponent. They must move
a unit they control to my battlefield* ») — le modal « *must* », et une destination « la case de la source » pour un Move
qu'un autre siège désigne.

## Décision

**CardAst 2.193, sans nouveau champ** : `SelectorFilterNode.anyOfFilters` porte aussi une disjonction de FILTRES — une
classification par alternative, avec au plus une borne de Might constante ou `is_at_battlefield` ; le filtre englobant
porte l'union des types. « *a unit with N [M] or less OR A GEAR* » et « *a unit at a battlefield OR A GEAR* » l'écrivent ;
`Fading Memories` change d'artefact et cesse d'élargir (⚖️ n°1 en A). « *, each with <coût> no more than … AND <coût> no
more than …* » se lit sur un `play`, puis « *ignoring their costs* ». « *They MUST <verbe>* » après un joueur choisi est le
nœud de « *They <verbe>* » (`Call to Battle`).

**Le moteur** : `TargetRequirement::$anyOfClauses` (`TargetClause`, lu par `TargetClauseShape`) admet une candidate quand
une alternative l'admet, à la désignation (`RiftboundTargetView`) et à la résolution (758.1). Un `play` « *up to N* » dans
une zone joue CHAQUE désignation à son tour, dans l'ordre des ordinaux, sa case demandée à SON jeu (`PlayCard`
`#chaque-carte-designee`, ⚖️ n°2 en A). Un Move désigné par l'autre siège va à la Location de la SOURCE
(`EffectStep::$derivesLocationFromSource` à côté de `$eachSeatDesignates`) ; source hors de tout Battlefield,
l'instruction est ignorée et personne n'est interrogé, l'activée restant offerte (⚖️ n°3 en A).

**Aucun schéma d'état ne monte** (1.107 reste libre), nommé au relevé d'entrée : la file des jeux restants survit au
snapshot par les désignations `target:{rang}:{ordinal}` et les deux clefs de travail de `#chaque-carte-bannie` (1.74),
dont la forme dit « la carte qu'un rang joue ».

## Conséquences

- Les trois impressions entrent ; Radiance n'a plus que quatre refusées (Seraphine ×2, Seraphic Wyvern → 232 ; Neeko → 221).
- Le préfixe `banished_played` / `banished_playing` garde le nom de son premier occupant alors qu'il porte aussi une carte
  du Trash — écart nommé, pas de clef neuve.
- Une disjonction à trois alternatives, ou mêlée à une relation, n'a aucun occupant : la première passerait, la seconde
  refuse par son nom (`clause:relation`).

## Corps

Voir le dossier de la task, sections `## Mesures` (`#ecarts-231`) et `## Journal des .agent`.

## Origine

`docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md`, tranches T1 à T5.

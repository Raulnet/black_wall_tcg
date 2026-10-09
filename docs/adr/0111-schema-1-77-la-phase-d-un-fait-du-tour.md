# ADR 0111 — Schéma 1.77 — la phase d'un fait du tour (et CardAst 2.168, le « instead » d'un accord)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : cadrage de la task-180 (plan 29) — « *Le registre du tour doit dire dans quelle phase un fait a été
crié — relever s'il le porte déjà. Sinon : schéma.* » ; « *un seul numéro, un seul ADR* » ; ⚖️ n°1 tranché en A par
Raulnet le 2026-10-05
**Task** : `docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md`

## Contexte

```
315.2.   Beginning Phase
315.3.   Channel Phase
383.1.b. (le registre du tour compte les faits du tour courant)
158.2.   If a later part of a spell applies a Replacement Effect that alters earlier parts of the spell, apply
         those replacement effects as appropriate.
824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
```

`Shadow Watcher` (« *If a friendly unit died during your Beginning Phase this turn, I enter ready* ») demande la
PHASE d'un fait du tour. Le registre (`TurnLedger`, schéma 1.35) est ordonné et porte le cri de la 315.2.a.1
(`beginning_phase_started`), mais **aucun fait ne marque la fin de la Beginning Phase** — la 315.3 n'en crie aucun —,
donc l'ordre seul ne la borne pas : une mort pendant la Channel ou la Draw Phase s'y lirait comme une mort de la
Beginning Phase, c'est-à-dire PLUS que la carte.

`Combat Experience` (« *Give a unit +1 [M] this turn. [Level 6][>] Give it +3 [M] this turn instead.* ») perdait le
« *instead* » de son `[Text]` : `ModifierGrantParser` le consommait sous `trailingClause`, si bien que l'artefact
lisait « +1 et +3 ».

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.76 à 1.77**, un seul numéro pour la task :

- **`turnLedger[].phase`** (`TurnLedger` `#la-phase-dun-fait`) — la phase courante au moment du cri, notée au seul
  site d'émission (`Boardgame::emit()`), dans une liste PARALLÈLE aux faits : le registre retrouve un fait par son
  IDENTITÉ (`#avant-celui-ci`), donc l'objet `EmittedEvent` n'est pas recopié. ABSENTE d'un fait relu d'un état
  antérieur. Son lecteur est `EventOccurredThisTurn` `#pendant-votre-phase`, qui exige aussi que le tour soit celui
  du siège qui demande (« *your* », 304).

Un payload 1.76 se lit « ***aucun fait n'a de phase notée*** », lecture EXACTE : le compilateur refusait
`event_occurred:phase`, donc aucun lecteur ne la demandait. La relecture **LÈVE** sur une phase inconnue.

Le schéma **CardAst passe de 2.167 à 2.168** dans la même task : `ModifierEffectNode.replacesPrevious`, optionnel,
émis seulement quand l'accord se termine par « *instead* » (158.2), la discipline d'`ActionEffectNode.replacesPrevious`
(2.137). **Un seul artefact change** (`unl-031-219`), mesuré par comparaison canonique des 1 180.

## Conséquences

- Seule la valeur `beginning` est lue ; une autre phase garde son refus par son nom (`event_occurred:phase:{phase}`).
  `Shard of Undoing` (`filters:ordinal_occurrence:phase:beginning`) écrit la même borne côté DÉCLENCHEUR et reste
  refusée : c'est le registre ordinal (383.1) qui la lit, pas cette condition.
- Le « *instead* » d'un `[Level N]` de sort se fusionne avec l'instruction qu'il remplace (`#fusionner` du
  compilateur) : UN pas, dont le nombre est choisi à la résolution par le seuil d'XP (⚖️ n°1 en A).
- Aucun autre champ ne monte : le seuil d'un pas de `[Level]` (`EffectStep::$activeWhile`) est une compilation,
  jamais stockée ; l'Energy ajoutée à côté d'un Power (`AddAbility::$energyAlongside`, 429.5) vit dans la
  projection, pas dans l'état.

# ADR 0142 — CardAst 2.184 — chaque joueur nommé par un battlefield, et le supertype d'une population

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : la task-215 (plan 32, la sixième et dernière par rang), sans ⚖️ ouvert — le cadrage annonçait « *CardAst
2.184 si la grammaire gagne une forme* » et un schéma d'état « *possible* » (1.98), chaque carte suivant une règle lue
(numérotation RUP5).
**Task** : `docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md`

## Contexte

```
190.6.c. If an Ability of a Battlefield indicates that a specific player makes a choice, that player is the Ability's
         controller. They take responsibility for adding it to the chain if applicable and make all choices required
         by the ability. They and only they control the ability, regardless of who controls the Battlefield.
383.1.   Triggered Abilities can usually be recognized by … the phrase "the [Nth] time" followed by a game action or
         event.
377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must be true in order to
         activate the ability in question.
133.7.a. Champion is a supertype that applies exclusively to units.
```

Quatre battlefields de Radiance nomment CHAQUE joueur : `Rakelstake` et `Black Rose Sanctum` (« *For each player, the
first time … each turn, they …* »), `Hunters' Circle` (« *For each player, the first unit or gear they play here on
their turn costs [1] less* ») et `Black Market` (« *Each player may use this ability once on their turn (even if they
don't control this battlefield)* »). La grammaire lisait le préfixe comme une statique à itérer (`for_each` sur
`each_player`) au corps non résolu, et la phrase d'usage comme un `optional` non résolu. `Packed Amphitheater` (« *Champion
units here have +1 [M]* ») nomme un SUPERTYPE, que le filtre d'une population ne savait pas dire.

## Décision

**CardAst 2.184**, ce qu'un artefact peut désormais PORTER, chaque clef OPTIONNELLE et émise seulement par la forme qui
la lit (la discipline de `useRestriction`) :

- `TriggeredAbilityNode.forEachPlayer` et `StaticAbilityNode.forEachPlayer` (`const: true`) : la capacité nomme chaque
  joueur. La grammaire lit « *For each player,* » comme une NORMALISATION (`ForEachPlayerFirstTime`
  `#pour-chaque-joueur`) — le reste est un déclencheur ordinaire (« *When <fait>, <effet>* ») dont le « *they* » est
  le contrôleur, plus le rang `ordinal_occurrence` 1 de la 383.1 — ou la statique de coût d'`Ornn's Forge` bornée à
  « *here* » et au tour du joueur (`#la-remise-de-chacun`) ;
- `UseRestrictionNode.byEachPlayer` et `UseRestrictionNode.onOwnTurn` (`const: true`, émises ensemble) : « *Each player
  may use this ability once on their turn* », la fréquence restant `once_per_turn` ;
- `SelectorFilterNode.superTypeIds` (`enum: [champion]`) : le supertype qu'une population exige, la troisième
  classification à côté du type et des tags.

**Aucun schéma d'état ne monte** : rien de ce qu'un payload porte n'est neuf. Le rang par joueur se recompte au registre
du tour (le siège d'un `card_played`, le contrôleur de l'unité d'un `permanent_killed`) ; la passive retardée
« *the next unit you play this turn has [Accelerate]* » est une charge utile de `DelayedInstruction`, recompilée depuis
l'adresse que l'entrée porte déjà ; l'usage d'une activée bornée au tour est au registre (`#les-capacites-utilisees`),
clefé par source — un seul joueur ayant un tour à la fois, « une fois par tour et par source » EST « une fois par
joueur à son tour ».

## Conséquences

- `Rakelstake`, `Black Rose Sanctum`, `Hunters' Circle`, `Black Market`, `Cosmic Vista`, `Firelights' Hideout`, `Packed
  Amphitheater` ×2 et `Ruined Monastery` entrent : RAD 24 · 91 · 62 → 24 · 100 · 53.
- Un artefact 2.183 se lit « *aucune capacité ne nommait chaque joueur, et aucune population ne nommait un supertype* »,
  lecture exacte.
- Le moteur lit `forEachPlayer` en 190.6.c (`ChooserControlsShape` `#pour-chaque-joueur`, `CostModifier`
  `#pour-chaque-joueur`) et `byEachPlayer`/`onOwnTurn` en `ActivationRestriction::OncePerOwnTurn`
  (`#chaque-joueur-a-son-tour`) ; une seule des deux clefs, ou avec une autre fréquence, garde un refus par son nom
  (`activated:use_restriction:each_player`).

## Corps

*(rédigé pour la task-215 ; aucun texte antérieur à recopier — la décision est celle que le cadrage annonçait.)*

## Origine

`docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#livree`, code du
commit de la T1-T3.

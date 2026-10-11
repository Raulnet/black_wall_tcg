# ADR 0147 — Schéma 1.102 et CardAst 2.188 — `[Show Off]`, la note de l'objet montré

**Date** : 2026-10-11
**Statut** : acceptée
**Décideur** : la task-224 (la troisième des trois tasks de mot-clef de la 217), sur six ⚖️ tranchés d'avance par le
cadrage (`#arbitrages-224`) — « *`shown_off:{rang}` sur l'item, schéma 1.102, sur le modèle de `noted_might` /
`DepartureNote`* » (numérotation RUP5).
**Task** : `docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md`

## Contexte

```
832.1.c.   Show Off is functionally short for "As you play [me/this], you may reveal [Object] from your hand and/or
           pick [Object] from among friendly game objects on the board."
832.1.c.2. The decision of whether or not to Show Off is made by the controller of the chain item with Show Off during
           the process of finalizing it. See rule 355.
832.1.d.1. The information referenced in this way is checked when the card/s in question are shown off during
           finalization. Any later changes to the shown off objects will not be considered.
832.2.     Multiple instances of Show Off are treated separately.
355.7.     … If a card Picks one or more specific Game Objects, Players, or zones, they are not Targeted.
```

`[Show Off]` pose une question à l'**étape 2** du Process of Play (355.1), sur l'item Pending, et ce que la question
répond est relu par des instructions liées APRÈS que l'objet montré a pu changer, ou quitter sa zone (832.1.c.4). Rien
du plateau ne redérive « *la Might qu'avait l'unité montrée* » trois réactions plus tard : la règle demande une NOTE.

## Décision

**Schéma d'état 1.102**, ce qu'un payload peut désormais PORTER :

- l'arrêt **`show_off`** (`suspendedResolution.stage`, `SuspensionStage::ShowOff`), une question par instance, son
  `stepIndex` en porte le rang (832.2) ;
- la clef de choix **`shown_off:{rang}`** (`chain.items[].choices`, figée par la 355.15) : la note de l'objet montré —
  `{instanceId, might, energyCost, powerCost, cardTypes}` (`ShownOffNote`) — ou `false` quand le contrôleur a décliné.
  Ce n'est PAS une clef `target:` : « *pick* » n'est pas « *choose* » (355.7), aucun cri `chosen`, aucune restriction de
  ciblage ;
- le fait **`shown_off`** sur le cri `card_played` (`EventFact::ShownOff`, les notes clefées par rang en JSON, ou
  `false`) : la déclenchée de pose (« *When you play me, if you showed off a card* ») ne peut plus relire l'item (337.2).
  Il est DÉRIVÉ des clefs de l'item (`ChainItem::playFacts()`) et jamais stocké deux fois.

**Le cri `card_played` d'un permanent à `[Show Off]` part à la décision**, et non plus à la pose : la question est posée
après que l'item est posé, et le fait doit porter la réponse.

**La note se prend dans le SERVICE qui a énuméré l'offre** (`RiftboundShowOffChoice`) et `PlayCard` l'applique (ADR
0065) : `Game/` ne lit aucun corpus.

**CardAst 2.188** : le `KeywordAbilityNode` gagne **`object`** (l'« *[Object]* » de la 832.1.b, lu comme l'objet de
« *reveal [Object]* »), le `NamedConditionId` **`showed_off`**, et le rôle de référence **`shown_off`** (la stat que lit
« *that unit's Might* », « *its Power cost* », 832.1.d).

## Conséquences

- Les 3 impressions `[Show Off]` entrent : RAD 27 · 148 · 17 → 28 · 150 · 14 sur la base rebasée `6ba4020b` (l'import de 15 cartes Radiance ; le cadrage sur `293f8dc8` attendait 27 · 140 · 10 → 27 · 143 · 7), les cinq Sets publiés restent à zéro refusée.
- Une branche qui DÉSIGNE (« *deal … to a unit* ») et un « *… instead* » qui remplace le pas d'avant se TRANCHENT à
  l'étape 2 sur l'artefact (`ShownOffBranchShape`), la forme de `PaidCostChoiceShape` : la décision précède la cible.
- `DerivedStat` gagne `PowerCost`, lu sur la note seule ; partout ailleurs `power_cost` garde son refus.
- Un siège CPU répond par la politique du « *you may* » nu (`OptionalCostPolicy::performs()`), et l'aveu décline.

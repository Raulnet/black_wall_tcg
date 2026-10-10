# ADR 0144 — Schéma 1.99 et CardAst 2.186 — un type posé par un effet, et un montant choisi à l'étape 2

**Date** : 2026-10-10
**Statut** : acceptée
**Décideur** : la task-220 (le reliquat de RAD, 3/3), sans ⚖️ ouvert — le cadrage annonçait « *Schéma d'état 1.99
probable (une durée neuve, ou un invariant par source), ADR 0144, CardAst 2.186 (le `set_trait` à deux traits et sa
durée ; les trois formes de Chronobreak)* », et laissait la durée de `Lady of Clockwork` se trancher par la règle lue,
les deux lectures nommées (numérotation RUP5).
**Task** : `docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md`

## Contexte

```
479.2.a. This layer deals with effects that grant, remove, or replace inherent traits of Game Objects.
         Name Supertype Type Tags Controller Cost Domain Base Might Base Might Bonus
479.2.b. Effects for this layer can be identified by the phrase "become(s)", "give," "is," or "are" in the text.
478.4.   The removal or disqualification of an effect is separate from the application of the effect, but still
         can only be applied once.
149.3.   If an unattached non-Unit Gear is at a Battlefield or in another player's base for any reason during a
         cleanup, then it is recalled to its controller's Base as a corrective action.
152.2.   … A Gear that is a Unit can move to a Battlefield.
206.     Effects that need to determine a card or token's cost for any purpose always use its printed … cost.
204.2.   Additional Costs: These Costs are in addition to the base cost of the card or ability and will include
         "as an additional cost."
355.16.  A player may not make choices during this step that will deterministically result in illegal choices or
         actions later in this process unless they have no choice.
```

`Lady of Clockwork` (rad-145-167, rad-171-167) écrit « *At the start of your Main Phase, you may pay [1] to choose a
friendly gear. It becomes a unit gear with Might equal to its Energy cost until you choose another gear with me.* » :
un effet de la couche des traits qui pose DEUX traits — le type et la Base Might — et une durée que ni `EffectDuration`
ni `DelayedWindow` ne portent. `Chronobreak` (rad-140-167) écrit « *As an additional cost to play this, pay any amount
of Power. / Banish that many units you control, then for each, its owner plays that unit back to the same location or
to their base, ignoring its cost. (You choose the order.)* » : un coût obligatoire dont le MONTANT est un choix de
l'étape 2, et que l'effet relit.

## Décision

**Schéma d'état 1.99**, ce qu'un payload peut désormais PORTER :

- la clef d'objet `becameType` (`CardInstance` `#le-type-pose`) : les types POSÉS, la Base Might posée et la source qui
  les a posés. Elle vit sur l'objet et non dans `Boardgame::$activeEffects` parce que le seul lecteur du type,
  `PrintedCharacteristics::cardTypesOf()`, ne reçoit que l'instance — la place des tags gagnés (schéma 1.82) ;
- la clef de choix `chosen_amount` (`ChainItem` `#le-montant-choisi`), un entier ≥ 1 figé à l'étape 2 avec la clef
  `amount`.

**La durée « *until you choose another gear with me* » est un INVARIANT par source** (la lecture (b) du cadrage) :
aucune règle ne nomme ce « *until* » (le seul du règlement est la 359.3.e.16, la durée d'une retardée), et la 478.4
dit qu'un retrait est distinct d'une application. La pose suivante par la même source retire d'abord la précédente
(`BecameType` `#la-pose-suivante`) ; aucune valeur de durée neuve n'entre dans un payload. La lecture (a) — une durée
`UntilSourceChoosesAgain` relue à la pose suivante — aurait écrit la même chose sous un nom de durée qu'aucun Cleanup
ne réévalue.

**CardAst 2.186**, ce qu'un artefact peut désormais PORTER : le champ `cardTypeIds` d'un `modifier` `set_trait` et la
durée `until_source_chooses_again` ; le champ `alternativeToZone` d'une action ; la quantité `chosen_amount` d'une
cible (« *that many* ») et le payee « *Power* » en toutes lettres d'un « *any amount of* ».

## Conséquences

- `Lady of Clockwork` ×2 et `Chronobreak` entrent.
- Un payload 1.98 se lit « *aucun objet n'avait de type posé, et aucun montant n'était déclaré* », lecture EXACTE : le
  compilateur refusait `modifier:duration:until_source_chooses_again` et `additional_cost:mandatory:resource`. La
  relecture LÈVE sur une valeur malformée.
- La 149.3 a son second producteur : un gear qui cesse d'être une unité à un Battlefield est rappelé
  (`Cleanup` `#le-gear-qui-cesse-detre-une-unite`).
- X = 0 est la forme nue de `Chronobreak` et la compilation sans choix : la carte compte « sans effet » à la mesure.

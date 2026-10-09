# ADR 0054 — Schéma Boardgame 1.39 — un Chain Item SANS source, la capacité retardée qui part (390.2, 392)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°2 de la task-90 (option A), tranché d'avance ; ⚖️ n°3 (option A) pour la seconde fenêtre
**Task** : `docs/tasks/task-90-le-declencheur-retarde.md`

## Contexte

```
390.2. Delayed Triggers are Triggered Abilities that can be recognized by describing a specific
       time of the turn, or by structuring a Triggered Ability with a specific frame of time as a
       restriction.
392.   Delayed Abilities are not associated with Units or Gear; they are created by other
       Abilities or Spells. As such they are executed when their condition and/or specified time
       occurs regardless of whether the source of the Delayed Ability is still on the board or
       not.
```

La task-86 a écrit la **passive** retardée (390.4) et laissé le **déclencheur** (390.2) refusé par
son nom. Ce qui l'a laissé dehors n'est pas la grammaire mais une propriété du moteur : tout ce que
ce moteur sait poser sur la Chain est clefé sur un `instanceId` vivant — `ChainItem::$instanceId` et
`PendingTrigger::$instanceId` étaient non nullables, et cinq des six appelants de `compileAbility()`
faisaient `findCard($item->instanceId)->cardId` avant de recompiler.

Or la 392 écrit exactement le contraire : le sort qui a créé l'attente a fini de résoudre et sa
carte est au Trash. **Il n'y a aucune instance à nommer.**

## Décision

### 1. L'item porte la RECETTE, recopiée, et son `instanceId` devient nullable (option A)

`ChainItem` et `PendingTrigger` gagnent `delayedAddress: ?EffectAddress` et
`delayedStepIndex: ?int` — la **même** recette que `Boardgame::$delayedAbilities` porte depuis la
1.38 (`DelayedAbility` `#la-recette`) —, et `instanceId` devient `?string`. Le schéma monte à
**1.39**, et un payload 1.38 se lit « *tout item de la Chain a une source sur le plateau* » : la
lecture **EXACTE**, puisque le compilateur refusait `delayed:trigger:*` par son nom.

**L'option B — un `delayedId` (`d:{n}`) renvoyant à l'entrée — est refusée** : une entrée `first`
quitte le plateau dès qu'elle a servi, donc l'item citerait un disparu. Deux vérités à tenir
d'accord, là où la recette recopiée est **complète par elle-même**, exactement comme un snapshot.

**Rien de compilé n'est stocké pour autant** : l'effet se rejoue depuis l'adresse, une compilation
étant une fonction pure de (`cardId`, section, rang, choix figés) — la stance des 1.31, 1.34, 1.37
et 1.38.

**Le contrôleur est celui de l'ENTRÉE** (392, 740.1.a), et jamais le siège dont l'action a produit
le fait : une unité amie peut mourir de l'action d'un adversaire.

### 2. La relecture LÈVE sur un item incohérent

Trois invariants, tous dans le constructeur : une adresse sans rang, un rang sans adresse, et une
absence de source qui ne serait pas une capacité retardée. Un item muet sur la Chain gèlerait la
partie à la première résolution — pire qu'un plantage.

### 3. L'aiguillage est écrit UNE fois — `ChainItem::effectAddress(Boardgame)`

Six appelants recompilent l'effet d'un item ; chacun aurait dû recopier l'alternative. La méthode
rend l'adresse d'une carte, d'une capacité d'une source vivante, ou la recette d'une retardée, et
`RiftboundEffectCompiler::compileAt()` la consomme — `#jamais-deux-listes` posé sur une adresse. Une
capacité **synthétisée** par un mot-clef (816.1.b) n'a pas d'adresse et garde sa branche **avant**.

### 4. Là où une capacité retardée NE PEUT PAS arriver, l'absence de source LÈVE

`ChainItem::sourceInstanceId()` est le pendant du point 2 pour les chemins qu'un item retardé
n'atteint pas — le paiement d'un coût non standard (357.2), la reprise (444.2.a), l'activation
(377), un arrêt de résolution (419.3). Ce qui l'en tient à l'écart est un **refus de compilation** :
`delayed:applied:suspends:{effet}` refuse un effet retardé qui choisirait dans une main, regarderait
un deck, nommerait une case ou porterait un coût — un arrêt de résolution est clefé par l'instance
de l'item suspendu, qu'une capacité retardée n'a pas. **Zéro carte du corpus n'en est empêchée**
autrement que `Iascylla`, qui bute là et pas ailleurs.

### 5. `DelayedWindow` gagne `until_next_main_phase` (⚖️ n°3, option A)

« *at the start of your **next** Main Phase* » (`Iascylla`, unl-050-219) est la seule fenêtre du
corpus qui **traverse un tour**, donc la seule que la 317.2.c ne doit pas refermer :
`Boardgame::expireDelayedAbilities()` gagne son filtre au même commit — « une comparaison à une
énumération d'une seule valeur serait une tautologie » (task-86) cesse d'être vrai à la seconde
valeur. Une valeur de plus dans un champ relu par `from()` fait monter la version comme une clef de
plus ([ADR 0023](0023-schema-1-18-keyword-accorde.md), [0027](0027-schema-1-25-stage-target.md),
[0029](0029-schema-1-27-stage-optional-cost.md), [0033](0033-schema-1-20-ganking-accorde.md)), et
la porter séparément aurait coûté une 1.40 pour une carte.

**⚠️ Aucune carte ne l'inscrit aujourd'hui**, et c'est mesuré : `Iascylla` est refusée un cran plus
loin (`delayed:applied:suspends:move` — son effet est un « *you may* »).

## Conséquences

- **mesuré : 56 / 328 / 796 → 58 / 328 / 794**. Deux entrantes, `Deadly Flourish` (unl-073-219,
  `permanent_killed`) et `Grim Resolve` (unl-095-219, `combat_won`), toutes deux **liées** à la
  cible d'un pas antérieur (359.3.e.14) ;
- **la projection sert une source à trois `null` et un `cardId`** pour un item retardé
  (`chain.items[].source`, `awaiting.detail.target.source`, `order_triggers.triggers[].source`). Le
  cadrage en annonçait **deux** ; le `name` manque parce que le décrivain part d'une `CardInstance`
  et qu'il n'y en a aucune. L'écart est nommé dans `RiftboundCardLocator`
  `#la-source-dune-retardee` plutôt que comblé par un identifiant recopié en guise de nom ;
- **une entrée `first` est consommée à la DÉTECTION et non à la pose**, second écart au cadrage :
  elle a servi au moment où elle produit une capacité partie, et la faire vivre jusqu'à la pose
  obligerait le `PendingTrigger` à porter l'identifiant d'une entrée que la réponse d'ordre
  (383.3.d) pourrait trouver disparue — la double vérité que le point 1 refuse ;
- **aucun genre d'attente de plus** : un item retardé se range par `order_triggers` (383.3.d) comme
  n'importe quelle déclenchée, et `RiftboundOrderTriggersActions` n'a pas bougé d'une ligne ;
- **une liaison morte n'inscrit RIEN** (359.3.e.14.a) : l'objet désigné a quitté le plateau entre le
  pas qui l'a choisi et l'inscription, donc l'entrée serait muette. C'est le résultat de la
  359.3.e.6, sans une ligne de plus.

## Corps

Le raisonnement complet, la somme close et les remesures CPU vivent dans
`docs/tasks/task-90-le-declencheur-retarde.md`, section « Mesures ».

## Origine

Rédigé pour la task-90, tranche 2.

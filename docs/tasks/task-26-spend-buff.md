# Task 26 — `spend_buff` (702.2.b), le retrait du compteur

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97` (task-25 en cours).** Pur moteur, une
tranche, zéro schéma (le compteur existe), zéro CSS, zéro JS. Troisième des huit suites du plan
(`.local/last_task_reporting.md`), et la plus petite après la task-24 : le **miroir** de
`Buff::place()` livré à la tranche 3 de la task-23. Les compteurs ci-dessous sont ceux de `main`
avant la task-25 ; ils se **re-mesurent** au démarrage.

## Le fait

```
702.2.   Buffs can be spent.
702.2.a. Spending a Buff is a Limited Action.
702.2.b. Spending a Buff removes a single Buff counter from a Unit.
702.2.b.1. A Buff cannot be spent from a Unit that does not have one.
702.2.b.2. A player can only spend Buffs on Units they control.
705.     If a Unit leaves the Board, any Buffs on it are removed.
```

Le corpus porte `spend_buff` sous **deux formes** que la grammaire produit déjà : en **effet**
(4 cartes, toutes refusées par ailleurs) et en **coût** (12 cartes, chantier 357.2 — task-29).
**Une** capacité écoute `buff_spent` : `Fae Dragon` (sfd-101-221), rangée au cas 1 de
`#grain-action` pour vacuité (`UnemittedEvent::BuffSpent`, reconduit à la tranche 3 avec le motif
« *rien ne le retire* » — la version précédente disait « *rien n'en pose* », devenue fausse).

## Références

- Règlement : 702-705 (Buffs), 426 (l'action Buff), 434 (Limited Actions), 357.2 (coûts non
  standard — hors périmètre, nommé), 703 (+1 Might).
- `Game/Action/Buff.php` — `place()` rend un booléen (426.1.c) et émet `unit_buffed` ; le
  précédent exact à mirorer.
- `Game/CardInstance.php` — `$buffed`, `placeBuff()`, `isBuffed()`.
- `Game/Trigger/UnemittedEvent.php` `BuffSpent`, `GameEvent.php` `UnitBuffed`.
- `Game/Effect/EffectExecutor.php` et le handler `buff` — la forme d'un handler à cible.
- `.agent/moteur.md#buff-remesure`, `#buff-sans-carte`.

## Existant

- `CardInstance::$buffed` (booléen, 702.3) ; `placeBuff()` rend `false` si déjà posé.
- `Buff::place()` émet **seulement** si le compteur a été posé — le premier émetteur du moteur dont
  le fait ne se produit pas à chaque appel. `spend()` aura la même propriété (702.2.b.1).
- Le compilateur refuse `spend_buff` sous `unsupported_effect` (effet) et `additional_cost` /
  `cost_gated` (coût). Les quatre cartes en effet restent refusées par une **autre** raison après
  cette task — mesuré d'avance à la tranche 3.

## Spécification — une tranche

1. **`Buff::spend(Boardgame, CardInstance $unit, int $seatIndex): bool`** — refuse si le siège
   ne contrôle pas l'unité (702.2.b.2, un `RefusalCode` nommé) ; rend `false` sans rien faire si
   aucun compteur (702.2.b.1 — pas une exception : la règle dit « *cannot* », et un effet qui
   ordonne de dépenser sur une unité nue **ne fait rien**, comme un Buff sur une unité déjà buffée) ;
   sinon retire le compteur et émet `GameEvent::BuffSpent` (siège, unité). `CardInstance::spendBuff()`
   rend le booléen, miroir de `placeBuff()`.
2. **Le handler d'effet `spend_buff`** dans `EffectExecutor`, cible unique (355.8), **dans le même
   commit que l'émetteur** (`#grain-action` : un handler arrive avec son cri, jamais après).
3. **`GameEvent::BuffSpent`** entre, `UnemittedEvent::BuffSpent` sort avec son docblock déménagé et
   daté. `Fae Dragon` retourne au refus (elle porte aussi `buff:determiner:up_to`, donc son motif
   est déjà connu).
4. **La Might redescend d'elle-même** : le résolveur lit `isBuffed()`, il n'y a rien à retirer.
   La 705 est déjà écrite dans `moveTo()` et ne bouge pas.
5. **Scénario task-08** : poser un Buff (Might 3 → 4), le dépenser (→ 3, `buff_spent` émis une
   fois), le dépenser de nouveau (rien, aucun événement), tenter sur une unité adverse (refus).

## Décisions ⚖️

### ⚖️ n°1 — l'écrire maintenant, ou avec les coûts non standard (357.2, task-29) ?

**Option A** : maintenant, une tranche, handler **inatteignable** depuis le corpus et daté — le
précédent exact de `discard` entre la 7b et la task-23, et de `buff` à la tranche 3. Elle ferme un
`UnemittedEvent` au lieu d'en reconduire le motif une quatrième fois, et la forme en **coût**
(12 cartes, l'entrée n°1 de la 357.2) se branchera sur un geste qui existe. **Option B** : la ranger
dans la tranche 2 de la task-29, où elle aurait son premier producteur réel. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Prescrit sans arbitrage

- Aucune carte n'entre ; `Fae Dragon` change de motif. Un test daté le tient.
- `riftbound:game:measure` : Lux/Garen attendu identique ; une paire portant `Fae Dragon` si un
  deck du corpus la porte (à mesurer), sinon dit.
- `projection` inchangée : `buffed` est déjà servi et passe simplement à `false`.

## Mesure de fin

`GameEvent` +1 émetteur, `UnemittedEvent` −1 verdict, déclencheurs neutralisés −1 (la ligne
`no_producer`), refusées +1 (`Fae Dragon`), listes de corpus (28 / 35) inchangées, `make test`
vert, stan muet, cs sans diff.

## Hors périmètre — nommé

- `spend_buff` comme **coût** (357.2, 12 cartes) — task-29, tranche 2 ;
- la 426.1.b.2 (plusieurs Buffs) — sans producteur, le booléen reste ;
- « *spend a buff* » comme condition (« *if you spent a buff this turn* ») — `unsupported_node`.

# Task 39 — le coût de base d'une capacité DÉCLENCHÉE (383.3.b) : `Traveling Merchant` joue enfin

**Cadrée le 2026-08-25, sur `main` à `9dd7e60` (task-37 livrée), à la suite directe de la demande
de Raulnet.** Moteur, **une tranche**, zéro CSS, zéro JS ; un schéma si l'item déclenché doit porter
son coût pendant (1.22 → 1.23 — à mesurer, pas promis). Insérée **avant la 38** : la 37 a rendu son
Move au marchand et lui a **retiré sa jouabilité**, et c'est le contraire de ce qui était demandé.

## Le fait

```
383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
           effect or immediately following the "you may"/"they may" that appears as the first part
           of the effect, that cost is treated as the BASE COST of the Triggered Ability.
           Example: Ekko, Recurrent — "[Deathknell] Recycle me to ready your runes": "recycle me"
           is the base cost.
383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
383.3.a.   "you may" → the controller chooses whether to perform it during finalization.
422.1.a.   (discard : the performing player chooses, may use Private Information)
```

`Traveling Merchant` : « *When I move, discard 1, then draw 1.* » L'artefact écrit
`cost_gated{cost: discard 1, then: draw 1}` — et **la grammaire a raison** : par la 383.3.b, le
`discard 1` est le coût de base de la capacité déclenchée, payé pour la **finaliser** (383.3.b.1) ;
le `draw 1` est son effet. Le cadrage de la 37 se trompait en y lisant une `sequence`.

Ce que la 37 a mesuré : les 44 écoutantes de `move_completed` sont toutes refusées, le marchand par
**deux murs** — `unsupported_trigger: role:none` (le compilateur lit `trigger.reference.role`,
l'artefact niche le rôle sous `trigger.reference.reference.role` : **363 plats / 179 nichés** au
corpus, uniformes ; sonde jetable : `role:none` 43 → 15, 28 cartes plus profond, une gagnée) et
`unsupported_node: cost_gated` (123 artefacts ; coûts : `resource` 47 cartes, `exhaust` 31,
`discard` 13, `kill` 8, `banish` 8, `recycle` 3, `spend_buff` 3, `disempower` 1, `burn` 1).

**Ce qui existe** : la task-29 (tranche 2) paie les coûts non standard d'une capacité **activée**
avec sa source (`exhaust`, `kill`, `spend_buff`, `paidWith`) ; la 7b pose la question d'un
`discard` et suspend ; `Buff::spend()` existe. Ce qui manque est le **même paiement au moment de
la finalisation d'une capacité déclenchée** — et un coût `discard`, qui est une **question** au
contrôleur (422.1.a) et non un geste de la source.

## Références

- `Game/Chain/ChainProcess.php` (la finalisation d'une capacité déclenchée, task-04), `PlayCard`
  (l'activation et ses coûts non standard, task-29 tranche 2 — `paidWith`, la 358), `Game/Action/
  Discard.php` + la suspension 7b (`SuspendedResolution`, `AwaitingKind::Choice`),
  `RiftboundEffectCompiler` (le refus `cost_gated`, la lecture de `trigger.reference.role`),
  `RiftboundTriggerDetector` (le pas qui pose l'item), `docs/tasks/task-37-…` « livrée » (la
  sonde du rôle niché, les 44 écoutantes), `task-29-…` tranche 2, `task-25-…` (`Grand Duelist`
  — `you may exhaust me to channel 1` : le même mécanisme avec `you may`, 383.3.a).

## Spécification — une tranche

1. **Le rôle niché** : le compilateur lit `trigger.reference.reference.role` comme `role` —
   la sonde de la 37 l'a chiffré (28 cartes plus profond, une gagnée) ; c'est une lecture de forme,
   pas une exception par nom. Test daté sur les deux formes.
2. **Le coût de base d'une déclenchée (383.3.b)** : `cost_gated` en tête d'un effet déclenché =
   coût de la capacité, payé **à la finalisation** (383.3.b.1) par le contrôleur de la source ; les
   coûts que la 29 sait déjà payer (`exhaust`/`kill`/`spend_buff` de la source) s'appliquent tels
   quels ; **`discard N`** pose la question de la 422.1.a (l'attente `choice`, `detail` servi au
   seul siège attendu, `remaining`) — donc l'item déclenché est **Pending** jusqu'à la réponse et
   le snapshot doit le dire (schéma si un champ manque). Coût impayable (main vide) → la capacité
   n'est pas finalisée et quitte la Chain (383.3.b.1) ; `you may` (383.3.a) → une réponse « non »
   est un `choice` de plus, à composer (⚖️ n°1).
3. **L'effet** (`then`) s'exécute à la résolution, par `EffectExecutor` comme aujourd'hui.
4. Les `cost_gated` à `resource` (47 cartes — « *pay [rune] to* ») : le paiement de la 444 sur un
   item déclenché Pending — même attente `pay`, même `unplay:`-like refus ; **à mesurer** si c'est
   naturel, sinon nommé hors périmètre. `banish`, `disempower`, `burn`, `recycle` : refusés par
   leur nom (`cost_gated:{kind}`), comptés.
5. **Le cycle du marchand de bout en bout** — c'est la recette : test d'API (`move:` → Cleanup 453
   → capacité Pending → `awaiting.kind: choice` → `choice:` par glissé OU menu → finalisation →
   fenêtre → `draw 1` → journal), scénario rejouable si possible, **plateau pré-monté
   `marchand-bouge`** (`Zed Champion Deck` ou `Jinx Champion Deck Origin`) et **parcours Playwright**
   `session-merchant.spec.js` (deux chemins de réponse : glissé main → Trash, menu contextuel).
6. Cartes entrantes NOMMÉES (coverage avant/après : 18/85/1 077, 6 inertes) ; Lux/Garen ;
   `Zed Champion Deck`/`Garen` avant/après (la 37 a mesuré 157 → 97 cartes en le rendant injouable —
   cette task doit le faire remonter).

## Décisions ⚖️

### ⚖️ n°1 — « *you may* » : comment un contrôleur refuse de payer ?

`Grand Duelist` (« *you may exhaust me to channel 1* ») et les autres `you may` (383.3.a) demandent
une réponse « non ». **Option A** : une action `decline:{instance}` offerte au seul contrôleur pendant
la finalisation, consignée comme une décision (alternatives : payer / décliner) ; politique CPU
`never_pays_optional` (aveu). **Option B** : hors périmètre — seules les déclenchées à coût
**obligatoire** (le marchand) entrent, les `you may` restent refusées sous `cost_gated:optional`.
**Recommandation : B** — la question de Raulnet est le marchand ; « décliner » est une attente de
plus avec sa politique, à cadrer avec son compte de cartes.

**Tranché (Raulnet, 2026-08-25) : B.**

## Mesure de fin

`Traveling Merchant` **jouable et mobile**, son cycle vu dans un navigateur ; `role:none` 43 → ~15 ;
`cost_gated` scindé par forme de coût ; cartes entrantes nommées ; `make test` +N ; stan, cs ;
`db-e2e` +1 plateau ; `js-e2e` +2 parcours ; les deux paires CPU publiées.

## Hors périmètre — nommé

Les `you may` (⚖️ n°1 si B), `banish` / `disempower` / `burn` / `recycle` comme coûts, la 358 pour
une déclenchée annulée (rien à rendre : pas de carte), le handler d'effet `move`.

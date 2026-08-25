# Task 35 — le `conditional` exécuté : « *if* » comme lecture du plateau (740, 355.9.b)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Moteur, **deux tranches**, zéro schéma attendu
(une condition se lit, elle ne se stocke pas), zéro CSS, zéro JS. **27 cartes** refusées sous
`unsupported_node: conditional` (126 artefacts en portent un, la plupart refusés plus haut), dont
`En Garde` — sortie de la liste jouable à la task-27 pour être **juste** — et c'est la première
task depuis la 23 qui puisse faire bouger la **première** colonne de la couverture (18 jouables
avec effet, inchangée depuis `Cleave`).

## Le fait

Un `conditional` est `{condition, then, else?}`. La task-27 a montré que la condition d'`En Garde`
(« *if it is the only unit you control there* ») est le prédicat **`alone`** que la 740.2.a
définit comme terme de carte, porté par l'artefact en `existence` niée + `excludes` +
`location_of_binding`. Ce que le moteur doit savoir faire est **évaluer un prédicat de plateau au
moment de la résolution** (359.3.d, de haut en bas ; 340.1, in their entirety) — jamais avant, la
355.8 ne demande une cible légale qu'à l'annonce.

**Le vocabulaire des conditions du corpus est à MESURER avant d'écrire** : combien de formes
(`existence`, `statComparison` sur Might — 708 « *is Mighty* » —, `event_occurred` « *if you've
played an Equipment this turn* », `controls`, `alone`, `cost_paid`…), et laquelle est exécutable
avec ce que le moteur lit déjà (`LayersResolver`, `Battlefield`, les compteurs). Le dossier de
task-27 en compte une partie.

## Références

- Règlement : 740 (les termes de carte : `alone` 740.2.a, `Mighty` 708…), 359.3.d, 340.1, 355.9.b
  (« *here* »), 419.3 (« *Then, if it had* » — le look-back de la 359.3.e.13, `Death from Below`).
- `RiftboundEffectCompiler` (le refus `conditional`, la construction des `CompiledInstruction`),
  `EffectExecutor` (la boucle des instructions, la suspension 7b), `TargetRequirement`
  (`atBattlefield`, la forme d'un prédicat déjà écrit), `LayersResolver` (Might courante = « is
  Mighty »), `ConditionalEffectParser` et le schéma CardAst (`condition.kind`).
- `docs/tasks/task-27-…` (« livrée » : la forme d'`alone`, les 11 autres cartes), `#en-garde-incomplet`.

## Spécification

### Tranche 1 — le prédicat, et `alone`

1. Une interface `BoardPredicate` (plugin, `Game/Effect/Condition/`) évaluée par `EffectExecutor`
   **au rang** de l'instruction, avec `then` exécuté ou non ; `else` s'il existe.
2. Le compilateur accepte un `conditional` dont la condition est d'une forme **implémentée** et
   refuse les autres **par leur nom** (`conditional:{kind}`), comme `grant_keyword:{keyword}` —
   `unsupported_node: conditional` se scinde en autant de lignes que de formes, chacune comptée.
3. `alone` d'abord (740.2.a) — `En Garde` **rentre** (17 → 18), un scénario rejouable qui tient
   les deux branches (seule à la Location → +2 ; accompagnée → +1).
4. Un test daté par forme refusée.

### Tranche 2 — les formes que le plateau lit déjà

`statComparison` sur Might (« *if it has 5+ [M]* », 708 — le résolveur), `controls` (« *if you
control a Battlefield* », 190), `event_occurred` **seulement** si un fait du tour est déjà stocké
(`scoredThisTurn` ; « *played an Equipment this turn* » demanderait un champ, donc un schéma → à
nommer, pas à écrire). Cartes entrantes nommées une par une ; les `optional` (« *you may* ») restent
dehors (une question, machinerie 7b).

## Décisions ⚖️

### ⚖️ n°1 — le look-back de la 359.3.e.13 (« *if it **had*** »)

`Death from Below` lit une propriété d'un objet **déjà parti** au Trash. **Option A** : hors
périmètre, refus nommé `conditional:look_back` — la 419.3 (rejeu depuis une zone) est de toute
façon sans producteur ; **Option B** : un instantané de l'objet pris au Kill, porté par le pas —
donc un état de plus. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — une condition qui demande un fait du tour non stocké

« *if you've played an Equipment this turn* » (14 cartes, la Legend d'Azir). **Option A** : ne pas
l'écrire dans cette task, refus nommé `conditional:event_occurred:{event}` ; **Option B** : un
journal de tour (`playedThisTurn`) sur `Boardgame`, schéma 1.23. **Recommandation : A** — un
schéma pour une forme se cadre seul, avec son compte de cartes.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Couverture : première colonne **18 → ≥ 19** (`En Garde` + ce que la tranche 2 ouvre, nommés),
`conditional` 27 → scindé en formes ; Lux/Garen : remesure (les deux decks ne portent pas `En
Garde` ; si une carte de la tranche 2 y est, l'issue bouge) ; `Lee Sin`/`Garen` pour `En Garde` si
elle y est ; `make test` +N ; stan, cs, db-e2e à l'identique.

## Hors périmètre — nommé

`optional` (« *you may* »), le look-back (⚖️ n°1), les faits de tour non stockés (⚖️ n°2), les
conditions de **coût** (`cost_gated`, 22 — task-29 tranche 2 en a écrit la moitié), `choose` (40).

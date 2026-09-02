# Task 44 — les ACTIVATIONS dans le score (378), et le second run de l'optimiseur

**Cadrée le 2026-08-26, dernière task du troisième plan — « la donnée avant le jugement ».** Elle
vient après les quatre autres parce que ce qu'une politique peut choisir aura grandi : des capacités
qui partent (40), `[Empower]` (41), des coûts optionnels (42), des passives (43). IA, **deux
tranches et une mesure**, zéro schéma, zéro CSS, zéro JS.

## Le fait

```
378.    The controlling player chooses WHEN and WHETHER to activate.
818.1.  [Equip] is an activated ability.  (818.1.c.2 : "[Cost]: Attach this gear to a unit you
        control")
137.3.  A Might Bonus applies while the card is Attached.
```

`FirstPlayThenFirstMovePolicy` `#never-activates` : « *activer ou non est exactement le genre de
jugement qu'un `CardScorer` porterait, et qu'aucune ligne de ce moteur ne sait porter* ». Le scoreur
existe depuis la task-31 (`ScoringPolicy`, sept lectures), et **`MainPhaseActionKind::Activate` n'est
pas dans ses candidates** — la task-38 l'a mesuré en cent trente-six poses : « *136 cartes qui sortent
d'une main et n'y font plus rien* », parce qu'aucun `[Equip]` n'est jamais activé
(`.agent/mesures.md#duree-cpu-38`).

L'optimiseur (task-36) a **égalé** l'aveu sans le battre, en retrouvant seul `ORDER = [Play, Move]`.
Ce qu'il ne pouvait pas trouver est un coup que **personne** ne lui offrait : activer.

## Mesure d'entrée (2026-08-26, `main`)

- `ScoringPolicy` note `Play`, `Move` (et `Pass` à zéro lecture) ; `Undo` a été retiré des
  candidates (task-31, `add:ready:` en boucle) ; `Activate` n'y est pas. `ActionFeature` : sept
  lectures — `might`, `enemy_controlled`, `contested_battlefield`, `exhausted`, `in_combat`,
  `energy_cost`, `on_board`.
- Le corpus offre aujourd'hui **deux** familles d'activations à un siège CPU : `[Equip]` (11
  Equipment sur 40 gardent leur `[Equip]`, `#effect-text-actif`) et les coûts non standard de la
  task-29 (8 cartes, Legends et Gear). `Fiora Champion Deck` porte 10 Gear (3 `B.F. Sword`,
  3 `Doran's Blade`, 3 `Warmog's Armor`, 1 `Sacred Shears`) et **perd 2-28** contre `Garen` avec
  298 cartes jouées : c'est la paire de cette task.
- `lux-v2` (task-36) : `on_board −1,03`, `exhausted −1,94`, `energy_cost +4,08`,
  `contested_battlefield +3,44`, `in_combat +3,24` ; 20-10 = l'aveu sur graines vierges.

## Références

- `Game/Decision/Scoring/` (`ScoringPolicy`, `ActionScoring`, `ActionFeature` `#lecture-jamais-opinion`,
  `SeatWeights`, `DesignedProfiles`), `Game/Decision/MainPhase/` (`MainPhaseActionKind`,
  `FirstPlayThenFirstMovePolicy` `#never-activates`, `RiftboundDiscretionaryAction`
  `#tape-puis-pose`), `RiftboundPlayableCards` `#le-cout-d-une-activation`, `RiftboundActivations`.
- `src/Core/Optimizer/` (`GeneticOptimizer`, `OptimizerSettings` `#pourquoi-ces-valeurs`,
  `#les-ex-aequo`, `CandidateEvaluator`, `WeightUpdater` `#deux-flush`), `riftbound:ai:optimize`,
  `riftbound:game:simulate`, `.agent/mesures.md#duree-cpu-36` (`#le-pas-etait-trop-court`,
  `#le-taux-du-run-est-optimiste`), `#duree-cpu-31` (`#pourquoi-le-score-fait-pire`).
- `.agent/ai.md` (les deux écarts datés de l'algorithme), `.agent/database.md` (`provenance`).

## Spécification — deux tranches et une mesure

### Tranche 1 — `Activate` parmi les candidates notées

1. **`ScoringPolicy` note les `activate:`** avec les lectures **existantes** : `energy_cost` (le
   coût de la capacité, 403.1.a, lu comme celui d'une carte), `on_board` (1 : la source est sur le
   Board), `exhausted` (la source, 414 — un `exhaust:self` de coût la lit), `in_combat`,
   `contested_battlefield`, `might` (de la source). **Aucune lecture nouvelle** sauf si une règle en
   impose une (⚖️ n°1 : le Might Bonus d'un `[Equip]`, 137, est déjà une lecture du résolveur).
2. **Une activation à cible** (`[Equip]` demande une unité, 818.1.b.1) : la 355.8 est posée à
   l'activation et `first_legal_target` répond, comme pour un sort — rien à écrire, un test le
   constate sur le chemin CPU (`GameSessionEquipTest` a le montage).
3. **Le paiement** : `most_runes_ready` paie une activation comme une carte (404 → 357) — l'agent
   vérifie que `RiftboundDiscretionaryAction` `#tape-puis-pose` tape avant d'activer, et que
   `awaiting.kind: pay` reste inatteignable pour un CPU.
4. **`deck_plan` ne change pas** (`first_play_then_first_move` garde `never_activates`) : le défaut
   ne bouge que sur un chiffre. `decided_by` porte `best_score:{profil}` comme avant ;
   `alternatives` portait déjà les activations déclinées.
5. **Mesure** : `best_score:uniform` et `best_score:lux-v2` au siège 0 sur **Fiora/Garen**, avant
   (aucune activation) / après (les `[Equip]` partent ou non — le journal le compte) ; Lux/Garen
   (aucun Gear : attendu identique sous `deck_plan`, et `lux-v2` **peut** bouger si un coût non
   standard y est activable — nommé).

### Tranche 2 — le second run de l'optimiseur, sur la paire qui a des activations

1. **Deux runs nommés** (`fiora-v1`, puis `lux-v3` avec les mêmes réglages), σ 1,2, graines et
   réglages publiés, coût publié avant : la paire est un champ du run (`OptimizerRun`), donc un run
   **par paire** et jamais une aptitude moyennée (⚖️ n°2).
2. **La confrontation sur graines vierges** (1..30), les deux paires, les deux vecteurs contre
   l'aveu et contre `lux-v2` : le tableau de `#duree-cpu-36` gagne deux lignes. Le transfert se
   mesure (le vecteur de Fiora sur Lux, et l'inverse).
3. **Le défaut** : il ne change que si un vecteur **bat** l'aveu sur graines vierges, sur **les
   deux** paires (⚖️ n°3) — et alors `RiftboundSeatPolicyResolver` fait de `best_score:{nom}` le
   défaut de `deck_plan` pour la Main Phase seulement, `decided_by` le dit, et les huit remesures de
   référence sont **rejouées** avec le nouveau défaut (elles cessent d'être comparables à l'ancien,
   ce que `.agent/moteur.md` écrit en tête de section).
4. **Le siège alterné** reste dehors (`#pas-un-effet-de-siege` : deux aptitudes, un ⚖️ que cette
   task n'a pas non plus) ; Messenger reste dehors (un run reste ~8 min).

## Décisions ⚖️ — TRANCHÉS

**TRANCHÉS le 2026-08-26 (Raulnet) : n°1 = A (`might_bonus`, 137, une lecture du résolveur), n°2 = A (un run par paire, transfert mesuré), n°3 = A — le CPU par défaut ne passe à `best_score:{vecteur}` que si ce vecteur gagne PLUS que `first_play_then_first_move` sur LES DEUX duels (Lux/Garen et Fiora/Garen), 30 parties chacun sur des graines que l'optimiseur n'a pas vues. Gagner sur un seul duel est un réglage de liste, pas une stratégie.**

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — une lecture pour l'attache.** **A (recommandée)** — `might_bonus` (137, `Boardgame::
attachedTo()` / le Might Bonus imprimé de la source) : le résolveur la fait déjà, c'est une lecture
et pas une opinion, et sans elle un `[Equip]` et un `exhaust: draw 1` sont indiscernables. **B** —
aucune lecture nouvelle : sept lectures, et un `[Equip]` noté comme n'importe quelle activation.

**⚖️ n°2 — l'aptitude sur deux paires.** **A (recommandée)** — un run par paire, transfert mesuré
(la forme de la task-36). **B** — une aptitude moyennée sur deux paires : un seul nombre pour deux
questions, et `OptimizerRun` ne porte qu'une paire.

**⚖️ n°3 — ce qui change le défaut.** **A (recommandée)** — battre l'aveu sur graines vierges sur
**les deux** paires (une victoire sur une paire est un réglage de liste, `#duree-cpu-36`). **B** —
sur une paire suffit. **C** — jamais dans cette task : la mesure se publie, le défaut est un ⚖️ à
part le jour où le chiffre existe.

## Mesure de fin

Fiora/Garen : le nombre d'`activate:` pris par `best_score` (0 → N), l'issue avant/après (2-28 →
?) ; Lux/Garen sous `deck_plan` identique ; deux runs publiés (`optimizer_runs`,
`heuristic_snapshots`, deux profils `measured`), le tableau de confrontation sur graines vierges ;
`make test` +N, stan, cs ; `db-e2e` sept plateaux inchangés (aucun plateau ne joue `best_score`) ;
`.agent/mesures.md#duree-cpu-44`, `.agent/ai.md`, `.agent/roadmap.md` phase 5.

## Hors périmètre — nommé

Un `BehaviorTree` (les trois colonnes de `.agent/ai.md` restent hors base) ; le round-robin entre
individus (une seconde aptitude) ; le siège alterné ; Messenger ; noter les fenêtres (`pass_always`,
`pass_focus_always` — la 338.1 et la 347 restent des aveux : une troisième politique `best_score`
par fenêtre est une task à part) ; noter l'ordre des déclenchements (task-40, aveu `offer_order`).

---

## Tranche 1 — LIVRÉE (2026-08-30)

### ⚠️ La PRÉMISSE du cadrage était fausse, et c'est le premier renseignement

Le dossier écrit « *`MainPhaseActionKind::Activate` n'est pas dans ses candidates* ». **Il y est
depuis la task-29** (commit `79bc440`), c'est-à-dire **avant** que la task-31 n'écrive le scoreur :
`MainPhaseView::candidates()` n'exclut que `Undo`, donc une activation était déjà notée, avec un
vecteur de lectures complet.

**Ce qui se produisait réellement quand `best_score` en prenait une était un PLANTAGE**, reproduit à
la graine 1 de `Fiora Champion Deck` / `Garen Proving Grounds` : « *Rule 444: seat 0 is a CPU seat
and left a Pending Chain Item nothing can pay.* » La mesure d'entrée de la tranche n'a donc pas pu
être prise — elle s'arrête à la première partie.

**Le vrai trou est la 402.3**, qui n'avait aucun producteur : un `[Equip]` était offert sans qu'une
seule unité amie soit sur le Board. Le raisonnement complet, les trois nombres de la sonde et le
correctif : `.agent/moteur.md#la-402-3-avait-un-trou`.

### Ce qui est écrit

| Fichier | Ce qu'il gagne |
|---|---|
| `ActionFeature` | une **huitième** lecture, `might_bonus` (137), imprimée et non courante (⚖️ n°1, option A) |
| `RiftboundActionFeatures` | la lit par `PrintedCharacteristics::mightBonusOf()`, **absente** quand la carte n'en porte pas |
| `RiftboundTargetChoice` | `satisfiableAbility()` / `assertSatisfiableAbility()` — la 402.3, pendant exact de la 355.8 |
| `RiftboundActivations` | consulte la 402.3 **après** le coût et le moment, **avant** la restriction |
| `RiftboundActivateAction` | double le refus à l'exécution, **avant** que l'item soit posé |

**AUCUN schéma, AUCUNE ligne de CSS, AUCUNE ligne de JS** — ce que le cadrage annonçait, et il avait
raison sur ce point.

### Les colonnes de couverture

`riftbound:effects:coverage` rend **19 / 125 / 1 036** avant comme après, et son `--format=json` est
identique. C'est exact plutôt qu'étonnant : la 402.3 est une garde d'**offre** et de **plateau**, et
cette commande compte des **compilations**, qui ne dépendent d'aucun plateau.

### Les mesures

Les deux tableaux, les suites graine par graine et le zéro d'activations mesuré :
`.agent/mesures.md#duree-cpu-44` et `#zero-activation-mesure`.

En résumé — `deck_plan` **ne bouge pas**, sur les deux paires (dont l'une reproduit au caractère
près la valeur **publiée** par `#duree-cpu-43-2`) ; et `best_score:uniform` sur `Fiora / Garen`
**termine ses 30 parties** là où il plantait, en prenant **zéro** activation.

### ⚠️ Écarts au cadrage, mesurés

1. **la prémisse** ci-dessus — `Activate` était déjà candidate depuis la task-29 ;
2. **la mesure d'entrée du dossier est périmée** : il donne « 2-28, 298 cartes » pour
   `Fiora / Garen` (le chiffre de `#duree-cpu-38`, 2026-08-26) et la mesure du jour rend
   **1-29, 315 cartes** — quatre tranches ont déplacé le moteur entre les deux
   (`.agent/mesures.md#le-cadrage-comptait-2-28`) ;
3. **les « 2 activations » de la première sonde n'existent pas** : elles avaient été comptées sur
   des sessions laissées par les runs **plantés**. Sur le run propre, le compte est **0** ;
4. **`RefusalCode` gagne un second site** pour `NoLegalTarget` et non un code neuf — deux règles
   derrière un même code (355.8 et 402.3), ce que `RefusalCodeTest` autorise nommément et que le
   précédent `not_your_seat` (117 et 316.5.b) avait déjà installé.

### Écarté nommément

- **la portée de la 402.3 est l'OFFRE**, pas un contrôle continu : une cible qui disparaîtrait
  *entre* l'offre et l'exécution retombe sur le refus doublé, et aucun pas ne s'insère entre les
  deux aujourd'hui — donc ce cas n'a aucun occupant et aucune ligne n'est écrite pour lui ;
- **`might_bonus` lit l'IMPRIMÉ (137.2) et jamais le courant** : la 137.2 ne connaît qu'un nombre
  écrit sur la carte, et `might` (142.4.b) sert déjà la valeur résolue. Deux lectures d'un même
  nombre seraient deux choses à tenir d'accord ;
- **les quatre profils `design` ne pondèrent PAS la huitième** : ils n'en pondèrent que deux, et
  `.agent/ai.md` dit pourquoi — ce tableau ne publie que deux nombres par profil. `uniform` la
  porte, parce qu'il est exhaustif par construction.

### Les gardes

`make test` **2 220 → 2 224** (41 174 assertions, 3 notices antérieures), `test-suites-check`
2 224 = 1406 + 218 + 499 + 101, `make stan` `[OK] No errors` avec `phpstan-baseline.neon`
**INCHANGÉE**, `make cs` 0 fichier sur 760, `make rules-check` vert aux cinq gardes après
régénération — `docs/rules-citations.md` 17 861 → **17 958** citations, **94** numéros inexistants
(inchangé).

---

## Tranche 2 — LIVRÉE (2026-08-30)

### Les deux runs, coût publié AVANT

12 individus (4 élites) × 8 générations × 8 graines, mutation **σ 1,20**, graine de run **7** —
**768 parties simulées** par run, 1 536 au total. Mesuré : **426,4 s** (`fiora-v1`) et **470,0 s**
(`lux-v3`), ~1,7 partie/s.

**⚠️ Le coût annoncé au lancement était 1 152 et la commande en publie 768** : le chiffre de
`lux-v2` dans `#duree-cpu-36` ne se recompose pas de ces réglages. C'est celui de la **commande**
qui est publié ici, parce que c'est lui qui décide.

| Run | Paire | Meilleur | `optimizer_runs` |
|---|---|---|---|
| `fiora-v1` | `Fiora Champion Deck` / `Garen Proving Grounds` | 3/8 | **#1** |
| `lux-v3` | `Lux Proving Grounds` / `Garen Proving Grounds` | 5/8 | **#2** |

Les deux partagent **tout sauf la paire** — mêmes réglages, **même graine de run** —, ce que le
⚖️ n°2 (un run par paire, transfert mesuré) demande pour que l'écart soit imputable.

### La confrontation, graines vierges 1..30

| siège 0 | `Lux` / `Garen` | `Fiora` / `Garen` |
|---|---|---|
| `deck_plan` — l'aveu | **16 / 14** | **1 / 29** |
| `best_score:uniform` | 0 / 30 | 0 / 30 |
| `best_score:fiora-v1` | 12 / 18 | 7 / 23 |
| **`best_score:lux-v3`** | **17 / 13** | **9 / 21** |

Le détail, les deux vecteurs, les activations prises et les quatre ⚠️ :
`.agent/mesures.md#duree-cpu-44-2`.

### ⚖️ n°3 — la condition est REMPLIE et le défaut ne change pas

`lux-v3` bat l'aveu **sur les deux paires**, ce que l'option A demande, et c'est la première fois de
ce dépôt. **Le défaut reste `deck_plan`**, pour un motif que le ⚖️ n'avait pas envisagé : un défaut
ne peut pas nommer un profil `measured` — aucune base fraîche n'en porte, et un `behaviour` inconnu
est refusé en `422` à la **création** de la partie. La marge d'une partie sur trente est publiée à
côté et ne décide de rien.

### La réponse à la question de la task

**Les activations sont PRISES** — `lux-v3` 201, `fiora-v1` 167, `uniform` **0**, toutes sur
`Fiora / Garen` — et le zéro d'`uniform` et les 201 de `lux-v3` ont la **même** cause : un vecteur
qui ne développe pas n'a jamais d'unité amie quand un `[Equip]` se propose, donc la 402.3 le retire
de l'offre. Faire *noter* les activations ne suffisait pas ; il fallait un vecteur assez bon pour
que la question se pose.

### ⚠️ Écarts au cadrage de la tranche 2

1. **`lux-v2` N'EST PAS CONFRONTABLE**, et le cadrage le demandait. Deux raisons dont une seule
   suffirait : il n'existe dans aucune base (un run ne se reconstruit pas), et ses poids ne sont
   publiés qu'à **cinq sur sept**. Même complet, l'import ne peut pas forger un `measured`.
   `lux-v3` le **remplace** — mêmes réglages, même graine, même paire, moteur d'aujourd'hui ;
2. **la base jetable portait un `uniform` à SEPT poids** (montée avant la tranche 1). Ré-importée,
   elle en porte **huit** — ce qui **vérifie en base** le compte que la tranche 1 documente — et le
   relevé ne bouge **pas d'un chiffre** (0-30, 238 cartes). Une lecture de plus au poids 1 ne
   déplace rien : tout ce que les vecteurs mesurés déplacent vient de leurs **poids** ;
3. **le transfert rend le résultat INVERSE de l'attendu** : `lux-v3`, réglé sur `Lux`, bat
   `fiora-v1` sur la paire de `fiora-v1`. Une aptitude sur huit graines ne distingue pas deux
   vecteurs ;
4. **le coût publié** (768 et non 1 152), ci-dessus.

### Écarté nommément

- **aucun round-robin, aucun siège alterné, aucun Messenger** — le hors-périmètre de ce dossier n'a
  pas bougé ;
- **`DesignedProfiles` n'est pas touché** : les quatre profils de conception ne pondèrent toujours
  que deux lectures, et `might_bonus` leur est absente comme les cinq autres.

### Ce qui n'a pas été rejoué

`make db-e2e`, `make js-check`, `make js-test` et `make js-e2e` — cette tranche n'écrit **aucune
ligne de `src/`**, de JS, de CSS ni de gabarit : elle lance deux commandes et documente. C'est une
prédiction, pas une mesure.

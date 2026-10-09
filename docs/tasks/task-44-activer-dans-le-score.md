# Task 44 — les ACTIVATIONS dans le score (378), et le second run de l'optimiseur

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
correctif : `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#la-402-3-avait-un-trou`.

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

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-44"></a>
#### Ce que les ACTIVATIONS notées y ont changé — remesuré le 2026-08-30 (task-44, tranche 1)

**RIEN sous `deck_plan`, et c'est mesuré des DEUX côtés plutôt que déduit** — le ⚖️ n°3 exige que le
défaut ne bouge que sur un chiffre, donc la première chose à établir est qu'il n'a pas bougé du tout.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-43 tranche 2 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-44 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,28,
35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out. **La ligne « avant » est la valeur PUBLIÉE** et non un second passage : c'est ce qui rend
le contrôle utile — un chiffre du dossier qui se reproduit au caractère près.

**La seconde paire est celle de la task, et son « avant » est pris au `git stash`** — `Fiora
Champion Deck` porte les dix Gear dont les `[Equip]` sont les activations visées :

| `Fiora Champion Deck` / `Garen Proving Grounds`, `deck_plan` / `deck_plan` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant (`src/` remisé) | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | 31 | 7 557 |
| après | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | 31 | 7 557 |

Identique, suite comprise. **`deck_plan` ne bouge pas**, et le motif est structurel :
`FirstPlayThenFirstMovePolicy` `#never-activates` n'active jamais, donc ce que la tranche retire de
l'offre (402.3, ci-dessous) ne touche que les `alternatives` du journal — pas une décision.

<a id="le-cadrage-comptait-2-28"></a>
**⚠️ ET LE CADRAGE DONNAIT « 2-28 avec 298 cartes » POUR CETTE PAIRE, la mesure dit 1-29 avec 315.**
Ce n'est pas une régression : le chiffre du dossier est celui de `#duree-cpu-38` (2026-08-26), et
**quatre tranches** ont déplacé le moteur depuis — la cible d'une capacité déclenchée (task-40
tranche 3), l'Empowered Ability (41), les deux coûts additionnels (42) et les deux passives (43).
Une paire de mesure se **re-mesure** à chaque dossier plutôt que d'être recopiée, ce que
`EventProducer` `#vacuite` demande déjà des affirmations de vacuité.

<a id="zero-activation-mesure"></a>
#### Ce que le siège qui NOTE en fait — et le zéro est le résultat

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | `activate:` |
|---|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 27 / 19,0 / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | **0** — `#never-activates` |
| `best_score:uniform` / `deck_plan` **avant** | *aucune* | *aucune* | — | — | — | **la mesure ne finit pas** |
| `best_score:uniform` / `deck_plan` **après** | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 238 | 1 764 | 7 | **0** |

**La ligne du milieu n'a pas de chiffres, et c'est le résultat de la tranche** : avant elle, ce
relevé **plantait** à la graine 1 (`#la-402-3-avait-un-trou`). « Avant » n'est donc pas un nombre
qu'on compare, c'est une mesure qui n'existait pas — le seul cas de ce dossier où une case du
tableau se lit ainsi.

**ET LE `0` DE LA TROISIÈME LIGNE EST MESURÉ, pas subi.** Le siège qui note prend **zéro**
activation sur trente parties une fois la 402.3 écrite, et la cause se lit dans la colonne d'à
côté : il joue **238** cartes contre 315 pour l'aveu, donc il pose moins d'unités — et un `[Equip]`
sans unité amie n'est plus offert du tout. Les 2 activations que la mesure d'entrée avait comptées
étaient exactement celles-là : des `[Equip]` que **rien ne pouvait équiper**.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-trois remesures précédentes : rien ici ne
juge le scoreur. Ce qui est mesuré est un vecteur **uniforme**, c'est-à-dire celui qui refuse de
choisir, et `energy_cost` y est une **grandeur** qui écrase les booléens (`ActionFeature`
`#pourquoi-des-flottants`) — un `play:` cher bat presque toujours une activation. C'est ce que la
tranche 2 confronte à un vecteur **réglé**.

<a id="duree-cpu-44-2"></a>
#### Le SECOND run de l'optimiseur — deux vecteurs, deux paires (task-44, tranche 2, 2026-08-30)

**LE COÛT EST PUBLIÉ AVANT, et c'est la commande qui le publie** : 12 individus (4 élites) × 8
générations × 8 graines, mutation σ 1,20, graine de run **7** — **768 parties simulées** par run,
1 536 au total. Mesuré : **426,4 s** et **470,0 s**, soit ~1,7 partie/s.

**Les deux runs partagent TOUT sauf la paire** (⚖️ n°2, option A) — mêmes réglages, **même graine
de run** —, donc l'écart entre eux est celui des decks et de rien d'autre. C'est « faire varier une
chose à la fois » appliqué à un optimiseur.

| Run | Paire | Courbe (taux par génération) | Meilleur |
|---|---|---|---|
| `fiora-v1` (#1) | `Fiora Champion Deck` / `Garen Proving Grounds` | 0,125 / 0,125 / 0,250 / **0** / 0,125 / 0,375 / 0,125 / 0,125 | **3/8** |
| `lux-v3` (#2) | `Lux Proving Grounds` / `Garen Proving Grounds` | 0,125 / 0,125 / 0,250 / 0,375 / 0,500 / 0,625 / 0,125 / 0,625 | **5/8** |

**Les deux vecteurs retenus, et le signe qui compte est le même dans les deux :**

| lecture | `fiora-v1` | `lux-v3` |
|---|---|---|
| `might` | +3,41 | −0,55 |
| `enemy_controlled` | −2,61 | +3,82 |
| `contested_battlefield` | +1,25 | +0,65 |
| `exhausted` | +0,98 | +2,49 |
| `in_combat` | +0,70 | −2,08 |
| `energy_cost` | +1,31 | +3,62 |
| **`on_board`** | **−1,73** | **−4,18** |
| **`might_bonus`** (task-44) | **+1,17** | **+2,42** |

**`on_board` est NÉGATIF dans les deux**, et c'est la troisième fois que la mesure retrouve seule la
connaissance qu'un humain avait codée en dur (`ORDER = [Play, Move]`, `#le-pas-etait-trop-court`).
La **huitième** lecture est positive dans les deux — donc l'attache pèse dans le même sens des deux
côtés — et c'est tout ce qu'on peut en dire : deux runs ne font pas une distribution.

<a id="lux-v2-nest-pas-confrontable"></a>
**⚠️ `lux-v2` N'EST PAS CONFRONTABLE, et le cadrage le demandait.** Le dossier écrit « *confronter
les deux vecteurs à l'aveu **et à `lux-v2`*** » ; c'est impossible, pour **deux** raisons dont une
seule suffirait :

- **il n'existe dans aucune base.** `optimizer_runs` et `heuristic_weights` ne sont pas dérivés d'un
  fichier de code (`.agent/database.md`), donc `make db` n'en rejoue aucun — un run se **refait**,
  il ne se reconstruit pas. La base jetable de la task-36 est morte avec sa mesure ;
- **ses poids ne sont publiés qu'à moitié.** Le dossier de la task-44 en cite **cinq** sur sept
  (`on_board`, `exhausted`, `energy_cost`, `contested_battlefield`, `in_combat`) ; `might` et
  `enemy_controlled` ne sont écrits nulle part. Et même complet, le recréer par l'import serait
  **impossible par construction** : l'import ne peut pas forger un `measured`.

**`lux-v3` le REMPLACE, et c'est la substitution honnête** : mêmes réglages, même graine, même
paire — seul le **moteur** a changé (quatre tranches depuis la task-36). Ce qui est perdu est la
comparaison directe des deux vecteurs ; ce qui est gagné est une ligne de plus dans le tableau de
`#duree-cpu-36`, mesurée sur le moteur d'aujourd'hui.

<a id="la-confrontation-44"></a>
#### La confrontation, graines VIERGES 1..30, sur les DEUX paires

Le siège 0 porte le profil nommé, le siège 1 `deck_plan`. Les graines de l'optimiseur sont tirées
entre 1 et 10⁹ ; celles-ci sont 1..30, donc vierges — la vérification de `#le-taux-du-run-est-optimiste`.

| siège 0 | `Lux` / `Garen` | `Fiora` / `Garen` |
|---|---|---|
| `deck_plan` — **l'aveu** | **16 / 14** | **1 / 29** |
| `best_score:uniform` | **0 / 30** | **0 / 30** |
| `best_score:fiora-v1` | **12 / 18** | **7 / 23** |
| **`best_score:lux-v3`** | **17 / 13** | **9 / 21** |

Le détail des deux lignes mesurées, à côté de l'aveu :

| Relevé | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| `Lux` — `deck_plan` | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| `Lux` — `lux-v3` | 17 / 50 / **28,2** / σ7,9 | **17 / 13** | **463** | 2 247 | **39** | 272 | 13 114 |
| `Lux` — `fiora-v1` | 17 / 49 / **28,5** / σ9,3 | 12 / 18 | 468 | 2 260 | 43 | 277 | 13 216 |
| `Fiora` — `deck_plan` | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | — | — | — | 7 557 |
| `Fiora` — `fiora-v1` | 17 / 39 / **20,4** / σ4,3 | **7 / 23** | 318 | 1 352 | 36 | 194 | 8 985 |
| `Fiora` — `lux-v3` | 17 / 39 / **20,8** / σ4,2 | **9 / 21** | 321 | — | 21 | 229 | — |
| `Fiora` — `uniform` | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 238 | — | 7 | 8 | — |

<a id="uniform-a-huit-lectures-ne-bouge-pas"></a>
**⚠️ ET LA BASE JETABLE PORTAIT UN `uniform` À SEPT POIDS — trouvé avant de lire un seul chiffre.**
Elle avait été montée **avant** que la tranche 1 n'ajoute la huitième lecture, donc son `uniform`
n'en pondérait que sept. `riftbound:ai:profiles:import` rejoué le porte à **8 `neutral`**, ce qui
**vérifie en base** le compte que la tranche 1 documente.

**Et le relevé ne bouge pas d'un chiffre** : `uniform` à huit lectures rend `17 / 22 / 18,5 / σ1,3`,
**0-30**, **238 cartes** sur `Fiora / Garen` — identique au relevé de la tranche 1. C'est le
contrôle qui isole le ⚖️ n°1 : **une lecture de plus au poids 1 ne déplace rien**, donc tout ce que
les vecteurs mesurés déplacent vient de leurs **poids** et non de la lecture qu'on leur a ajoutée.

<a id="les-activations-sont-prises"></a>
#### Les ACTIVATIONS sont prises — c'est la réponse à la question de la task

Compté sur les 60 parties de chaque vecteur (les deux paires), en interrogeant `session_decisions` :

| politique | `activate:` **retenus** | décisions où une activation était **offerte** | décisions |
|---|---|---|---|
| `best_score:lux-v3` | **201** | 224 | 1 691 |
| `best_score:fiora-v1` | **167** | 225 | 1 630 |
| `best_score:uniform` | **0** | 6 | 5 572 |

**TOUTES sur `Fiora / Garen`, et ZÉRO sur `Lux / Garen`** — exact et non étonnant :
`Lux Proving Grounds` ne porte aucun Gear, donc aucune capacité activable n'atteint son Board.

**Les six lignes d'`uniform` sont un ARTEFACT des runs PLANTÉS**, et c'est mesuré plutôt que
supposé : elles vivent dans les sessions **1 à 6**, celles des sondes d'avant le correctif de la
402.3. Après lui, `uniform` prend **zéro** activation — ce qui confirme l'écart n°3 de la tranche 1
en le chiffrant : c'étaient exactement les `[Equip]` illégaux.

**LE ZÉRO D'`uniform` ET LES 201 DE `lux-v3` ONT LA MÊME CAUSE, et c'est le renseignement de la
tranche.** `uniform` joue **238 cartes** et tape **4 150** runes : il ne développe pas, donc aucune
unité amie n'est là quand un `[Equip]` se propose, donc la 402.3 le retire de l'offre. Les vecteurs
mesurés jouent **318 / 321** cartes : leurs unités sont posées, l'attache devient légale, et ils la
prennent. **Faire NOTER les activations ne suffisait pas — il fallait un vecteur assez bon pour que
la question se pose.**

<a id="le-defaut-ne-change-pas-et-la-condition-est-remplie"></a>
#### ⚖️ n°3 — la condition littérale est REMPLIE, et le défaut ne change PAS

`lux-v3` bat l'aveu sur les **deux** paires : **17-13 contre 16-14** sur `Lux / Garen`, **9-21
contre 1-29** sur `Fiora / Garen`. C'est ce que l'option A demande, et c'est la première fois de ce
dépôt qu'un vecteur mesuré y parvient — la task-36 avait **égalé** l'aveu (20-10 et 21-9) sans le
battre.

**Le défaut reste `deck_plan`, pour une raison que le ⚖️ n'avait pas envisagée et qui est
STRUCTURELLE** : `best_score:lux-v3` nomme un profil `measured`, et une base fraîche n'en porte
**aucun** — `make db` ne rejoue aucun run (`.agent/database.md`), et
`RiftboundSeatPolicyResolver::weightsIn()` `#liste-fermée` refuse un nom inconnu en **`422` à la
création de la partie**. Le poser en défaut ferait échouer **toute** création de siège CPU sur une
installation neuve, y compris `make db-test` et `make db-e2e`.

**Et la marge est d'UNE partie sur trente** sur la paire de référence, c'est-à-dire à l'intérieur du
bruit (σ ≈ 2,7 pour trente tirages équiprobables). Le ⚖️ dit « battre » sans dire « de combien », et
`#le-taux-du-run-est-optimiste` a déjà montré qu'un taux surestime ce qu'un vecteur vaut. Les deux
motifs sont publiés ensemble ; **le premier suffirait seul**, et c'est lui qui décide.

**Ce qui débloquerait le changement de défaut est donc nommé** : un chemin par lequel un profil
`measured` existe dans une base fraîche — soit un run **rejoué** par `make db` (ce que la doctrine
« une mesure ne se reconstruit pas » interdit), soit un vecteur **promu en `design`** dans
`DesignedProfiles`, ce qui lui retirerait précisément l'étiquette qui le fonde. C'est un ⚖️ à part,
et il n'appartient pas à cette task.

<a id="le-transfert-est-mesure"></a>
**⚠️ ET LE TRANSFERT REND LE RÉSULTAT INVERSE DE CE QU'ON ATTENDRAIT** (⚖️ n°2, la question qu'un
run par paire existe pour poser) : `lux-v3`, réglé sur `Lux`, **bat `fiora-v1` sur la paire de
`fiora-v1`** — 9-21 contre 7-23. Le run dédié n'est donc pas meilleur chez lui, et l'inverse n'est
pas vrai (`fiora-v1` fait 12-18 sur `Lux`, en dessous de l'aveu).

La lecture honnête est qu'**une aptitude sur huit graines ne distingue pas deux vecteurs** : `lux-v3`
a trouvé une pente plus profonde (courbe 0,125 → 0,625 contre un plateau à 0,375), et ce qu'il a
appris n'est pas propre à sa liste. C'est le contraire de ce que `#duree-cpu-36` laissait craindre
(« un vecteur réglé contre une liste n'est pas un verdict sur le jeu ») — et une mesure, pas une
conclusion : deux runs ne font pas une distribution.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-trois remesures précédentes, retournée pour
la seconde fois : rien ici ne juge le **principe** du score ni les huit lectures. Ce qui est mesuré
est **deux** vecteurs, réglés contre **deux** paires, avec **un** budget de 768 parties chacun.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La 402.3 n'avait aucun producteur — déménagé de `.agent/moteur.md`

**La task-29 tranche 1 l'avait nommée « sans sujet », et elle avait raison de SON corpus** : aucune
activation compilable ne ciblait alors. Sa tranche 2 a fait entrer les quarante `[Equip]`, qui
ciblent **tous** — et le trou est resté **inatteignable** pendant quinze tasks pour une seule
raison, `FirstPlayThenFirstMovePolicy` `#never-activates` : aucun siège CPU n'activait jamais.

**Cette task le rend atteignable en faisant NOTER les activations**, et il ne s'est pas manifesté
comme un silence mais comme un **arrêt** — `Fiora Champion Deck` / `Garen Proving Grounds`,
graine 1, à la première mesure d'entrée : « *Rule 444: seat 0 is a CPU seat and left a Pending Chain
Item nothing can pay.* »

**Ce que la sonde a montré et qu'aucune lecture n'aurait montré**, en trois nombres :
`step=0 actions=0 covered=true`. Un `[Equip]` était offert alors qu'**aucune unité amie** n'était
sur le Board ; son item posé, la 402.2 ouvrait un rang de cible à **zéro candidate** ; et **deux
lecteurs du même fait ne répondaient pas la même chose** — `RiftboundActivateAction` rendait la main
sur `outstanding() !== null` pendant que `RiftboundPlayCardAction::pendingTargets()` lisait
`['actions'] === []` et laissait le moteur tomber sur le paiement, qui levait à son tour.

**Ni l'un ni l'autre n'avait tort, et c'est ce qui rend le correctif petit** : c'est l'**offre** qui
n'aurait pas dû énumérer cette activation. `RiftboundTargetChoice::satisfiableAbility()` est donc le
pendant exact de `satisfiable()` (355.8) — le **même** service, donc l'offre et l'énumération des
candidates ne peuvent plus diverger (`#jamais-deux-listes`) —, et `RiftboundActivations` `#ciblable`
la consulte après le coût et le moment.

**Ce qui la distingue de la 355.8 est la SOURCE, et ce n'est pas cosmétique** : une carte en main
n'a ni instance ni Location (108.7), donc son « *here* » n'a aucun référent
(`RiftboundTargetChoice` `#ici-sans-carte`) ; une capacité n'a pas bougé (377.3.a.1), donc son
`instanceId` est passé à `legalFor()` et la 359.3.f.1 est lisible. Les **deux**
`is_at_my_battlefield` que le corpus porte dans une capacité `activated` en dépendent.

**Le refus est DOUBLÉ à l'exécution** (`assertSatisfiableAbility()`), la stance d'`assertSatisfiable`
mot pour mot — « une liste peut être contournée, une règle non » — et posé **avant** que l'item ne
soit placé, parce que la 358.5 dit « défaire » et que ce moteur préfère ne pas faire. Il cite la
**402.3** et rend le code fermé `no_legal_target` : deux règles derrière un même code, ce que
`RefusalCode` autorise nommément.

**Ce qu'il ne referme PAS, et c'est nommé** : la 402.3 est désormais lue **à l'offre**, donc une
activation dont la cible disparaît *entre* l'offre et l'exécution retomberait sur le refus doublé
plutôt que sur un gel — mais aucun pas ne s'insère entre les deux aujourd'hui, donc ce cas n'a
aucun occupant et aucune ligne n'est écrite pour lui.

> Remesure : [.agent/mesures.md#duree-cpu-44-2](../.agent/mesures.md#duree-cpu-44-2) — et les douze
> relevés qui la suivent, jusqu'à `#duree-cpu-57` (déménagés le 2026-09-02, la task-57 écrivant
> directement dans `.agent/mesures.md` depuis le découpage).

### Le compte `neutral` suit le vocabulaire — déménagé de `.agent/database.md`

**Le compte `neutral` est passé de 6 à 7** le même jour, et pour une raison sans rapport : une
septième lecture (`on_board`, 106) est entrée dans le vocabulaire fermé du plugin, et `uniform` est
exhaustif par construction. Un poids de plus dans `uniform` n'est pas une opinion de plus — c'est
toujours l'absence de choix, sur une lecture de plus.

**Et de 7 à 8 le 2026-08-30** (task-44, tranche 1, ⚖️ n°1) : une **huitième** lecture,
`might_bonus` (137), pour que deux activations d'une même source cessent d'être indiscernables
(`ActionFeature::MightBonus` `#pourquoi-une-huitieme`). Le raisonnement du paragraphe ci-dessus vaut
mot pour mot, et c'est la seconde fois qu'il sert — ce qui en fait une **propriété** de `uniform` et
non un accident : son compte suit le vocabulaire, donc il montera encore.

<a id="le-e2e-que-la-402-3-a-perime"></a>
### ⚠️ La 402.3 a rendu un plateau pré-monté PÉRIMÉ, et personne ne l'a vu pendant six jours

**Ajouté par la task-68 le 2026-09-05, dans le dossier qui a causé le rouge** — un dossier doit
pouvoir dire ce qu'il a cassé.

`satisfiableAbility()` (tranche 1, `a4755c4`) refuse d'**offrir** une activation dont une exigence
de cible n'a aucune candidate. Le scénario e2e `capacite-offerte` passait par `Lee Sin, Blind Monk`
(« *[1], exhaust : Buff a friendly unit* ») sur un plateau où le siège 0 ne contrôlait **aucune
unité** : l'activation y était offerte la veille et aurait planté au ciblage, elle a cessé de l'être
le jour même. `legend.gestures` rendait `[]`, et **deux parcours de `session-activate.spec.js`
rougissaient sans nommer la cause** — le second sur un `locator.click` de cinq minutes.

Ce n'est **pas** un défaut de cette tranche : la garde est juste, et la section
« *la portée de la 402.3 est l'OFFRE* » ci-dessus la décrit exactement. Ce qui a manqué est que
`make js-e2e` ne soit rejoué par aucune des tasks suivantes — **60, 64 et 65 ont reproduit le rouge
sans l'instruire**, et il a couru du **2026-08-30 au 2026-09-05**.

La task-68 l'a réparé du bon côté (l'ÉTAT, jamais l'assertion ni la garde) : le scénario joue
désormais cinq tours de plus et pose une unité en Base avant son checkpoint — **20 pas → 166** —,
et le parcours **affirme sa précondition** avant l'assertion qui en dépend, de sorte qu'un scénario
qui redeviendrait périmé rougisse en nommant la 402.3. Détail :
[task-68](task-68-le-rouge-e2e-de-la-legend.md#mesures-de-fin).

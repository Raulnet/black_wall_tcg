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
(`.agent/moteur.md#duree-cpu-38`).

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
  `riftbound:game:simulate`, `.agent/moteur.md#duree-cpu-36` (`#le-pas-etait-trop-court`,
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
`.agent/moteur.md#duree-cpu-44`, `.agent/ai.md`, `.agent/roadmap.md` phase 5.

## Hors périmètre — nommé

Un `BehaviorTree` (les trois colonnes de `.agent/ai.md` restent hors base) ; le round-robin entre
individus (une seconde aptitude) ; le siège alterné ; Messenger ; noter les fenêtres (`pass_always`,
`pass_focus_always` — la 338.1 et la 347 restent des aveux : une troisième politique `best_score`
par fenêtre est une task à part) ; noter l'ordre des déclenchements (task-40, aveu `offer_order`).

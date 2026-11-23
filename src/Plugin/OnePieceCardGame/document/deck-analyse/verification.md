# La vérification de l'analyse de deck One Piece

Chaque KPI est tenu par **un test à valeur exacte** (⚖️ E3-6,
[ADR 0204](../../../../../docs/adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)) sur
le deck de démonstration (`tests/Plugin/OnePieceCardGame/Kpi/OnePieceDemonstrationDeck.php`), et non par une
remesure. Les tests vivent dans `tests/Plugin/OnePieceCardGame/Kpi/` et passent par `make test`.

<a id="discipline"></a>
## La discipline

- **Une valeur attendue se calcule dans le test, en entiers** : chaque test a son propre binôme `c(n, k)` et forme la
  fraction à la main. Il n'appelle **jamais** `Hypergeometric` pour fabriquer l'attendu — le test vérifierait le
  calcul par lui-même — et ne **recopie jamais** un flottant de la sortie.
- **Une seule tolérance**, `1e-12`, pour la division finale ; les comptes d'exemplaires se comparent par `assertSame`.
- **Chaque famille a son test de déterminisme** (`test_the_payloads_are_sorted_…`) : clefs triées, deux calculs
  identiques.

<a id="kpi"></a>
## Les vingt-quatre KPI

`N` la taille du deck, `k` les exemplaires visés, `n` les cartes vues ([tables](game-model.md#tables)), `V` la Vie.

| KPI | Test (fichier `…KpiTest.php` · méthode) | Formule | Ce que le test ne couvre pas |
|---|---|---|---|
| `opening_hand` | Draw · `test_opening_hand_is_one_minus_the_hands_without_the_card` | `1 − C(N−k, 5) / C(N, 5)` | les groupes `keyword:` autres que ceux du deck de démonstration |
| `mulligan_gain` | Draw · `test_mulligan_gain_is_two_independent_hands` | `1 − (1 − p)²`, `gain = with_mulligan − p` | une repioche choisie : il n'y en a pas |
| `seen_by_turn` | Draw · `test_seen_by_turn_draws_the_cards_seen_of_each_seat` | `1 − C(N−k, n) / C(N, n)` | chaque tour : un échantillon de tours par siège |
| `redundancy` | Draw · `test_redundancy_is_a_table_of_copies_for_a_deck_of_this_size` | la même, `k` de 1 à 4 | — |
| `deck_exhaustion` | Draw · `test_deck_exhaustion_follows_the_leaders_life` | `N − 5 − V`, tour `+1` en premier | un deck plus petit que `5 + V` (plancher 0) au-delà de `test_a_draw_larger_than_the_deck_is_capped` |
| `don_by_turn` | Don · `test_don_by_turn_is_the_deterministic_table_of_both_seats` | `min(2T − 1, 10)` / `min(2T, 10)` | — |
| `cost_curve` | Don · `test_cost_curve_counts_the_copies_by_cost_and_by_category` | une somme d'exemplaires | — |
| `playability` | Don · `test_playability_draws_the_cards_seen_against_the_don_of_the_turn` | `1 − C(N−k, n) / C(N, n)`, `k` sous les DON!! du tour | ce qui a déjà été payé ([limite](limits.md#vue-pas-en-main)) |
| `dead_hand` | Don · `test_dead_hand_is_the_opening_hand_without_a_card_the_don_pay` | `C(N−k, 5) / C(N, 5)` | — |
| `counter_density` | Defense · `test_counter_density_draws_the_expected_value_and_at_least_k_counters` | `n·S / N` ; `1 − Σ_{j<k} C(K, j) C(N−K, n−j) / C(N, n)` | la puissance réellement gagnée en combat |
| `blocker_density` | Defense · `test_blocker_density_counts_by_cost_and_draws_a_payable_blocker` | `1 − C(N−k, n) / C(N, n)` | un `[Bloqueur]` sans coût imprimé, hors du deck de démonstration |
| `life_triggers` | Life · `test_the_life_draw_of_the_demonstration_deck_is_computed_by_hand` ; Population · `test_the_trigger_is_read_on_the_english_face` | `C(t, k) C(N−t, V−k) / C(N, V)`, `V·t / N` | un `[Déclenchement]` auquel on renonce |
| `composition` | Composition · `test_the_composition_of_the_demonstration_deck_is_counted_by_hand` | des sommes d'exemplaires, `mean = Σ(p·e) / Σ e` | les types écrits dans deux langues ([limite](limits.md#type-deux-langues)) |
| `legality` | Composition · `test_the_legality_is_the_checklist_and_verdict_of_the_legality_copied_as_they_are` | une recopie, aucun calcul | une ligne de format saisie : aucun format n'est nommé |
| `effect_draw_search` | Compiled · `test_draw_and_search_count_three_groups_and_draw_them_by_turn` | des sommes d'exemplaires ; `1 − C(N−k, n) / C(N, n)` par groupe | une recherche dont la source est lue (l'index ne la porte pas) |
| `effect_removal` | Compiled · `test_removal_counts_opponent_characters_by_kind_and_bound` | des sommes d'exemplaires par genre et par borne | une cible de genre `deck_top`, `life` ou `trash` |
| `effect_don_acceleration` | Compiled · `test_don_acceleration_reads_the_amounts_and_the_turn_at_best` | le premier tour où `D(T) ≥ c`, ou `min(D(T) + a, 10) ≥ c` après résolution | un gain `amount_unread` ou `no_cost` |
| `leader_conditions` | Compiled · `test_leader_conditions_are_read_against_the_decks_leader` | `share = with / total`, l'arbre à trois valeurs | les formes `type_including`, `name_including`, `color`, `attribute` hors des six decks |
| `engine_coverage` | Compiled · `test_engine_coverage_copies_the_engine_ledger_card_by_card` | une recopie, des sommes par état | — |
| `effect_search_targets` | SecondLot · `test_search_targets_count_the_answering_cards_and_draw_none_among_the_looked_ones` | `C(pool − k, n) / C(pool, n)`, `pool = N − 1` | un `reveal_from_deck`, un `looked_unread` |
| `effect_defense` | SecondLot · `test_defense_counts_protection_power_and_blocker_by_timing` | des sommes d'exemplaires par genre, moment, durée ; `1 − C(N−k, n) / C(N, n)` | les moments `block`, `until_opponents_turn`, `when_unread` ; le `permanent` hors du total (`copies`, `seen_by_turn`) et dans `by_timing` |
| `effect_triggers` | SecondLot · `test_triggers_take_the_genre_of_their_first_useful_instruction` | `t / N` ; `1 − C(N − t, V) / C(N, V)` | les genres `draw`, `search`, `don_gain`, `life`, `protection` |
| `effect_chains` | SecondLot · `test_chains_pair_distinct_cards_by_relation` | un relevé, des comptes par relation | `play_from_trash`, `play_from_deck`, une condition d'absence |
| `effect_trash_life` | SecondLot · `test_trash_and_life_read_the_thresholds_and_the_feeds` | des sommes d'exemplaires par genre | `life_remove`, `trash_from_field`, une valeur comptée |

Les cas limites ont leur test à côté : un deck de 49 cartes mesuré sur 49
(`test_a_deck_of_forty_nine_cards_is_measured_as_it_is`), un deck sans Contre, sans `[Bloqueur]`, sans
`[Déclenchement]`, sans carte de coût 1. L'analyseur (`OnePieceDeckAnalyseTest`) tient les vingt-quatre identifiants
triés dans `payloads`, l'identité au octet de deux passages, le refus d'un deck que la population refuse et d'un
paramètre inconnu (`test_an_unknown_parameter_is_refused_not_echoed`) ; `OnePieceDeckAnalysePersistenceTest` tient
l'écriture des vingt-quatre payloads par le Core.

**Les cinq KPI de l'effet compilé** (`OnePieceCompiledKpiTest`) se mesurent sur des artefacts **synthétiques**, écrits à
la main dans un dossier temporaire par `OnePieceCompiledFixture` pour toucher chaque branche (une condition de Leader
remplie, une jamais remplie dont le « then » hérite, un `or` à l'autre branche, une forme non lue, chaque genre de
retrait, un auto-K.O., un gain épuisé, un gain qui rend aussi, un `[Déclenchement]`, des cartes `partial`, `unread` et
absentes du registre) ; **l'index est construit par le vrai `EffectIndexBuilder`** sur le vrai `effect-families.json`,
si bien que les familles sont celles de l'index et jamais celles du test. Deux tests tiennent le cas « non mesuré » :
sans index (`test_without_the_index_the_four_effect_families_are_not_measured_and_nothing_throws`) et sans aucun
fichier (`test_without_any_file_every_new_family_is_not_measured`).

**Les cinq KPI du second lot** (`OnePieceSecondLotKpiTest`) se mesurent de même, sur les artefacts synthétiques de
`OnePieceSecondLotFixture` et un index construit par le vrai `EffectIndexBuilder` : le deck de démonstration y reçoit
des noms et des types anglais, pour que les descriptions répondent sur la face que le compilateur lit. Chaque carte
porte une branche — une recherche qui prend un Personnage de coût 2 ou moins, un choix qui nomme une autre carte ou la
carte elle-même, un filtre non lu, un regard qui ne prend rien, un `[Contre]`, un `[Tour adverse]`, un `[Votre tour]`
écarté, un remplacement qui protège, un `[Bloqueur]` accordé sous une condition de Défausse, trois `[Déclenchement]`
(puissance, retrait par « activate », jouer sous une condition de Vie), une carte jouée, reprise de la Défausse avec un
coût qui défausse, demandée sur le terrain, une Vie ajoutée et un deck défaussé, une carte `partial`. Le cas « non
mesuré » des cinq : `test_without_the_artifacts_the_five_are_not_measured`.

**La valeur qu'une carte se donne sur le terrain** (`OnePieceSelfModifiersTest`) se mesure sur le même deck et des
permanents synthétiques : un +12 de coût sans condition et un +5 sous une condition de Leader remplie, appliqués ; un +12
sous une condition de Leader jamais remplie, lu et non appliqué ; un gain de puissance sous une condition de partie,
sous `[DON!! x1]`, compté sur la Défausse, et une réduction de « this card », non lus et nommés ; une description d'un
`character` qui lit la valeur modifiée, celle d'une `character_card` et un `base_cost` qui lisent l'imprimée.

<a id="ligne-de-base"></a>
## Le garde de la ligne de base

`resources/deck-baseline/one_piece.json` est **suivi** ([`corpus-baseline.md`](corpus-baseline.md)) :

- `tests/Core/Deck/Baseline/TrackedBaselineTest.php` charge chaque ligne de base suivie par le store
  (`testEveryTrackedBaselineLoadsThroughTheStore`) et vérifie chaque résumé contre les valeurs à côté
  (`testEverySummaryIsDerivableFromTheValuesBesideIt`) ;
- **la régénération sans diff** est le garde contre un changement qui déplace une distribution en silence :
  `make deck-baseline GAME=one_piece` puis `git diff resources/deck-baseline/one_piece.json` doit être vide, sinon le
  diff est le résultat à expliquer, jamais à écraser.

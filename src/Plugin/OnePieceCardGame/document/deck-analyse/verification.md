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

<a id="graphe"></a>
## Le graphe d'interaction

Le [graphe d'un deck](interactions.md#graphe) et l'[index](interactions.md#index) qui le nourrit ne sont pas un KPI :
ils ne portent aucune probabilité, et se vérifient par **accord** avec ce que l'analyse lit déjà, par les **cartes
témoins** du dictionnaire et par des **comptes suivis**. Les tests vivent dans
`tests/Plugin/OnePieceCardGame/Deck/Interaction/` (avec l'aide `OnePieceTrackedDecks`, le corpus suivi et les listes
de `Resources/Decks/` lus sans base), `tests/Plugin/OnePieceCardGame/Resources/` et
`tests/Plugin/OnePieceCardGame/Command/` ; ils passent par `make test` et demandent les artefacts CardAst
(`make onepiece-ast-generate`). Ce qu'ils ne voient pas est dans les [limites du graphe](limits.md#graphe).

<a id="graphe-accord-effect-chains"></a>
### L'accord avec `effect_chains`

`OnePieceInteractionChainsAgreementTest` (`test_every_pair_of_effect_chains_is_a_demand_its_target_provides`, une fois
par liste ; `test_the_six_lists_are_read`) tient l'index d'accord avec le KPI [`effect_chains`](kpi-chains.md#effect-chains)
([ADR 0618](../../../../../docs/adr/0618-l-index-d-interactions-one-piece-s-ecrit-par-clef-a-cote-du-kpi-effect-chains.md)) :
chaque paire du KPI (A désigne B) est une demande de A dont B remplit toute la description par ses caractéristiques
imprimées, la valeur de son propre permanent comprise. Sur les six listes, 283 paires : 269 retrouvées, 14 épinglées,
0 manquée ([fiche 2.1](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.1-onepieceinteractionindex.md)).
Les 14 sont l'écart de lecture de *Moby Dick* (OP16-021), épinglé par son numéro, son effet et son nœud dans la
constante `READING` du test ([limite](limits.md#graphe-ecart-effect-chains)) ; une paire non retrouvée hors de lui fait
échouer le test, et le KPI ne change pas.

<a id="graphe-conditions-de-leader"></a>
### Le même verdict que `leader_conditions`

`OnePieceDeckInteractionsTest::test_the_leader_conditions_give_the_verdict_of_the_kpi_leaf_by_leaf`, une fois par
liste, compare feuille par feuille le payload du KPI [`leader_conditions`](kpi-leader-conditions.md#formes) et le
graphe : `met` ↔ une arête Leader → clef `leader_condition`, `not_met` ↔ un à-part `leader_condition_not_met`,
`unread` ↔ un à-part `leader_condition_unread` — la part lue d'une condition à moitié lue étant une clef
([ADR 0613](../../../../../docs/adr/0613-les-conditions-de-leader-entrent-au-graphe-d-interaction-one-piece-le-leader-en-est-le-fournisseur.md),
[ADR 0621](../../../../../docs/adr/0621-une-condition-de-leader-a-moitie-lue-entre-au-graphe-par-sa-part-lue.md)).
Les deux ensembles doivent être égaux, et non vides.

Le même fichier tient le reste du graphe sur les six listes : chaque clef a des fournisseurs et des demandeurs, l'ordre
ne dépend pas de l'ordre de la liste, le Leader compte 1 exemplaire
(`test_a_key_has_providers_and_demanders_and_the_order_does_not_depend_on_the_deck_order`) ; le « +12 cost » lu avec
le Leader du deck ; la règle qui nourrit seule et une demande sur soi ; la famille adverse et le Leader fournisseur ;
les à-part nommés un par un (`test_what_is_not_an_edge_is_set_aside_with_its_reason`) ; le côté de Teach qui suit la
constante `OWNERLESS` (`test_the_side_of_teach_follows_the_one_constant_of_the_open_doubt`,
[question ouverte](limits.md#graphe-sans-cote)) ; un deck sans artefacts « non mesuré »
(`test_a_deck_without_artifacts_is_not_measured`).

<a id="graphe-temoins"></a>
### Les cartes témoins du dictionnaire

Le dictionnaire `Resources/Dictionary/interactions.json` porte une carte témoin par côté demandé et par fournisseur
([vocabulaire](interactions.md#vocabulaire)), et deux tests la tiennent des deux bouts :

- `InteractionsDictionaryTest::testEveryWitnessIsACardTheLedgerReads` — chaque témoin est un numéro du corpus suivi
  que le registre du compilateur dit `treated` ou `no_text` ; le même fichier tient le schéma, chaque règle citée
  comme numéro du règlement, les sept règles qui fournissent, chaque identifiant comme entrée de son dictionnaire,
  chaque décision comme ADR ;
- `OnePieceInteractionIndexTest::test_every_demand_witness_of_the_dictionary_demands_its_form_on_its_side` et
  `test_every_provider_witness_of_the_dictionary_provides_its_form` — chaque témoin, passé par l'index, demande sa forme
  sur son côté ou la fournit ; le même fichier tient les sept règles de l'ADR 0610, la clef composée, *Wire*, *Teach*,
  `withoutKey` et les cartes hors index.

<a id="graphe-tailles"></a>
### La taille du graphe des six listes

Nœuds (clefs, cartes, règles) · arêtes, la famille adverse comprise, puis sans elle — mesurés par la
[fiche 2.3](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md), avec
la constante `OWNERLESS` à `Unsided` :

| Liste | Graphe | Sans adverse |
|---|---|---|
| black_teach_sabotee_yp_11_08_2026 | 34 (14, 17, 3) · 117 | 30 (10, 17, 3) · 101 |
| demonstration-ace-rouge | 31 (11, 16, 4) · 60 | 27 (8, 16, 3) · 48 |
| demonstration-luffy-vert-bleu | 27 (10, 15, 2) · 73 | 27 (10, 15, 2) · 73 |
| koala_hand_cream_11_10_2026 | 29 (10, 16, 3) · 84 | 28 (9, 16, 3) · 82 |
| purple_kaido_shimomon_11_12_2026 | 24 (7, 15, 2) · 52 | 22 (5, 15, 2) · 48 |
| robin_dalen_11_12_2026 | 42 (20, 17, 5) · 106 | 36 (15, 17, 4) · 93 |

**Aucun test ne tient ces tailles** et aucune commande ne les rend : elles se relisent en passant chaque liste par
`OnePieceDeckInteractions::of()` (`nodes()`, `edges()` du graphe rendu). Un écart est le résultat, à expliquer avec
sa cause.

<a id="graphe-commandes"></a>
### Les commandes qui les rejouent

```bash
make onepiece-ast-generate                       # les artefacts, sans lesquels rien n'est compté
make onepiece-interactions-report                # les comptes par forme, sur le corpus et par liste
make onepiece-interactions-report ARGS="--format=markdown --output=src/Plugin/OnePieceCardGame/document/deck-analyse/interactions-counts.md"
make test ARGS=tests/Plugin/OnePieceCardGame/Deck/Interaction
make test ARGS=tests/Plugin/OnePieceCardGame/Resources/InteractionsDictionaryTest.php
make test ARGS=tests/Plugin/OnePieceCardGame/Command/OnePieceInteractionsReportCommandTest.php
```

[`interactions-counts.md`](interactions-counts.md) est la sortie markdown du rapport, **suivie** :
`OnePieceInteractionsReportCommandTest::test_the_tracked_counts_are_the_markdown_output_and_writing_twice_changes_nothing`
échoue quand le fichier ne l'est plus, et
`test_the_corpus_counts_are_those_of_the_index_card_by_card` tient que chaque compte est celui de l'index rejoué carte
par carte. Comme pour la ligne de base, un compte qui bouge au diff est le résultat à expliquer, jamais à écraser.

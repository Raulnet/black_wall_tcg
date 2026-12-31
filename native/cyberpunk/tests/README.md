# Les vecteurs et les cas du moteur Cyberpunk TCG — des données figées

<a id="figees"></a>
**Plus rien ne réécrit les fichiers `.json` et `.jsonl` de ce dossier**, à six exceptions près. Ils ont été écrits par le moteur PHP avant
son retrait ([E12/5.3](../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree)) : les commandes et
les scripts qui les produisaient sont partis avec lui, et se lisent sous l'étiquette git `cyberpunk-e12-gel-php`. Un en-tête (`header`)
qui nomme une commande dit d'où le fichier vient, pas comment le refaire.

| Fichier | Ce qu'il tient | Qui le lit |
|---|---|---|
| `*-vector.json`, `turn/*.json` | des états déclarés, et ce qu'un pas, une offre, une réponse ou une lecture doit rendre | le test du même nom |
| `states/`, `requests/`, `facts/`, `payments/` | des états, des offres et des faits recopiés du corpus | `state_contract.rs`, `request_contract.rs`, `fact_contract.rs`, `pay_contract.rs` |
| `scenarios/` | 483 [cas de scénario](../../../src/Plugin/CyberpunkTCG/document/engine/scenario.md) et leurs livres | `make cyberpunk-rust-scenarios-check` |
| `counted-games.json` | deux parties de `measure.md` quand il comptait neuf listes, ces listes recopiées : celles dont les comptes sont établis à la main (E14/2.2) | `src/count/tests.rs`, `played/mod.rs` (`search_input.rs`, `search_world.rs`, `search_decide.rs`, `search_behaviour.rs`) |
| `campaign-vector.json` | une campagne de 36 parties et la synthèse que le moteur en rend (E14/3.1) — **réécrit** par `docker compose run --rm -T -e CAMPAIGN_WRITE=1 cargo cargo test --locked -p engine-cyberpunk --lib campaign::` | `src/campaign/tests.rs`, qui le tient à l'octet ; `CyberpunkCampaignPlayedTest`, qui le passe à la garde du plugin |
| `campaign-values-vector.json` | les 36 mêmes parties et leurs values (E16/3.1) — **réécrit** par la même commande | les mêmes |
| `campaign-search-vector.json` | quatre parties de `mcts` contre `mcts` à 6 tirages et les comptes de leurs recherches (E15/3.2) — **réécrit** par la même commande | les mêmes, le test JavaScript de l'écran et sa spec e2e |
| `campaign-combos-request.json` | ce que PHP envoie pour l'exemple de [`combos.md`](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#exemple) : sa graine, ses deux listes et l'échelle, à la limite de 20 (E17/2.8) — écrit une fois, `CombosExampleTest` le recalcule | `src/campaign/tests.rs`, `CombosExampleTest` |
| `campaign-combos-vector.json` | les deux parties de cet exemple et leurs [chaînes](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#chaine) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `ChainsExampleTest`, qui le compare à `chains-example.json` ; `CombosExampleTest`, qui le passe à la garde ; la spec e2e de l'écran |
| `campaign-starts-vector.json` | les deux parties de cet exemple, leurs chaînes et [les issues de leurs débuts](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#issues) (E17/2.1) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `ChainStartsExampleTest`, qui les refait depuis les faits de `chains-example.json` et les passe à la garde |
| `campaign-paper-starts-vector.json` | les issues des mêmes parties, leurs cartes liées par les paires sur le papier de `campaign-format-2-0.json` : l'exemple écrit à la main par E17/1.1 — **réécrit** par la même commande | `src/campaign/tests.rs` ; `StartsExampleTest`, qui le compare à `starts-example.json`, contre compris, marques des counters à part |
| `campaign-links-vector.json` | ce que le moteur relève des trois parties de cet exemple : les plays et les mesures de chaque tour, [les liens](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#lien) et leur pas (E17/2.8) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `ChainsExampleTest`, qui le compare aux liens relevés à la main |
| `campaign-counters-vector.json` | les deux parties de cet exemple, leurs chaînes et [les counters](../../../src/Plugin/CyberpunkTCG/document/engine/counters.md#ligne) de leurs deux sièges (E17/2.9) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `CountersExampleTest`, qui le compare à `counters-example.json` et le passe à la garde |
| `campaign-rival-plays-vector.json` | les deux parties de cet exemple, les issues de leurs débuts et [le contre](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#contre) de chacune (E17/2.2) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `RivalPlaysExampleTest`, qui le compare à `rival-plays-example.json` et le passe à la garde |
| `campaign-named-plays-vector.json` | les deux parties de cet exemple à la limite 1, avec [deux plays nommés](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#nommer), l'un joué mais coupé, l'autre jamais joué (E17/2.4) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `ComboIndexTest` et `NamedPlaysTest`, qui le passent à l'index et à la garde |
| `campaign-units-vector.json` | les tours des trois parties de cet exemple, leur Power, [leurs Units et leurs vols possibles](../../../src/Plugin/CyberpunkTCG/document/values/README.md#units), et la synthèse des deux premières qui les demande avec les values, les chaînes et les counters (E17/2.10) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `UnitsExampleTest`, qui les compare à ce qui a été lu à la main dans `chains-example.json` et `counters-example.json`, et le passe à la garde |
| `campaign-journeys-plays.json` | les trente-cinq plays de sept pools que l'exemple du [parcours](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#exemple-parcours) nomme, avec leur intention (E18/2.1) — recopié de cet exemple, à refaire avec lui | `src/campaign/tests.rs` |
| `campaign-journeys-vector.json` | ce que le moteur relève des parcours des trois parties de cet exemple, et la synthèse des deux premières qui les demande (E18/2.1) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `JourneysPlayedTest`, qui le compare à ce que disent les faits des parties et le passe à la garde |
| `campaign-after-plays.json` | les vingt plays de trois pools que nomme l'exemple de [la suite d'un BREAK](../../../src/Plugin/CyberpunkTCG/document/playbook/README.md#exemple-suite), et sa partie écrite à la main (E18/2.2) — recopié de cet exemple, à refaire avec lui | `src/campaign/tests.rs` ; `AfterABreakPlayedTest`, qui le compare à l'exemple |
| `campaign-after-vector.json` | ce que le moteur relève après chaque BREAK des quatre parties de cet exemple, sur les parcours et les débuts des chaînes, et la synthèse des deux premières qui le demande (E18/2.2) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `AfterABreakPlayedTest`, qui le compare à ce que disent les faits des parties et le passe à la garde |
| `campaign-gains-plays.json` | les sept chaînes de l'exemple de [ce qu'une chaîne rapporte](../../../src/Plugin/CyberpunkTCG/document/engine/combos.md#exemple-gains), cinq du deck étudié et deux de l'adversaire (E18/2.5) — écrit une fois | `src/campaign/tests.rs` ; `GainsPlayedTest`, qui le compare à l'exemple |
| `campaign-gains-vector.json` | ces sept lignes telles que le moteur les compte sur les deux parties de cet exemple, et la synthèse de ces parties qui demande `gains` (E18/2.5) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `GainsPlayedTest`, qui les compare à l'exemple et passe la synthèse à la garde |
| `campaign-acts-vector.json` | [les actes](../../../src/Plugin/CyberpunkTCG/document/engine/counters.md#acte) que le moteur relève des trois parties de cet exemple, chaînes cassées comprises (E17/2.9) — **réécrit** par la même commande | `src/campaign/tests.rs` ; `CountersExampleTest`, qui le compare aux onze actes relevés à la main |
| `campaign-format-2-0.json` | la synthèse de cet exemple au format `2.0`, rendue par le moteur d'avant E17/2.8, avec les paires de cartes que PHP envoyait alors : ce qu'une base peut encore porter | les tests de la synthèse, de l'index, de l'API et de l'écran, qui la lisent encore |
| `campaign-format-1-0.json` | une synthèse de deux parties au format `1.0`, rendue par le moteur d'avant E16/3.1 : ce qu'une base peut encore porter | `CyberpunkCampaignPlayedTest` : la garde la relit, et chacune de ses clefs est au même endroit en `1.1` |
| `search-merc-legends.json` | un état où *Pepe Najarro* demande des Legends MERC, dont une face cachée : l'offre ne la montre pas (E15/4.3) | `search_world.rs`, `src/search/world.rs`, `src/effect/targets/tests.rs` |
| `settings-cases.json` | ce que `native_config.json` peut porter pour ce jeu, et ce que l'API en écrit (E14/4.1), le volume de la mesure du budget compris (E15/4.1) — **écrit à la main** | `settings_test.rs` ; `CyberpunkMachineSettingsTest`, côté PHP |
| `scenarios-replay.json` | le registre de leur rejeu — **réécrit** par `make cyberpunk-rust-scenarios` | le même garde |

<a id="reecriture-1-16"></a>
**Une réécriture entière a eu lieu, le 2026-12-25** : le hasard tiré par source et l'état `1.16`
([E14/0.1](../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree)), qui dit ce qui a changé fichier par fichier. Depuis, les parties à graine et les
tirages de ces fichiers sont ceux du Rust ; `chance-vector.json` reste tiré par le générateur de PHP, qu'il compare.

<a id="version-1-17"></a>
**L'état `1.17` n'y a changé que le numéro de version**, le 2026-12-25
([E14/4.3](../../../docs/tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md#livree)), par substitution de ce seul texte.
Les empreintes ne sont pas réécrites : la réponse y est hachée sous la `1.16`, l'état qu'elles ont lu ([`frozen/version.rs`](frozen/version.rs)).

<a id="format-1-1"></a>
**`campaign-vector.json` a été réécrit une fois, le 2026-12-26** : la synthèse est passée au format `1.1`
([E16/3.1](../../../docs/tasks/cyberpunk/E16-values/3.1-la-campagne-additionne-les-values.md#livree)). Le seul octet changé est celui de `format`.
Le contenu `1.7` ([E16/2.3](../../../docs/tasks/cyberpunk/E16-values/2.3-la-power-d-une-unit-sans-cible.md#livree)) n'y a rien changé, ni dans
`campaign-values-vector.json` ; le contenu `1.8` ([E16/2.4](../../../docs/tasks/cyberpunk/E16-values/2.4-la-power-d-un-bonus-declenche-par-l-attaque.md#livree)) non plus.

La dernière exception est ce qu'on écrit à la main :

- **une règle change** — l'attendu du vecteur ou du cas qu'elle contredit se corrige à la main, avec la règle citée dans le commit ;
- **une branche nouvelle** — son cas s'écrit à la main, dans la forme de ses voisins, ou en test à côté du code ;
- **une carte du corpus change** — `cards-vector.json` garde la lecture qu'on en avait : `cards_contract.rs` nomme la carte.

<a id="le-masquage"></a>
**Ce qu'un siège ne doit pas voir tient ici à trois vecteurs** : `view-vector.json`, `step-vector.json` et `journal-vector.json`.

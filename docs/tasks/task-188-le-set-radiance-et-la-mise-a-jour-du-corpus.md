# Task 188 — Le Set Radiance entre, et le corpus suivi est remis sur sa source

**Cadrée le 2026-10-05**, hors plan 29 (les 181 → 187 restent UNL). À lancer **entre deux tasks de
moteur**, jamais pendant : elle déplace le corpus, donc toutes les mesures qui le comptent. Décision
Raulnet du 2026-10-05 : les cartes neuves entrent, **et** les cartes déjà suivies sont mises à jour.

Ce n'est pas une task de mécanique : aucune carte de Radiance n'a à devenir jouable ici. Elle livre
un corpus à jour, normalisé, compilé, importé, et le **déplacement mesuré** de tout ce qui en
dépend. Les refusées de RAD sont un relevé pour un plan à venir.

## Le fait — MESURÉ le 2026-10-05 (`main` `55b0a07a`, galerie `playriftbound.com/{locale}/card-gallery/`)

L'outil existe : `riftbound:cards:fetch` (`RiftboundCardGallery`, `RiftboundCardCorpusMerge`) lit la
galerie, ajoute les cartes que `Resources/Cards/cards.json` n'a pas, et ne réécrit une carte suivie
qu'avec `--update-existing`. `--dry-run` rend le relevé ci-dessous, `--from-file` relit une page
enregistrée.

| | Nombre |
|---|---|
| `cards.json` suivi | 1 181 entrées (1 180 ids, `sfd-193-221` en double) |
| Galerie | 1 320 cartes |
| **Cartes neuves** | **140** : RAD 130, VEN 9 (`ven-189-star-166` → `ven-197-star-166`), SFD 1 |
| Cartes suivies que la galerie a changées | 371 |
| Cartes suivies absentes de la galerie | 1 — **elle a varié d'une lecture à l'autre** (`sfd-238-221`, puis `ogn-245-298`) : à relever au lancement |

**Radiance** : 130 impressions, numérotées sur 167 — 64 unités, 19 sorts, 16 Legends, 10 gears,
9 battlefields, 8 runes. La source bouge encore (un Set en cours de révélation) : le relevé se refait.

**La galerie a changé de FORME.** Là où elle écrivait `name: "Ahri, Alluring"`, elle écrit
`name: "Ahri"` + `subtitle: "Alluring"` (351 cartes portent un `subtitle`). Le normaliseur recompose
déjà le nom complet d'une **unité Champion** (`RiftboundCardNormalizer` `#le-nom-complet`, 292 noms
suivis retrouvés à l'identique, les 37 de RAD sortent « Akali, Brash »).

### Ce que réécrire les cartes suivies change dans le corpus NORMALISÉ

| Champ | Cartes | Ce qui change | Locale |
|---|---|---|---|
| `might` | 40 | `null` → un nombre — **les 40 sont des gears**, et le nombre est leur Might Bonus (`B.F. Sword` : `mightBonus` 3, `might` 3) | les deux |
| `rules.text` | 9 | six runes `[NO TEXT]` → vide ; `ogn-259-298` « *its base* » → « *your base* » ; `unl-094-219` perd un « ambush » parasite ; `sfd-201-221` | les deux |
| `superTypes` | 5 | cinq Legends d'OGN perdent `champion` (Bounty Hunter, Daughter of the Void, Nine-Tailed Fox, Relentless Storm, Unforgiven) | les deux |
| `name` | 9 | voir n°3 | les deux |
| `set.label` | 576 | « Unleashed » → « Déchaînement », « Spiritforged » → « Armes spirituelles » | `fr-fr` seule |
| `domains[].label` | 78 | « Neutral » → « Sans couleur » (`fr-fr`) / « Colorless » (`en-us`) | les deux |
| `cardTypes[].label` | 1 159 | « Sort (Spell) » → « Spell » | `en-us` seule |
| `rarity.label` | 734 | « Peu commun » → « Uncommon » | `en-us` seule |
| `tags` | 12 | « Maître Yi » → « Master Yi » | `en-us` seule |

Le fichier suivi est un mélange : libellés de type et de rareté français, Sets et domaines anglais,
et un tag traduit (« Maître Yi ») sur douze cartes.

<a id="essai-du-6-octobre"></a>
### Ce que l'ESSAI du 2026-10-06 a appris (fait à la main sur `main`, non commité, puis défait)

Les 140 cartes ont été ajoutées, normalisées, compilées et importées dans la base de **dev** (qui
les porte encore), puis `cards.json` a été remis à 1 180 ; la version à 1 320 est gardée dans
`.local/corpus-1320/`. Trois faits, chacun une tranche de cette task :

1. **24 tests rougissent sur 1 320 cartes**, aucun par défaut de code : une vingtaine de comptes de
   corpus (`RiftboundPlayableCardsTest`, `RiftboundPassiveAbilityTest`, `RiftboundRecursionProfilerTest`,
   `WeaponmasterEquipTest`, `RiftboundEquipmentColumnsTest`, …), `RiftboundCardTypeRepairTest` (12
   cartes RAD n'ont **pas de ligne de type imprimée** dans `cardImage.accessibilityText` — la
   réparation des types lit cette ligne ; relever si la galerie a changé ce champ pour tout RAD), et
   **quatre scénarios API** (`GameSessionDiscardedTriggerTest`, `GameSessionShowdownGustTest`).
2. **Les quatre scénarios révèlent une AMBIGUÏTÉ DE RÉIMPRESSION** : la session 303 rejouée attend
   la rune `ven-r05`, or `riftbound:decks:import` résout une carte par son **nom** et Radiance
   réimprime les huit runes sous le même nom (`rad-r0x`) — le deck importé reçoit une autre
   impression. Deux impressions d'une même carte sont la même carte en jeu, mais un identifiant
   d'instance et un artefact CardAst sont par impression. Trancher **par la règle** (relire ce que le
   règlement dit d'une carte réimprimée et d'un nom), puis écrire la résolution d'une liste : une
   impression **déterministe** (la plus ancienne ? la première par rang ?) et nommée dans le
   dossier — un `make db` ne doit plus pouvoir changer les runes d'un deck en silence.
3. **`riftbound:ast:generate` ne purge pas les artefacts périmés** : les 140 artefacts des cartes
   retirées sont restés et ont faussé cinq tests. Prévoir une purge (les artefacts dont l'id n'est
   plus au corpus normalisé), nommée au journal de run.

Et deux faits de forme, déjà réglés dans l'outil : la galerie `fr-fr` étiquette les neuves en
français (« Armes spirituelles », « Sans couleur ») et l'import donne à un Set le libellé de la
**dernière** carte lue — `RiftboundCardCorpusMerge` `#les-libelles-du-corpus` aligne désormais une
carte ajoutée sur les libellés du corpus ; et `sfd-193-221`, en double dans `cards.json`, est
importé **deux fois** en base (289 lignes SFD pour 288 cartes) : l'import ne dédoublonne pas, le
normaliseur si — à corriger dans l'import.

**Radiance est un Set PARTIEL, sans règlement publié** (Raulnet, 2026-10-06) : ses cartes entrent
comme données, consultables, et restent refusées par leur nom ; ses mots-clefs neufs (`[Deploy]`,
`[Disarm]`, `[Show Off]`) ne sont **pas** interprétés ni déclarés au dictionnaire tant que le
règlement n'est pas déposé ; aucun relevé par rang n'est à produire pour un plan.

## 1. La locale de la source — ⚖️ n°1

Le texte des cartes est anglais dans toutes les locales, et le règlement qui fait foi est l'anglais
(`document/RiftboundCoreRules_en_EN.md`). Un **tag** est une donnée de jeu : des cartes le nomment
dans leur texte anglais, et `TagVocabulary` en tire un slug — « Maître Yi » est donc un tag
qu'aucun texte de carte ne peut désigner.

- **A — `en-us`** : tout ce que le corpus porte est dans la langue du règlement ; les douze tags
  sont justes ; les libellés de type et de rareté passent en anglais (1 159 et 734 cartes — relever
  au lancement qui AFFICHE un libellé plutôt qu'un `id`, et ce que cela change à l'écran).
- **B — `fr-fr`** : la locale d'origine du fichier ; Sets et domaines passent en français, les tags
  traduits restent, et la galerie française continuera de traduire ce qu'elle veut.
- **C — ne reprendre AUCUN libellé** : les cartes suivies gardent les leurs, seuls les champs de
  fond sont réécrits ; les cartes neuves entrent avec les libellés de la locale lue, alignés sur
  ceux du corpus par une table.

**A — tranché par Raulnet le 2026-10-06.**

## 2. Le `might` d'un gear — la règle, pas un ⚖️ (137, 137.3)

La Might est l'attribut d'une unité ; ce qu'un Equipment porte en bas à droite est un **Might
Bonus** (137), que le normaliseur lit déjà dans `mightBonus`. La galerie le recopie désormais dans
`might` : repris tel quel, quarante gears auraient une Might d'unité. Le normaliseur ne garde `might`
que sur une carte dont le type imprimé est `unit` ; un test sur le **corpus réel** tient les deux
sens (aucun gear ne gagne une Might, aucune unité n'en perd une), la forme de
`RiftboundCardTypeRepairTest`.

## 3. Les neuf noms qui changent — ⚖️ n°2

| Carte | Suivi | Galerie (après recomposition) | Nature |
|---|---|---|---|
| `ogs-009-024`, `ogs-004-024` | Yi, Honed · Yi, Meditative | Master Yi, Honed · Master Yi, Meditative | renommage de la source |
| `ven-t04` | Recruit (NX) | Recruit | renommage de la source |
| `sfd-179-221` | Corina Veraza | Corinna Veraza | orthographe corrigée |
| `ven-060-166` | Sky Cruiser | Sky Crusier | **faute introduite** par la source |
| `ogs-017/019/021/023-024` | Dark Child - Starter (et trois autres) | Dark Child (`subtitle` : « Starter ») | forme : le suffixe est devenu un `subtitle` |

Une liste de deck et 28 fichiers de code ou de test citent les anciens noms.

- **A — suivre la source, sauf où elle se trompe ou casse une identité** : « Master Yi », « Recruit »
  et « Corinna Veraza » sont repris, et les listes, tests et documents qui les citent sont mis à
  jour ; une Legend de démarrage garde son nom suivi, recomposé par le normaliseur (« nom -
  Starter ») parce que c'est ce qui la distingue de la Legend du même nom dans les listes — relever
  d'abord si le nom nu entre en collision ; « Sky Cruiser » est gardé par une correction **nommée**
  dans le normaliseur, qui devient un no-op le jour où la source se corrige.
- **B — garder les neuf noms suivis** par une table du normaliseur ; rien d'autre ne bouge.

**A — tranché par Raulnet le 2026-10-06.**

## 4. Les cinq Legends qui perdent `champion`, et les textes corrigés

Relever ce qui lit le super-type `champion` d'une Legend (KPI de permission, Champion Legend,
import de deck) avant de réécrire : si un lecteur en dépend, c'est lui qui porte une hypothèse à
nommer, pas la source à contredire. Les trois textes corrigés changent leur CardAst : chacun est
relu contre son artefact, et `ogn-259-298` (« *your base* ») contre ce que le moteur exécute.

## 5. Ce qu'un Set qui entre déplace

`roadmap.md` le nomme : ingérer un Set n'a pas de runbook. Cette task l'écrit en le faisant, dans son
dossier, dans l'ordre réel des gestes : `riftbound:cards:fetch` → `app:riftbound:cards:normalize` →
`riftbound:ast:generate` → `riftbound:index:build` → `riftbound:game:create` (Set, cartes, images) →
`make db` / `db-test` / `db-e2e`. Puis tout ce qui compte le corpus :

- les trois rapports CardAst (`make ast-report`) et les gardes d'entrée du vocabulaire
  (`riftbound:keywords:discover`, `keywords:long-forms`, `symbols:discover`) — un mot-clef neuf de
  RAD (`[Disarm]` est au premier texte lu) est **déclaré `defined: false`**, pas interprété ;
- `make effects-coverage` et la couverture par Set : RAD entre avec ses refusées, **relevées par
  rang** comme `#releve-unl` de la 171 ;
- `resources/deck-baseline/riftbound.json`, `make deck-remeasure`, `make kpi-coverage` ;
- les tests qui portent un compte de corpus (1 180, 288 par Set, …) : chacun est mis à jour **et
  nommé** — un compte qui bouge est le résultat, pas un défaut ;
- le doublon `sfd-193-221` : `--update-existing` ne le retire pas ; le laisser, le normaliseur le
  réduit déjà.

Le règlement n'est pas touché : si Radiance vient avec une révision des règles, c'est le runbook de
la task-46, à part.

## Ce qui existe (fichiers)

- `Command/RiftboundFetchCardsCommand.php`, `Service/CardImport/RiftboundCardGallery.php`,
  `RiftboundCardCorpusMerge.php`, `RiftboundCardCorpusMergeResult.php` ;
- `Analyzer/RiftboundCardNormalizer.php` (`#le-nom-complet`, `repairedCardTypes`, `mightBonus`) ;
- `Command/RiftboundCreateGameCommand.php`, `Service/CardImport/RiftboundCardImporter.php` ;
- `tests/Plugin/Riftbound/Analyzer/RiftboundCardTypeRepairTest.php` (le modèle d'un test sur corpus réel).

## Tranches

Le relevé [`#essai-du-6-octobre`](#essai-du-6-octobre) s'ajoute : la résolution déterministe d'une
réimpression (T0, **avant** d'ajouter une carte), la purge des artefacts et le dédoublonnage de
l'import (T1), les 24 tests (T2-T3).


- **T0 — une liste résout une impression de façon DÉTERMINISTE** (point 2 ci-dessus), tenu par un
  test qui rejoue la session 303 sur un corpus où une rune est réimprimée.
- **T1 — les règles du normaliseur, AVANT d'écrire le corpus** : le `might` d'un gear (n°2), les
  noms (n°3), la locale de `riftbound:cards:fetch` (n°1) ; le corpus actuel doit sortir **inchangé**
  de ce commit (`cards.normalized.json` sans diff) ; la purge des artefacts périmés et le
  dédoublonnage de l'import (point 3, et `sfd-193-221`).
- **T2 — les 140 cartes neuves** : `riftbound:cards:fetch`, normalisation, CardAst, index, base ;
  vocabulaire neuf déclaré ; un commit dont le diff de `cards.json` ne montre que des ajouts.
- **T3 — les cartes suivies réécrites** : `--update-existing`, puis chaque ligne du tableau « Ce que
  réécrire change » relue contre le diff réel de `cards.normalized.json` ; listes de decks, tests et
  documents alignés sur les noms repris.
- **T4 — la mesure** : couverture avant / après, globale et par Set ; les paires CPU de référence
  (Lux Proving Grounds / Garen Proving Grounds et celles du plan 29) rejouées — **identiques
  attendues**, aucune liste ne jouant une carte neuve, et tout écart expliqué par une carte
  réécrite ; ligne de base de deck régénérée, son diff lu ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, le **runbook d'ingestion d'un Set**
  (ce que la roadmap attendait) — pas de relevé de RAD par rang (Set partiel) ; la roadmap dit en une phrase et un lien
  que le runbook existe.

## Sortie attendue

Un corpus de ~1 320 cartes, six Sets ; aucune carte suivie perdue ; aucun gear avec une Might ;
OGN, OGS et SFD inchangés en refusées, UNL et VEN bougent seulement par les cartes neuves ou
réécrites, nommées ; RAD relevé. Aucun schéma d'état attendu ; le CardAst ne monte de version que si
un champ neuf est nécessaire.

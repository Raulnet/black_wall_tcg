# Task 188 — Le Set Radiance entre, et le corpus suivi est remis sur sa source

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-a7aaa15410ac2bff1` (branche `worktree-agent-a7aaa15410ac2bff1`), **opus-moteur**, 2026-10-06, sur
`main` `7bf3bb6b`. **Radiance entre comme données et le corpus suivi est remis sur sa source** : 1 180 → **1 337**
cartes, six Sets ; couverture 191 / 805 / 184 → **197 / 853 / 287**, **OGN, OGS et SFD toujours à zéro refusée**
([`#couverture-188`](#couverture-188)) ; les quatre paires CPU de référence **identiques graine par graine**
([`#cpu-188`](#cpu-188)). Aucun schéma d'état (1.78), CardAst inchangé (2.168),
[ADR 0113](../adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md). Commits `c7be2b59` (T0), `84104b2c` (T1),
`6f74be74` (T2), `27186584` (T3), puis T4-T5. La galerie a été lue UNE fois (`playriftbound.com/en-us/card-gallery/`
enregistrée le 2026-10-06, 1 337 cartes) et T2 comme T3 la relisent par `--from-file` : les deux commits décrivent la
même source.

- **T0 — une impression par nom** (132.1, 132.3 ; `RiftboundDeckCardResolver` `#une-impression-par-nom`). Le rang d'une
  impression garde ses trois premières clefs (non-showcase, non-variante, plus petit numéro de collection) et départage
  ensuite par le **Set le plus ancien** (`SETS_BY_RELEASE`, un Set non listé après tous) avant l'identifiant : un Set
  qui entre ne gagne plus une égalité. Aucune résolution ne bouge sur le corpus suivi (mesuré sur tous les noms). Une
  impression qui change malgré tout est rapportée par `riftbound:decks:import` (`printingsChanged`). Tenu par
  `GameSessionReprintedRuneTest` (la 303 rejouée avec `rad-r01` / `rad-r05` au corpus — rouge sans la clef, vert avec)
  et `RiftboundDeckPrintingTest` (dont le cas resté ouvert : un numéro plus bas prend le nom, et le rapport le dit).
- **T1 — les règles du normaliseur, corpus inchangé** (`cards.normalized.json` sans diff) : la Might d'une unité seule
  (137, 137.3 ; `#la-might-dune-unite`, `RiftboundCardMightTest` sur le corpus réel dans les deux sens), « nom -
  Starter » recomposé depuis `subtitle: "Starter"`, « Sky Cruiser » corrigé par son id ET sa faute
  (`#les-noms-corriges`), la galerie lue en `en-us` par défaut ; `riftbound:ast:generate` purge l'artefact dont l'id a
  quitté le corpus (`GenerateCardAstCommand` `#la-purge`, `purgedArtifacts` au journal, un passage partiel ne purge
  rien) ; l'import ne crée plus deux lignes pour `sfd-193-221` (`RiftboundCardImportDuplicateTest`).
- **T2 — les 157 cartes neuves** (RAD 147, VEN 9, SFD 1) : `cards.json` 1 181 → 1 338 entrées, son diff n'a que des
  ajouts ; normalisées, compilées, indexées, importées (157 images miroir) ; `RAD` ajouté à `SETS_BY_RELEASE`. Un type
  déclaré que la ligne imprimée **dément** est retiré et dit (`#un-type-que-la-carte-dement`, 14 cartes RAD —
  `Supernova` déclarée `unit`, imprimée « Spell »). `[Deploy]`, `[Disarm]`, `[Show Off]` relevés par
  `riftbound:keywords:discover`, **sans `--write`**. Les comptes mis à jour sont nommés dans leurs tests.
- **T3 — les cartes suivies réécrites** (`--update-existing`, 384 cartes changées à la source), chaque ligne du tableau
  du cadrage relue contre le diff réel ([`#ce-que-reecrire-a-change`](#ce-que-reecrire-a-change)). `Unforgiven`
  (« *your base* ») reste exécutable (`ToOrFromBaseShape` `#your-base-dune-unite-amie`). `Yi Proving Grounds` se résout
  en entier, ses KPI publiés sont remesurés ; la ligne de base de deck est régénérée.
- **T4-T5** — la mesure ci-dessous, le [runbook d'ingestion d'un Set](#runbook-ingestion-set), l'écran consigné
  (`plateau.md` `#les-libelles-en-anglais-a-lecran`), la roadmap.

### Écarts au cadrage, nommés

1. **157 cartes neuves et non 140** : la galerie est vivante (1 337 cartes le 2026-10-06 contre 1 320 la veille) —
   RAD 147, VEN 9 (`ven-189-star-166` → `ven-197-star-166`), SFD 1. La carte suivie absente de la galerie est
   `ogn-189-000` (une seconde impression de `Kayn, Unleashed` numérotée `/000`) : signalée, gardée.
2. **Le Set le plus ancien départage APRÈS le numéro de collection, pas avant** : « l'impression la plus ancienne » en
   tête de rang aurait déplacé **quinze** résolutions du corpus suivi (les runes et sept Champions qui résolvent à
   Vendetta parce qu'un code sans `/total` vaut 0), donc les paires CPU. Le cas resté ouvert est nommé et rapporté.
3. **Une règle de normaliseur que le cadrage ne prévoyait pas** : il croyait que 12 cartes RAD n'avaient pas de ligne
   de type imprimée ; mesuré, les 147 en ont une, et 14 ont un type STRUCTURÉ qui la contredit. La réparation, qui
   n'ajoutait que, retire désormais un type démenti — no-op sur le corpus suivi.
4. **Ce que réécrire change n'est pas le tableau du cadrage** : 55 cartes VEN (alternatives, étoilées, `sp`) passent de
   `rare`/`epic` à `showcase`, donc deux noms de listes changent d'impression — `Kai'Sa, Survivor` (`ven-sp1-006` →
   `ogn-039-298`, quatre listes) et `Lux, Crownguard` (`ven-sp6-006` → `ogs-014-024`, trois listes dont `Lux Proving
   Grounds`). Même carte (132.3), mêmes textes ; Lux / Garen reste identique graine par graine. Cinq playbooks dérivés
   changent d'empreinte de liste, rien d'autre.
5. **`Unforgiven` (ogn-259-298) aurait été refusée** : « *its base* » → « *your base* », et la grammaire ne pose plus
   de liaison ; OGN serait passé à 1 refusée. Une unité amie est contrôlée par vous, donc votre Base est la sienne
   (144.4.a, 144.4.b) : `ToOrFromBaseShape` lit les deux formes, OGN reste à zéro.
6. **Les trois mots-clefs neufs ne sont pas écrits au dictionnaire** (`keywords:discover` sans `--write`) : décision
   Raulnet du 2026-10-06 pour un Set sans règlement publié, qui remplace le « *déclaré `defined: false`* » du point 5.
7. **`Yi Proving Grounds` ne se résolvait pas** sur `main` (quatre lignes : le tag « Maître Yi » et les noms « Yi, … »).
   Il se résout en entier (1 021 → 1 025 lignes de deck) ; sept valeurs publiées de `kpi-board.md` et
   `kpi-resources.md` sont remesurées. La copie de travail de `main` porte une modification NON COMMITÉE de
   `yi_proving_grounds.txt` vers les anciens noms (« Yi, Honed », « Wuju Bladesman - Starter ») : après ce merge, « Yi,
   Honed » ne se résout plus — la version suivie, elle, se résout.
8. **`app:riftbound:symbols:discover` ne réécrit pas ses fichiers suivis** : ils datent du 2026-07-14 et leur diff
   mêlerait trois mois de corpus ; la commande rend **0 symbole inconnu** sur les 1 337 cartes, c'est ce qui est publié.
9. **48 cartes RAD s'exécutent** (6 avec effet, 42 sans) parce que leur texte ne demande que du vocabulaire connu :
   **non vérifiées**, Radiance n'ayant pas de règlement publié.

## Mesures

<a id="couverture-188"></a>
### La couverture — `riftbound:effects:coverage` et la couverture par Set (`var/set-coverage.php`)

Jouables avec effet / exécutables sans effet / refusées.

| Set | avant (`7bf3bb6b`) | après T2 | après T3 |
|---|---|---|---|
| OGN | 84 / 269 / 0 (353) | 84 / 269 / 0 | **84 / 269 / 0** |
| OGS | 9 / 15 / 0 (24) | 9 / 15 / 0 | **9 / 15 / 0** |
| SFD | 45 / 242 / 0 (287) | 45 / 243 / 0 (288) | **45 / 243 / 0** |
| UNL | 32 / 165 / 91 (288) | 32 / 165 / 91 | **32 / 165 / 91** |
| VEN | 21 / 114 / 93 (228) | 21 / 119 / 97 (237) | **21 / 119 / 97** |
| RAD — *Set partiel, non vérifié* | — | 6 / 42 / 99 (147) | **6 / 42 / 99** |
| **Tout** | **191 / 805 / 184** (1 180) | 197 / 853 / 287 (1 337) | **197 / 853 / 287** |

Toute carte qui bouge est une carte NEUVE : SFD +1 exécutable sans effet, VEN +5 / +4 (les neuf étoilées), RAD
6 / 42 / 99. Aucune carte suivie ne change de verdict entre l'avant et T3 (écart 5). « *4 exécutables parce qu'un
déclencheur est inerte* » est inchangé.

<a id="cpu-188"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur la base `7bf3bb6b` plus T0-T1 (aucune résolution ni carte ne bouge, mesuré), « après » sur `27186584`.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune |
| Vex Champion Deck / Garen Proving Grounds | 1-29, 14 166, 810 | **1-29, 14 166, 810** | aucune |
| Orn Power Nexus 9 Seals / Garen Proving Grounds | 15-15, 21 879, 922 | **15-15, 21 879, 922** | aucune |
| Teemo Turbo Tempo / Voilbear Dragon Storm | 4-26, 19 742, 1 333 | **4-26, 19 742, 1 333** | aucune |

**0 gel sur 240 parties** (30/30 terminées partout). Aucune liste ne joue une carte neuve ; `Lux, Crownguard` change
d'impression dans `Lux Proving Grounds` (écart 4) et la paire reste identique graine par graine.

<a id="ce-que-reecrire-a-change"></a>
### Ce que réécrire a changé dans `cards.normalized.json` — relu contre le diff réel (T3)

| Champ | Cadrage (2026-10-05) | Mesuré (2026-10-06) |
|---|---|---|
| `might` | 40 gears `null` → un nombre | **0** — `#la-might-dune-unite` les écarte (les 40 nombres sont leur `mightBonus`) |
| `rules.text` | 9 | **9** : six runes `ven-r0x` `[NO TEXT]` → vide ; `ogn-259-298` « its » → « your base » ; `unl-094-219` perd « ambush » ; `sfd-201-221` `[ADD]` → `[Add]`. Trois artefacts changent, un seul de forme (`Unforgiven`, écart 5) |
| `superTypes` | 5 Legends perdent `champion` | **5** (`ogn-247`, `249`, `255`, `259`, `267`). Aucun lecteur ne l'exige d'une Legend : le Chosen Champion demande `unit` + `champion` (103.2.a.2) ; 139 Legends sur 143 n'ont plus de super-type, les 4 restantes sont les Legends de démarrage |
| `name` | 9 | **4** : « Master Yi, Honed », « Master Yi, Meditative », « Recruit », « Corinna Veraza » ; les quatre « - Starter » et « Sky Cruiser » gardés (⚖️ n°2) |
| `rarity.id` | — | **55** cartes VEN `rare`/`epic` → `showcase` (écart 4) |
| `set.label` | 576 (`fr-fr`) | **0** — la galerie `en-us` écrit les Sets comme le corpus |
| `domains[].label` | 78 | **90** « Neutral » → « Colorless » |
| `cardTypes[].label` | 1 159 | **1 305** valeurs sur 1 304 cartes (les RAD comprises) |
| `rarity.label` | 734 | **856** (dont 55 qui changent d'`id`) |
| `tags` | 12 | **12** « Maître Yi » → « Master Yi » |

Côté source, 301 `name` ne diffèrent que par le découpage `name` + `subtitle` et se recomposent à l'identique ; 15
`cardImage` et 2 `illustrator` ne descendent pas dans le corpus normalisé.

<a id="ast-188"></a>
### Le pipeline CardAst — `make ast-report`, après T3

| | sur les 1 180 cartes suivies | sur les 157 neuves |
|---|---|---|
| cartes avec diagnostic | 6 (le backlog nommé de l'Effect Text, inchangé) | 66 |
| diagnostics `UNRESOLVED_NODE` | 6 | 77 |
| cartes avec du texte en `_unparsedContext` | 0 | 22 |

`report-gaps` : 115 cas sur 5 catégories ; `ORPHAN_ARTIFACT` 0, `DUPLICATE_CARD_ID` 0, `MISSING_ARTIFACT` 0. Passage
complet : 1 337 cartes, 1 265 sans diagnostic, 2 057 capacités résolues sur 2 133, 0 artefact purgé.

<a id="tests-188"></a>
### Tests et gardes

`make test` : **4 101 → 4 115**, vert à chaque commit. Comptes mis à jour, chacun nommé dans son test :
`UnemittedEventTest` (became_empowered 10 → 12), `RiftboundActivationWindowsTest` (56 → 64 porteurs, +4 aux deux
listes), `RiftboundEmpoweredAbilityTest` (44 → 45, 40 → 41 cartes), `RiftboundPassiveAbilityTest` (54 → 60, self
35 → 41 ; 52 → 56, 12 → 13, 26 → 29), `RiftboundPlayableCardsTest` (+17 jouables, +20 avec une cible, +3 sorts
ciblés, +5 auditeurs de désignation, la somme des `optional` 13 → 19), `RiftboundUseRestrictionTest` (50 → 54,
49 → 53), `WeaponmasterEquipTest` (40 → 41), `EffectTextSectionTest` (40 → 42 Might Bonus, 6 → 7 à +0, 31 → 33),
`EquipKeywordAbilityTest` (40 → 42), `RiftboundEquipmentColumnsTest` (40 → 42, 31 → 33),
`RiftboundRecursionProfilerTest` (22 → 27 cartes qui marquent, 42 → 47 sources, 12 → 13 fléchées, 97 → 105 `self`),
`ChainYieldTest` (neuf cartes RAD `node:unresolved` nommées), `InteractionIndexTest` (`Neeko, Blending In` muet),
`CardListPageTest` (« Neutral » → « Colorless »).

`make deck-remeasure` : 429 valeurs, **0 écart** après la remesure de `Yi Proving Grounds` (avant : 7 écarts, tous Yi
— `combatModifiers` 83 / 83 / 89 / 0,072 → 97 / 97 / 103 / 0,062, coût moyen 3,83 → 3,97, échouées T1 2,64 → 2,82, T3
0,97 → 1,08). `make deck-baseline` : en T2, seul `generatedAt` change (non commité) ; en T3 le diff est réel (Yi
complet). `make kpi-coverage` : 116 mécaniques, 85 écartées, inchangé. `riftbound:keywords:discover` : 35 termes, 3
déclarés nulle part (`Deploy`, `Disarm`, `Show Off`) ; `keywords:long-forms` : 3 mécaniques, 4 cartes, inchangé.
`make js-check` vert, `make js-test` 287 / 287, `make db-e2e` puis `make js-e2e-full` **99 passés** (23,8 min) ;
`make stan`, `make cs-check`, `make test-suites-check` (4 115), `make docs-check`, `make moteur-check` verts.

<a id="runbook-ingestion-set"></a>
## Le runbook d'ingestion d'un Set

L'ordre réel des gestes de cette task, rejouable pour le Set suivant. Le règlement n'y est pas : une révision des
règles qui accompagne un Set suit le runbook de la task-46 (`src/Plugin/Riftbound/CLAUDE.md`, « Mettre à jour le
règlement »).

| # | Geste | Commande | Vert quand |
|---|---|---|---|
| 0 | **La mesure de base** | `make effects-coverage`, `php var/set-coverage.php`, les paires CPU (`riftbound:game:measure --runs=30`) | les chiffres sont notés |
| 1 | **Figer la source** une fois | enregistrer `https://playriftbound.com/en-us/card-gallery/` dans `var/gallery-en-us.html` | les gestes suivants relisent la page par `--from-file` |
| 2 | **Relever** | `riftbound:cards:fetch --from-file=var/gallery-en-us.html --update-existing --dry-run -vv` | neuves par Set, champs changés, cartes absentes — lus |
| 3 | **Ajouter les neuves** | `riftbound:cards:fetch --from-file=…` | le diff de `cards.json` n'a que des ajouts |
| 4 | **Déclarer l'âge du Set** | son code à la fin de `RiftboundDeckCardResolver::SETS_BY_RELEASE` | `RiftboundDeckPrintingTest` vert |
| 5 | **Normaliser** | `app:riftbound:cards:normalize` | les lignes « *contradicted* », « *discarded* », « *collapsed* » sont relues |
| 6 | **Compiler et indexer** | `riftbound:ast:generate`, puis `riftbound:index:build` | `purgedArtifacts` lu au journal de run |
| 7 | **Importer** | `make db` (Sets, cartes, images, listes), `make db-test`, `make db-e2e` | aucune ligne de deck non résolue, aucune impression changée sans raison |
| 8 | **Les gardes d'entrée** | `riftbound:keywords:discover` (sans `--write` tant que le règlement manque), `keywords:long-forms`, `app:riftbound:symbols:discover` | chaque terme neuf est nommé |
| 9 | **Les comptes** | `make test` | chaque compte qui bouge est mis à jour ET nommé dans son test |
| 10 | **Réécrire les suivies** (une décision à part) | `riftbound:cards:fetch --from-file=… --update-existing`, puis 5 à 9 | chaque champ du diff de `cards.normalized.json` relu ; listes et tests alignés sur les noms repris |
| 11 | **Ce qui compte le corpus** | `make ast-report`, `make deck-baseline` (diff lu), `make deck-remeasure`, `make kpi-coverage`, `riftbound:playbook:derive` | 0 écart publié, playbooks à jour |
| 12 | **La mesure** | la couverture par Set, les paires de l'étape 0 | tout écart expliqué par une carte neuve ou réécrite, 0 gel |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md` `#les-libelles-en-anglais-a-lecran` — l'écran affiche les libellés de la
  source en anglais (« Unit », « Colorless », « Master Yi ») ; consigné, zéro ligne de JS.
- `.agent/roadmap.md`, « Mis de côté » — « *n'a pas de runbook* » devient une phrase et un lien vers
  [`#runbook-ingestion-set`](#runbook-ingestion-set).
- [ADR 0113](../adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md) — une impression par nom, et un corpus en
  anglais.

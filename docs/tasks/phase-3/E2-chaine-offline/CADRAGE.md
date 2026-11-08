# Phase 3 — E2 : le découpage proposé, à valider avant le premier cadrage

*Préparé le 2026-11-08 (Raulnet : « *En attendant on peut préparer l'étape 2 E2* »), pendant que la 5.1 de E1 se livre
et avant la 5.2. Ce fichier n'est ni une task ni le README : c'est la **proposition de découpage** de l'étape, posée
pour que Raulnet la valide ou la corrige, après quoi chaque ligne devient une fiche cadrée dans ce dossier, au grain de
l'[ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) (un contrat ou un service par task,
numérotée dans sa vague), dans l'ordre dit ici. Il se périme le jour où la dernière task de E2 est cadrée — on le
remplace alors par une ligne du README qui dit « découpée le … ». Rien ici n'est tranché : les ⚖️ portent une
recommandation, Raulnet confirme ou tranche autrement.*

> **Validé le 2026-11-08** ([ADR 0168](../../../adr/0168-le-decoupage-de-e2-est-valide-sur-ses-recommandations.md)) : le découpage A → D et les neuf ⚖️ sur leur recommandation (Raulnet : « *Ok pour le cadrage E2, tu peux écrire les fiches* »). **Cadré le même jour** : trente-deux fiches (`1.1` → `5.2`), listées dans le [README](README.md). Le texte ci-dessous est celui de la proposition, inchangé.

<a id="ce-que-e2-doit-livrer"></a>
## Ce que E2 doit livrer, mot pour mot

Guideline §14, point 2 : « *l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck, les versions de
classification.* » Quatre objets, une seule nature : **des données dérivées, figées par version, dont le diff est le
garde** (§4). La chaîne a un seul sens :

```
règles d'une carte ──► AST ──► index général des cartes ──► analyse du deck ──► Playbook ──► index du deck
                    ast:generate   index:build (à élargir)    automatique v1     derive       (à écrire)
```

E2 ne touche **ni l'AST** (le maillon figé par `docs/CARDAST.md`), **ni la décision** (aucune politique ne lit encore ce
que E2 produit : c'est E3 qui lira l'index du deck). Chaque task rejoue `riftbound:game:measure` et publie l'écart, qui
doit être **nul graine par graine** sur toute l'étape — avec une raison de plus qu'en E1 : `deck_plan` lit le Playbook
(`RiftboundSeatPolicyResolver`, `RiftboundSeatPlanView`), donc la montée en v2 des fichiers est précisément ce que la
mesure surveille.

<a id="ce-qui-existe"></a>
## Ce qui existe déjà, et que E2 étend au lieu de refaire

| Objet de E2 | Ce qui existe | Où |
|---|---|---|
| l'index général | `InteractionIndexBuilder` (schéma **1.2**) : `provides` / `requires` (82 / 64 clefs), `selfReplays` (29), `mechanics` (1 306 entrées, facettes `byVerb`, `byAs`, `byWhose`, `byWhat`, `byFrom`, `byTo`), 1 409 cartes ; **gitignoré**, reconstruit par `riftbound:index:build` ; son contrat est son lecteur `InteractionIndex` (pas de JSON Schema) | `Ast/Index/`, `Resources/Knowledge/InteractionIndex.json` |
| ce que l'index ne porte pas | coût, sources de ressources (déclencheur, forme, durabilité, condition, restriction d'usage), famille d'effet, cadence, côté, vitesse, puissance remplaçable (`08-6-3`) — la **classification** de §4 et de la note du 2026-10-22 ; aucun code du dépôt ne porte le nom `card_capability` du document du Project | — |
| les dictionnaires fermés dont la classification se dérive | `EffectDictionary.json` (41 effets, `type`, `targeting`, `duration`), `EffectEventMap.json`, `EffectZoneMap.json` — chaque ligne portant sa règle | `Resources/Knowledge/` (suivis) |
| la légende cherchée par son tag | `RiftboundDeckCardResolver`, `RiftboundGroupResolver::tags()` | task-236 |
| le Playbook v1 | `DeckPlaybook`, `PlaybookEntry` (`{criterion, chains, combos, against}`), `DeckPlan` / `DeckArchetype` / `DeckModifier`, `DeckPlaybookLoader` ; `formatVersion: 1`, `derivedFrom.{contentFingerprint, list.fingerprint, values}` ; **34 fichiers** pour 46 listes (le dériveur retire ce qu'il ne dérive plus) | `Game/Decision/Playbook/`, `Resources/Decks/{slug}.playbook.json` |
| le dériveur et son écrivain | `RiftboundPlaybookDeriver`, `RiftboundPlaybookWriter`, `RiftboundDeckChains` ; `riftbound:playbook:derive` (`--deck`, `--candidates`, `--dry-run`) | `Service/Playbook/`, `Command/RiftboundDerivePlaybookCommand.php` |
| l'archétype, dérivé comme un prior | `RiftboundArchetypePrior` : cite ses KPI, s'abstient (`null`) quand aucune signature n'est complète — l'abstention est majoritaire sur le corpus, et c'est attendu | `Service/DeckAnalyse/` |
| les lecteurs du Playbook en partie | `RiftboundSeatPolicyResolver` (profil `deck_plan`), `RiftboundSeatPlanView`, `KeepsForPlanPolicy` | `Service/GameSetup/`, `Game/Decision/Mulligan/` |
| les cases d'information et la Connaissance | `InformationBox` (7 cas, 2 familles), `InformationBoxes`, `Knowledge`, `PublicFacts` — ce contre quoi un usage se **valide à la compilation** (§5.3) | E1 (1.4, 1.5, 1.12) |
| le catalogue des variables | `docs/etude/variables.md` : une grandeur par ligne avec son **origine** et sa **case d'information** — le point de départ du vocabulaire des préconditions (règles 2 et 3 du catalogue) | `docs/etude/` |
| les Plays : la forme et le cycle de vie | §5.1 (forme indicative), note du 2026-10-21 §3 (découvert → candidat → validé → intégré, ou écarté) ; les **trois familles de `08-6-4`** comme premières graines du catalogue | guideline, `docs/etude/notes/` |
| un JSON Schema fermé et son lecteur qui valide | `CardAst.schema.json`, `Scenario.schema.json` + `ScenarioReader` (la discipline : clef inconnue refusée avec son chemin, `formatVersion`) | `Resources/Schema/`, E1 2.12 |
| un fichier dérivé suivi dans git dont le diff est le garde | `Resources/Decks/{slug}.playbook.json`, `resources/deck-baseline/{slug}.json`, `phpstan-baseline.neon` | — |

**Ce qui n'existe pas** : une classification par carte, une version de classification, un schéma du Play, un magasin
de Plays, un vocabulaire fermé de préconditions, un Playbook v2, un index du deck, une commande qui le compile, un garde
qui le recompile au commit.

<a id="decoupage"></a>
## Le découpage proposé — quatre blocs, dans l'ordre des dépendances

```
A  l'index général élargi      la classification par carte, dérivée de l'AST et des dictionnaires, et sa version
B  le Play                     le schéma, l'objet valeur, le vocabulaire fermé des préconditions, le magasin, les trois familles
C  le Playbook v2              le schéma v2 qui englobe la v1, les données du deck (§5.2) comme AVEUX, le dériveur qui l'écrit
D  l'index du deck             le Playbook compilé : usages par carte validés contre les cases, versions, commande, garde au commit
```

A et B sont indépendants ; C dépend de B (un Playbook v2 référence des Plays épinglés) ; D dépend de A, B et C (il compile
le Playbook avec l'index général). **Un seul agent à la fois** : l'ordre est A → B → C → D, et le grain ADR 0167 est
proposé plus bas, vague par vague.

### A — L'index général élargi : la classification des cartes

- **Une classification par carte, dérivée de l'AST sans le modifier** (§4) : coût (déjà sur la carte), **sources de
  ressources** avec déclencheur, forme, durabilité, condition et restriction d'usage (les exemples de Raulnet du
  2026-10-22 : OGN-137, RADS-086, UNL-049, OGN-081), **famille d'effet** (removal, draw, ramp, protect…), **cadence**
  (`one_shot` / `repeatable` / `recurring` / `static`), **côté** (mes permanents ou les siens), **vitesse**, **puissance
  remplaçable** (`08-6-3`), et le **tag de champion** d'une légende. Chaque valeur se dérive d'un nœud de l'AST et d'une
  ligne d'un dictionnaire qui porte sa règle ; l'index n'invente rien, c'est la discipline de `InteractionIndexBuilder`.
- **Une carte qui n'entre dans aucune famille est `unclassified` et comptée**, jamais rangée par défaut — la discipline
  des gardes de sortie (`effects-coverage`, `kpi:coverage`) : écarter est permis, en silence non.
- **La version de classification** ([⚖️ E2-2](#arbitrages-e2)) : ce qu'une décision et un Snapshot de l'IA enregistreront
  (§10). E2 la **définit et l'expose** ; **personne ne l'enregistre en E2**, parce qu'aucune décision ne lit encore la
  classification — enregistrer la version d'une donnée non lue serait un mensonge, c'est E3 qui l'écrit dans
  `session_decisions.detail` avec la première politique qui la lit.
- **Où elle vit** ([⚖️ E2-1](#arbitrages-e2)) et **ce qu'elle ne fait pas** : aucun KPI, aucune analyse de deck ne change ;
  `make ast-report` et `make effects-coverage` identiques avant/après (le builder lit l'AST, il ne le touche pas).

### B — Le Play : le schéma, le vocabulaire des préconditions, le magasin

- **`Play.schema.json`** (§5.1, forme indicative à figer) : `id`, `version`, `scope` (`common` / `dedicated`), `status`
  (le cycle de vie de la note du 2026-10-21), `horizon` (tours, `04-2-2` §8), `steps[]` avec `preconditions` et
  `reservation` (**un vecteur, jamais un nombre**, [⚖️ E2-5](#arbitrages-e2)), `normalLine.keyTurns`, `responses`
  (`clean` / `hindered` / `punitive`, `08-6-4`), `links` (`excludes` / `enables`), `abandonWhen`, et le **contexte de
  découverte** d'un candidat (deck, matchup, cases, versions, origine, motif d'écart). Schéma fermé, draft 2020-12, la
  discipline de `Scenario.schema.json`.
- **Le vocabulaire fermé des préconditions** ([⚖️ E2-4](#arbitrages-e2)) : un enum des variables de `variables.md` que
  le dépôt sait lire **aujourd'hui**, chacune avec son **origine** et sa **case d'information** (règles 2 et 3 du
  catalogue). En E2 : les observées publiques (tour, runes, champs de bataille tenus, tailles de zones, score, horloge
  du mode) et les données de deck ; les **dérivées** (pression, tempo, menace…) entrent **par insertion** quand E3 les
  calcule (règle 7 de `DECOUPAGE.md`), jamais d'avance. Un Play qui nomme une variable absente du vocabulaire est refusé
  à la lecture, avec son chemin.
- **Le magasin** ([⚖️ E2-6](#arbitrages-e2)) : `Resources/Plays/{id}.json`, suivis dans git ; le lecteur filtre ce qui
  sert en partie (`validated` ou `integrated` **et** référencé par un Playbook, §5.4). La **découverte** (marqueur en
  partie, coup humain non proposé, simulation depuis la croyance) reste E5.
- **Les trois familles de `08-6-4` comme premiers Plays** ([⚖️ E2-3](#arbitrages-e2)) : pression précoce contre
  développement, premier entrant contre branche punitive, avance au score avec maintien forcé et reprise — écrits **à la
  main**, `common`, statut `candidate`, préconditions limitées au vocabulaire de E2. Sans un seul Play, l'index du deck
  (D) n'a rien à compiler et la validation contre les cases n'a rien à refuser.

### C — Le Playbook v2

- **`Playbook.schema.json` v2 qui englobe la v1** (§5.2, §13) : les entrées v1 (`{criterion, chains, combos}`) restent
  le **critère de mulligan** du Playbook, **`against` est retiré** (§13 : « le plan affronté est une hypothèse de la
  Connaissance », celle que E1 porte en `opponentPlans`) ; s'ajoutent les **références de Plays épinglées par version**,
  le rôle de chaque Play dans les plans, et les **données du deck que la décision lira** : classes d'importance (par
  archétype et objectif de position, jamais chiffrées, `04-2-1` §8), priorité des dimensions de coût en filet
  (`08-6-2` §8), rigidité du plan, `θ` (`07-5-1` §8), `ε` (`06-4-3` §10), attitude face au risque (`07-5-4` §8), prior
  de plan (§3.3). **La relecture d'une v1 reste exacte** : `DeckPlaybookLoader` lit les deux, un fichier v1 reste en
  fixture.
- **Les données du deck s'écrivent comme AVEUX en E2** ([⚖️ E2-7](#arbitrages-e2)) : le schéma les déclare toutes,
  chacune avec son `derivedFrom.values`, et le dériveur écrit `measure: none` avec sa phrase d'aveu — la forme exacte
  de l'`archetype: underived` d'aujourd'hui. `θ` et `ε` sont des frontières de bande sur des **échelles que E3 définit**
  (pertinence, plausibilité) ; les classes d'importance supposent un archétype que `RiftboundArchetypePrior` ne fonde
  pas sur la majorité du corpus. **Aucun seuil choisi** (§5.2) : un nombre posé à la main en E2 serait exactement ce que
  `PROJECT_GUIDELINES.md` interdit.
- **Le dériveur écrit la v2 pour les 34 listes** ([⚖️ E2-8](#arbitrages-e2)) : 34 diffs relus, et `game:measure`
  identique graine par graine — `deck_plan` lit ces fichiers, c'est la mesure qui prouve que la v2 englobe la v1.

### D — L'index du deck : le Playbook compilé

- **`Resources/Decks/{slug}.index.json`**, dérivé, **suivi dans git à côté du playbook**, dont le diff est le garde
  (note du 2026-10-22 §6, point 2). Par carte, ses **usages** : la référence à un Play et à l'étape qu'il sert, ses
  préconditions **résolues** et **validées à la compilation contre les cases d'information** — un usage qui lirait une
  information cachée au niveau du siège est **refusé avec un motif nommé**, jamais compilé en silence (§5.3, règle 3 du
  catalogue). Il porte ses deux versions : celle du Playbook (`derivedFrom.contentFingerprint`) et celle de la
  classification (A) — la **cascade** de la note §3 : un changement de l'AST invalide tous les index, un changement du
  Playbook d'un deck n'invalide que le sien.
- **La commande et le garde** ([⚖️ E2-9](#arbitrages-e2)) : `riftbound:deck-index:build`, séparée de
  `playbook:derive` (parce que l'index dépend aussi de l'index général : le reconstruire doit recompiler tous les index
  sans redériver un Playbook), et un `make deck-index-check` qui recompile et rougit sur un diff — la forme de
  `make rules-check`, le test de non-régression de la classification que la note §6 (point 5) demande.
- **Ce que la décision en fera n'est pas E2** : aucune politique ne lit l'index du deck avant E3 ; le premier scénario
  scripté qui le lit (« *Charm* sous un deck d'attaque et un deck de contrôle, deux usages attendus ») est E3 avec les
  trois scénarios de `10-8-3` (⚖️ n°9 de E1, tranché). E2 teste l'index par **ses fichiers** : la compilation des 34
  Playbooks, un usage refusé pour une variable cachée, l'égalité recompilée.

<a id="grain"></a>
## Le grain proposé — trente-deux tasks, par vague

Un contrat ou un service par ligne (ADR 0167), numérotées dans leur vague ; les fiches s'écrivent **après** validation,
dans cet ordre. Les lettres rappellent le bloc.

| Vague | Task | Livrable | Bloc |
|---|---|---|---|
| V0 | — | rien à livrer : les ⚖️ ci-dessous se tranchent à la validation, en **un ADR** écrit par Fable | |
| V1 | 1.1 | les enums fermés de la classification : `EffectFamily`, `Cadence`, `Side`, `Speed` — chaque cas cite les effets ou les nœuds de l'AST qui le composent ; `unclassified` est un cas | A |
| V1 | 1.2 | `ResourceSource` — déclencheur, forme, durabilité, condition, restriction d'usage, chacun un enum fermé ou une valeur | A |
| V1 | 1.3 | `CardClassification` — la composition par carte (1.1, 1.2, puissance remplaçable, tag de champion) | A |
| V1 | 1.4 | `ClassificationVersion` — ce que §10 enregistre (⚖️ E2-2) | A |
| V1 | 1.5 | le contrat de la section `classification` de l'index général : schéma **1.2 → 1.3**, lecteur `InteractionIndex::classificationOf()`, un 1.2 reste lisible (⚖️ E2-1) | A |
| V1 | 1.6 | `PreconditionVariable` — le vocabulaire fermé des préconditions, chaque cas avec son origine et sa case d'information (⚖️ E2-4) | B |
| V1 | 1.7 | `Reservation` — le vecteur sur les dimensions du coût (⚖️ E2-5) | B |
| V1 | 1.8 | `Play.schema.json` + `Resources/Plays/README.md` | B |
| V1 | 1.9 | `Play` et ses parties (`PlayStep`, `Precondition`, `PlayStatus`, `PlayScope`, `PlayLink`, `NormalLine`, `Responses`, `DiscoveryContext`) + `InvalidPlay` | B |
| V1 | 1.10 | les trois Plays des familles de `08-6-4`, à la main, `common` / `candidate` (⚖️ E2-3) | B |
| V1 | 1.11 | `Playbook.schema.json` v2 : englobe la v1, retire `against`, déclare les données du deck | C |
| V1 | 1.12 | les objets valeur v2 de `DeckPlaybook` : `PlayReference` (id + version épinglée + rôle), `DeckValues` (chaque donnée de §5.2 avec son aveu) | C |
| V1 | 1.13 | `DeckIndex.schema.json` + ce qu'un `index.json` porte (versions, usages) | D |
| V1 | 1.14 | `DeckIndex`, `CardUsage`, `DeckIndexVersion` (version du Playbook × version de la classification) + `InvalidDeckIndex` | D |
| V2 | 2.1 | `ResourceSourceReader` — AST d'une carte → ses `ResourceSource` | A |
| V2 | 2.2 | `ReplaceablePowerReader` — `08-6-3`, depuis l'AST et le coût | A |
| V2 | 2.3 | `CardClassifier` — AST + dictionnaires → `CardClassification`, pur, une carte à la fois ; `unclassified` compté | A |
| V2 | 2.4 | `PlayReader` — JSON → `Play`, clef inconnue refusée avec son chemin, variable hors vocabulaire refusée | B |
| V2 | 2.5 | `PreconditionBoxChecker` — une précondition contre des `InformationBoxes` : lisible ou refusée avec son motif | B |
| V2 | 2.6 | `DeckPlaybookLoader` lit la v2 (et toujours la v1, fixture gardée) | C |
| V2 | 2.7 | `RiftboundPlaybookWriter` écrit la v2 avec les aveux de `DeckValues` | C |
| V2 | 2.8 | `UsageCompiler` — Playbook + classification + Plays → usages par carte, pur ; refus nommés (2.5) | D |
| V2 | 2.9 | `DeckIndexReader` — fichier → `DeckIndex`, versions vérifiées | D |
| V3 | 3.1 | `InteractionIndexBuilder` élargi : la section `classification` et sa version, schéma 1.3 | A |
| V3 | 3.2 | `PlayStore` — lit `Resources/Plays/`, filtre ce qui sert en partie (⚖️ E2-6) | B |
| V3 | 3.3 | `RiftboundPlaybookDeriver` écrit la v2 : références de Plays (aucune dérivée en E2, liste vide et dite), `DeckValues` en aveux | C |
| V3 | 3.4 | `DeckIndexCompiler` — pour un deck : Playbook + index général + magasin → `index.json`, et le retire quand le Playbook disparaît | D |
| V4 | 4.1 | `riftbound:index:build` publie la classification : compte par famille, `unclassified` listés | A |
| V4 | 4.2 | `riftbound:playbook:derive` écrit la v2 pour les 34 listes (⚖️ E2-8) ; `game:measure` identique graine par graine | C |
| V4 | 4.3 | `riftbound:deck-index:build` (`--deck`, `--dry-run`) + recette `make deck-index` (⚖️ E2-9) | D |
| V5 | 5.1 | `make deck-index-check` dans le garde d'avant-merge : recompile, rougit sur un diff | D |
| V5 | 5.2 | la mesure de clôture de E2 (A → D, avant/après), et le `js-e2e-full` de fin d'étape | |

Trente-deux tasks. Le nombre est une proposition, pas un engagement : une fiche qui se révèle double se coupe par insertion
(`2.4.1`), jamais par renumérotation.

<a id="arbitrages-e2"></a>
## ⚖️ à trancher, avec recommandation

Celui que la guideline pose à E2, puis ceux que ce découpage fait apparaître. Numérotés `E2-n` pour ne pas se confondre
avec les n°6 à n°11 de E1.

7. **Le nom et le découpage des services du plugin** (guideline §15, « étapes 1 à 3 », part de E2). Recommandation :
   la classification vit dans **`Ast/Index/`** avec le builder qu'elle élargit (elle se dérive de l'AST) ; le Play, son
   magasin et le compilateur dans **`Service/Playbook/`**, à côté du dériveur (hors partie, ils lisent des fichiers) ;
   les objets valeur que la décision lira un jour (`DeckIndex`, `CardUsage`, la v2 de `DeckPlaybook`) dans
   **`Game/Decision/Playbook/`**, où `DeckPlaybook` vit déjà — et le test de frontière de E1 (1.7) les couvre. Le nom
   `PlaybookHandler` de `variables.md` ne désigne rien en E2 : l'« interpréteur » est le **compilateur** (`DeckIndexCompiler`)
   plus le **lecteur** (`DeckIndexReader`) ; l'évaluateur et l'arbitre se nomment en E3.

- **E2-1 — Où vit la classification.** Recommandation : **dans `InteractionIndex.json`**, section `classification`,
  schéma **1.2 → 1.3**, un index 1.2 restant lisible (section vide, jamais une levée) — un seul index général, une seule
  version, c'est ce que §4 et §13 disent (« `InteractionIndex.json` en est une partie ; conserver et élargir »). Le fichier
  reste gitignoré et reconstruit : sa version (E2-2) le rend comparable sans le suivre. *Écarté* : un second fichier
  `CardClassification.json` (deux versions pour une même chaîne) ; suivre l'index dans git (1,7 Mo qui bougent à chaque
  passage du pipeline, le diff ne se relirait pas).
- **E2-2 — Ce qu'est « la version de classification ».** Recommandation : le couple **schéma de l'index × empreinte du
  contenu de la section** (`sha256` de `classification`, la forme de `derivedFrom.contentFingerprint` du Playbook) —
  deux classifications égales ont la même version, et un changement de dictionnaire ou d'AST se voit sans qu'on
  incrémente rien à la main. Exposée par `InteractionIndex::classificationVersion()`, **enregistrée nulle part en E2**
  (aucune décision ne la lit) ; E3 l'écrit dans `session_decisions.detail` avec la première politique qui lit l'index du
  deck. *Écarté* : un numéro manuel (oubliable) ; l'enregistrer dès E2 dans `deck_plan` (la version d'une donnée que la
  décision ne lit pas).
- **E2-3 — Les trois familles de `08-6-4` : des Plays en E2 ou en E5.** Recommandation : **en E2**, à la main, `common`,
  statut `candidate`, préconditions limitées au vocabulaire de E2 — la fiche `08-6-4` (validée) les nomme « premières
  graines du catalogue » qui « ouvrent le travail manuel de la première version », et sans un seul Play l'index du deck
  n'a rien à compiler ni rien à refuser. *Précision du 2026-11-08 (livraison de la 1.10)* : ces trois familles de **séquences** ne sont pas
  les trois familles de **plans adverses** de `06-4-3` §8 que la task D de E1 porte en `OpponentPlanFamily` (`battlefield_pressure`,
  `long_term_resources`, `delayed_combo`) — seule la pression sur un champ se recoupe ; les Plays des deux autres familles adverses
  restent à E5. Le magasin n'existait pas en E1 ; E2 le crée, c'est donc ici que les trois de `08-6-4` entrent. Leur contenu stratégique reste
  **minimal et dit** : une ligne normale, des tours clés, un horizon, une réservation — pas de réponses détaillées avant
  E3. *Écarté* : attendre E5 (D n'a rien à tester) ; dériver des Plays des chaînes v1 (une chaîne est un critère de
  mulligan, §13 : « le mulligan reste un critère du Playbook » — en faire un Play changerait son sens).
- **E2-4 — Le vocabulaire des préconditions : fermé en E2, étendu par insertion.** Recommandation : un enum
  `PreconditionVariable` dont chaque cas porte **origine** et **case d'information** (règles 2 et 3 de `variables.md`),
  réduit en E2 aux variables **observées** (publiques, deck, contexte) que `PublicFacts` et le Playbook savent servir ;
  les dérivées (pression, tempo, menace, objectif…) s'insèrent en E3 avec le service qui les calcule, chacune une task
  `1.N` puis la chaîne remontée (règle 7). Un Play qui nomme un cas absent est refusé à la lecture. *Écarté* : recopier
  tout le catalogue d'avance (des variables que personne ne calcule, donc invérifiables) ; des chaînes libres (le
  compilateur ne pourrait rien valider).
- **E2-5 — Les dimensions du vecteur de réservation.** Recommandation : les **quatre de §5.1**, `energy`, `power`,
  `cards`, `might`, enum fermé, extension par version + ADR (règle 3). Ce sont les dimensions du **coût** payé par une
  étape (`04-2-2`) ; les six dimensions de la **comparaison** de `08-6-2` (runes, cartes, tempo, flexibilité, engagement,
  développement perdu) sont une autre échelle, celle de E3, et ne se confondent pas avec la réservation. *Écarté* : un
  vecteur libre (deux Plays incomparables) ; les six de `08-6-2` (trois sont des lectures dérivées, pas des coûts
  réservables).
- **E2-6 — Où vit le magasin des Plays.** Recommandation : `src/Plugin/Riftbound/Resources/Plays/{id}.json`, suivis dans
  git, schéma dans `Resources/Schema/Play.schema.json`, un `README.md` — la discipline du ⚖️ n°8 de E1 pour les
  scénarios : une connaissance fermée, validée, relue par diff. Le `PlayStore` filtre ce qui sert en partie (§5.4) et
  rend **deux réponses distinctes** : « aucun Play référencé » et « aucun Play dans le magasin ». *Écarté* : la base de
  données (une donnée de conception, relue par diff et non par requête) ; un dossier par statut (le statut est un champ,
  le promouvoir ne doit pas déplacer un fichier).
- **E2-7 — Les données du deck de §5.2 en E2 : aveux ou valeurs.** Recommandation : **aveux**, toutes — le schéma v2 les
  déclare, le dériveur écrit `measure: none` et la phrase qui dit ce qui les fonderait (la forme de
  `archetype: underived`). `θ` et `ε` sont des frontières de bande sur des échelles que **E3** définit ; les classes
  d'importance supposent un archétype que `RiftboundArchetypePrior` refuse de fonder sur la majorité du corpus ; la
  priorité des dimensions « ne s'active que si les scénarios montrent qu'il est nécessaire » (`08-6-2` §8). Écrire un
  nombre à la main serait le seuil choisi que §5.2 et `PROJECT_GUIDELINES.md` interdisent. *Écarté* : ne pas les
  déclarer avant E3 (le schéma changerait de version deux fois) ; des valeurs « de conception » (la provenance `design`
  existe pour les poids d'IA, pas pour la règle de valeur du deck).
- **E2-8 — La v2 : tous les Playbooks maintenant, ou au fil de l'eau.** Recommandation : **les 34 maintenant**, en une
  task (4.2), 34 diffs relus — et la preuve que la v2 englobe la v1 est `game:measure` **identique graine par graine**,
  `deck_plan` lisant ces fichiers en partie. Un fichier v1 reste en fixture de test pour que « la relecture d'une v1
  reste exacte » ait un test. *Écarté* : migrer à la première dérivation v2 d'un deck (deux formats en vie sans date de
  fin) ; convertir sans redériver (le `contentFingerprint` mentirait).
- **E2-9 — La compilation de l'index du deck : où et quand.** Recommandation : une commande **séparée**,
  `riftbound:deck-index:build`, et un garde `make deck-index-check` dans le garde d'avant-merge (la forme de
  `rules-check` : recompile, rougit sur un diff). Séparée parce que l'index dépend de **deux** sources : reconstruire
  l'index général doit recompiler tous les index de deck sans redériver un Playbook (la cascade de la note §3). Câblée
  **après** `playbook:derive` dans la même recette `make`, et **pas** dans `make db` (un fichier, pas une table).
  *Écarté* : compiler dans `playbook:derive` (un changement de classification obligerait à redériver) ; compiler à la
  lecture en `var/` (une classification qui bouge en silence — écarté par la note §6, point 2).

<a id="hors-e2"></a>
## Ce qui n'est pas E2, nommé

- Toute lecture de l'index du deck ou de la classification **par une politique** (E3) ; l'enregistrement des versions
  dans `session_decisions.detail` (E3, avec la première politique qui lit).
- Les scénarios de `10-8-3` et *Charm* sous deux decks — le premier test « même carte, deux decks, deux usages » (E3,
  ⚖️ n°9 de E1) ; les positions de référence au-delà d'Utrecht (Q17, E3).
- La **dérivation** des Plays (le dériveur n'écrit aucune référence de Play en E2, la liste est vide et dite) ; la
  **découverte** et ses trois chemins, la promotion d'un candidat, la mémoire du deck (E5 ; la mémoire est « v1 vide »,
  `08-6-2` §8).
- Toute valeur de `θ`, `ε`, classes d'importance, priorité, rigidité, attitude, prior de plan (E3, E4) — E2 n'en écrit
  que l'aveu.
- La modification de l'AST, de `CardAst.schema.json` ou d'un dictionnaire : si une classification en demande une, c'est
  une task CardAst à part, cadrée par `docs/CARDAST.md`, pas une ligne de E2.
- La profondeur épistémique 2, le Bo3, la calibration par auto-jeu (hors v1, roadmap).

<a id="mesures-e2"></a>
## Ce que chaque task mesure

`make test` avant/après par suite (`core`, `cardast`, `deck`, `engine`), `make test-suites-check`, `make stan`,
`make cs-check`, `make docs-check` ; **`make ast-report` et `make effects-coverage` identiques** (A lit l'AST, ne le touche
pas) ; **`make deck-remeasure` sans dérive** (C lit l'analyse de deck, ne la change pas) ; `game:measure` Lux/Garen et
Azir/Viktor 30 graines, **identiques graine par graine sur toute l'étape** — la 4.2 (v2 des 34 Playbooks) est la task
qui pourrait les faire bouger, et ne le doit pas ; pour A : le compte par famille et le nombre d'`unclassified`, publiés
sans verdict ; pour D : 34 index compilés, 0 diff à la recompilation, au moins un usage **refusé** pour une variable
cachée dans un test. La **mesure de clôture** (5.2) rejoue tout contre le `main` d'avant la 1.1, comme la 3.4 et la 5.2
de E1.

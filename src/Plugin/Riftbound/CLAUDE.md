# Riftbound plugin

Riftbound est actuellement le seul plugin avec du contenu réel (voir `CLAUDE.md` racine,
section "What this is"). Sa structure actuelle (`Ast/`, `Game/`, `Analyzer/`, `Command/`,
`Entity/`, `Exception/`, `Kpi/`, `Resources/`, `Service/`, `document/`) ne suit pas encore la
structure cible générique décrite dans `.agent/plugin.md` (`Entity/`, `Rules/`, `AI/`,
`Analyzer/`, `GameNamePlugin.php` + interfaces `Core/Contract/*`) — ces interfaces
n'existent pas encore dans `src/Core`. Ne pas supposer qu'elles existent pour Riftbound.

`Service/` est découpé **par domaine**, un sous-dossier par domaine et le namespace qui
suit le chemin (`App\Plugin\Riftbound\Service\{Domaine}`) :

| Sous-dossier | Contenu |
|---|---|
| `Service/CardImport/` | Import du corpus de cartes et miroir des images (`riftbound:game:create`) |
| `Service/DeckImport/` | Lecture des listes de decks `Resources/Decks/*.txt` et résolution en `Deck`/`DeckCard` (`riftbound:decks:import`) |
| `Service/DeckAnalyse/` | KPI hypergéométriques, borne d'usage et lecture des artefacts CardAst (`document/deck-analyse/`) |

Un nouveau service va dans le domaine qu'il sert, pas à la racine de `Service/`. Les tests
miroitent ce découpage sous `tests/Plugin/Riftbound/Service/{Domaine}/`.

**L'import du règlement n'est pas là**, et c'est volontaire : il vit dans
`src/Core/Rule/Import/`. Le document Riftbound n'est pas écrit dans un format Riftbound —
le règlement Cyberpunk déclare dans son propre préambule reprendre celui-ci, donc le
parseur porte le nom du **format** (`NumberedMarkdownRulebookParser`) et sert les deux jeux.
Le laisser ici aurait obligé le plugin Cyberpunk à importer une classe d'un autre plugin,
la seule dépendance que `.agent/plugin.md` interdit. Ne subsiste côté Riftbound que
`Command/RiftboundImportRulesCommand` : quatre déclarations sur son propre document.

`Kpi/` est à part et volontairement hors de `Service/` : ce ne sont pas les services d'un
domaine métier mais les **familles de calcul** de l'analyse de deck, découpées par la
population qu'elles tirent (`DrawKpi` = main deck seul, `ResourceKpi` = main deck × rune
deck, `ComboKpi` = groupes de cartes, `BoardKpi` = unités et battlefields,
`PermissionKpi` = des permissions et aucune pile — tour adverse et Champion Legend,
`UsageBound` = pas une probabilité), avec un
`RiftboundAnalysisWindow` partagé qui porte l'unique définition de « cartes vues au tour T ».
`Service/DeckAnalyse/RiftboundDeckAnalyse` est le seul point qui les connaît toutes. Détail
et justification du découpage : `document/deck-analyse/README.md`, et `docs/DECK_ANALYSE.md`
pour la couche générique du Core.

## Chercher une règle

`document/RiftboundCoreRules_en_EN.md` fait 2 484 lignes et **n'est pas auto-chargé** (seuls
les 9 `.agent/*.md` le sont) : le lire en entier n'a aucune raison d'être. `document/RULES_INDEX.md`
donne les plages par sujet, les 45 sections et les **25 mots-clés (800–829)** avec leur ligne
— cette dernière table est la plus utile, les mots-clés vivant tous sous un unique titre
`#### 800. Keywords` invisible à la navigation.

Deux accès, selon ce qu'on sait :

- **numéro connu** → `grep -nE "^431\.2" document/RiftboundCoreRules_en_EN.md`. L'ancrage `^`
  compte : sans lui, `431.` remonte 23 lignes dont les renvois « _See_ rule 431 » ;
- **sujet ou mot-clé** → la ligne dans `RULES_INDEX.md`, puis `sed -n 'DÉBUT,FINp'`.

L'index est **dérivé mécaniquement** — le régénérer (one-liner en fin de fichier) après toute
mise à jour du règlement plutôt que corriger les numéros de ligne à la main.

Un troisième accès existe désormais, mais **pas pour cette session de travail** : le même
document est chargé en base par `riftbound:rules:import` (2 381 entrées, 201 renvois résolus
dans les deux sens) et servi par `/rules` et `/api/rules/riftbound/{index}`. C'est l'accès
de l'application et de son lecteur, pas le tien : `grep` sur le fichier reste plus rapide
qu'une requête, et surtout le document reste la source — la base en est une projection,
reconstruite à chaque import. Ne jamais corriger une règle en base ; corriger le document.

Ce que la base sait et que le document ne dit pas : **qui cite une règle donnée**. Les 201
renvois `_See_ **_rule NNN_**` sont extraits dans les deux sens, donc
`/api/rules/riftbound/349` répond aussi « ces 20 règles dépendent de celle-ci » — la question
qu'un PDF de règlement ne sait pas poser.

Pour le travail sur le pipeline CardAst (l'essentiel de l'activité actuelle sur ce
plugin), les références faisant autorité sont :
- la section "CardAst pipeline architecture" du `CLAUDE.md` racine
- `docs/CARDAST.md` — le point d'entrée : comment mesurer l'état (les trois rapports + le
  journal de run), la discipline de debug, et les chantiers restants
- `docs/CLAUDE_CODE_HANDOFF.md` — annexe historique : le « pourquoi » des branches de
  grammaire, carte par carte, et les trous laissés ouverts

Ne pas dupliquer le contenu du handoff ici : ce fichier reste la source du détail
architectural, le handoff reste la source de l'état/session.

## CardAst pipeline architecture (the active area of work)

```
Resources/Cards/cards.json (raw)
        │  app:riftbound:cards:normalize
        ▼
Resources/Cards/cards.normalized.json
        │  riftbound:ast:generate
        ▼
Resources/Knowledge/CardAst/{cardId}.json   (validated against CardAst.schema.json)
```

Pipeline stages, in order, under `src/Plugin/Riftbound/Ast/`:

```
Lexing/        Lexer, LexicalToken, LexiconIndex, SymbolIndex
               → tokenizes card text against the closed Lexicon/Symbol dictionaries
Segmentation/  AbilitySegmenter, AbilityGrouper
               → splits card text into abilities/segments using JSON dictionaries
Grammar/       ~28 classes, one parser per ability "shape"
```

Key classes in `Ast/Grammar/`:
- `AbilityShapeClassifier` — decides Static/Triggered/Activated/Replacement/SpellEffect
- `AstAssembler` — final orchestrator; assembles the per-card AST and owns
  `SCHEMA_VERSION`, which **must** stay in sync with `Resources/Schema/CardAst.schema.json`'s
  `schemaVersion` (these have drifted before — always bump both together)
- `TargetPhraseParser` — the most-reused parser (subjects, targets, zone/type/controller
  filters); when a new text pattern fails to resolve, check here first
- `StaticAbilityParser`, `TriggerClauseParser`, `SequenceEffectParser`,
  `EffectWrapperParser`, `ActionEffectParser`, `CostClauseParser`,
  `PlayCostAbilityParser`, `InEffectConditionParser`, etc. — one parser per grammatical form

Entry points: `Command/GenerateCardAstCommand.php` wires all ~20 parser objects by hand
(no DI/service.yaml) so the pipeline is portable — deliberately not autowired.
`Command/RiftboundReportUnresolvedNodesCommand.php` is the diagnostic/regression tool.

`Resources/Schema/CardAst.schema.json` is the versioned output contract. Every node kind
change requires grepping for all PHP construction sites of that node (`'kind' => '...'`)
to keep them in sync, or existing outputs silently become schema-invalid.
`Resources/Knowledge/*.json` (`Lexicon`, `KeywordDictionary`, `TagDictionary`,
`EffectDictionary`, `EventDictionary`) are the closed vocabularies — a new game concept
must extend a dictionary, never be absorbed as a parser special-case.
`Resources/Knowledge/CardAst/*.json` is generated output, not hand-edited — and **not
tracked in git** (gitignored since the corpus reached 100% resolution). A fresh clone has
none of it: run `php bin/console riftbound:ast:generate` before anything that reads those
artifacts. The two tests that do (`CardAstSchemaContractTest`,
`RiftboundRecursionProfilerTest`) skip explicitly rather than fail when the directory is
empty, so a green test run on a fresh clone does **not** mean those guards ran.

### Debugging discipline for this pipeline (see handoff doc §4-§5 for full detail)

- Never guess how a token canonicalizes — verify it (small scratch script instantiating
  `Lexer`+`LexiconIndex`+`SymbolIndex`, never hand-reasoned). Two different words can
  canonicalize to the *same* token, creating ambiguity the code must resolve explicitly.
- Always test against the exact card text from the real corpus JSON, never a retyped
  paraphrase, and always run the real PHP command — never predict parser behavior by
  reading code.
- A card resolving with zero diagnostics doesn't mean it's *correct* — a generic code
  path can produce a structurally valid but semantically wrong result (lost info in
  `_unparsedContext`, wrong default). Inspect the generated JSON itself.
- Measure the whole-corpus diff before/after any change (`--show-diagnostics` with no
  `--card-id`, plus `make ast-report`), not just the targeted card — fixes touching a
  shared canonical token have caused silent regressions on unrelated cards more than once.
  `report-unresolved` is at zero on the **Rules Text** and stays there, so it only proves nothing
  broke; `report-unparsed` is the one that moves and shows whether the change gained
  anything; `report-gaps` is the one that catches what leaves **no trace in the artifact** —
  an antecedent nothing resolved, a corpus id generated twice, and every clause a parser
  consumes on purpose without representing it. That last category only reports for the
  branches wired to `AstDiscardJournal` (`Ast/Diagnostics/`): **if you add a branch that
  consumes and stores nothing, record it there**, or the loss goes invisible again — the
  bare `here` skip turned out to cost 77 cards once instrumented, and was fixed the same
  day. Artifacts are gitignored, so
  take the baseline by copying the directory before regenerating — there is no `git diff`
  to fall back on.
- **An artifact has TWO ability lists since schema 2.151** (2026-08-17): `abilities` for
  `rules.text`, and `effectTextAbilities` for the Effect Text (rule 136), whose abilities belong
  to the card the bearer is *Attached* to (136.2.c) and are inactive otherwise (136.2.b). Same
  grammar, same vocabulary, two destinations — concatenating them would make `Eye of the Herald`'s
  "When I move" read as the gear's own Move. Two things follow, and both have already bitten:
  every `DiagnosticNode` carries a `section` (an `abilityIndex` alone stopped being an address),
  and **a reader that names `abilities` sees only half the card**. `InteractionIndexBuilder` and
  `ChainLink` walk the artifact from its root and were free; `ChainCeiling` and `ChainYield` name
  the list and had to be repaired in the same commit. The engine (`RiftboundEffectCompiler`,
  `RiftboundCardAstReader`) reads `abilities` **on purpose** and a test holds it there.
- **When you diff the corpus, canonicalise the binding ids first.** `binding_N` /
  `cost_binding_N` come from a counter global to a whole run (`PlayCostAbilityParser` says so),
  so anything that parses one extra node renumbers every card after it. Task-20 measured 249
  artifacts differing by nothing else — noise that would have hidden the 31 real changes.
- `NoopJsonSchemaValidator` (`src/Core/Validation/`) means there is currently **no real
  JSON Schema validation wired into the pipeline** — the corpus-wide diagnostics diff is
  the only safety net.

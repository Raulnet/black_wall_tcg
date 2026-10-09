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
| `Service/RuleImport/` | `RiftboundRulebookParser` — la grammaire du règlement de CE jeu (`riftbound:rules:import`) |

Un nouveau service va dans le domaine qu'il sert, pas à la racine de `Service/`. Les tests
miroitent ce découpage sous `tests/Plugin/Riftbound/Service/{Domaine}/`.

**Le parseur du règlement est ICI, le CONTRAT est au Core** : `Service/RuleImport/
RiftboundRulebookParser` lit `document/RiftboundCoreRules_en_EN.md` et n'est le parseur
d'aucun autre jeu, la forme que `MagicRulebookParser` avait déjà dans son plugin. Le Core
garde `RulebookParserInterface`, `RulebookImporter` et `AbstractImportRulesCommand`, qui ne
nomment aucun jeu ; `Command/RiftboundImportRulesCommand` reste quatre déclarations sur son
propre document, et injecte le parseur par son nom. Il a vécu dans `src/Core/Rule/Import/`
sous un nom de format jusqu'au 2026-09-13, pour qu'un second jeu le réemploie — la dépendance
que l'[ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)
écarte : un plugin ne partage aucun outil avec un autre, seul le Core partage, par ses
interfaces.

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

`document/RiftboundCoreRules_en_EN.md` (révision 2026-10-09) fait 5 075 lignes et **n'est pas auto-chargé** (seuls
les douze `.agent/*.md` le sont) : le lire en entier n'a aucune raison d'être.
`document/RULES_INDEX.md` en donne les **224 entrées** en cinq tables — 28 mots-clés (800–832), 20 sous-titres sans
gras, 138 concepts nommés et 38 sections ; la table des actions de jeu est **vide** depuis que les sept sous-sections
des 400 ne sont plus des titres ([task-216 `#sept-sections`](../../../docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#sept-sections)) —,
chacune avec son **numéro** et une phrase du document plutôt qu'un numéro de ligne.

Deux accès finissent sur le même `grep`, et **c'est le chemin normal** :

- **numéro connu** → `grep -nE "^431\.2" document/RiftboundCoreRules_en_EN.md`. L'ancrage `^`
  compte : sans lui, `431.` remonte 23 lignes dont les renvois « _See_ rule 431 » ;
- **sujet ou mot-clé** → l'index donne le **numéro**, puis `grep -nE "^NNN\."` sur le document,
  qui rend la règle **et toutes ses sous-règles**.

**Un TROISIÈME accès depuis le 2026-08-29 (task-45, ⚖️ n°1 rouvert) — `Read` d'un CHAPITRE.**
`document/sections/` porte les **38 sections**, une par fichier, nommées `{numéro}-{titre}.md` :

```
Read document/sections/701-buffs.md             # un chapitre court, d'un coup
Read document/sections/800-keywords.md          # les 25 mots-clés, d'un coup
ls   document/sections/                         # la table des matières, gratuite
```

Il ne **remplace** pas les deux premiers, et l'ordre compte : le `grep` par numéro reste le
premier accès parce qu'il rend **une** règle. Ce troisième sert deux cas que les deux autres ne
couvrent pas — on connaît le **chapitre** sans connaître le numéro, ou on veut lire une famille
entière plutôt qu'une ligne.

**Sa vraie raison est un COÛT, et il est mesuré** : le règlement entier vaut **~98 500 tokens**
(394 291 octets), un fichier de section **~750 en médiane** — 24 des 38 tiennent sous 1 000, et
le plus gros (`360-abilities.md`, 1 885 lignes, qui porte aussi les Game Actions, le Movement, le Combat, le Scoring,
les Layers et les Modes of Play) plafonne à ~40 000. Un `Read` accidentel du
document est donc **borné par la structure** au lieu de l'être par une consigne, ce qu'aucun
`grep` ne sait faire.

**C'est un DÉRIVÉ, jamais une seconde source.** Les fichiers sont le document **verbatim** — le
découpage choisit un intervalle de lignes et n'en réécrit aucune, donc `grep -nE "^431\."` y est
aussi juste que sur le document. Le règlement reste le fichier unique que `rules:import` lit, et
`make rules-check` refuse un fichier de section périmé **ou en trop**. Ne jamais éditer l'un
d'eux : `make rules-index` les réécrit.

**Il n'y a plus de `sed -n 'DÉBUT,FINp'` sur le règlement**, et ce n'est pas une préférence de
style : l'index s'ancrait sur des numéros de LIGNE jusqu'au 2026-08-26 (task-45), donc une
ligne ajoutée en tête du document en décalait trois cents d'un coup — et `sed` rendait toujours
du texte, c'est-à-dire la mauvaise règle **sans aucun signal**. Un numéro de règle ne se périme
pas, et `--check` rougit quand l'index cesse de correspondre.

L'index, les sections et le recensement sont **dérivés mécaniquement** et ne se corrigent pas à
la main : `make rules-index` régénère les trois, `make rules-check` pose ses **cinq** gardes
(l'index correspond encore, les sections aussi — contenu **et** aucun fichier en trop —, le
recensement correspond au dépôt, le document est une règle par ligne, et les 99 tests de
l'outillage). Les deux tournent sur l'hôte — Python 3 standard, aucune base, aucun conteneur.

### Trois conventions de nommage, pas une

Le règlement vient d'un PDF produit hors de ce projet, et il nomme ses concepts de **trois
façons** que rien ne signale. N'en connaître qu'une fait rater le reste **en silence**, ce qui
est la seule façon dont une recherche dans ce document se trompe :

| Convention | Exemple | Table de l'index |
|---|---|---|
| Titre Markdown | `#### 469. Scoring` | Sections |
| Nom en gras | `432. **Burn Out**` | Actions, Mots-clés, Concepts |
| **Titre nu, sans gras ni `#`** | `363. Passive Abilities` | Sous-titres sans gras |

Deux pièges vérifiés sur ce document, et tenus par un test (`tools/rules/riftbound/test_index_rulebook.py`) :

- **la troisième convention est invisible aux deux motifs habituels.** `363. Passive Abilities`
  — la cinquième forme de capacité qu'implémente `Ast/Grammar/AbilityShapeClassifier` — n'est ni
  un titre ni en gras ; idem `165. Rune Pools`, où vit la règle 167 (le Rune Pool se vide au
  *début* de la Main Phase, ce qui autorise le flottement d'énergie) ;
- **un nom peut contenir autre chose que des lettres.** Un motif `[A-Za-z ]+` rate
  `819. **Quick-Draw**` à cause du trait d'union — un mot-clé réel, porté par six cartes du
  corpus. Le générateur lit `[^*]+` pour cette raison exacte.

**Aucune curation, et c'est une décision.** Une version antérieure de l'index ne gardait que les
actions et les mots-clés en jugeant le reste « du bruit » : ce tri écartait `164. Basic Runes`
(l'ancrage du KPI 10 de l'analyse de deck) et toute la taxonomie des capacités. Le critère est
mécanique — **si une règle porte un nom, elle est dans l'index**. Le prix en est quelques entrées
qui sont des phrases ouvrant sur un terme en gras (`143. **Units** have multiple…`) : une ligne
de trop, contre le silence de l'inverse.

**Contrôle croisé avec les dictionnaires — c'est un TEST depuis la task-47.**
`Resources/Knowledge/*.json` sont les vocabulaires fermés du pipeline : tout mot-clé du règlement
doit s'y retrouver, et toute entrée du dictionnaire doit s'ancrer dans une règle. Un écart signale
soit un trou d'index, soit un vocabulaire inventé — les deux méritent d'être vus, et c'est ce
contrôle qui a rattrapé `Quick-Draw`. `KeywordDictionary.json` porte **26 entrées pour 25
mots-clés** : `mighty` s'y ajoute légitimement (règle 707, une *description* et non un mot-clé du
glossaire).

Tant qu'il restait une phrase, il ne se refaisait que le jour où quelqu'un y pensait.
`tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` le tient désormais dans les deux
sens — les 25 mots-clés de `805`-`829`, les 34 têtes nommées de `408`-`444` (dont trois sont
**nommées comme non exécutées**, avec leur motif : la 409 est le titre de la famille, la 412 dit
*qui* accomplit une action, et la 445 est une étape du Process of Play), et chaque numéro cité par
une entrée. **Il rougira le jour où un Set ajoute un mot-clé, et c'est son rôle** :
`riftbound:keywords:discover` dit ce que le **corpus imprime**, ce test dit ce que le **règlement
nomme**, et une mécanique peut être définie par les règles avant qu'une carte ne la porte.

**Et un TROISIÈME garde d'entrée depuis la task-78** — `riftbound:keywords:long-forms`
(`make keywords-long-forms`), le jumeau de `keywords:discover` : il cherche les cartes qui
écrivent la **définition** d'un mot-clef sans porter le mot-clef. `discover` dit ce qu'un set
apporte de **neuf**, celui-ci ce qu'un set **rebaptise**, et le test du règlement dit ce que le
règlement **nomme** — trois questions, trois commandes. Un texte qui égale la définition d'un
mot-clef **est** ce mot-clef et la grammaire le normalise
([ADR 0047](../../../docs/adr/0047-la-definition-lemporte-sur-la-forme.md)) : trois formes au
corpus aujourd'hui — `[Burn N]` (441.1), `[Predict N]` (437.1), `[Backline]` (826.3) —, six
artefacts, et le nœud produit est celui du mot-clef **par le même code**. Détail :
`docs/CARDAST.md#les-gardes-dentree`.

**Ce qu'il ne prétend PAS faire est écrit avec lui** : vérifier qu'un numéro cité parle bien de ce
que l'entrée dit. `document/deck-analyse/roadmap.md#etape-12-citations` a trouvé six citations
fausses en **lisant** les règles, et aucune n'aurait été vue — 450, 442.2, 451-455 et 187 existent
tous. Le test tient l'ossature ; la justesse se vérifie à la lecture.

**Et le dépôt sait enfin QUI CITE QUOI** (task-47) : `docs/rules-citations.md` est un fichier
**dérivé et suivi** qui recense chaque numéro de règle cité par `src/Plugin/Riftbound/`,
`.agent/`, `docs/`, les tests et les dictionnaires — **15 695 citations sur 1 141 règles**,
réparties en trois natures qui n'appellent pas le même travail (structurelle, documentaire,
historique). Il se régénère par `make rules-index` et se vérifie par `make rules-check`.
C'est lui qui répond à « *la 432 a bougé, qu'est-ce que ça touche ?* », et c'est aussi lui qui a
mesuré que **94 citations pointent vers un numéro que le règlement ne porte pas** — une révision
antérieure que les docblocks de `Ast/Grammar/` ont gardée. Détail et grammaire :
`tools/rules/riftbound/README.md#qui-cite-quoi`.

Un troisième accès existe désormais, mais **pas pour cette session de travail** : le même
document est chargé en base par `riftbound:rules:import` (2 494 entrées, 211 renvois résolus
dans les deux sens, 1 cassé : 133.7.b cite 103.2.d, un défaut du document officiel) et servi par `/rules` et `/api/rules/riftbound/{index}`. C'est l'accès
de l'application et de son lecteur, pas le tien : `grep` sur le fichier reste plus rapide
qu'une requête, et surtout le document reste la source — la base en est une projection,
reconstruite à chaque import. Ne jamais corriger une règle en base ; corriger le document.

Ce que la base sait et que le document ne dit pas : **qui cite une règle donnée**. Les 201
renvois `_See_ **_rule NNN_**` sont extraits dans les deux sens, donc
`/api/rules/riftbound/349` répond aussi « ces 20 règles dépendent de celle-ci » — la question
qu'un PDF de règlement ne sait pas poser.

## État du moteur — par ancre, jamais entier

La doctrine du moteur de partie Riftbound — ce qu'il fait aujourd'hui, ce qu'il refuse et ce que
chaque refus attend — vit dans **`.agent/moteur/`, un fichier par mécanique** (vingt fichiers de 7 à
16 Ko), et **n'est `@`-importée par personne** ([ADR 0076](../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)).
`.agent/moteur.md` à la racine n'en garde que la doctrine COMMUNE à tout jeu, sans un numéro de
règle, et renvoie ici pour chaque principe.

**Le point d'entrée est `.agent/MOTEUR_INDEX.md`** : une ligne par ancre `<a id>` et par titre
`###`, le fichier qui la porte, ce que la section annonce et les numéros de règle cités dans son
bloc. C'est le `RULES_INDEX.md` du moteur, et il se cherche de la même façon :

```
grep -rn '<a id="le-total-cost"' .agent/moteur/        # ancre connue → fichier et ligne
grep -n '356.4' .agent/MOTEUR_INDEX.md                 # numéro de règle → les sections qui le citent
sed -n 'DÉBUT,FINp' .agent/moteur/15-rune-pool-et-total-cost.md   # la section seule
```

**Trois interdits, et chacun a un coût mesuré** :

- **jamais un `Read` du répertoire entier** : les vingt fichiers pèsent ~59 000 tokens ensemble, un
  fichier ~2 900 en moyenne — la section d'une ancre bien moins ;
- **jamais un `@`-import** de `.agent/moteur/` ni de l'index, depuis ce fichier ou un autre : toute
  task moteur travaille dans ce répertoire, donc l'importer rechargerait à chaque session ce que
  l'ADR 0076 a sorti du contexte ;
- **jamais une édition de `MOTEUR_INDEX.md`** : il est DÉRIVÉ. `make moteur-index GAME=riftbound`
  le régénère, `make moteur-check GAME=riftbound` rougit quand il ne correspond plus aux fichiers.

**Une section nouvelle s'écrit dans le fichier de SA mécanique**, avec son ancre, puis
`make moteur-index GAME=riftbound`. Un renvoi se fait par ancre nommée
(`.agent/moteur/NN-*.md#ancre`), jamais par numéro de ligne ; `make check-anchors` le vérifie. Les
deux autres fichiers Riftbound de ce répertoire — `plateau.md`, `plan-de-deck.md` — et les blocs
Riftbound de `routing.md` et `database.md` suivent la même règle.

## Mettre à jour le règlement

Un nouveau Set apporte un nouveau PDF. Le risque n'est **pas** la conversion, c'est la
**renumérotation** : ce dépôt cite des centaines de numéros dans les docblocks, les `.agent/*.md`
et les dossiers de task, et une révision qui décale `432 → 433` rend chaque citation fausse **sans
qu'une ligne ne plante**. Les sept étapes ci-dessous existent pour rendre ça visible **avant**
l'import.

**Le nouveau document ne remplace JAMAIS l'ancien `.md` avant l'étape 4** : le diff a besoin des
deux, et `make rules-convert` refuse d'écrire dans `document/` pour cette raison.

| # | Étape | Commande | Vert quand |
|---|---|---|---|
| 1 | **Déposer** | *(à la main)* le `.md` viendra en 6 ; le **PDF n'entre pas dans git** — noter le lien vers la source officielle dans le message de commit | le lien est écrit |
| 2 | **Convertir** | `make rules-convert PDF=chemin/vers.pdf` | « Forme OK » — les 5 sous-étapes sont passées |
| 3 | **Contrôles de forme** | **rien à taper** — l'étape 2 les a faits (voir ci-dessous) | « Forme OK » |
| 4 | **Diff** | `make rules-diff NEW=var/rules-convert/candidate.md > docs/rules-diff-AAAA-MM-JJ.md` | **lu**, pas vert : `added`/`removed`/**décalés** sont le résultat |
| 5 | **Impact** | `make rules-impact NEW=var/rules-convert/candidate.md DATE=AAAA-MM-JJ SET=Nom` | la liste des citations touchées est **traitée**, pas seulement produite |
| 6 | **Installer** | déplacer le candidat vers `document/`, puis `make rules-index` | l'index **et le recensement** se régénèrent sans une ligne à la main |
| 7 | **Importer et committer** | `riftbound:rules:import --dry-run`, puis `make db` et `make rules-check` | « N renvois résolus, **0 cassé** », la révision attendue, et `rules-check` vert |

**L'étape 2 est la seule à entrer dans un conteneur** (`node`, pour lire le PDF) ; les six autres
tournent sur l'hôte. Ce qu'elle fait, ce qu'elle refuse et les **six artefacts mesurés** d'une
reconversion sont dans `tools/rules/riftbound/README.md`.

**⚠️ L'ÉTAPE 3 N'A RIEN À TAPER, et la première rédaction de ce runbook s'y est trompée** — trouvé
en le rejouant, le 2026-08-27. Elle disait « *sur un `.md` reçu autrement :
`make rules-check RULEBOOK=candidat.md`* », et cette commande **échoue** sur un candidat : ses trois
gardes ne posent pas la même question, et une seule des trois porte sur un document.

| Garde de `rules-check` | Sur quoi il porte | Sur un candidat |
|---|---|---|
| `normalize --check` | **le document** — une règle = une ligne | déjà fait par l'étape 2 |
| `index-rulebook --check` | le **couple** index suivi ↔ règlement suivi | **rouge**, et c'est correct : l'index de `document/` ne décrit pas un fichier de `var/` |
| `cite-rulebook --check` | le **couple** recensement suivi ↔ dépôt | **rouge** pour la même raison, et c'est le garde qui doit rester vert APRÈS l'étape 6 |
| `unittest` | l'outillage | sans rapport avec le candidat |

`rules-check` répond donc à « *le dépôt est-il cohérent avec lui-même ?* », jamais à « *ce candidat
est-il en forme ?* » — d'où son déplacement à l'étape **7**, une fois le document installé et
l'index régénéré. Les deux contrôles qui portent réellement sur un candidat sont **dans**
`rules-convert` (`normalize --check`, `index-rulebook --strict`), et c'est ce qui rend l'étape 3
vide plutôt que facultative.

**L'étape 4 ne se « valide » pas, elle se LIT.** Un `added` est une règle nouvelle — donc une task,
tarifée par `effects:coverage` comme les 44 précédentes. Un **bloc décalé** est le cas dangereux :
il dit qu'un numéro a changé de sens, et c'est lui qui rend l'étape 5 obligatoire.

### L'étape 5 en détail — et la seule règle qui la rende utile

Elle écrit **`docs/rules-impact-AAAA-MM-JJ.md`**, le croisement du diff (étape 4) et de
`docs/rules-citations.md` (le recensement, régénéré par `make rules-index`). Elle ne juge pas :
elle garantit que rien ne manque. Cinq sections, et chacune produit un travail **différent** :

| Section | Ce qu'elle porte | Ce qu'on en fait |
|---|---|---|
| 1 — décalages | le `sed` des citations **documentaires**, couples exacts, **non appliqué** | on le relit, on l'applique, on committe à part — « *renumérotation NNN–MMM (Set X)* » |
| 1 bis — le structurel du bloc | les mêmes numéros dans un `match`, un enum, un dictionnaire | **jamais par `sed`** : ce que le code en fait se relit |
| 2 — textes réécrits | les règles dont le TEXTE change et que le code cite | une ligne dans la task d'accompagnement du Set |
| 3 — historique | les `docs/tasks/` touchés | une **note datée** en tête ; le texte de la task ne bouge pas |
| 4 — retraits | les règles disparues et encore citées | le seul cas où `make rules-check` rougira tout seul |

**⚠️ AUCUN IMPORT EN BASE AVANT QUE LE RAPPORT SOIT TRAITÉ**, et « traité » a une définition
vérifiable : **chaque ligne est cochée, renumérotée, ou ouverte en task**. Produire le rapport ne
suffit pas. Importer d'abord ferait servir par `/rules` une numérotation que le code cite encore à
l'ancienne, sans qu'aucun test ne rougisse — c'est exactement le silence que tout ce runbook
existe pour empêcher. **L'étape 7 vient donc après l'étape 5, jamais avant.**

**`DATE` est obligatoire** et n'a pas de valeur implicite : le rapport est destiné à être suivi, et
un `date.today()` ferait qu'un même rejeu produise deux fichiers à deux jours d'écart.

**Le chemin a été REJOUÉ À BLANC** (task-47) sur un règlement synthétique portant les quatre gestes
d'un Set — une règle insérée, un bloc décalé, un texte réécrit, une règle retirée. Le rejeu est
reproductible et il est un **test** : `tools/rules/riftbound/test_impact_rulebook.py`. Ce qu'il a mesuré est
dans `tools/rules/riftbound/README.md#le-rejeu-a-blanc`.

**Ce qui reste manuel, et c'est nommé** : déplacer le candidat de `var/` vers `document/`
(étape 6). Aucune commande ne le fait, parce qu'aucune commande ne sait si le diff a été lu — et
`make rules-convert` **refuse** explicitement d'écrire là.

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
- **Two fields of schema 2.153 are AVOWALS, not descriptions** (2026-09-03): `TargetNode
  .unrecordedRestriction` (9 cards) says the clause qualifying a `choose` object (355.5) was seen and
  not recorded, and `ChoiceEffectNode.modeRestriction: unrecorded` (5) says the same of the clause
  restricting *which* mode may be taken (355.3). Neither is a named field, and the second one
  deliberately so: the five cards carry TWO idioms of different scope (per TURN, per spell
  repetition), so naming one would assert the other falsely. The engine refuses both by name
  (`choose:unrecorded_restriction`, `choice:restriction:unrecorded`) rather than guessing.
- **When you diff the corpus, canonicalise the binding ids first.** `binding_N` /
  `cost_binding_N` come from a counter global to a whole run (`PlayCostAbilityParser` says so),
  so anything that parses one extra node renumbers every card after it. Task-20 measured 249
  artifacts differing by nothing else — noise that would have hidden the 31 real changes.
- `NoopJsonSchemaValidator` (`src/Core/Validation/`) means there is currently **no real
  JSON Schema validation wired into the pipeline** — the corpus-wide diagnostics diff is
  the only safety net.

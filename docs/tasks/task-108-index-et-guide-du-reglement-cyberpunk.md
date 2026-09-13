# Task 108 — l'index et le guide de recherche du règlement Cyberpunk TCG : un générateur pour le format des Comprehensive Rules (micro-task d'outillage)

**Cadrée le 2026-09-13 (demande Raulnet, le jour même), RECADRÉE le même jour par
[ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) — micro-task, affectée à
OPUS** (`opus-moteur`, effort medium, en worktree, un seul agent, une commande à la fois ; **en file
au merge de la 105, avant la 106**). **Les quatre ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-13 (options A, les
recommandations).** Zéro `src/Plugin/Riftbound/`, zéro `src/Core/`, zéro JS/CSS, aucun
schéma, aucune base : c'est de l'**outillage du règlement** (Python 3 standard, sur l'hôte) et de
la documentation de plugin. Discipline de contexte : commandes groupées, les tests de l'outillage
pour reboucler, `make rules-check` avant chaque commit.

**LA RÈGLE QUI GOUVERNE CE CADRAGE, posée par Raulnet en le lisant** (ADR 0064) : CyberpunkTCG est
un **autre plugin** — nouvelles règles, nouvel AST, nouveau moteur — et **les outils de Riftbound ne
lui sont pas compatibles**. Ce qui se partage vit au Core, par une interface ; ici l'interface est
le **contrat `make … GAME=…`**, et rien d'autre. Le premier cadrage proposait un script « frère »
important celui de Riftbound sous des cibles communes : c'est la dérive que l'ADR nomme, et la
même que `tools/rules/*.py` porte déjà sous un nom générique.

## Le fait

Raulnet a déposé le règlement officiel de Cyberpunk TCG sous
`src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md` (renommé le 2026-09-13 depuis
`Official Site _ Cyberpunk TCG_EN_2026.md`, contenu inchangé — les Comprehensive Rules,
« SEP 1, 2026 », 1 005 lignes) et demande **ce que Riftbound a** : un `document/RULES_INDEX.md` et
un `CLAUDE.md` à la racine du plugin — les trois fichiers que le `CLAUDE.md` racine exige d'un jeu
(« *Adding a game means adding the same three files under its own `src/Plugin/{Game}/`* »).

**Aucun outil du dépôt ne sait le lire, et c'est mesuré** (2026-09-13, sur l'hôte) :

| Outil | Sur ce document | Pourquoi |
|---|---|---|
| `index-rulebook.py` | **0 entrée**, 34 lignes | sa grammaire est `^(#+) (\d+)\. Titre` et `^(\d+(\.[0-9a-z]+)*)\. texte` — un numéro suivi d'un POINT ; ici `## 01 GAME OVERVIEW` et `1.4.1 The Official…` (numéro suivi d'une ESPACE) |
| `split-rulebook.py` | **0 section** | il importe la même grammaire de titres |
| `diff-rulebook.py` | — | même `RULE`, même point requis (`diff-rulebook.py:109`) — `make rules-diff` ne comparera pas deux révisions de ce document |
| `normalize-rulebook.py` | — | « une règle = une ligne » n'est pas la forme de ce document : ses `EXAMPLE:` tiennent sur trois lignes, entre deux règles |
| `NumberedMarkdownRulebookParser` (PHP) | 0 règle, 560 retirées | c'est le motif du débranchement de `cyberpunk:rules:import` (`make db`, décision Raulnet 2026-09-04) — **inchangé par cette task** |

Un index **se dérive, il ne s'écrit pas à la main** — c'est ce qui permet à `make rules-check` de
rougir quand l'index cesse de correspondre au document (`Makefile`, « *L'index est DÉRIVÉ* »). Écrire
un `RULES_INDEX.md` à la main serait le fichier suivi qui ment le jour où le document bouge. Ce que
la demande exige est donc **un générateur à ce plugin, pour son format** — et pas un outil de
Riftbound rendu compatible (ADR 0064). Que les cinq lignes du tableau ci-dessus soient rouges n'est
pas un manque à combler : c'est la frontière entre deux plugins, lue du bon côté.

## Le document, mesuré (2026-09-13)

| Ce qu'il porte | Compte | Forme |
|---|---|---|
| révision | 1 | `## SEP 1, 2026` (ligne 3), **aucun** `Last Updated:` |
| chapitres | **11** | `## 01 GAME OVERVIEW` … `## 11 TERMS` — le numéro du chapitre EST le premier segment des règles qu'il porte (`1.10` vit dans `01`) |
| sous-titres | **95** | `#####` ×85 et `####` ×10 (chapitre 05, `#### 5.4 HAND`) ; **55 numérotés** (`##### 3.9 NAME`), **40 nus** (`##### WIN CONDITIONS`, `##### GENERAL TERMS`) |
| règles numérotées | **603** | `N.N[.N…]`, profondeur 2 à 6 (`1.7.2.1`), **0 doublon** |
| prose | 39 lignes | `EXAMPLE:` (parfois sur trois lignes), `TIP:`, une formule (`X = (P / 10) + 1)`), cinq « *As an action during your Main phase…* » sans numéro sous 8.13 |
| renvois | ~60 | **par NOM et jamais par numéro** : « *See Sell* », « *See ATTACK, FIGHT, AND STEAL* », « *See EFFECTS > Activated Effects* » |
| glossaire | 29 entrées | le chapitre 11 TERMS, en **cinq groupes** nus (`GENERAL TERMS`, `GAME ACTIONS`, `ACTIVATION SHORTHAND`, `TRIGGER KEYWORDS`, `EFFECT KEYWORDS`) — l'équivalent des tables « Actions de jeu » et « Mots-clés » de l'index Riftbound |

**Quatre défauts de conversion, à PUBLIER et jamais à corriger** (le document est celui de Raulnet,
et le générateur LIT, il n'écrit jamais dans `document/`) :

- un sous-titre porte son numéro **après** son titre : `##### DEFEATED 11.19` ;
- cinq sous-titres nus n'ont **aucune règle** avant le sous-titre suivant (`LOSE CONDITIONS` —
  les 1.13-1.17 sont sous `RESOLVE AS MUCH AS POSSIBLE` —, `CARDS CAN BREAK RULES`, `“CAN'T”
  SUPERSEDES “CAN”`, `PLAYERS ACTIVATE WITH DISCRETION`, `RESPECT YOUR RIVAL`) ; les groupes du
  glossaire sont dans le même cas **par construction** ;
- un glyphe d'icône est tombé du PDF : « *A Rival plays a Unit with , which allows it…* » ;
- `11.17` et `11.22` n'apparaissent dans aucun sous-titre (les groupes `TRIGGER KEYWORDS` et
  `EFFECT KEYWORDS` sont sans numéro) — **à vérifier dans les règles elles-mêmes**, pas à supposer.

## Ce qui existe, `fichier:ligne`

- `tools/rules/index-rulebook.py` — `parse()` :112 (titres, règles, prose, anomalies), `plain()`
  :157, `truncate()` :166, `describe()`/`description_at()` :246-271 (**un titre se décrit par la
  première règle qui le suit**), `scope()` :273, `build()` :296, `table()` :375, `render()` :398
  (l'en-tête « *Généré — ne pas éditer* » qui recopie sa propre commande), `--write`/`--check`
  :499 ; `DESCRIPTION_WIDTH`, mesuré, jamais choisi ;
- `tools/rules/split-rulebook.py` — `cut()` :82 (importe `index_rulebook.HEADING`), `derive()`
  :158, `write()` :194 (**retire ce qu'il ne dérive plus**), `check()` :214 (contenu ET aucun
  fichier en trop), le REFUS d'une ligne numérotée hors de toute section :83 ;
- `tools/rules/test_split_rulebook.py:190` — `test_cyberpunk_is_not_wired()` **affirme l'absence**
  de `src/Plugin/CyberpunkTCG/document/sections` ; `test_index_rulebook.py:27` — le commentaire qui
  dit que « *aucun outil ni test ne les lit* » ;
- `Makefile:113-135` — `RULEBOOK`, `RULES_INDEX`, `RULES_INDEX_TITLE`, `RULES_SECTIONS`,
  `RULES_CITATIONS` ; `rules-index` :149, `rules-check` :190 (cinq gardes) — **tout est câblé sur
  Riftbound seul** ;
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » — le modèle du guide : trois accès
  (grep par numéro, l'index, `Read` d'une section), les conventions de nommage du document, ce que
  l'index ne prétend pas faire ;
- `src/Plugin/CyberpunkTCG/Command/CyberpunkImportRulesCommand.php:66` — `documentPath()` nomme
  encore `Official Site _ Cyberpunk TCG_EN_2026.md`, et son docblock aussi ;
- `CLAUDE.md` racine :66-79 — la table des trois règlements (ligne Cyberpunk : ancien nom, « — »,
  « — ») et le paragraphe « *Les deux derniers n'ont ni index ni guide de recherche* » ;
- `tools/rules/README.md` — la table des huit scripts.

## Spécification — deux tranches, un commit chacune

### T1 — le générateur, les sections, le câblage

1. **⚖️ n°1 — OÙ vit l'outillage d'un plugin, et ce que la 108 range** : **option A
   (recommandée)** — `tools/rules/{plugin}/` : la 108 crée `tools/rules/cyberpunk/` (le préfixe
   des commandes du plugin, `cyberpunk:rules:import`) avec **son** `index-rulebook.py`, **son**
   `split-rulebook.py` et **ses** tests, qui n'importent **rien** de l'outillage de Riftbound —
   pas une fonction, pas une regex, pas une constante ; ce qui ressemble (une troncature, un
   tableau markdown, un `--write`/`--check`) est réécrit, parce que deux plugins qui partagent une
   fonction en partagent la dérive. **Et elle range celui de Riftbound sous son nom dans le même
   geste** : `git mv` des huit scripts, tests et fixtures vers `tools/rules/riftbound/`, le
   `Makefile`, `tools/rules/README.md`, `src/Plugin/Riftbound/CLAUDE.md` et l'en-tête des dérivés
   (`RULES_INDEX.md`, `sections/*.md`, `docs/rules-citations.md` recopient la commande qui les a
   produits, donc `make rules-index` les réécrit) mis à jour — un déplacement sans une ligne de
   logique changée, ce qu'un `make rules-check` vert avant et après démontre. **Option B** — la 108
   ne crée que `tools/rules/cyberpunk/` et laisse les outils de Riftbound à la racine pour une task
   à part : l'asymétrie ferait lire `tools/rules/*.py` comme le Core de l'outillage, ce qu'il n'est
   pas. Le premier cadrage (un script « frère » à la racine, important `index-rulebook.py`) est
   **écarté** par l'ADR 0064.

   La grammaire du générateur Cyberpunk, mesurée sur le document : le chapitre
   `^## (\d{2}) (.+)$`, le sous-titre `^#{4,5} (?:(\d+\.\d+) )?(.+?)(?: (\d+\.\d+))?$` (le numéro
   AVANT ou APRÈS, `DEFEATED 11.19`), la règle `^(\d+(?:\.\d+)+) (.+)$`, la révision
   `^## ([A-Z]{3} \d{1,2}, \d{4})$`. La largeur de description est **mesurée sur ce document**, pas
   recopiée de Riftbound.
2. **Ce que l'index publie** — les tables de CE format, mécaniques, sans curation, chacune avec le
   **numéro** et une description tronquée du document (« *si une règle porte un nom, elle est dans
   l'index* ») :
   - **Chapitres** (11) — numéro, titre, description par la première règle ;
   - **Sous-titres numérotés** (55) — numéro, titre, chapitre, description **par la règle du même
     numéro** quand elle existe (`3.9 NAME` → la règle `3.9`), sinon par la première qui suit ;
   - **Sous-titres nus** (40) — titre, chapitre, description par la première règle qui suit ; un
     sous-titre **sans règle** avant le suivant le dit (« *(aucune règle)* ») plutôt que d'emprunter
     la description de son voisin — la forme de l'aveu, jamais un fait fabriqué ;
   - **Termes** — le chapitre `TERMS` repéré par son **titre** et jamais par son numéro (la stance
     de `--actions-section`), une table par groupe nu (`GENERAL TERMS` → `GAME ACTIONS` →
     `ACTIVATION SHORTHAND` → `TRIGGER KEYWORDS` → `EFFECT KEYWORDS`), chaque entrée avec son
     numéro et sa première règle ;
   - **Renvois** — chaque « *See X* » du document, résolu vers le sous-titre ou le chapitre dont le
     titre est `X` (insensible à la casse, `>` = un chemin `chapitre > sous-titre`), avec le numéro
     de la règle qui renvoie et celui de la cible ; **les non résolus sont listés, jamais tus** —
     c'est la seule table que l'index Riftbound n'a pas, parce que ses renvois sont déjà des
     numéros. Le compte résolus / non résolus est une **mesure** du document, publiée telle quelle.
   - **Anomalies** — les lignes que la grammaire a vues sans les ranger (une règle dont le premier
     segment n'est pas le chapitre courant, un numéro après le titre, une prose entre deux règles
     qui n'est ni `EXAMPLE:` ni `TIP:`), comptées et listées, comme `parse()` le fait déjà.
3. **⚖️ n°2 — la SECTION d'un découpage est le CHAPITRE, ou le sous-titre** : **option A
   (recommandée)** — le chapitre : 11 fichiers `01-game-overview.md` … `11-terms.md` (~90 lignes
   chacun, ~2 000 tokens), et `ls sections/` EST la table des premiers segments de numéro, ce
   qu'aucun découpage par sous-titre ne donnerait (40 sous-titres n'ont pas de numéro, cinq n'ont
   pas de règle). **Option B** — le sous-titre : 95 fichiers dont cinq vides et quarante sans
   numéro dans leur nom. Le découpage est **le script du plugin** (`tools/rules/cyberpunk/
   split-rulebook.py`) et il tient les trois propriétés que tout découpage dérivé doit tenir —
   il **retire** ce qu'il ne dérive plus, son `--check` refuse un fichier en trop, une règle hors
   de tout chapitre est un **REFUS** — écrites pour lui, pas importées.
4. **⚖️ n°3 — le CONTRAT du Core est `GAME=`, comme partout dans ce `Makefile`** : **option A
   (recommandée)** — `make rules-index GAME=riftbound|cyberpunk` et `make rules-check GAME=…`
   résolvent `tools/rules/$(GAME)/` (la forme de `game-create`, `rules-import`, `decks-import` :
   `$(GAME):…`), `GAME ?= riftbound` gardant son défaut ; **chaque plugin porte sa propre recette**
   (`tools/rules/$(GAME)/Makefile`, inclus, ou un `rules.mk`) parce que ce qu'une cible fait N'EST
   PAS le même pour les deux — Riftbound écrit trois dérivés et pose cinq gardes (index, sections,
   normalisation, recensement, tests), Cyberpunk écrit deux dérivés et pose trois gardes (index,
   sections, tests) : ni recensement (rien dans `src/` ne cite un numéro Cyberpunk), ni
   normalisation (« une règle = une ligne » n'est pas sa forme). **`make rules-check` sans `GAME`
   vérifie TOUS les plugins qui ont un outillage** — c'est la garde d'avant-merge, et une garde par
   jeu à taper est une garde qu'on oublie. Le `Makefile` racine n'énumère aucun jeu : il boucle sur
   les dossiers. **Option B** — des variables `_CYBERPUNK` à côté des variables Riftbound dans les
   mêmes cibles : le premier cadrage, **écarté** par l'ADR 0064 (un `Makefile` qui énumère les
   jeux au lieu de les résoudre).
5. **Tests** — `tools/rules/cyberpunk/test_*.py` : les comptes ci-dessus sur le document réel
   (11 / 55 / 40 / 29 / 603), un sous-titre à numéro APRÈS le titre, un sous-titre sans règle, un
   renvoi résolu et un non résolu, la révision lue, `--check` rouge sur un index modifié d'un
   caractère, et le découpage : 11 fichiers, un fichier en trop refusé, une règle hors chapitre
   refusée. **Et un test de frontière, des deux côtés** : aucun fichier de `tools/rules/cyberpunk/`
   n'importe `tools/rules/riftbound/`, et réciproquement — lu sur les `import` des fichiers, la
   forme du test qui tient `EffectExecutor` à l'écart de `Cleanup`. Côté Riftbound,
   `test_split_rulebook.py::test_cyberpunk_is_not_wired()` est **retiré** (il affirmait qu'un
   autre plugin n'avait pas de sections : ce n'est pas à Riftbound de le dire), et le commentaire de
   `test_index_rulebook.py:27` réécrit au présent ; le docstring d'`index-rulebook.py` « *il lit
   les deux règlements numérotés du dépôt* » aussi — c'est la trace de la dérive.
6. `make rules-index GAME=cyberpunk`, puis `make rules-check` (sans `GAME`) **vert** sur les deux
   plugins. Les fichiers générés sont commités avec le générateur : `document/RULES_INDEX.md`,
   `document/sections/` (11 fichiers). `tools/rules/README.md` devient le README du **contrat** —
   ce qu'un dossier de plugin doit fournir pour que `GAME=` le trouve — et chaque dossier de plugin
   porte le sien.

### T2 — le guide, et ce qui le cite

7. **`src/Plugin/CyberpunkTCG/CLAUDE.md`** — à la racine du plugin, chargé **seulement** quand on
   travaille dedans (c'est le mécanisme du `CLAUDE.md` racine). Le modèle est
   `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle », et rien d'autre de ce fichier — pas
   de pipeline, pas de runbook de mise à jour. Ce qu'il dit :
   - ce que le plugin **est** : « Règlement seul » (`.agent/plugin.md`), un `document/` et une
     commande d'import **débranchée** (son docblock dit pourquoi) ; aucune règle implémentée, rien en
     base, `/rules` ne le sert pas ;
   - les **trois accès**, dans cet ordre : `grep -nE "^1\.10 " document/RULE_Cyberpunk_TCG_EN_2026.md`
     (une ESPACE après le numéro et non un point — le piège de ce format, avec l'ancrage `^` qui
     écarte les « *See* ») ; l'index (`document/RULES_INDEX.md`, ses tables et leurs comptes du
     jour) ; `Read document/sections/NN-titre.md` pour un chapitre, avec son coût mesuré en tokens
     (le document entier, un chapitre en médiane, le plus gros) ;
   - les **conventions de nommage de CE document**, mesurées : un sous-titre numéroté, un sous-titre
     nu, un numéro après le titre, un glossaire en groupes, des renvois **par nom** — et pour
     chacune ce qu'un `grep` rate ;
   - ce que **son** outillage n'a pas encore, nommé : pas de `diff`, pas d'`impact`, pas de
     `convert`, pas de recensement — ce sont des outils de Riftbound, écrits pour son format et
     son corpus, et Cyberpunk écrira les siens le jour où une seconde révision ou une première
     citation les demandera ;
   - les défauts de conversion listés ci-dessus, avec « *à corriger dans le document, jamais dans
     l'index* ».
8. **`CLAUDE.md` racine** — la ligne Cyberpunk de la table (nouveau nom, `document/RULES_INDEX.md` +
   `document/sections/` (11 f.), `src/Plugin/CyberpunkTCG/CLAUDE.md`), et le paragraphe qui suit :
   « *Les deux derniers n'ont ni index…* » ne vaut plus que pour Magic ; « *aucun test ne la lit* »
   cesse d'être vrai (les tests de l'outillage la lisent, aucun test PHP). **Aucun numéro de règle
   n'y entre** — c'est la règle de ce fichier, et le `^1\.10` reste dans le plugin.
9. `CyberpunkImportRulesCommand::documentPath()` et son docblock : le **nouveau nom** de fichier.
   La commande reste débranchée, son `--dry-run` doit continuer de rendre 0 règle — un chemin vrai
   vers un document qu'on ne lit pas, plutôt qu'un chemin mort.
10. `.agent/plugin.md` **ne bouge pas** : le statut reste « Règlement seul », et il l'est.

### Mesures de fin

Les comptes de l'index (chapitres, sous-titres numérotés / nus, termes par groupe, renvois résolus
/ non résolus, anomalies), les 11 fichiers de section et leur coût en tokens (entier / médiane /
maximum, la mesure de `src/Plugin/Riftbound/CLAUDE.md`), `make rules-check` vert sur les deux
règlements, `make test` **inchangé** (aucun test PHP ne bouge — le vérifier est la mesure),
`cyberpunk:rules:import --dry-run` toujours à 0 règle.

## Hors périmètre — nommé

- **`NumberedMarkdownRulebookParser` redescend dans le plugin Riftbound** — la même dérive que
  l'ADR 0064 nomme, côté PHP : un parseur de format posé dans `src/Core/Rule/Import/` pour qu'un
  second jeu le réemploie, et `src/Plugin/Riftbound/CLAUDE.md` qui le justifie (« *L'import du
  règlement n'est pas là, et c'est volontaire* »). Le Core garde le contrat
  (`RulebookParserInterface`, `RulebookImporter`, `AbstractImportRulesCommand`), le parseur va sous
  `src/Plugin/Riftbound/`, et le docblock de `CyberpunkImportRulesCommand` cesse de nommer une
  classe d'un autre plugin. **C'est un déplacement dans `src/`, donc une task à part** (la 109, à
  cadrer si Raulnet la confirme — ⚖️ posé dans le reporting), pas une ligne de celle-ci ;
- **un parseur PHP du format Cyberpunk** et le rebranchement de `cyberpunk:rules:import` dans
  `make db` : c'est ce que le docblock de la commande nomme depuis le 2026-09-04, et ce que la
  décision « Règlement seul » écarte tant qu'aucun code n'est écrit contre ce jeu ;
- **un `diff`, un `impact`, un `convert` pour Cyberpunk** : aucune seconde révision n'existe, donc
  rien à comparer — nommé dans le guide, cadré le jour où un PDF suivant arrivera, **dans
  `tools/rules/cyberpunk/`** ;
- **Magic** (`magic_comp_rules_2020260619.txt`, 9 367 lignes, un troisième format) : la même
  demande s'y posera, et la réponse sera `tools/rules/magic/`, qui n'importera rien des deux
  autres ;
- **corriger le document** (le glyphe tombé, le numéro déplacé, le sous-titre vide) : le générateur
  lit et publie, il n'écrit jamais dans `document/`.

---

## Livrée — 2026-09-13, deux commits

**Les quatre ⚖️ sont tranchés option A, comme confirmé.** Ce qui a bougé par rapport au cadrage est
nommé sous « Écarts » plus bas ; rien n'a été élargi.

### T1 — l'outillage (`12e0578f`)

- **Riftbound est rangé sous son nom** : `git mv` des huit scripts, du `convert.mjs`, des tests, des
  fixtures, du `package.json`/`package-lock.json` et du README vers `tools/rules/riftbound/`, plus
  sa recette `tools/rules/riftbound/rules.mk` (les cinq cibles, leurs commentaires intacts, une
  seule ligne de logique changée — `RULES_CONVERT_RUN` lit `id -u` au lieu d'emprunter `JS_UID`, que
  `make -f` ne lui donne plus). Les `ROOT` des cinq tests gagnent un `dirname`, les dérivés
  (`RULES_INDEX.md`, les 45 `sections/*.md`, `docs/rules-citations.md`) sont régénérés parce qu'ils
  recopient la commande qui les produit ;
- **`tools/rules/cyberpunk/`** — `index-rulebook.py`, `split-rulebook.py`, `rules.mk`, deux fichiers
  de test (38 tests) et un README. **Aucun import, aucune regex, aucune constante partagée** ;
- **`tools/rules/README.md` est réécrit comme le README du CONTRAT** : ce dossier ne porte plus
  aucun outil, seulement le contrat `GAME=` et sa garde ;
- **`tools/rules/test_boundary.py`** — la frontière, dans les deux sens, lancée par `rules-check`
  **avant** la boucle. Elle lit le CODE et jamais la prose (imports + chaînes non-docstring d'un
  `.py`, lignes non commentées d'un `.mk`) ;
- **le `Makefile` racine n'énumère aucun jeu** : `RULES_PLUGINS` est un `wildcard` sur les dossiers
  qui portent un `rules.mk`, `rules-index` et `rules-check` dispatchent vers
  `tools/rules/$(GAME)/rules.mk`, et `rules-check` sans `GAME` boucle sur tous. `rules-diff`,
  `rules-impact` et `rules-convert` restent des cibles Riftbound, dispatchées vers sa recette et
  annoncées comme siennes dans `make help` ;
- **`test_cyberpunk_is_not_wired()` est retiré**, le commentaire de `test_index_rulebook.py` et le
  docstring d'`index-rulebook.py` sont réécrits au présent.

### T2 — le guide (le commit qui porte ce dossier)

- **`src/Plugin/CyberpunkTCG/CLAUDE.md`** — ce que le plugin est, les trois accès dans l'ordre, les
  six conventions de nommage avec ce qu'un `grep` rate sur chacune, les défauts de conversion, et
  la table de ce que cet outillage n'a pas avec ce qui le débloquerait ;
- **`CLAUDE.md` racine** : la ligne Cyberpunk de la table porte le nouveau nom, l'index et le guide ;
  le paragraphe qui la suit ne vaut plus que pour Magic ; « *aucun test ne la lit* » devient
  « *aucun test PHP* » ; le bloc `## Commands` dit `GAME=` et nomme les trois cibles de Riftbound.
  **Aucun numéro de règle n'y est entré** ;
- **`CyberpunkImportRulesCommand`** : `documentPath()` et son docblock au nouveau nom de fichier, et
  le « *ce qui le rebrancherait* » corrigé par l'ADR 0064 — un parseur **sous ce plugin**, plus
  « sous `Core/Rule/Import/` ».

<a id="mesures"></a>
## Mesures

**Commandes à rejouer** (sur l'HÔTE, aucune base) :

```bash
make rules-check                       # les deux plugins + la frontière
make rules-index GAME=cyberpunk        # régénère l'index et les 11 chapitres
python3 tools/rules/test_boundary.py
```

### `make rules-check` — vert sur les deux plugins

| | Avant (`main`) | Après |
|---|---|---|
| frontière | — (le test n'existait pas) | **4 tests, OK** |
| cyberpunk | — (aucun outillage) | index + 11 chapitres à jour, **38 tests, OK** |
| riftbound | 95 tests, OK | **94 tests, OK** (−1 : `test_cyberpunk_is_not_wired`) |

### L'index Cyberpunk, mesuré sur le document (2026-09-13)

| | Compte |
|---|---|
| chapitres | **11** |
| sous-titres | **95** — **56 numérotés**, **39 nus** |
| règles | **603**, profondeur 2 à 6, **0 doublon** |
| termes du glossaire | **24** en **5 groupes** |
| renvois | **63** — **57 résolus**, **6 non** |
| anomalies | **14** |

Dans l'index, les deux premières tables se lisent **32** et **34** : les 24 termes et les 5 groupes
du glossaire quittent ces tables pour les leurs.

**Le compte de sous-titres numérotés est 56 et non 55**, et c'est la grammaire qui décide : le
cadrage avait mesuré 55/40 **avant** d'écrire la lecture du numéro placé après le titre, qui range
`DEFEATED 11.19` avec les numérotés — en publiant l'anomalie à côté.

### Les quatre défauts de conversion, à la mesure

| Défaut du cadrage | Ce que la mesure donne |
|---|---|
| un numéro après le titre | **1** — `##### DEFEATED 11.19`, lu comme `11.19` et publié en anomalie |
| cinq sous-titres nus sans règle | **confirmé**, et **trois** des cinq groupes du glossaire sont dans le même cas (`GENERAL TERMS`, `GAME ACTIONS`, `ACTIVATION SHORTHAND`) — **pas les cinq** : `TRIGGER KEYWORDS` et `EFFECT KEYWORDS` portent une règle d'introduction |
| un glyphe tombé du PDF | **confirmé** (ligne 79), et il vient avec **six blocs `EXAMPLE:` dont le corps précède l'étiquette**, une **formule nue** (`X = (P / 10) + 1)`, ligne 658), **cinq** phrases « *As an action during your Main phase…* » sans numéro, et **une règle coupée en deux lignes** (`11.17`, ligne 948) |
| `11.17` / `11.22` | **VÉRIFIÉ dans les règles : les deux EXISTENT.** Ce sont les phrases d'introduction de `TRIGGER KEYWORDS` et `EFFECT KEYWORDS`, deux groupes nus. Rien ne manque au document — c'est sa façon d'introduire un groupe, et un test le tient dans les deux sens (règle présente, sous-titre absent) |

### Les six renvois non résolus — tous des défauts du DOCUMENT

| Renvoi | Ce qu'il a |
|---|---|
| `CARD TYPES > Gear` | un singulier ; le sous-titre est `GEARS` |
| `EFFECTS > Valid & Invalid Effects` | une esperluette ; le sous-titre est `VALID AND INVALID EFFECTS` |
| `GOLDEN RULES > Resolve as Much as Possible` | le mauvais chapitre ; ce sous-titre est dans `01 GAME OVERVIEW` |
| `Pay and X €$` | **deux** cibles dans un renvoi (`11.8 PAY` et `11.16 X €$`) |
| `Call a Legend` (9.8) | un nom que **deux** chapitres portent — `8.12` et `11.11` ; en choisir un serait deviner |
| `Hidden Areas` | aucun chapitre ni sous-titre ne porte ce titre |

**Ce qui N'EST PAS refusé est l'espace autour du chevron** : `GAME OVERVIEW >Lose Conditions`
(ligne 538) se lit, parce qu'une espace perdue à la conversion n'est pas une information. Sans
cette lecture le compte serait 56/7.

### Les 11 chapitres et leur coût en tokens

| Fichier | lignes | octets | ~tokens |
|---|---|---|---|
| `01-game-overview.md` | 53 | 4 276 | 1 069 |
| `02-golden-rules.md` | 59 | 3 450 | **862** (le plus petit) |
| `03-card-information.md` | 119 | 7 328 | 1 832 |
| `04-card-types.md` | 58 | 5 052 | 1 263 |
| `05-game-areas.md` | 123 | 9 515 | 2 378 |
| `06-gigs.md` | 65 | 5 235 | **1 308** (la médiane) |
| `07-game-setup.md` | 62 | 4 370 | 1 092 |
| `08-turn-order.md` | 75 | 4 443 | 1 110 |
| `09-attack-fight-and-steal.md` | 101 | 8 985 | 2 246 |
| `10-effects.md` | 120 | 11 175 | 2 793 |
| `11-terms.md` | 211 | 14 505 | **3 626** (le plus gros) |
| **le document entier** | 1 006 | 73 851 | **~18 462** |
| l'index | 254 | 18 717 | ~4 679 |

Estimation `len(texte) / 4`, celle de `tools/docs/context_size.py`. **Zéro ligne numérotée hors de
tout chapitre**, mesuré — le REFUS du découpage n'a aucun occupant sur ce document.

### La largeur de description est MESURÉE sur ce document

`DESCRIPTION_WIDTH = 120`, là où Riftbound publie 110. Le critère est la **première phrase** d'une
règle, parce que c'est là que ce document définit. Sur les 92 descriptions publiées, sa longueur
médiane est de **77,5 caractères**, et la proportion qui tient entière est :

| largeur | 100 | 110 | **120** | 125 | 130 |
|---|---|---|---|---|---|
| phrases entières | 77 % | 83 % | **90 %** | 90 % | 92 % |

125 n'apporte **rien** pour cinq caractères de plus : le genou est à 120.

### Ce que T2 n'a pas fait bouger

| | Avant | Après |
|---|---|---|
| `make test SUITE=core` | **131 tests, 15 272 assertions, 1 erreur** | **131 tests, 15 272 assertions, 1 erreur** — identique |
| `cyberpunk:rules:import --dry-run` | 0 règle | **0 règle**, 642 lignes de prose ignorées |

**L'erreur est ANTÉRIEURE et n'est pas de cette task** : `HomeConsoleTest::
test_the_engine_line_lands_on_the_table_that_breaks_it_down` lit la console d'accueil, qui affiche
le journal de `riftbound:effects:coverage` — `var/effects-coverage-run.json`, un artefact
gitignoré absent d'un worktree neuf. C'est le cas documenté « les rouges d'un worktree sont des
artefacts », et elle est **identique avant et après** la modification PHP, mesurée par un
`git stash` du seul fichier changé.

## Écarts au cadrage — nommés

- **56 sous-titres numérotés et non 55** (39 nus et non 40) : la grammaire du cadrage lit le numéro
  placé **après** le titre, donc `DEFEATED 11.19` est numéroté. Le cadrage avait compté avant
  d'écrire cette grammaire ;
- **24 termes et non 29** : le chapitre `TERMS` porte les numéros `11.1` à `11.26`, dont **24** sont
  des sous-titres sous un groupe ; `11.17` et `11.22` sont les règles d'introduction de deux
  groupes et ne sont le sous-titre de rien ;
- **cinq sous-titres nus sans règle, plus TROIS groupes et non cinq** : le cadrage disait « les
  groupes du glossaire sont dans le même cas **par construction** », ce que la mesure dément pour
  deux d'entre eux ;
- **la branche « description par la règle du même numéro » a ZÉRO occupant**, mesuré : aucun des 56
  sous-titres numérotés n'a de règle de son propre numéro (`11.1 COST` est suivi de `11.1.1`). Elle
  est écrite parce que le cadrage l'écrit et que la question se repose à chaque révision, et un
  test dit qu'elle ne sert aujourd'hui à personne ;
- **`test_boundary.py` lit le CODE et non le fichier entier** : le premier jet refusait le docstring
  du générateur Cyberpunk, qui nomme `tools/rules/riftbound/` pour dire qu'il n'en importe rien. Un
  garde qui refuse la phrase force à taire la frontière dans le fichier qui la tient ;
- **la recette d'un plugin est chargée par `make -f` et non `include`** : un `include` ferait
  collisionner les cibles des deux plugins sous le `Makefile` racine, qui porte les mêmes noms.
  Conséquence unique : `rules-convert` lit `id -u` lui-même au lieu d'emprunter `JS_UID` ;
- **`make rules-check` mesure un `docs/rules-citations.md` qui a bougé de +27 citations** (30 062 →
  30 089, 1 404 → 1 405 règles), et ce n'est **pas** cette task : les dossiers des tasks 108 et 109
  et l'ADR 0064 sont entrés dans `docs/` avant elle, et le recensement ne l'avait pas été depuis.
  **La T2 le fait bouger une seconde fois sans changer un seul total** : les sections « Mesures »
  ci-dessus portent des dates et des milliers, donc seules les familles ÉCARTÉES montent (`date`
  2 132 → 2 135, `millier` 1 483 → 1 494, `pas-un-numero-du-reglement` 1 327 → 1 334). C'est
  exactement ce que la grammaire du recensement existe pour faire — un tableau de mesure n'est pas
  une citation de règle.

## Hors périmètre — trouvé et laissé

- **`RiftboundLongFormKeywordsCommand.php:124` cite `tools/rules/index_rulebook.py`**, un chemin qui
  n'existe plus sous ce nom. Le périmètre interdit `src/Plugin/Riftbound/` hors son `CLAUDE.md`,
  donc la citation est **nommée ici plutôt que corrigée** — c'est un docblock, et le fichier réel
  est `tools/rules/riftbound/index-rulebook.py` ;
- **`tools/docs/adr_index.py:3` et `docs/adr/0000-format-des-adr.md:34` citent `tools/rules/`** pour
  parler du dossier, ce qui reste vrai : le dossier existe et porte le contrat ;
- **la task-109** (`NumberedMarkdownRulebookParser` redescend dans le plugin Riftbound) est
  inchangée par celle-ci ; le docblock de `CyberpunkImportRulesCommand` cesse en revanche de dire
  que le parseur à écrire irait « sous `Core/Rule/Import/` ».

## Journal des .agent

**Aucun `.agent/*.md` n'a bougé**, et c'est une lecture plutôt qu'un oubli : ce que cette task
change est de l'**outillage** et de la **documentation de plugin**, deux choses qu'aucun fichier
importé ne décrit. `.agent/plugin.md` en particulier **ne bouge pas** — le statut de Cyberpunk
reste « Règlement seul », et il l'est : un `document/` et une commande débranchée, aucune règle
implémentée. Ce qui a changé est qu'on peut **chercher** dans ce document, pas qu'on en joue une
règle.

Le `CLAUDE.md` racine, lui, a bougé parce qu'il porte la table des trois règlements et que sa
colonne « Index » décrivait un état qui a cessé d'être vrai.

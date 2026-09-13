# Task 109 — le parseur du règlement Riftbound redescend dans son plugin : le Core ne garde que le contrat (micro-task de rangement, ADR 0064 côté PHP)

**Cadrée le 2026-09-13 (⚖️ posé au recadrage de la 108, « ok » de Raulnet le jour même) —
micro-task, affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un seul agent, une
commande à la fois ; **en file au merge de la 108, avant la 106**). **Les deux ⚖️ sont CONFIRMÉS par
Raulnet le 2026-09-13 (options A, les recommandations).** Un déplacement dans `src/` sans une ligne
de logique changée, zéro `Game/`, zéro JS/CSS, aucun schéma, aucune migration : `make test` avant
et après rend le même compte, et `make db` reconstruit les mêmes 2 332 règles — c'est la mesure.

## Le fait

[ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) : « *CyberpunkTCG est un
autre plugin … les outils de Riftbound ne devraient pas être compatibles, uniquement au niveau du
Core via les interfaces.* » La 108 applique la décision à l'outillage Python ; celle-ci l'applique à
la même dérive **côté PHP**, qui est antérieure et qui l'a rendue plausible :

`src/Core/Rule/Import/NumberedMarkdownRulebookParser.php` est le parseur du règlement **de
Riftbound** — son docblock le montre sur un exemple Riftbound, son test (`tests/Core/Rule/Import/
NumberedMarkdownRulebookParserTest.php`) lit `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md`
et un seul document — posé au Core **pour qu'un second jeu le réemploie**, et il le dit :

> *Named after the **format** and not after a game, because two of this repository's three
> rulebooks are written in it … Leaving it in the Riftbound plugin would have forced the Cyberpunk
> plugin to import a class from another game's plugin — the one dependency `.agent/plugin.md` rules
> out.*

Le raisonnement était juste sur le seul fait qu'il évitait, et faux sur ce qu'il faisait : un
plugin qui importe une classe d'un autre plugin est interdit, donc la classe a été montée au Core —
où elle n'est **pas** un contrat mais une implémentation, celle d'un format qu'un seul jeu écrit.
Le document Cyberpunk qui justifiait le partage était une restitution non officielle **écrite dans
le format de Riftbound** pour être lue par ses outils ; il a été remplacé le 2026-09-03 par les
Comprehensive Rules officielles, à leur format, et depuis `cyberpunk:rules:import` injecte un
parseur qui lui rend 0 règle sur 1 005 lignes.

**Le dépôt a déjà la forme juste, sur l'autre jeu** : `src/Plugin/Magic/Service/RuleImport/
MagicRulebookParser.php` implémente `RulebookParserInterface` **dans son plugin**, avec ses tests
sous `tests/Plugin/Magic/Service/RuleImport/`, et `MagicImportRulesCommand` l'injecte par son nom.
Riftbound est le seul des trois à ne pas suivre cette forme.

## Ce qui existe, `fichier:ligne`

- `src/Core/Rule/Import/` — **le contrat, qui reste** : `RulebookParserInterface` (« *account for
  every line* »), `RulebookParseResult`, `ParsedRule`, `RulebookImporter`, `RulebookImportReport`,
  `RuleReferenceExtractor`, `AbstractImportRulesCommand` (`parser(): RulebookParserInterface` :69,
  abstraite — la commande d'un jeu nomme son parseur) ; **l'implémentation, qui part** :
  `NumberedMarkdownRulebookParser` (209 lignes, `HEADING` :52, `RULE` :55, `parse()` :91) ;
- `RulebookParserInterface.php:17-25` — la table des formats dit encore « *Cyberpunk TCG Core
  Rules | the same — it says so in its own preamble* » : **faux depuis le 2026-09-03** ;
- `src/Plugin/Riftbound/Command/RiftboundImportRulesCommand.php:8,41,70` — injecte
  `NumberedMarkdownRulebookParser` par son type concret ;
- `src/Plugin/CyberpunkTCG/Command/CyberpunkImportRulesCommand.php:8,47` — **injecte la même
  classe**, et c'est l'import de plugin à plugin que le déplacement rend visible ;
- `tests/Core/Rule/Import/NumberedMarkdownRulebookParserTest.php` — le recensement contre le
  document Riftbound réel (2 484 lignes rendues compte), le piège `★`/NEL en fixture inline :64,
  la révision :273 ; `tests/Core/Rule/Import/RulebookVersionTest.php:47,70,94` — un test de
  `RulebookImporter` (la colonne `game.rules_version`) qui construit le parseur concret pour lire
  un document inline ; `tests/Plugin/Riftbound/Ast/DictionaryRulebookAnchorTest.php` — le nomme ;
- `src/Plugin/Riftbound/CLAUDE.md` § « *L'import du règlement n'est pas là, et c'est volontaire* » —
  la doctrine à réécrire au présent (l'ancien état va dans l'ADR 0064, il y est déjà) ;
- `phpunit.dist.xml:108-114` — la suite `core` porte `tests/Core/Rule` et `tests/Plugin/Magic` ;
  `make test-suites-check` exige que chaque test soit dans exactement une suite ;
- `tools/rules/riftbound/*.py` (après la 108) — cinq docstrings nomment
  `NumberedMarkdownRulebookParser` comme leur jumeau PHP ; `docs/tasks/task-45/46/47` aussi, et
  ceux-là **ne bougent pas** (historique).

## Spécification — une tranche, un commit

1. **⚖️ n°1 — le nom et la place** : **option A (recommandée)** — `git mv` vers
   `src/Plugin/Riftbound/Service/RuleImport/RiftboundRulebookParser.php`, namespace
   `App\Plugin\Riftbound\Service\RuleImport`, la forme de Magic **au caractère près** (dossier,
   suffixe, tests en miroir sous `tests/Plugin/Riftbound/Service/RuleImport/`). Le nom dit le
   **jeu** et non le format : c'est la décision de l'ADR 0064 — un nom de format est ce qui a
   invité un second jeu à s'en servir. Le docblock garde tout ce qui est vrai (les deux niveaux de
   titre, le `u` et le NEL, ce qu'il ne fait pas) et perd le paragraphe « *Named after the format* »
   — remplacé par une phrase qui renvoie à l'ADR. **Option B** — déplacer sans renommer
   (`Service/RuleImport/NumberedMarkdownRulebookParser.php`) : le nom continuerait de promettre un
   format partageable depuis un dossier de plugin.
2. **⚖️ n°2 — ce que `cyberpunk:rules:import` injecte une fois la classe partie** : **option A
   (recommandée)** — un `CyberpunkRulebookParser` **dans son plugin**
   (`src/Plugin/CyberpunkTCG/Service/RuleImport/`), qui implémente le contrat à la lettre — « *account
   for every line* » — en rendant **0 règle et 1 005 lignes non classées** : le parseur du format
   des Comprehensive Rules n'est pas écrit, et un `--dry-run` qui l'imprime dit exactement ça, là
   où l'ancien câblage imprimait 0 règle en donnant l'impression d'avoir lu. Son docblock nomme ce
   qu'il faudra écrire (la grammaire mesurée par la 108 : `## 01`, `##### 3.9`, `1.4.1 `) et
   pourquoi pas maintenant (« Règlement seul »). La commande reste **débranchée** de `make db` et
   son docblock cesse de nommer une classe d'un autre plugin. **Option B** — retirer la commande :
   `.agent/plugin.md` fait de la commande de trente lignes le premier livrable d'un jeu, et le
   `CLAUDE.md` racine la documente ; la retirer serait une seconde décision, que personne n'a prise.
3. **Le Core ne connaît plus aucun parseur** : `RulebookParserInterface` garde sa table des formats
   avec trois lignes vraies — Riftbound → `RiftboundRulebookParser` (plugin), Cyberpunk →
   `CyberpunkRulebookParser` (plugin, **non écrit** : 0 règle), Magic → `MagicRulebookParser`
   (plugin) — et **un test le tient** : aucune classe de `src/Core/` n'implémente
   `RulebookParserInterface`, et aucun fichier de `src/Core/` n'importe `App\Plugin\` (la forme du
   test qui tient `EffectExecutor` à l'écart de `Cleanup`, lue sur les `use`). Si un tel garde
   existe déjà pour `App\Plugin\` dans `src/Core/`, le réemployer ; sinon l'écrire sous
   `tests/Core/`.
4. **`RulebookVersionTest` (Core) cesse de construire un parseur de plugin** : un test du Core ne
   dépend d'aucun plugin, donc il lit son document inline par un **stub** anonyme implémentant
   `RulebookParserInterface` dans le test (trois règles, une révision, puis aucune) — ce qu'il
   vérifie est `RulebookImporter`, jamais la grammaire. `NumberedMarkdownRulebookParserTest` suit
   la classe (`git mv`, renommé), et la suite **`core`** de `phpunit.dist.xml` gagne
   `tests/Plugin/Riftbound/Service/RuleImport` à côté de `tests/Plugin/Magic` — le règlement est un
   domaine `core` quel que soit le plugin, et `make test-suites-check` reste exact.
5. **Documentation au présent** : `src/Plugin/Riftbound/CLAUDE.md` — le paragraphe
   « *L'import du règlement n'est pas là* » remplacé par deux phrases (le parseur est dans
   `Service/RuleImport/`, le contrat au Core, lien vers l'ADR 0064) et la table de `Service/` gagne
   sa ligne ; `CLAUDE.md` racine — la phrase « *Its contracts are `DeckAnalyseInterface`,
   `JsonSchemaValidatorInterface` and the stateless `Hypergeometric`* » gagne
   `RulebookParserInterface` si elle prétend être la liste (à lire avant d'écrire) ; les cinq
   docstrings de `tools/rules/riftbound/*.py` nomment le nouveau nom ; `make adr-index` sans diff.

### Mesures de fin

`make test` **au même compte** avant et après, `make test-suites-check` exact, `make stan` et
`make cs` propres, `riftbound:rules:import --dry-run` inchangé (2 332 règles, 201 renvois, la
révision `2026-07-16`), `cyberpunk:rules:import --dry-run` → **0 règle, 1 005 lignes non
classées** (avant : 0 règle, « 642 lines skipped as prose » — le chiffre change parce que le stub
ne feint plus de lire), `grep -rn "App\\\\Plugin" src/Core/` vide.

## Hors périmètre — nommé

- **un parseur du format des Comprehensive Rules** (le vrai `CyberpunkRulebookParser`) et le
  rebranchement de `cyberpunk:rules:import` dans `make db` : la décision « Règlement seul »
  (2026-09-04) tient tant qu'aucun code n'est écrit contre ce jeu ;
- **`RulebookImporter`, `RuleReferenceExtractor`, `AbstractImportRulesCommand`** ne bougent pas
  d'une ligne : ils consomment `ParsedRule` et « *know nothing of any of this* » — c'est le Core
  tel que l'ADR le veut ;
- **l'outillage Python** : rangé par la 108 ; celle-ci ne touche que ses docstrings.

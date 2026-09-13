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

---

## Livrée — 2026-09-13, une tranche, un commit

Un déplacement dans `src/` **sans une ligne de logique changée**. Les deux ⚖️ sont tranchés
option A, et les deux options B ne sont pas écrites.

**⚖️ n°1 — le parseur est descendu ET renommé.**
`src/Core/Rule/Import/NumberedMarkdownRulebookParser.php` → `src/Plugin/Riftbound/Service/
RuleImport/RiftboundRulebookParser.php` (`git mv`, namespace `App\Plugin\Riftbound\Service\
RuleImport`), son test en miroir sous `tests/Plugin/Riftbound/Service/RuleImport/
RiftboundRulebookParserTest.php` — la forme de `MagicRulebookParser` au caractère près. Le
docblock garde ce qui reste vrai (les deux rangs de titre, le `u` et le NEL, la fenêtre de prose,
ce qu'il ne fait pas) et perd le paragraphe « *Named after the format…* », remplacé par une phrase
qui renvoie à l'[ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md). Trois
paragraphes citaient un document Cyberpunk qu'il ne lit plus : la **mesure** y reste (le `★` et le
NEL, l'appendice, le glossaire numéroté), sa **provenance** est datée, et la raison de garder le
`u` est réécrite au présent — rien ne dit que la prochaine révision de CE document n'imprimera pas
un caractère dont le troisième octet est `0x85`.

**⚖️ n°2 — `CyberpunkRulebookParser` dit qu'il n'est pas écrit.**
`src/Plugin/CyberpunkTCG/Service/RuleImport/CyberpunkRulebookParser.php`, 0 règle et **toutes les
lignes rapportées non classées** — « *account for every line* » pris à la lettre. Son docblock
porte la grammaire qu'il faudrait écrire, mesurée par la task-108 sur le document (`## 01` à
numéro rembourré, `##### 3.9`, `1.4.1 ` à espace, les renvois **par nom**), et pourquoi pas
maintenant (« Règlement seul », décision Raulnet 2026-09-04). La commande reste **débranchée** de
`make db` et son docblock cesse de nommer une classe d'un autre plugin.

**La révision est laissée `null` DÉLIBÉRÉMENT**, alors que le document en déclare une
(`## SEP 1, 2026`) : la lire demande de décider qu'un `##` dont le numéro n'est pas un numéro de
chapitre est une date — un morceau exact de la grammaire qui n'est pas écrite. Un import qui
répondrait « revision: SEP 1, 2026 » tout en n'ayant classé aucune ligne serait la demi-vérité que
cette classe existe pour retirer.

**Les blancs sont comptés, et c'est un choix**, écrit dans le docblock de `lines()` : les sauter
demanderait **une** décision sur la forme du document, et un parseur qui n'a rien lu n'a pas
qualité pour la prendre. Le compte publié est donc celui d'un éditeur (1 005), et non
`preg_split` (1 006, qui inclut l'entrée vide d'un fichier finissant par un saut de ligne).

**Le Core ne connaît plus aucun parseur, et un test le tient.**
`RulebookParserInterface` garde sa table des formats avec **trois lignes vraies** — la ligne
Cyberpunk disait « *the same — it says so in its own preamble* », faux depuis le 2026-09-03.
`tests/Core/Rule/CoreKnowsNoPluginTest.php` pose deux questions sur les fichiers de `src/Core/` :
aucune classe n'implémente `RulebookParserInterface`, et aucun fichier n'importe `App\Plugin\`.

**`RulebookVersionTest` ne construit plus aucun parseur** : un **stub anonyme** rend une révision
déclarée et deux règles fixes, parce que ce qu'il éprouve est une décision de `RulebookImporter` —
qui a le droit d'écrire `game.rules_version` — et jamais une grammaire. Ses deux constantes
cessent d'être des documents inline pour devenir les deux révisions (`2026-07-16`, `30/03/2026`),
et la troisième réponse, `null`, reste une réponse.

**`phpunit.dist.xml`** : la suite `core` gagne `tests/Plugin/Riftbound/Service/RuleImport` à côté
de `tests/Plugin/Magic` — le règlement est un domaine `core` quel que soit le plugin qui porte sa
grammaire, et les autres sous-dossiers de `tests/Plugin/Riftbound/Service/` sont répartis un par
un, donc ce `directory` n'en recoupe aucun.

### Deux écarts au cadrage, nommés

**1. Le garde ne peut pas être absolu : il porte UNE exception, et elle est structurelle.**
`src/Core/Card/Entity/Card.php` importe `App\Plugin\Riftbound\Entity\CardRiftbound` — la racine
CTI doit énumérer ses enfants dans son `DiscriminatorMap`, ce que Doctrine exige et que
`.agent/database.md` pose comme stratégie d'héritage. Elle est **listée nommément** plutôt que
couverte par un motif (une liste d'un élément est une mesure, un motif serait une porte), et un
troisième test la vérifie **dans les deux sens** : le jour où Doctrine cesserait de l'exiger,
l'allowlist rougit au lieu de survivre. Un `use` de plus dans `src/Core/` échoue et se discute.
`GameSnapshot.php` cite `App\Plugin\Riftbound\Game\Boardgame::fromArray()` dans un **docblock**,
ce que le garde ne lit pas : une explication n'est pas une dépendance.

**2. Un SECOND test du Core construisait le parseur, que le cadrage ne nommait pas.**
`RuleReferenceExtractorTest::test_it_finds_every_citation_of_the_real_rulebook()` compte 201
citations dans le document RÉEL, donc il lui faut la grammaire de ce document. Un stub ne peut pas
répondre. Il garde donc le parseur du plugin, avec la raison écrite sur la méthode : c'est le seul
endroit où un test du Core nomme un parseur de plugin, et le recensement est le motif. Ce que le
garde interdit porte sur `src/Core/`, jamais sur `tests/Core/`.

### Deux réparations hors périmètre, faites parce que c'est le même geste

- **un chemin périmé** trouvé par la 108 : `RiftboundLongFormKeywordsCommand.php:124` citait
  `tools/rules/index_rulebook.py`, déplacé et renommé — c'est `tools/rules/riftbound/
  index-rulebook.py` ;
- **un `dirname` d'un cran trop court.** Le test déplacé lit le document par
  `dirname(__DIR__, N)` : deux niveaux de plus, donc `4` est devenu `5`. Le symptôme est ce qui
  vaut d'être gardé — `file_get_contents` rendait `''`, donc **0 partie, 0 section, 0 règle**, un
  échec qui se lit « le document a changé » là où il dit « personne n'a lu ». `read()` pose
  désormais l'assertion qui nomme le vrai défaut.

## Mesures

**Rejouées dans le worktree, avant la première modification et après la dernière.**

| Mesure | Avant | Après |
|---|---|---|
| `make test` | **3 026** tests, 56 573 assertions, 3 notices | **3 029** tests, 56 586 assertions, 3 notices |
| `make test-suites-check` | 2122 + 273 + 500 + **131** = 3 026 = total | 2122 + 273 + 500 + **134** = 3 029 = total |
| `make stan` | propre | propre |
| `make cs` | propre | propre |
| `riftbound:rules:import --dry-run` | 2 381 règles, 201 renvois, `2026-07-16` | **identique** |
| `cyberpunk:rules:import --dry-run` | 0 règle, « 642 lines skipped as prose » | **0 règle, 1 005 lignes non classées**, révision non déclarée |
| `grep -rn 'App\Plugin' src/Core/` (les `use`) | 1 — `Card.php`, CTI | 1 — `Card.php`, CTI |

**Le compte de tests monte de 3, et le cadrage demandait « le même compte ».** Ce sont les trois
méthodes du garde que le point 3 du cadrage demande d'écrire : aucun test n'a disparu, aucun
n'a été déplacé hors d'une suite, et la somme des quatre suites égale le total dans les deux
relevés — c'est ce que « le même compte » mesurait réellement.

**Le déplacement lui-même n'a bougé AUCUN chiffre du parseur** : le recensement contre le document
réel (4 parties, 45 sections, 2 332 règles, 0 ligne non reconnue, révision `2026-07-16`) est le
même test, sur le même document, avec la même classe sous un autre nom.

**Ce que la ligne Cyberpunk mesure vraiment, et pourquoi le chiffre monte** : « 642 lines skipped
as prose » était la réponse d'un parseur qui a **regardé** un document qu'il ne sait pas lire, et
rangé 642 lignes dans la catégorie « ce qu'un règlement écrit légitimement hors de sa numérotation ».
Personne n'avait regardé. 1 005 lignes non classées est la même information sans la prétention, et
c'est la seule chose que ce fichier de trente lignes ajoute au dépôt.

**Le recensement des citations a bougé, et une ligne mérite d'être lue** :
`docs/rules-citations.md` est régénéré et commité avec la tranche (`make rules-index
GAME=riftbound`). Le compte « citations vers un numéro **inexistant** » monte de 1 — c'est
`1.4.1`, un numéro de règle **CYBERPUNK** cité dans le docblock du parseur Cyberpunk pour montrer
la forme de son document. Le recenseur lit le dépôt contre le règlement **de Riftbound** et ne
peut pas savoir qu'un numéro appartient à un autre jeu ; c'est la limite déjà nommée par la
task-47 (« *nommer un numéro périmé pour le décrire EST une citation de ce numéro* »), rencontrée
ici sur un autre axe — un numéro d'un autre jeu. Rien à corriger : le docblock dit vrai, le
compteur aussi.

### Commandes à rejouer

```bash
# dans le conteneur
make test                       # 3 029 tests, 56 586 assertions
make test-suites-check          # 2122 + 273 + 500 + 134 = 3 029
make stan && make cs
php bin/console riftbound:rules:import --dry-run    # 2 381 / 201 / 2026-07-16
php bin/console cyberpunk:rules:import --dry-run    # 0 règle, 1 005 lignes non classées

# sur l'hôte
make rules-check                                    # les trois blocs verts
grep -rnE '^use App\\Plugin\\' src/Core/            # seul Card.php (DiscriminatorMap CTI)
```

## Journal des .agent

**Aucun fichier `.agent/` n'a bougé** — et c'est une conséquence de ce que la tranche est.
`.agent/database.md` dit « *le parsing du document d'un jeu donné reste dans son plugin* » depuis
le premier jour ; ce qui était faux était le code, pas la doctrine. La phrase entre parenthèses de
ce même paragraphe (« *`Core/Rule/Import/`, un parseur par **format** de document — deux formats
pour trois jeux* ») décrit le Core d'avant et n'a **pas** été réécrite ici : c'est le rangement
d'un fichier importé, donc un geste éditorial à part, et l'[ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)
porte déjà la décision qui la périme.

Deux `CLAUDE.md` ont bougé, tous deux au présent :

- **`src/Plugin/Riftbound/CLAUDE.md`** — le paragraphe « *L'import du règlement n'est pas là, et
  c'est volontaire* » est **remplacé** (jamais barré, `.agent/conventions.md`) par ce qui est vrai
  aujourd'hui : le parseur est ici, le contrat est au Core, la commande injecte par son nom, et
  l'ancien état vit dans l'ADR. La table de `Service/` gagne sa ligne `Service/RuleImport/` ;
- **`CLAUDE.md` racine** — « *Its contracts are `DeckAnalyseInterface`,
  `JsonSchemaValidatorInterface` and the stateless `Hypergeometric`* » devient une phrase qui dit
  ce que le Core **tient** (des contrats, dont `RulebookParserInterface`) et ce qu'il ne tient
  **jamais** : une implémentation qu'un second jeu réemploierait. Elle ne prétend pas à
  l'exhaustivité — elle ne le pouvait déjà pas, `DeckChainsInterface` et `MechanicsBacklogInterface`
  étant documentés dans `.agent/plugin.md`.

Neuf docstrings de `tools/rules/riftbound/*.py` et `tools/rules/cyberpunk/README.md` nomment
désormais `RiftboundRulebookParser` : ils citent le jumeau PHP de leur grammaire, et ce jumeau a
changé de nom. `docs/tasks/` et `docs/adr/` ne bougent pas — c'est de l'historique.

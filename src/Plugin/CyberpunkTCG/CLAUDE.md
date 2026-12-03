# CLAUDE.md — plugin Cyberpunk TCG

Ce fichier est chargé **uniquement quand on travaille dans ce répertoire**. C'est tout le
mécanisme : travailler sur Riftbound charge la guidance de Riftbound, jamais celle-ci.

## Ce que ce plugin EST — un règlement et un corpus de cartes

Un `document/`, une commande d'import du règlement débranchée, et le **corpus de cartes** : aucune des quatre
interfaces de plugin (`.agent/plugin.md`), ni moteur, ni compilateur.

- **Les cartes sont en base** : `make db` crée le jeu `cyberpunk_tcg` et importe, sans requête, le corpus suivi
  `Cards/cards.json` par `cyberpunk:game:create` — ses Sets (`card_set.origin_id` = le code de la source), et **une
  ligne `card` par impression** (`Entity/CardCyberpunk`, table `card_cyberpunk`), chaque langue gardée (ADR 0502) ;
  les mots-clefs d'une carte sont tous les termes entre accolades de son texte anglais (ADR 0503, ADR 0504).
- **`Card::$originId` est le code du Set et le numéro de collection de l'impression**
  (`welcometonightcityretail-fr-005a`), unique dans le jeu ; le numéro seul (`005a`, `β005a`, unique seulement dans un
  Set) est `CardCyberpunk::$collectorNumber`, indexé ; l'identifiant d'impression de la source est
  `CardCyberpunk::$printingId`, clef de l'import et nom de l'image, et `$defaultPrinting` marque l'impression par
  défaut de la carte, les autres étant ses variantes (ADR 0509, ADR 0510) — [la
  fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md).
- **Le type et les classifications d'une impression sont aussi en base**, dans le vocabulaire `classification` de ce
  jeu (catégories `cardType` et `tag`), liés à chaque impression ; la colonne `printed_classifications` reste le
  corpus tel qu'imprimé (ADR 0511, ADR 0512) — [la
  fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md).
- **La fiche détail** est `templates/card/cyberpunk_tcg/detail.html.twig`, dans l'ordre de son guide de design ; les
  impressions d'une carte se lisent par `Twig/CyberpunkCardExtension` (`cyberpunk_printings()`), et son texte par
  `cyberpunk_rules_markup()` — [la fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.4-la-fiche-detail-cyberpunk-suit-son-guide-de-design.md).
- **Le corpus vient d'une API tierce** (netdeck.gg), dont les réponses sont gardées telles quelles dans un cache
  ignoré (`var/cyberpunk/cardlist-cache/*.json`) : `cyberpunk:cards:fetch` le relit sans requête et réécrit le
  corpus à l'octet ; `--refresh` (là ou sur `cyberpunk:cards:import`) interroge la source, écrase le cache et
  télécharge les images manquantes, signées cinq minutes, dans `public/images/game/cyberpunk_tcg/cards/` (ignoré par
  git) (ADR 0506) — [la fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md).
- **Le texte anglais des cartes est recensé, pas compilé** : `cyberpunk:ast:census` compte ses formes famille par
  famille, publie le résidu mot pour mot et rapproche chaque terme entre accolades et chaque verbe du règlement, lu et
  jamais écrit à la main ; sa sortie est `document/ast/census.md` — [la
  fiche](../../../docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md).
- **`Cards/symbol-manifest.json` dessine les mots-clefs du texte** : `Service/CyberpunkKeywordMarkup` y cherche chaque
  terme entre accolades et pose son SVG tel quel, un terme inconnu restant une étiquette `.rb-keyword` ; il est la
  seule frontière d'échappement du texte de la fiche.

Trois conséquences du règlement à connaître avant de chercher quoi que ce soit :

- **le règlement n'est pas en base.** `cyberpunk:rules:import` est **débranché** de `make db` (décision
  Raulnet, 2026-09-04) et son docblock dit pourquoi : sa numérotation n'est pas celle que le
  parseur numéroté lit, et un passage effacerait les règles d'une base qui en aurait. Mesuré :
  `--dry-run` crée **0 règle**. `/rules` et `GET /api/rules/{jeu}/{numéro}` ne servent donc pas ce
  jeu ;
- **aucune règle n'est implémentée.** Il n'y a ni moteur, ni AST, ni compilateur d'effets pour ce
  jeu, donc aucun numéro de ce règlement n'est cité dans le code ; le recensement en LIT dans le règlement pour
  `document/ast/census.md`, il n'en écrit aucun ;
- **les outils de Riftbound ne s'appliquent pas ici**, et c'est une règle et non un manque
  ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : un
  plugin ne partage aucun outil avec un autre, ce qui se partage vit au Core par une interface.
  L'outillage de ce règlement est `tools/rules/cyberpunk/`, il n'importe rien de
  `tools/rules/riftbound/`, et un test de frontière le tient dans les deux sens.

## Chercher une règle

`document/RULE_Cyberpunk_TCG_EN_2026.md` fait **1 005 lignes** (les Comprehensive Rules
officielles, révision « SEP 1, 2026 ») et **n'est pas auto-chargé** — seuls les douze
`.agent/*.md` le sont. Le lire en entier coûte **~18 500 tokens** et n'a aucune raison d'être.

**Trois accès, dans cet ordre.**

### 1. Le numéro connu — `grep`, et le piège de CE format

```
grep -nE "^1\.10 " document/RULE_Cyberpunk_TCG_EN_2026.md
```

**Une ESPACE après le numéro, et surtout pas un point.** C'est la forme de ce document
(`1.4.1 The Official Rules are…`) et le piège le plus coûteux pour qui vient d'un autre
règlement : `^1\.10\.` ne rend **rien**, sans la moindre erreur.

**L'ancrage `^` compte tout autant** : sans lui, le motif remonte aussi les renvois — ce document
renvoie par NOM (« *See Sell* ») mais cite des numéros dans son texte.

Retirer l'espace finale (`grep -nE "^1\.10"`) rend la règle **et toutes ses sous-règles**
(`1.10.1`), ce qui est souvent ce qu'on veut.

### 2. L'index — `document/RULES_INDEX.md`

**Généré, jamais édité à la main** : `make rules-index GAME=cyberpunk` le régénère,
`make rules-check` rougit quand il cesse de correspondre au document. Six tables, telles qu'elles
sont **aujourd'hui** (2026-09-13) :

| Table | Entrées | Ce qu'elle donne |
|---|---|---|
| Chapitres | **11** | `01 GAME OVERVIEW` … `11 TERMS` |
| Sous-titres numérotés | **32** | numéro, titre, chapitre |
| Sous-titres sans numéro | **34** | titre, chapitre — 39 au document, dont 5 sont les groupes du glossaire |
| Termes | **24** en **5 groupes** | le glossaire du chapitre 11 |
| Renvois | **57 résolus / 6 non** | chaque « *See X* » et sa cible |
| Anomalies | **14** | ce que la grammaire a vu sans pouvoir le ranger |

Il coûte ~4 700 tokens : le `grep` ci-dessus reste le premier accès, l'index sert à trouver le
**numéro** quand on ne connaît que le mot.

### 3. `Read` d'un CHAPITRE — `document/sections/`

```
Read document/sections/11-terms.md          # tout le glossaire
Read document/sections/09-attack-fight-and-steal.md
ls   document/sections/                     # la table des matières, gratuite
```

Onze fichiers, un par chapitre, **verbatim** — le découpage choisit un intervalle de lignes et
n'en réécrit aucune, donc `grep -nE "^11\.5 "` y est aussi juste que sur le document. Il ne
remplace pas les deux premiers : il sert quand on connaît le **chapitre** sans le numéro, ou
qu'on veut lire une famille entière.

**Sa vraie raison est un COÛT, et il est mesuré** :

| | lignes | ~tokens |
|---|---|---|
| le document entier | 1 006 | **~18 500** |
| un chapitre, en médiane | 65 | **~1 300** |
| le plus gros (`11-terms.md`) | 211 | ~3 600 |
| le plus petit (`02-golden-rules.md`) | 59 | ~860 |

Un `Read` accidentel du document est donc **borné par la structure** plutôt que par une consigne.
Ne jamais éditer un fichier de section : `make rules-index GAME=cyberpunk` les réécrit, et
`--check` refuse un fichier périmé **ou en trop**.

## Les conventions de nommage de CE document, mesurées

N'en connaître qu'une fait rater le reste **en silence**, ce qui est la seule façon dont une
recherche se trompe ici.

| Convention | Exemple | Ce qu'un `grep` rate |
|---|---|---|
| **chapitre** — deux chiffres, une espace | `## 01 GAME OVERVIEW` | `grep "^## 1 "` ne rend rien : le numéro est **rembourré** (`01`), et le premier segment des règles ne l'est pas (`1.10`) |
| **sous-titre numéroté** (56) | `##### 3.9 NAME` | il n'existe **aucune règle `3.9`** — le sous-titre porte le numéro, les règles commencent à `3.9.1`. Mesuré : **zéro** des 56 sous-titres numérotés a une règle de son propre numéro |
| **sous-titre nu** (39) | `##### WIN CONDITIONS` | aucun numéro du tout : un `grep` par numéro ne le trouvera jamais. C'est l'index qui le donne |
| **numéro APRÈS le titre** (1) | `##### DEFEATED 11.19` | un `grep "^##### 11\.19"` ne rend rien |
| **glossaire en GROUPES** | `##### GAME ACTIONS` puis `##### 11.5 DRAW` | le groupe est un sous-titre nu ; il ne se cherche pas par numéro, et deux de ses cinq groupes ont une règle d'introduction (`11.17`, `11.22`) qu'aucun sous-titre ne porte |
| **renvois par NOM** | « *See Sell* », « *See EFFECTS > Activated Effects* » | un `grep` sur un numéro ne les trouve **jamais** — et une renumérotation ne les casse pas non plus. La table « Renvois » de l'index les résout |

**Les deux rangs `####` et `#####` ne veulent rien dire de différent** : le document mélange les
deux dans le chapitre 05, et l'index les lit sans distinction.

## Les défauts de conversion — à corriger dans le DOCUMENT, jamais dans l'index

Le document est une conversion de PDF déposée par Raulnet. Le générateur **lit** `document/` et
n'y écrit jamais, donc ce qu'il trouve est **publié** dans la table des anomalies de l'index
(14 aujourd'hui) plutôt que réparé :

1. **un numéro écrit après son titre** — `##### DEFEATED 11.19` ;
2. **cinq sous-titres nus sans aucune règle** avant le suivant (`LOSE CONDITIONS`,
   `CARDS CAN BREAK RULES`, `“CAN'T” SUPERSEDES “CAN”`, `PLAYERS ACTIVATE WITH DISCRETION`,
   `RESPECT YOUR RIVAL`) — les 1.13-1.17 vivent sous `RESOLVE AS MUCH AS POSSIBLE` et non sous
   `LOSE CONDITIONS`, qui les précède. Trois groupes du glossaire sont dans le même cas ;
3. **un glyphe d'icône tombé du PDF** (ligne 79, « *A Rival plays a Unit with , which allows
   it…* »), et **six blocs `EXAMPLE:` dont le corps précède l'étiquette** ;
4. **`11.17` et `11.22` sont bien des RÈGLES** — vérifié, pas supposé. Ce sont les phrases
   d'introduction de `TRIGGER KEYWORDS` et `EFFECT KEYWORDS`, deux groupes nus : rien ne manque au
   document, c'est sa façon d'introduire un groupe.

Six renvois ne se résolvent pas, et ce sont eux aussi des défauts du document : un singulier
(`CARD TYPES > Gear` pour `GEARS`), une esperluette (`Valid & Invalid Effects`), un mauvais
chapitre (`GOLDEN RULES > Resolve as Much as Possible`), deux cibles dans un renvoi
(`Pay and X €$`), un nom que **deux** chapitres portent (`Call a Legend`, 8.12 et 11.11) et un
titre absent (`Hidden Areas`). L'index ne devine aucun d'eux : un renvoi approximativement résolu
cacherait le défaut au lieu de le nommer.

**Si le document est corrigé, régénérer** (`make rules-index GAME=cyberpunk`) : l'anomalie
disparaît d'elle-même de l'index.

## Ce que cet outillage n'a PAS

Nommé plutôt que laissé à découvrir. Ce sont des outils de **Riftbound**, écrits pour son format
et pour son corpus, et Cyberpunk écrira les siens dans `tools/rules/cyberpunk/` le jour où ils
auront un occupant :

| Manque | Ce qui le débloquerait |
|---|---|
| un **diff** par numéro de règle | une seconde révision du document — il n'y en a qu'une |
| un **impact** (diff × citations) | les deux moitiés manquent : pas de diff, et rien ne cite |
| un **recensement des citations** | une première ligne de `src/` qui cite un numéro de ce règlement |
| une **conversion** scriptée du PDF | un PDF suivant, et quelqu'un pour le reconvertir |
| une **normalisation** « une règle = une ligne » | rien : ce n'est pas la forme de ce document, ses `EXAMPLE:` tiennent sur trois lignes |
| un **parseur PHP** et le rebranchement de l'import | un parseur du format officiel — ce que le docblock de la commande nomme depuis le 2026-09-04 |

## Les commandes

```bash
make rules-index GAME=cyberpunk    # régénère l'index ET les 11 chapitres
make rules-check GAME=cyberpunk    # les trois gardes de ce plugin
make rules-check                   # tous les plugins — la garde d'avant-merge

php bin/console cyberpunk:rules:import --dry-run   # DÉBRANCHÉ : 0 règle, voir son docblock

make cyberpunk-ast-census ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md"
php bin/console cyberpunk:ast:census --family=verbs --limit=0   # une famille ; --format=table|json|markdown
```

Les deux premières tournent sur l'**HÔTE** — Python 3 standard, aucune dépendance, aucune base,
aucun conteneur. Le détail de ce que le générateur lit et refuse est dans
`tools/rules/cyberpunk/README.md`. Le recensement tourne dans le conteneur, sans base ni réseau.

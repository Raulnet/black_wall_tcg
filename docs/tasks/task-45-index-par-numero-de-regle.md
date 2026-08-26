# Task 45 — L'index du règlement s'ancre sur le numéro de règle, jamais sur la ligne

**Cadrée le 2026-08-26 (Raulnet + Claude, revue de `document/RULES_INDEX.md`).** Hors série : elle ne
traduit pas la guideline mais une **fragilité mesurée** de l'outillage qui sert toutes les autres tasks.
Première des trois tasks « règlement » (45 → 46 → 47) — celle-ci est le prérequis des deux autres :
un nouveau Set arrive dans deux mois avec un nouveau PDF, et tout ce qui repose sur des numéros de ligne
sera faux le jour où il arrive. Zéro moteur, zéro schéma, zéro CSS.

## Le fait

`RULES_INDEX.md` (355 lignes) indexe ~300 entrées par **numéro de ligne** dans
`RiftboundCoreRules_en_EN.md`. Trois conséquences, toutes vérifiées sur l'index actuel :

1. **Il se périme en silence.** Une ligne ajoutée en tête du règlement décale 300 entrées ; l'agent
   qui suit l'index lit alors la mauvaise règle **sans aucun signal** — `sed -n '1477,1495p'` renvoie
   toujours du texte. Le script de régénération en fin de fichier atténue le risque, il ne le supprime
   pas : rien ne vérifie que l'index correspond au document.
2. **La ligne est redondante avec le numéro.** Le numéro de règle est un identifiant stable, unique,
   en tête de ligne (convention « une règle = une ligne », `tools/rules/normalize-rulebook.py`).
   `grep -nE "^431\."` rend la règle et ses sous-règles ; il ne se périme jamais et survit à un
   changement de version. La colonne « Ligne » n'apporte rien que le numéro ne donne déjà.
3. **Une entrée sans description ne discrimine pas.** `143 Units / 144 Units / 145 Units / 146 Units`,
   `742–749 Counters` ×7 : l'agent qui cherche « les unités peuvent-elles porter plusieurs
   attachements ? » n'a aucun moyen de choisir entre quatre lignes identiques. Il ouvre tout, ou
   devine.

À côté, l'index porte ~60 lignes de **journal de décisions** (les trois conventions de nommage, le
piège `Quick-Draw`, la version antérieure qui curait trop). Précieux, mais lu à chaque recherche avant
d'atteindre les tables — leur place est dans le `CLAUDE.md` du plugin, pas dans l'outil de saut.

## Références

- `src/Plugin/Riftbound/document/RULES_INDEX.md` (l'existant : **refaire**, en gardant la doctrine
  « aucune curation, critère mécanique »), section « Régénération » (les cinq motifs `grep`/`awk` sont
  justes et sont la base du générateur).
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » (**mettre à jour** : les deux accès restent,
  le second change de forme).
- `tools/rules/normalize-rulebook.py` (**conserver** : le générateur vit à côté, même style — docstring
  qui dit pourquoi, `--check`, refus si le texte bouge).
- `src/Core/Rule/Import/NumberedMarkdownRulebookParser` : le parseur est **strictement ligne à ligne**
  et lit le fichier unique — c'est pourquoi cette task **ne découpe pas le fichier source**.
- `docs/tasks/README.md` § « Méthode de travail » : « Vérifier un numéro par `grep -nE "^NNN\."`,
  jamais de mémoire ».

## Spécification — trois tranches

### Tranche 1 — le générateur `tools/rules/index-rulebook.py`

1. Prend un règlement au format numéroté (`RiftboundCoreRules_en_EN.md`, mais aussi Cyberpunk : le
   parseur PHP sert les deux, le générateur aussi) et **écrit** `RULES_INDEX.md`. Le document reste
   la source unique ; l'index est un dérivé, avec l'en-tête « généré, ne pas éditer à la main » et la
   **date `#### Last Updated:` du règlement** recopiée — c'est le témoin de fraîcheur.
2. Les cinq formes de l'index actuel sont reprises telles quelles (sections `#`, règles en gras,
   titres nus, mots-clés sous `800`, actions sous `407`) — l'agent porte les motifs `grep`/`awk` de
   la section « Régénération » en Python, **et prouve l'équivalence** : même liste de numéros que
   l'index actuel, entrée pour entrée (`Quick-Draw`, `165 Rune Pools`, `363 Passive Abilities`
   inclus). Le contrôle « 0 ligne de forme inattendue » est repris et devient une assertion.
3. **La colonne « Ligne » disparaît.** Chaque entrée porte : numéro, nom, section parente, et une
   **description mécanique** — les N premiers mots du texte de la règle (ou de sa première
   sous-règle si la ligne est un titre nu), tronqués à ~80 caractères. Aucune curation : ce que
   le document dit, dans l'ordre du document.
4. `--check` : régénère en mémoire et **échoue** si le fichier sur disque diffère — c'est le contrôle
   que l'index actuel n'a pas, et ce qui rend la task-46 possible (un index périmé rougit).

### Tranche 1 — LIVRÉE (2026-08-26)

`tools/rules/index-rulebook.py`, son test (`tools/rules/test_index_rulebook.py`, **20 tests**,
`unittest` de la bibliothèque standard, aucune dépendance neuve) et la fixture qui gèle la preuve
(`tools/rules/fixtures/rules-index-numbers.json`). **Aucun `.md` suivi n'est réécrit** : l'index
est produit dans `var/rules-index-preview.md` (gitignoré), à relire avant la tranche 2.

#### L'équivalence est PROUVÉE, table par table

Les cinq motifs `grep`/`awk` de la section « Régénération » sont portés en Python, et le
générateur rend **exactement la même liste de numéros ET de noms** que l'index d'aujourd'hui :

| Table | Entrées | Numéros identiques | Noms identiques |
|---|---|---|---|
| Actions de jeu | **34** | oui | oui |
| Mots-clés | **25** | oui | oui |
| Sous-titres sans gras | **21** | oui | oui |
| Concepts nommés | **102** | oui | oui |
| Sections | **45** | oui | oui |

Les trois pièges que l'index nommait sont tenus par une assertion dédiée : `819 Quick-Draw` (le
trait d'union, que `[A-Za-z ]+` rate), `165 Rune Pools` et `363 Passive Abilities` (la troisième
convention de nommage, invisible aux titres markdown comme au gras).

**La fixture est une COPIE et non une relecture de `RULES_INDEX.md`.** La tranche 2 réécrit ce
fichier ; une preuve qui disparaît avec ce qu'elle comparait n'est pas une preuve.

**Le contrôle « 0 ligne de forme inattendue » est repris et RAFFINÉ.** Le compte brut de la
section « Régénération » (`awk … {c++}`) rend 0 sur Riftbound et **ne peut pas** rendre 0 sur
Cyberpunk, dont le préambule, le glossaire et les deux annexes sont de la prose légitime. Le
générateur reprend donc la distinction du parseur PHP — *un titre ouvre une fenêtre de prose que
la première ligne numérotée referme* — et l'assertion porte sur ce qui reste : **de la prose
ENTRE deux règles**, la signature d'une mise en page qui a changé. Mesuré : **0 sur les deux
règlements** (Riftbound 2 381 entrées / 0 prose / 0 anomalie ; Cyberpunk 560 / 76 / 0).

#### ⚠️ UN ÉCART DE CONTENU, un seul, et il est du côté du parseur PHP

Onze entrées changent de **section parente** — jamais de numéro, jamais de nom :

| Règles | Ancien index | Généré |
|---|---|---|
| `198`, `200` | Control | **Locations** (`### 197. Locations`) |
| `203`, `204` | Control | **Costs** (`### 201. Costs`) |
| `742`–`749` | Special Terms | **Counters** (`### 741. Counters`) |

L'index d'origine ne cherchait la section parente que parmi les titres à **quatre** dièses, donc
les sept règles de `### 741. Counters` étaient rangées sous `#### 739. Special Terms` — le titre
était plus parlant, et il désignait la mauvaise section.
`NumberedMarkdownRulebookParser` tranche déjà : `###` et `####` sont deux sections
« *with no difference in meaning* ». Le générateur suit le parseur, et un test le tient.

#### Ce que la description mécanique change — trois exemples MESURÉS

Aucune curation : la description est le texte de la règle, l'emphase markdown retirée, tronqué au
mot sur ~80 caractères. Une règle qui n'est qu'un **titre** (`413. **Draw**`, `165. Rune Pools`,
un `#### 407. Game Actions`) emprunte la première règle qui la suit — écrire « Draw » en face de
« Draw » remplacerait une colonne vide par une colonne redondante.

```
| 143 | Units | Units | Units have multiple Intrinsic Properties unique to them:              |
| 144 | Units | Units | Units have the Inherent Ability to perform a Standard Move.           |
| 145 | Units | Units | Units may have Activated Abilities.                                   |
| 146 | Units | Units | Units have a Location.                                                |
```

```
| 742 | Counters      | Counters are Game Objects generated by and given to other Game Objects on the… |
| 743 | Counters      | Counters serve to track semi-permanent effects on Game Objects.                |
| 744 | Counters      | Counters can have game effects themselves, or serve as the prerequisite for…   |
| 745 | Counters      | Counters can be spent by game effects.                                        |
| 747 | Counters      | Counters that leave a Game Object without being placed on another game object… |
| 748 | Game Objects  | Game Objects that change zones to a non-board zone lose all of their Counters… |
| 749 | Counters      | Counters do not have a controller.                                            |
```

Et le troisième est celui qui montre que la description vient du **document** et pas du nom :
`165. Rune Pools` n'a même pas de `165.1.`, donc sa ligne emprunte le `166.` — « *The Rune Pool is
a conceptual collection of a player's available Energy and Power…* », c'est-à-dire exactement ce
qu'on cherchait en ouvrant cette entrée.

#### Taille, avant / après

| | lignes | caractères |
|---|---|---|
| `RULES_INDEX.md` d'aujourd'hui | 354 | 13 280 |
| `var/rules-index-preview.md` | **261** | **22 346** |

**93 lignes de moins et 9 066 caractères de plus** — l'objectif de la tranche 2 est atteint par
avance : l'index est plus court à *parcourir* (les ~60 lignes de journal de décisions et la
section « Régénération » disparaissent) et plus long en *information* (une description par
entrée). Les 227 lignes de table portent chacune une phrase du règlement là où elles portaient un
numéro de ligne.

#### Cyberpunk est lu, et la mesure trouve ce que la tranche 2 devra trancher

`python3 tools/rules/index-rulebook.py src/Plugin/CyberpunkTCG/document/CyberpunkTCG_CoreRules_EN.md
--output … --write` produit **109 entrées / 143 lignes**, 0 anomalie. Les deux ancres sont
trouvées par leur **titre** et jamais par leur numéro, ce qu'il fallait vérifier : `Game Actions`
est `#### 470.` chez Cyberpunk contre `#### 407.` chez Riftbound, et `Keywords` y est un `## 800.`,
c'est-à-dire une **partie** portant cinq sections — la portée d'une ancre se lit donc sur son rang
de titre et non sur un nombre de dièses supposé.

**⚠️ ET LE MÊME CRITÈRE MÉCANIQUE Y PRODUIT 19 MOTS-CLÉS NOMMÉS `[E]`**, sur 23. Ce n'est pas un
défaut du générateur : ce règlement ouvre ses règles extrapolées par `**[E]**`, donc le gras de
tête n'y est pas un nom mais un marqueur que son propre préambule définit. Rien n'est corrigé
ici — écarter `[E]` serait une règle propre à un jeu écrite dans un outil générique, et une
curation. C'est **nommé et laissé à la task-46**, qui est celle qui décide d'ingérer un règlement ;
la borne existe déjà si on la veut, `--keywords-section` et `--actions-section` étant des options.

#### Mesuré

`python3 tools/rules/test_index_rulebook.py` → **20 tests, OK** (0,33 s), et
`python3 -m unittest discover -s tools/rules -p 'test_*.py'` rend le même compte. Aucun PHP ne
bouge, donc ni `make cs` ni `make stan` ne sont concernés ; le `Makefile` n'a aucune cible Python
aujourd'hui — c'est le point 1 de la tranche 3. `.gitignore` gagne `__pycache__/`.

#### Écarté nommément

L'écriture de `RULES_INDEX.md` (tranche 2, après relecture des ~80 caractères) ; la migration du
journal de décisions vers le `CLAUDE.md` du plugin (tranche 2) ; `make rules-index` /
`make rules-check` (tranche 3) ; le règlement FR (tranche 3, en essai) ; et l'exclusion du `[E]`
de Cyberpunk (ci-dessus).

**Une addition au cadrage, à valider avec le reste** : la table « Sections » porte une colonne
**Partie** (`## 000.`, `## 100.`, `## 300.`, `## 700.`), ce qui absorbe la table « Les quatre
parties » de l'index actuel sans faire une sixième table — la tranche 2 en demande cinq.

### Tranche 2 — l'index lui-même et le `CLAUDE.md`

1. `RULES_INDEX.md` régénéré : en-tête (source, date, commande de régénération, les deux accès en
   trois lignes), les cinq tables, rien d'autre. L'agent mesure la taille avant/après : l'objectif
   est un index **plus court à lire et plus long en information** (la description remplace la ligne).
2. Le journal de décisions (conventions de nommage, pièges vérifiés, historique de la curation) migre
   dans `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle », condensé — ce qui engage l'agent
   (les trois conventions, `[^*]+` à cause de `Quick-Draw`) reste ; l'historique de ce qui a été
   essayé va dans le commit.
3. `CLAUDE.md` § « Chercher une règle » réécrit les deux accès : **numéro connu** →
   `grep -nE "^431\." document/…` (inchangé) ; **sujet ou mot-clé** → l'index donne le numéro, puis
   `grep -nE "^NNN\."`. Plus aucun `sed -n 'DÉBUT,FINp'` nulle part dans le dépôt (l'agent `grep`
   `sed -n` dans `.agent/`, `docs/`, `CLAUDE.md` : chaque occurrence liée au règlement se réécrit).
4. `docs/tasks/README.md` : la ligne « Références » de la grille pointe déjà sur l'index — vérifier
   qu'aucune task existante ne cite une **ligne** du règlement (l'agent `grep -nE "l(igne|\.) ?[0-9]{3,4}"`
   sur `docs/tasks/` ; ce qui remonte se réécrit en numéro de règle).

### Tranche 3 — `make` et la vérification continue

1. `make rules-index` (régénère) et `make rules-check` (`--check` sur l'index **et**
   `normalize-rulebook.py --check` sur le document). `rules-check` entre dans la cible d'agrégat que
   la CI ou `make test` appelle déjà pour les contrôles de forme (l'agent choisit la cible existante,
   il n'en crée pas une nouvelle).
2. Le même générateur tourne sur `RiftboundCoreRules_fr_FR.md` **en essai**, sans écrire : c'est la
   mesure qui documente l'écart FR/EN (le `RiftboundImportRulesCommand` parle de « 346 numéros que
   l'anglais n'a pas » — le générateur les liste, et ce listing est un livrable de la task-46, pas
   un correctif ici).

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (pas de vues par section) ; **n°2 = ~80 caractères, VALIDÉ SUR UN EXTRAIT** — l'agent livre la tranche 1 et la table « Concepts nommés » générée, Raulnet la relit, la tranche 2 suit. **Rythme** : en parallèle de la task-40 (zéro moteur).

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — des vues par section, en plus de l'index ?** **A (recommandée)** — non, pas dans cette
task : `grep -nE "^NNN\."` et un `Read` avec `offset` suffisent une fois qu'on a le numéro, et un
second jeu de fichiers dérivés est un second jeu de fichiers à garder synchronisés. **B** — un
répertoire `document/sections/` généré (un fichier par titre `####`, ~45 fichiers) pour permettre un
`Read` direct sans calcul. Se rouvre si, après la task-46, la lecture par `grep` s'avère
insuffisante **en pratique** — mesuré, pas supposé.

**⚖️ n°2 — longueur de la description mécanique.** 80 caractères est une proposition. À valider
avec Raulnet sur un extrait de l'index généré (la table « Concepts nommés ») avant d'écrire la
tranche 2.

## Critères d'acceptation

- `index-rulebook.py` sur le règlement actuel produit exactement la même **liste de numéros** que
  `RULES_INDEX.md` d'aujourd'hui, par table — un test le tient (fixture = l'index actuel).
- `--check` rougit si l'on modifie une règle nommée dans le document sans régénérer.
- Plus aucun numéro de ligne du règlement dans `RULES_INDEX.md`, `CLAUDE.md`, `.agent/`, `docs/`.
- `make rules-check` vert sur `main`.

## Hors périmètre — nommé

Le découpage du fichier source (le parseur est ligne à ligne sur un fichier unique ; rouvrir
seulement avec la ⚖️ n°1) ; le règlement FR (task-46 le mesure) ; les règles de tournoi
(`RiftboundTournamentRules_en_EN.md`, non indexé aujourd'hui, non indexé demain — à nommer dans
`roadmap.md`) ; toute modification du texte du règlement.

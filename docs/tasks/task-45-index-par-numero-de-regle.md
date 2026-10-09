# Task 45 — L'index du règlement s'ancre sur le numéro de règle, jamais sur la ligne

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

### Tranche 2 — LIVRÉE (2026-08-26)

`RULES_INDEX.md` est **régénéré par le générateur** et n'est plus un fichier écrit à la main.
Son journal de décisions migre dans `src/Plugin/Riftbound/CLAUDE.md`, et le second accès du
plugin cesse de découper le règlement par numéro de ligne.

#### Les décisions de Raulnet, prises sur l'extrait de la tranche 1

Les deux portent sur la **forme** de l'index, et les deux viennent d'une relecture :

| Décision | Ce qui l'a produite |
|---|---|
| la description passe à **~110 caractères** (⚖️ n°2, révisé) | 80 coupait **en pleine clause** sur les trois entrées relues — `052`, `131`, `164` |
| la table « Sections » **garde** sa colonne « Partie », donc **cinq tables et pas six** | l'addition de la tranche 1 est validée telle quelle : elle absorbe la table « Les quatre parties » sans en faire une sixième |
| **aucune vue par section** | ⚖️ n°1 confirmé (option A), inchangé |

**Les 110 caractères sont MESURÉS et non choisis**, ce qui est ce que ce dépôt demande d'un
nombre. À 80, `052` s'arrêtait à « *Runes…* » — donc avant de dire ce que les runes **ne sont
pas**, qui est tout le contenu de la règle —, `131` à « *front face…* », avant le renvoi qui dit
où lire le coût, et `164` après **un** domaine sur six. Une description coupée au milieu de ce
qu'elle annonce ne discrimine pas mieux qu'une colonne vide, c'est-à-dire ne corrige pas le
défaut n°3 du « Fait » ci-dessus. La constante s'appelle `DESCRIPTION_WIDTH`, porte ce
raisonnement, et **reste une option** (`--width`) : une longueur d'affichage n'est pas une
affirmation sur le jeu.

Un test la tient **par ce qu'elle laisse entrer** et non par sa valeur
(`test_the_measured_width_keeps_three_clauses_whole`) : il exige « *legends, and battlefields* »
dans `052`, « *See rule* » dans `131` et « *Calm Rune* » dans `164`, donc il rougirait si l'on
revenait à 80 sans le dire. Figer le nombre lui-même n'aurait rien prouvé.

#### Taille, avant / après — l'objectif est atteint dans les deux sens

| | lignes | caractères |
|---|---|---|
| `RULES_INDEX.md` du 2026-08-26 au matin | 354 | 13 280 |
| régénéré, `--width 110` | **261** | **25 098** |

**93 lignes de moins et 11 818 caractères de plus.** Les deux mouvements sont le même : les
~60 lignes de journal de décisions et les ~28 de la section « Régénération » partent (les
premières vers le `CLAUDE.md` du plugin, les secondes vers `make`), et les **227** lignes de
table portent chacune une phrase du règlement là où elles portaient un numéro de ligne. L'index
est plus court à **parcourir** et plus long en **information**, ce que la tranche demandait.

**227 entrées** : 34 actions de jeu, 25 mots-clés, 21 sous-titres sans gras, 102 concepts
nommés, 45 sections — les mêmes numéros et les mêmes noms qu'au matin, ce que la fixture de la
tranche 1 tient encore (elle est une copie, pas une relecture de ce fichier).

#### ⚠️ La commande imprimée dans l'en-tête doit REPRODUIRE le fichier

Trouvé en écrivant la cible `make`, et ce n'était pas prévu : `main()` composait la ligne
« Régénérer » **sans `--title`**, donc quelqu'un qui l'aurait recopiée aurait produit un index
titré « Index du règlement » au lieu d'« Index du règlement Riftbound » — et son `--check`
aurait rougi sur un fichier qu'il venait de régénérer. Une commande publiée qui ne reproduit pas
ce qu'elle accompagne est pire qu'une commande absente. Elle porte désormais `--title` et
`--width` **dès qu'ils s'écartent du défaut**, et garde `--write` y compris sous `--check`, pour
que les deux passages rendent la même ligne.

**Et c'est en éprouvant ce défaut que `--check` a montré le sien** : il imprimait `ligne[:100]`
sous « premier écart », or cette ligne d'en-tête fait ~200 caractères et ne diffère que vers la
fin — les deux extraits sortaient donc **identiques**, sous un message qui affirmait un écart.
`window()` centre désormais l'extrait sur le premier caractère qui diffère. Un garde qui ne
montre pas ce qu'il reproche vaut à peine mieux qu'un garde muet, et celui-ci est le seul
contrôle que la task-45 ajoute.

#### Le journal de décisions a migré, et il n'a pas été résumé

Ce qui **engage l'agent** vit maintenant dans `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une
règle » : les **trois conventions de nommage** avec leur table, les **deux pièges** (`[^*]+` et
non `[A-Za-z ]+` à cause de `819. Quick-Draw` ; la troisième convention invisible aux deux
motifs habituels, `363. Passive Abilities` et `165. Rune Pools`), la doctrine **« aucune
curation »** avec le tri qui avait écarté `164. Basic Runes`, et le **contrôle croisé** avec les
dictionnaires fermés — celui qui a rattrapé `Quick-Draw`, et les 26 entrées pour 25 mots-clés.

Ce qui n'engage personne est parti dans le message de commit : les cinq motifs `grep`/`awk` de
la section « Régénération » (le générateur les porte, et un test prouve l'équivalence), la table
de complétude des 2 484 lignes par forme, et celle des quatre parties (la colonne « Partie » de
la table « Sections » la remplace).

#### `sed -n 'DÉBUT,FINp'` sur le règlement n'a plus aucun site

`grep -rn "sed -n" .agent/ docs/ CLAUDE.md src/Plugin/*/CLAUDE.md` rend **une** occurrence liée
au règlement, et elle est réécrite : `src/Plugin/Riftbound/CLAUDE.md`, le second accès. Il dit
désormais « *l'index donne le **numéro**, puis `grep -nE "^NNN\."` sur le document, qui rend la
règle **et toutes ses sous-règles*** », avec le paragraphe qui dit **pourquoi** — `sed` rendait
toujours du texte, donc la mauvaise règle sans aucun signal.

Les trois autres occurrences sont dans **ce dossier**, et elles restent : deux sont la
spécification de cette tranche, la troisième est l'argument du « Fait » qui a ouvert la task
(`sed -n '1477,1495p'` renvoie toujours du texte). Effacer la description d'un défaut dans le
document qui existe pour l'expliquer serait perdre la raison du travail.

**Le `CLAUDE.md` RACINE ne cite toujours aucun numéro de règle**, ce que sa propre section
interdit. Son unique mention de `sed` — « *consulted by slices (`grep`/`sed`)* » — devient
« *consulted by `grep`* », avec la règle générique **par numéro et jamais par ligne** et les
deux cibles `make`, sans qu'un numéro de règle y entre.

#### `docs/tasks/` ne cite AUCUNE ligne de règlement — mesuré

`grep -rnE "l(igne|\.) ?[0-9]{3,4}" docs/tasks/` rend **trois** lignes, toutes dans
`task-21-registre-effets-et-arbre-compile.md`, et **aucune ne parle du règlement** : ce sont des
rangs dans des fichiers **PHP** (`detail.steps` du journal `l.560`,
`RiftboundReportEffectCoverageCommand::effectStatuses()` `l.227`, le compilateur `l.1074`).
Rien à réécrire, et c'est le contrôle qui le dit plutôt qu'une lecture.

`docs/tasks/README.md` est **vérifié et inchangé** : sa ligne « Références » pointe déjà sur
l'index et parle de « numéros de règles », et sa « Méthode de travail » écrit déjà
« *Vérifier un numéro par `grep -nE "^NNN\."` sur le règlement, jamais [de mémoire]* ». Les deux
disaient la bonne chose avant cette task.

### Tranche 3 — `make` et la vérification continue

1. `make rules-index` (régénère) et `make rules-check` (`--check` sur l'index **et**
   `normalize-rulebook.py --check` sur le document). `rules-check` entre dans la cible d'agrégat que
   la CI ou `make test` appelle déjà pour les contrôles de forme (l'agent choisit la cible existante,
   il n'en crée pas une nouvelle).
2. Le même générateur tourne sur `RiftboundCoreRules_fr_FR.md` **en essai**, sans écrire : c'est la
   mesure qui documente l'écart FR/EN (le `RiftboundImportRulesCommand` parle de « 346 numéros que
   l'anglais n'a pas » — le générateur les liste, et ce listing est un livrable de la task-46, pas
   un correctif ici).

### Tranche 3 — LIVRÉE (2026-08-26)

Deux cibles `make`, un `--check` de plus sur le normaliseur, et **la mesure FR/EN qui dément le
chiffre publié en le confirmant**.

#### `make rules-index` et `make rules-check`, et elles tournent sur l'HÔTE

Ce sont les **deux seules cibles du `Makefile` à ne pas passer par `docker compose exec`**, et
c'est cohérent avec ce que le fichier fait déjà : il n'avait aucune cible Python parce qu'il n'y
avait aucun outil Python à lancer. `tools/rules/*.py` est de la bibliothèque standard — aucune
dépendance, aucune base, aucun corpus —, le conteneur `php` n'a pas d'interpréteur Python et n'a
aucune raison d'en avoir un : **un règlement est un fichier, pas une donnée d'application**. Tout
ce qui touche `src/` continue de tourner dans le conteneur, pour la raison écrite sur `make test`.

`make rules-check` pose **trois questions, et aucune n'est celle des deux autres** :

| Ce qu'elle lance | Ce qu'elle demande |
|---|---|
| `index-rulebook.py --check` | l'index correspond-il **encore** au règlement ? Le contrôle que l'index d'avant n'avait pas |
| `normalize-rulebook.py --check` | le document est-il **une règle = une ligne** ? Une règle coupée au saut de page est tronquée pour `grep` comme pour le parseur PHP |
| `python3 -m unittest discover` | le générateur indexe-t-il toujours les **mêmes entrées** ? (21 tests, 0,37 s) |

**`normalize-rulebook.py` n'avait pas de `--check`** et son propre docblock en promettait un
(« *Il refuse d'écrire si un seul caractère du texte a bougé — voir `--check`* ») : le drapeau
n'existait pas, la promesse renvoyait à un garde absent. Il est écrit, et il pose l'autre moitié
de la question — le document est-il **déjà un point fixe** de cette normalisation ? Mesuré :
oui, `RiftboundCoreRules_en_EN.md` est identique à sa propre normalisation, **au caractère
près** (348 067 octets des deux côtés, 2 332 règles sur une ligne chacune).

<a id="rules-check-najoute-aucun-agregat"></a>
**⚠️ ET ELLE NE REJOINT AUCUN AGRÉGAT, ce qui est un écart au cadrage.** La tranche demandait
qu'elle « *entre dans la cible d'agrégat que la CI ou `make test` appelle déjà pour les contrôles
de forme* » ; **cette cible n'existe pas**, mesuré : le dépôt n'a aucune CI (ni `.github/`, ni
`.gitlab-ci.yml`), et son `Makefile` n'a que **deux** cibles à prérequis, dont aucune ne convient.

- **`make js`** (`js-check js-test`) est l'agrégat des deux étages gratuits du **JavaScript** :
  y ajouter le règlement rendrait son propre nom faux, et sa ligne d'aide avec ;
- **`make ast-report`** écrit en toutes lettres « *Neither uses `--fail-on-find`: this is a
  report, not a gate* » et ne rougit sur rien. Y poser un contrôle qui **sort en erreur**
  changerait le contrat de la cible pour tous ses autres appelants.

`rules-check` est donc au règlement ce que `make js` est au JavaScript : **l'agrégat gratuit d'un
domaine**, à lancer avant un merge qui touche `document/`. Le raisonnement est écrit sur la cible
elle-même, pas seulement ici — écarter est permis, écarter en silence ne l'est pas.

<a id="lecart-fr-en"></a>
#### L'écart FR/EN — le 346 est EXACT, et il dit moins que ce qu'il faut savoir

Le générateur tourne sur `RiftboundCoreRules_fr_FR.md` **en essai**, sans rien écrire dans
`document/` (sortie dans `var/`, gitignoré). Il rend **144 entrées / 178 lignes, 0 anomalie** :
le document français est aussi régulier que l'anglais, donc rien ici n'est un défaut de forme.

| | EN | FR |
|---|---|---|
| lignes numérotées | **2 381** | **2 087** |
| numéros que l'autre n'a pas | **640** | **346** |
| numéros communs | 1 741 | 1 741 |
| règles de TÊTE (`NNN.`) | 409 | 358 |
| règles de tête que l'autre n'a pas | **51** | **ZÉRO** |

**Le « 346 numéros que l'anglais n'a pas » du docblock de `RiftboundImportRulesCommand` est
juste au chiffre près** — c'est la première fois qu'il est recalculé depuis qu'il a été écrit.

**Ce que la mesure ajoute est l'autre moitié, et personne ne l'avait publiée : 640 numéros de
l'anglais manquent au français**, soit presque le double. Les **51** règles de tête concernées
disent où : `190`–`206` (Control, Winning, Locations, Costs), `391`, `485`–`489` (les Modes de
jeu), `743`–`767` (Counters, Making New Choices, Untargetability, Naming, Ignoring Effects) et
`827`–`829` (Empower, Empowered, Flow). Ce sont des **sections entières** que la révision
anglaise a ajoutées.

<a id="le-meme-numero-nest-pas-la-meme-regle"></a>
**⚠️ ET LE DANGER N'EST PAS CELUI QUE LE DOCBLOCK NOMME.** Le français n'a **aucune** règle de
tête que l'anglais n'ait pas : ses 346 numéros propres sont tous des **sous-règles**. La
conséquence est que la numérotation a **glissé À L'INTÉRIEUR** de règles de tête que les deux
documents partagent — donc qu'un numéro **commun aux deux** peut désigner deux règles
différentes. Vérifié sur `316` :

| | EN | FR |
|---|---|---|
| `316.2` | « *The following **Tasks** become **Outstanding** in the specified order* » | « *La **phase principale** n'a pas de structure définie* » |
| `316.5` | « *The **Main Phase** has no defined structure* » | — (la phrase est au `316.2`) |

Mesuré sur tout le document : **136 des 358 règles de tête communes** (38 %) n'ont pas le même
**nombre** de sous-règles de part et d'autre. Charger le français comme traduction **clefée par
le numéro** n'ajouterait donc pas seulement 346 lignes orphelines : il attacherait un texte
français à un numéro anglais qui dit autre chose, **sans qu'aucune ligne ne plante**. C'est un
argument plus fort que celui du docblock, et il ne change pas la décision — il la durcit.

**Aucun correctif ici**, ce que la tranche demandait : le listing est un livrable de la task-46,
et le docblock de `RiftboundImportRulesCommand` n'a pas été retouché — son chiffre est exact, et
le compléter est le travail de la task qui décidera d'ingérer ce document.

#### Le règlement de TOURNOI est nommé et reste dehors

`.agent/roadmap.md`, section « Mis de côté », une ligne : le générateur **sait** le lire —
`RiftboundTournamentRules_en_EN.md`, **53 entrées, 0 anomalie**, mesuré dans `var/` — mais aucune
ligne de `src/` ni aucune task ne s'appuie sur une de ses règles, et il n'a pas d'en-tête
`#### Last Updated:` que l'index puisse citer comme témoin de fraîcheur. Un index dérivé que
personne n'ouvre est un fichier de plus à garder d'accord avec sa source. Ce qui le débloque est
un **premier appelant**, pas une commande à écrire.

#### Mesuré

`make rules-check` **vert** : index à jour (227 entrées), document déjà normalisé (2 332 règles),
**21 tests** `unittest` en 0,37 s. `make rules-index` est **idempotente** — un second passage ne
produit aucun diff. Aucune ligne de PHP, de JS ni de CSS ne bouge, donc ni `make cs`, ni
`make stan`, ni `make test` ne sont concernés. `.gitignore` est inchangé (`var/` y était déjà).

#### Écarté nommément

Le correctif du docblock de `RiftboundImportRulesCommand` (task-46, et son chiffre est exact) ;
l'index du règlement de tournoi (ci-dessus) ; l'ingestion du français (task-46) ; et
l'incorporation de `rules-check` dans un agrégat, faute d'agrégat qui convienne
(`#rules-check-najoute-aucun-agregat`).

### ⚖️ n°1 ROUVERT le 2026-08-29 — `document/sections/`, et le motif n'est PAS celui qu'il annonçait

L'option B est livrée : `tools/rules/split-rulebook.py`, son test (**17 tests**), les **45
fichiers** de `src/Plugin/Riftbound/document/sections/`, un dix-huitième test sur le recensement,
et un cinquième garde dans `make rules-check`. `python3 -m unittest discover -s tools/rules` passe
de **81 à 99 tests**. Zéro moteur, zéro schéma, zéro CSS, **zéro ligne de PHP**.

#### Le motif de la réouverture est un COÛT EN TOKENS, pas une insuffisance du `grep`

La condition d'origine écrivait « *se rouvre si, après la task-46, la lecture par `grep` s'avère
insuffisante **en pratique** — mesuré, pas supposé* ». **Cette condition-là n'est pas remplie**, et
il faut le dire plutôt que de l'habiller : le `grep` par numéro suffit, il n'a jamais rendu la
mauvaise règle, et il **reste le premier accès**.

Ce qui a changé est ailleurs, et c'est la décision de Raulnet du 2026-08-29 : un agent qui ouvre le
règlement **par accident** — un `Read` sans `offset`, un réflexe — paie le document entier. Le
découpage BORNE cet accident par la **structure** au lieu de le borner par une consigne, ce qu'aucun
`grep` ne peut faire. Et il ouvre un second usage que l'option A ne couvrait pas : un `Read` direct
quand on connaît le **chapitre** sans connaître le numéro.

#### ⚠️ Les deux chiffres du cadrage sont FAUX, et l'écart va dans le bon sens

| | annoncé au cadrage | **mesuré** |
|---|---|---|
| le document entier | ~35 k tokens | **~87 000** (348 067 octets, 2 485 lignes) |
| un fichier de section | ~700 tokens | **~760 en MÉDIANE**, ~2 030 en moyenne |

Le « ~700 » du cadrage est la **médiane** et il est juste à 8 % près ; c'est la moyenne qui le
dément, tirée par quatre sections épaisses. Le « ~35 k » est sous-estimé d'un facteur 2,5.

L'accident borné se lit donc plus fort que ce que le cadrage promettait — **87 000 tokens au pire
deviennent 14 026 au pire** (`407-game-actions.md`, 409 lignes), et **26 fichiers sur 45 tiennent
sous 1 000 tokens**, 40 sur 45 sous 4 000.

| | lignes | octets | ~tokens |
|---|---|---|---|
| moyenne | 58 | 8 126 | 2 031 |
| médiane | 29 | 3 040 | **760** |
| minimum (`001-golden-rule.md`) | 7 | 549 | 137 |
| maximum (`407-game-actions.md`) | 409 | 56 104 | 14 026 |

#### Un script FRÈRE, et les trois raisons sont des différences de NATURE

Le cadrage laissait le choix entre étendre `index-rulebook.py` et écrire un frère. C'est un frère,
et le docstring porte les trois motifs :

- il écrit un **répertoire** de 45 fichiers là où l'index écrit un fichier, donc `--output` et
  `--check` ne veulent pas dire la même chose ;
- il doit **RETIRER ce qu'il ne dérive plus** — c'est le défaut que `riftbound:playbook:derive` a
  payé une fois (`.agent/plan-de-deck.md`), et il se pose ici à l'identique : une section retirée du
  règlement laisserait un fichier qui se lit comme une section **courante** ;
- il **REFUSE** là où l'index rapporte. Une ligne de prose que l'index n'indexe pas n'est pas une
  perte ; une ligne **numérotée** hors de toute section serait une règle que le découpage perd, en
  silence — donc `split-rulebook.py` sort en erreur, dans les deux modes.

**Ce qu'il partage avec l'index est IMPORTÉ et jamais recopié** (`HEADING`, `RULE`, `UPDATED`, via
le `__import__('index-rulebook')` que le test de l'index emploie déjà) : deux motifs de titre à
tenir d'accord seraient deux vérités sur un même document.

**Le critère de section est celui de l'index, mot pour mot** — un titre numéroté de rang **≥ 3**,
parce que `NumberedMarkdownRulebookParser` dit que `###` et `####` sont deux sections « *with no
difference in meaning* ». Un test le tient par la **comparaison** plutôt que par la parole : les 45
numéros du répertoire sont exactement ceux de la table « Sections » de l'index, dans le même ordre.
Deux définitions de « section » auraient donné un index qui ne parle pas des mêmes fichiers que le
répertoire.

#### La perte est ZÉRO, et c'est mesuré ligne par ligne

Les **2 332** lignes numérotées du règlement tombent chacune dans **exactement un** fichier — pas
zéro, pas deux. Ce qui reste dehors est **nommé et non compté** : six lignes, et le test les
énumère au lieu d'en vérifier le nombre.

```
# Riftbound Core Rules          ← le titre du document
#### Last Updated: 2026-07-16   ← la révision, recopiée dans chaque en-tête
## 000. Golden and Silver Rules ← les quatre PARTIES
## 100. Game Concepts
## 300. Playing the Game
## 700. Additional Rules
```

Une septième signalerait une mise en page qui a changé. Et le corps d'un fichier est le document
**VERBATIM** — la convention « une règle = une ligne » est préservée *par construction* : le
découpage choisit un intervalle de lignes, il n'en réécrit aucune. Un test compare l'intervalle au
document, section par section.

#### Le nom est déterministe, et le numéro n'est jamais normalisé

`{numéro}-{titre en minuscules}.md` — `001-golden-rule.md`, `407-game-actions.md`,
`759-naming-cards-types-and-tags.md`. Le numéro est recopié **tel qu'il est écrit** (`001`, `050`,
`800`) : c'est l'identité de la section dans le document, et un rembourrage inventé ici — ou
retiré — produirait un nom que `grep` sur le règlement ne retrouve pas. Deux passages produisent les
mêmes octets, ce qu'un test affirme plutôt que de le promettre.

L'en-tête fait **trois lignes plus une vide** : « généré, ne pas éditer », la source **avec sa
révision**, et la commande qui le reproduit — `--write` compris, la leçon que le `--title` de
l'index a payée en tranche 2. Le titre de section est donc la **cinquième** ligne du fichier, ce
qu'un test tient sur les 45 : un `Read` doit tomber sur la règle, pas sur un préambule qui
s'allonge.

<a id="le-recensement-exclut-les-sections"></a>
#### ⚠️ LE RECENSEMENT AURAIT DOUBLÉ, et c'est la seconde colonne qui accuse

`docs/rules-citations.md` (task-47) balaie `src/Plugin/Riftbound`, donc il aurait lu les 45
fichiers. Ils **sont** le règlement, recopié : les compter ferait des règles des citations
d'elles-mêmes. L'exclusion est la règle de `SOURCES` appliquée à un **préfixe** plutôt qu'à cinq
fichiers nommés — une liste fichier par fichier se périmerait à la première section qu'un Set
ajoutera, en silence.

| | avec l'exclusion | sans |
|---|---|---|
| citations | **17 113** | 19 111 |
| **règles citées** | **1 152** | **2 234** |
| numéros inexistants | 94 | 94 |

Le compte de citations ne monte « que » de 1 998 — la grammaire du recenseur est conservatrice et
ne lit pas un `431.2.` de tête de ligne comme une citation. C'est le **second** chiffre qui dit le
défaut : le fichier suivi affirmerait que ce dépôt s'appuie sur **2 234 règles** là où il en cite
1 152, donc que **1 082 règles** sont citées par elles-mêmes. Un test le tient sur le préfixe et
non sur les 45 noms du jour (`test_cite_rulebook.py`).

#### `make rules-check` a CINQ gardes, et le nouveau en pose deux à lui seul

`split-rulebook --check` ne demande pas seulement « le contenu correspond-il ? » : il refuse aussi
un fichier **en trop**, c'est-à-dire une section que le règlement ne porte plus. Aucun des quatre
autres gardes ne pose cette question, parce qu'aucun n'écrit un répertoire.

**Mesuré** : `make rules-check` rend **6,21 / 6,32 / 6,45 s** sur trois passages contre **6,26 s**
avant la tranche — le cinquième garde coûte **0,03 s** chronométré seul, donc l'écart des totaux
est du bruit de machine et l'ordre de grandeur demandé (~4 s de tests, ~6 s de cible) est tenu au
dixième près. `make rules-index` reste idempotente : quatre passages, aucun diff, ni sur les 45
fichiers, ni sur `RULES_INDEX.md`, ni sur le recensement.

**⚠️ ET LE RECENSEMENT BOUGE D'UNE CITATION, ce qui est la documentation et non le découpage** :
17 113 → **17 114**, parce que le troisième accès de `src/Plugin/Riftbound/CLAUDE.md` réemploie
l'exemple `grep -nE "^431\.2"`. Les **94 numéros inexistants sont inchangés**, ce qui est le
chiffre à surveiller.

#### ⚠️ ET LE RÈGLEMENT DE TOURNOI EST REFUSÉ, ce qui lui donne une TROISIÈME raison de rester dehors

`.agent/roadmap.md` en nommait deux (aucun appelant, aucune ligne `Last Updated:`). La mesure en
ajoute une, et c'est la plus dure : `RiftboundTournamentRules_en_EN.md` porte **24 lignes numérotées
hors de toute section** — ses règles pendent directement sous une PARTIE (`001.` sous `## 000.`,
`101.`–`102.` sous `## 100.`). Le découpage y rendrait 49 fichiers d'apparence complète pour un
document amputé de vingt-quatre règles, donc il **refuse**. Un test le mesure.

Les deux autres règlements numérotés passent : **Cyberpunk 51 sections, 0 orpheline** et le
français de Riftbound **38 sections, 0 orpheline** — le générateur est générique comme l'index.
**Seul Riftbound est CÂBLÉ**, exactement comme `rules-index` aujourd'hui, et un test affirme
l'absence de `src/Plugin/CyberpunkTCG/document/sections`.

#### Écarté nommément

Toute modification du règlement (le fichier unique est intact au caractère près, et le parseur PHP
n'a pas bougé d'une ligne) ; un `sections/` pour Cyberpunk ou pour le français, faute d'appelant ;
un index **par section** qui doublerait `RULES_INDEX.md` ; et le règlement de tournoi, ci-dessus.

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (pas de vues par section) ; **n°2 = ~80 caractères, VALIDÉ SUR UN EXTRAIT** — l'agent livre la tranche 1 et la table « Concepts nommés » générée, Raulnet la relit, la tranche 2 suit. **Rythme** : en parallèle de la task-40 (zéro moteur).

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — des vues par section, en plus de l'index ?** **A (recommandée)** — non, pas dans cette
task : `grep -nE "^NNN\."` et un `Read` avec `offset` suffisent une fois qu'on a le numéro, et un
second jeu de fichiers dérivés est un second jeu de fichiers à garder synchronisés. **B** — un
répertoire `document/sections/` généré (un fichier par titre `####`, ~45 fichiers) pour permettre un
`Read` direct sans calcul. Se rouvre si, après la task-46, la lecture par `grep` s'avère
insuffisante **en pratique** — mesuré, pas supposé.

> **ROUVERT LE 2026-08-29 (décision Raulnet) — option B livrée, sous un MOTIF DIFFÉRENT de cette
> condition.** La condition écrite ci-dessus n'est pas remplie et ne l'a jamais été : le `grep` par
> numéro suffit et reste le premier accès. Ce qui rouvre le ⚖️ est le **coût en tokens d'un
> accident** — un `Read` du règlement entier vaut ~87 000 tokens, un fichier de section ~760 en
> médiane —, c'est-à-dire une borne **structurelle** qu'aucune consigne ne remplace. La livraison,
> les mesures et les écarts au cadrage sont dans la section « ⚖️ n°1 ROUVERT » ci-dessus.

**⚖️ n°2 — longueur de la description mécanique.** 80 caractères est une proposition. À valider
avec Raulnet sur un extrait de l'index généré (la table « Concepts nommés ») avant d'écrire la
tranche 2.

> **RÉVISÉ le 2026-08-26, sur l'extrait — `~110` et non `~80`.** Raulnet a relu la table produite
> à 80 et relevé **trois** entrées coupées en pleine clause (`052`, `131`, `164`). Le nombre est
> donc **mesuré** et non proposé, et il vit dans `DESCRIPTION_WIDTH` avec ce raisonnement.
> **Deux autres décisions du même passage** : la table « Sections » **garde** sa colonne
> « Partie » — donc **cinq** tables et pas six, l'addition de la tranche 1 est validée telle
> quelle —, et **aucune vue par section**, ce qui confirme le ⚖️ n°1.

## Critères d'acceptation

- `index-rulebook.py` sur le règlement actuel produit exactement la même **liste de numéros** que
  `RULES_INDEX.md` d'aujourd'hui, par table — un test le tient (fixture = l'index actuel).
- `--check` rougit si l'on modifie une règle nommée dans le document sans régénérer.
- Plus aucun numéro de ligne du règlement dans `RULES_INDEX.md`, `CLAUDE.md`, `.agent/`, `docs/`.
- `make rules-check` vert sur `main`.

## Hors périmètre — nommé

Le découpage du fichier source (le parseur est ligne à ligne sur un fichier unique ; rouvrir
seulement avec la ⚖️ n°1) — **et il n'a PAS été rouvert le 2026-08-29** : `document/sections/` est
un **dérivé** qui recopie le document, lequel n'a pas bougé d'un caractère et reste la source
unique du parseur PHP ; le règlement FR (task-46 le mesure) ; les règles de tournoi
(`RiftboundTournamentRules_en_EN.md`, non indexé aujourd'hui, non indexé demain — à nommer dans
`roadmap.md`) ; toute modification du texte du règlement.

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# The rule INDEX of a game — derived from its rulebook, never hand-edited, and anchored on rule
# NUMBERS rather than line numbers (task-45). `tools/rules/*.py` is standard Python 3 and runs on
# the HOST: a rulebook is a file, not application data. The one exception is named below —
# `rules-convert`, because reading a PDF is the one thing standard Python cannot do.
#   rules-index  regenerates the THREE derived artifacts of the rulebook:
#                `document/RULES_INDEX.md` (header included), `document/sections/` — the rulebook
#                split one file per section (task-45, ⚖️ n°1 reopened 2026-08-29) — and
#                `docs/rules-citations.md`, the citation census (task-47)
#   rules-check  five guards in one go, the free aggregate of this domain: the index still
#                matches its source (`--check`), the sections still match it too, the census
#                still matches the repository, the document is still one rule per line, and the
#                tools still behave (99 unittest tests, ~4 s)
# THE SECTIONS ARE A COPY, NEVER A SECOND SOURCE. The tracked rulebook does not move by one
# character and stays the single file the PHP parser reads; the split is a derived directory whose
# bodies are the document VERBATIM, so a `grep` anchored on a rule number is as true in one as in
# the other. It exists to BOUND AN ACCIDENT: reading the whole document costs an agent ~87 000
# tokens, one section file ~760 at the median — a structural bound where a guideline would only be
# a request. `grep` by number stays the first access; a section `Read` is what answers "I know the
# chapter, not the number". Two counterparts, both measured: the split REFUSES when a numbered line
# would fall outside every section (it would be a rule lost in silence — which is why the tournament
# rulebook, whose rules hang straight under a part, is refused), and the census EXCLUDES the
# directory by prefix — counting it would take the census from 1 152 to 2 234 cited rules, half of
# them rules citing themselves.
# It joins no other aggregate on purpose — `make js` is the JavaScript one and `make ast-report`
# says of itself "this is a report, not a gate"; the reasoning sits on the target.
#   rules-diff   compares two rulebooks BY RULE NUMBER (task-46) and names the one thing a text
#                diff cannot: a block of rules whose text moved to `number + k`. That is what a
#                new Set does, and it turns every citation of those numbers false without a single
#                line failing. `--format=json` feeds the impact pass; `--format=md` is pasteable.
#   rules-impact crosses that diff with the census and says what the revision TOUCHES, by nature
#                (task-47): a `sed` PROPOSED for prose citations, a task line for the ones the
#                code depends on, a dated note for closed tasks. `DATE=` is required and never
#                implicit — the report is meant to be tracked. **Nothing is imported into the
#                database until that report is TREATED**: every line ticked, renumbered or opened
#                as a task. The whole runbook is in the plugin's own `CLAUDE.md`.
#   rules-convert  the PDF, converted (task-46). The ONE target of this domain that enters a
#                container — reading a PDF is what standard Python cannot do — and it runs the
#                very library that produced the tracked `.md`, pinned by `tools/rules/package-lock.json`.
#                It chains convert -> normalize -> a preview index, refuses to write into
#                `document/` (the diff needs BOTH documents), and every mark it removes is COUNTED.
#                Measured on the current 43 MB PDF: 14 s, and 0 added / 0 removed / 0 shifted
#                against the tracked document — the seven remaining differences are defects of the
#                TRACKED file, confirmed by a second converter. `tools/rules/README.md`.

### Depuis `.agent/roadmap.md` (task-152, 2026-09-24) — le règlement de tournoi

**Le règlement de TOURNOI n'est pas indexé, et ne le sera pas tant que rien ne le cite**
(`src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md`, task-45) : le générateur sait
le lire — **53 entrées, 0 anomalie**, mesuré —, mais aucune ligne de `src/` ni aucune task ne
s'appuie sur une de ses règles, et il n'a pas d'`#### Last Updated:` que l'index puisse citer. Un
index dérivé que personne n'ouvre est un fichier de plus à garder d'accord avec sa source. Ce qui
le débloque est un premier appelant, pas une commande à écrire.

**⚠️ ET UNE TROISIÈME RAISON EST TOMBÉE LE 2026-08-29** (task-45, ⚖️ n°1 rouvert), mesurée sans
qu'on la cherche : le **découpage par section** le REFUSE. Ses règles pendent directement sous une
partie plutôt que sous une section, donc **24 lignes numérotées** n'auraient aucun fichier — le
répertoire rendrait 49 fichiers d'apparence complète pour un document amputé. Les deux autres
règlements numérotés passent sans une orpheline (Cyberpunk 51 sections, le français 38). Les deux
premières raisons portaient sur l'utilité ; celle-ci porte sur la **forme du document**, et c'est
la seule qu'un appelant ne lèverait pas.

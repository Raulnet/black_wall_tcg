# `tools/rules/riftbound/` — l'outillage du règlement RIFTBOUND

**Il n'est compatible avec aucun autre jeu, et c'est la règle**
([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : ces huit
scripts lisent LE format de `RiftboundCoreRules_en_EN.md` — un numéro suivi d'un **point**
(`103.2.b. texte`, `#### 467. Scoring`). Ce qui se partage avec un autre plugin est le contrat
`make … GAME=…` et rien d'autre (`../README.md`) ; un test de frontière le tient dans les deux
sens.

Huit scripts, Python 3 de la **bibliothèque standard** (aucune dépendance, aucune base, aucun
conteneur) plus **un** fichier JavaScript qui ne fait qu'une chose : lire un PDF. Ils vivent hors
de `src/` parce qu'un règlement est un **fichier** et pas une donnée d'application — c'est aussi
pourquoi `make rules-index`, `rules-check`, `rules-diff` et `rules-impact` sont les seules cibles
de ce `Makefile` à tourner sur l'**hôte**.

La recette qui les câble est `rules.mk`, chargée par le `Makefile` racine.

| Fichier | Ce qu'il répond | Cible |
|---|---|---|
| `convert.mjs` | le PDF, en markdown **brut** | `make rules-convert` (étape 1) |
| `convert-rulebook.py` | les marques du convertisseur, **comptées** puis retirées | `make rules-convert` (étape 2) |
| `normalize-rulebook.py` | une règle = **une ligne** | `make rules-convert` (3-4), `make rules-check` |
| `index-rulebook.py` | l'index, par **numéro de règle** | `make rules-index`, `make rules-check` |
| `split-rulebook.py` | le règlement **découpé**, une section par fichier | `make rules-index`, `make rules-check` |
| `diff-rulebook.py` | quels **numéros** ont changé de sens | `make rules-diff` |
| `cite-rulebook.py` | **qui cite quoi** dans le dépôt, et de quelle nature | `make rules-index`, `make rules-check` |
| `impact-rulebook.py` | ce que la révision **touche** — le croisement des deux précédents | `make rules-impact` |

Le runbook qui les enchaîne — déposer, convertir, contrôler, diffuser, **mesurer l'impact**,
importer — est dans `src/Plugin/Riftbound/CLAUDE.md`, § « Mettre à jour le règlement ». Ce
fichier-ci dit d'où vient le document suivi, **ce qu'une reconversion coûte** et **ce que la
grammaire des citations refuse de lire**, mesuré.

---

## D'où vient `RiftboundCoreRules_en_EN.md`

Le `.md` suivi est la révision **2026-10-09** (RUP5), produite par `make rules-convert` depuis le PDF suivi à côté de lui
(source officielle : <https://cmsassets.rgpub.io/sanity/files/dsfx7636/news_live/bb7eef6a1a8819fc72d77b94c9ef270e970852a0.pdf>) avec trois retouches manuelles nommées (`#rup5`) ; la révision précédente, `.pdf` et `.md`,
est dans `document/history/`, sous `{nom}_{révision}`.

### La révision 2026-07-16 — l'historique, dit par Raulnet le 2026-08-26

Le `.md` de cette révision (aujourd'hui `document/history/RiftboundCoreRules_en_EN_2026-07-16.md`) **n'a pas été
produit par ce dépôt**. Il vient de l'outil **EN LIGNE**
<https://pdf2md.morethan.io/> (code : <https://github.com/jzillmann/pdf-to-markdown>), suivi de
**plusieurs retouches manuelles**, « *surtout des retours à la ligne mal placés* ».

**La conversion d'origine n'est donc pas rejouable telle quelle** : un site web et une passe à la
main ne se scriptent pas, et personne n'a noté quelles lignes avaient été reprises. C'est
exactement le trou que cette tranche ferme — non pas en retrouvant les retouches, mais en
**mesurant** ce qu'un outil scriptable rend face au document qu'elles ont produit.

**Les retouches manuelles sont retrouvées PAR LA MESURE et non par la mémoire.** La reconversion
en fait apparaître **six** familles, dont quatre que `convert-rulebook.py` rend mécaniques et deux
qui se révèlent être des **défauts du document suivi** (`#lellipse-et-le-caret`). C'est le résultat
le plus utile de la tranche : on sait ce qui avait été fait à la main, parce que la machine le
refait ou le contredit.

---

## Les trois conventions de nommage, et pourquoi une conversion les décide

`src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » les publie, et l'index en dépend
entièrement : `index-rulebook.py` bâtit ses cinq tables sur ces trois formes et rien d'autre.

| Convention | Exemple | Ce que la conversion doit produire |
|---|---|---|
| Titre Markdown | `#### 467. Scoring` | un `#` en tête, **le rang n'a aucune importance** (voir plus bas) |
| Nom en gras | `431. **Burn Out**` | des `**` autour du nom — donc l'**emphase** doit survivre |
| Titre nu | `363. Passive Abilities` | rien de particulier : c'est ce qui reste quand les deux autres manquent |

**Un convertisseur qui perd le gras perd la deuxième convention en silence**, et avec elle les
tables Actions, Mots-clés et Concepts — c'est-à-dire **161 des 227 entrées** de l'index. C'est
mesuré (`#le-repli-pdftotext`) et c'est le critère qui a écarté le candidat de repli.

**Une quatrième convention est celle de `normalize-rulebook.py` et pas de la conversion** : une
règle tient sur **une ligne**. Elle est rétablie mécaniquement, donc un convertisseur qui coupe
au saut de page n'est pas disqualifié par ça.

---

## L'outil retenu : `@opendocsg/pdf2md` 0.3.0

C'est le **fork npm de la bibliothèque qui a produit le `.md` suivi** — `pdf2md.morethan.io` est
une interface web au-dessus de `jzillmann/pdf-to-markdown`, dont `@opendocsg/pdf2md` est la
reprise maintenue et scriptable. Le choix n'est donc pas un pari sur un outil voisin : c'est le
**même** outil, rendu rejouable.

- **il tourne dans le conteneur `node`** (celui de `make js-*`), déclaré dans
  `tools/rules/riftbound/package.json` et épinglé par `tools/rules/riftbound/package-lock.json` — **cinq paquets**.
  C'est un **second** point npm et non une ligne de plus dans `tests/js/package.json`, qui se
  décrit lui-même comme « *Playwright et rien d'autre* » : un lecteur de PDF n'a pas à entrer
  dans l'installation de l'outillage de test, ni à peser sur chaque `make js-install` ;
- **`npm ci` à chaque passage**, ce qui est tenable parce que la commande tourne deux fois par an
  et que le lock est suivi. Mesuré : **14,0 s** de bout en bout pour les cinq étapes, PDF de 43 Mo
  compris ;
- **`tools/rules/node_modules/` est ignoré**, `package.json` et `package-lock.json` sont **suivis** —
  le contrat de `tests/js/`, recopié pour la même raison : le lock est ce qui rend deux conversions
  à six mois d'écart comparables.

<a id="les-six-artefacts"></a>
## Les six artefacts d'une reconversion, mesurés sur le PDF EN actuel

Reconversion complète de `RiftboundCoreRules_en_EN.pdf` (43 Mo) le 2026-08-26, puis
`diff-rulebook.py` contre le `.md` suivi. **Quatre sont réparés par `convert-rulebook.py`, deux ne
le sont pas** — et les deux qui restent sont des défauts du document **suivi**, pas du candidat.

### Les quatre que le script répare

| Artefact | Combien | Trois exemples |
|---|---|---|
| **`<!-- PAGE_BREAK -->`** | **119 lignes** | lignes 52, 92, 148 du brut |
| **espace de fin de ligne** | **2 490 lignes** sur 5 220 | toutes celles qui portent du texte |
| **règle en italique** | **2** | `_464.2. When Combat opens, …_` (ligne entière) ; `_829.1.b.2._ Playing a spell…` (le numéro seul) |
| **faux numéro de tête** | **4** | `1. Identify which effect…`, `2. Apply the effect…`, `3. Immediately apply…` (l'énumération de la **479.2**) ; `2. If they had 1 card in hand…` (la fin de la **359.3.e.11**, coupée au saut de page) |

**Le séparateur de page est CODÉ EN DUR dans la bibliothèque** (`pages.join('<!-- PAGE_BREAK -->\n')`,
`lib/pdf2md.js`) : il n'y a aucune option pour s'en passer, donc le retirer est une étape et non
un réglage.

**Les deux dernières familles sont les « retours à la ligne mal placés » que Raulnet a corrigés à
la main**, et elles se lisent maintenant :

- une règle que le PDF imprime en **italique** voit son numéro cesser d'être en tête de ligne,
  donc `normalize` la recolle à sa voisine et **deux règles disparaissent** ;
- une continuation qui commence par un **chiffre et un point** ressemble à une règle. Le critère
  n'est pas un jugement : dans ce règlement une règle de **tête** porte exactement **trois**
  chiffres (mesuré, de `000.` à `829.`, **aucune exception**), donc `1.` n'en est pas une.

<a id="le-francais-porte-encore-le-defaut"></a>
**⚠️ ET LE DOCUMENT FRANÇAIS PORTE ENCORE LE QUATRIÈME.** La task-46 tranche 1 avait trouvé, sans
le chercher, que `RiftboundCoreRules_fr_FR.md` publie trois pseudo-règles numérotées `1`, `2` et
`3` — les trois étapes de sa 479.2 — et que l'import FR les range dans ses 346 numéros non
appariés. C'est **le même artefact**, sur le même passage du même règlement : l'anglais l'a perdu
par une retouche manuelle, le français ne l'a jamais eue. Rien n'est réparé ici (le FR n'est pas
branché, ⚖️ n°3), mais le correctif est désormais **une commande** et non un travail à la main.

<a id="lellipse-et-le-caret"></a>
### Les deux qui restent — et qui accusent le document SUIVI

Après les quatre réparations : **0 ajouté, 0 retiré, 0 bloc décalé, 0 renommé, 2 381 numéros de
part et d'autre, 201 renvois résolus / 0 cassé**, et **7 `changed`**. Le critère de la tranche est
donc tenu. Les sept se répartissent en **deux** natures, et les deux sont des **défauts du `.md`
suivi** :

| Nature | Combien | Trois exemples |
|---|---|---|
| **l'ellipse** `...` → `…` | **6** | `383.4.a.1` « *When you play me…* » ; `383.4.c.1` « *When I conquer…* » ; `383.4.e.1` « *When I attack…* » |
| **un caret orphelin** | **1** | `439.3` : le `.md` suivi finit par `…Game Object created.^` |

**Les deux ont été VÉRIFIÉES contre un second convertisseur**, ce qui est ce qui permet de les
attribuer : `pdftotext -layout` (poppler, une implémentation sans rapport) décode lui aussi
**U+2026** dans les six phrases, et ne produit **aucun** caret sur la 439.3. Deux lecteurs
indépendants disent la même chose contre le document suivi, donc c'est le document suivi qui a
tort — la conversion d'origine a rendu l'ellipse en trois points et a laissé traîner un appel de
note.

**Rien n'est corrigé pour autant, et c'est une décision** : `convert-rulebook.py` **déplace** et
**retire des marques de convertisseur**, il ne touche jamais un caractère du texte. Remplacer une
ellipse en ferait un correcteur typographique, c'est-à-dire un endroit où le règlement pourrait
changer de sens sans qu'un diff le dise. Ces sept lignes sont donc un **écart connu et publié** :
le jour où le `.md` sera régénéré depuis un PDF, elles se corrigeront d'elles-mêmes, et le diff de
ce jour-là les montrera.

<a id="rang-des-titres"></a>
### Un septième écart que le DIFF NE VOIT PAS — le rang des titres

La conversion rend **`###` sur les 45 sections** là où le `.md` suivi écrit `####` sur **37** et
`###` sur **8**. Le diff ne le signale pas : il compare un numéro et un texte, jamais un rang.

**Ce n'est pas réparé, et c'est le lecteur qui a été élargi** — trois raisons, dans l'ordre :

1. **le mélange 37/8 n'est dérivable de rien.** Le PDF n'a pas de niveaux de titre ; `pdf2md` les
   déduit d'une taille de police. Un script qui les rétablirait devrait deviner lesquels ;
2. **le rang ne veut rien dire**, et le moteur l'écrit en toutes lettres :
   `RiftboundRulebookParser` — « *Sections come at two heading levels, `###` and `####`,
   with no difference in meaning* ». Seul `##` distingue une Partie, et lui survit à la
   conversion ;
3. **l'index est IDENTIQUE**, mesuré : 227 entrées, 261 lignes, la même table à la ligne près —
   `index-rulebook.py` teste `level >= 3` et jamais une égalité.

**Une seule chose en dépendait, et c'était un défaut** : le motif de la ligne de révision de
`index-rulebook.py` exigeait `#### Last Updated:`. Il était le **troisième** lecteur de cette
ligne et le seul étroit — `RiftboundRulebookParser::VERSION` et `diff-rulebook.py`
acceptaient déjà les deux rangs et les deux langues. Conséquence **mesurée** : l'index de
`RiftboundCoreRules_fr_FR.md` (`### Dernière mise à jour: 30/03/2026`) perdait sa révision **sans
un mot**, et celui d'un règlement reconverti l'aurait perdue aussi. Le motif est aligné sur les
deux autres depuis, avec trois tests.

<a id="le-repli-pdftotext"></a>
## Le candidat de repli, mesuré et écarté — `pdftotext -layout`

Poppler est sur l'hôte, ne demande aucune installation et convertit en **4,9 s**. Il est écarté,
et le chiffre le dit sans discussion :

| | `@opendocsg/pdf2md` | `pdftotext -layout` |
|---|---|---|
| `added` / `removed` / décalés | **0 / 0 / 0** | **3** / 0 / 0 |
| `changed` | **7** | **234** |
| titres markdown produits | **51** | **0** |
| passages en gras produits | **3 780** | **0** |
| entrées d'index dérivées | **227** (identiques au suivi) | **165** |
| ligne de révision lue | oui | **non** |

**Les 234 ne sont pas des artefacts de glyphe** : ce sont des pertes de **balisage**. Sans `#` ni
`**`, deux des trois conventions de nommage disparaissent, l'index perd **62 entrées** et les
`_See_ **_rule NNN_**` cessent d'être ce que `RuleReferenceExtractor` cherche (202 renvois trouvés
au lieu de 201 — un motif qui trouve *autre chose*, ce qui est pire qu'un motif qui ne trouve
rien).

**Il reste utile pour une chose, et il a servi ici** : c'est un **second lecteur indépendant** du
PDF. C'est lui qui a permis d'attribuer l'ellipse et le caret au document suivi plutôt qu'au
candidat (`#lellipse-et-le-caret`) — deux implémentations sans rapport qui disent la même chose
valent mieux qu'une affirmation.

**Une dépendance PYTHON n'a pas été prise, et c'est nommé** : `pymupdf4llm` et `pymupdf` sont les
candidats évidents côté Python, et les installer ferait de `tools/rules/` un dossier à
dépendances — ce qu'aucun de ses cinq scripts n'est aujourd'hui, et ce que `make rules-check`
n'aurait plus le droit d'annoncer comme gratuit. Le conteneur `node` existe déjà, il est épinglé,
et il porte la bibliothèque qui a produit le document. Le jour où l'on voudrait comparer un
troisième outil, c'est une **décision à prendre** et pas une ligne à ajouter.

---

<a id="le-decoupage-par-section"></a>
## `split-rulebook.py` — le règlement recopié, une section par fichier

Livré le 2026-08-29 (task-45, ⚖️ n°1 **rouvert**). Il écrit
`src/Plugin/Riftbound/document/sections/` — **45 fichiers**, un par titre numéroté de rang ≥ 3,
nommés `{numéro}-{titre}.md`. Le document suivi **ne bouge pas d'un caractère** et reste la source
unique du parseur PHP ; ce répertoire est un **dérivé** au même titre que `RULES_INDEX.md`.

**Le motif est un coût en tokens, pas une insuffisance du `grep`.** Le `grep` par numéro reste le
premier accès. Ce que le découpage ajoute est une **borne structurelle** sur l'accident — un `Read`
sans `offset` :

| | lignes | octets | ~tokens |
|---|---|---|---|
| le document entier | 2 485 | 348 067 | **~87 000** |
| un fichier, en médiane | 29 | 3 040 | **~760** |
| le plus gros (`407-game-actions.md`) | 409 | 56 104 | ~14 000 |

**26 fichiers sur 45 tiennent sous 1 000 tokens**, 40 sur 45 sous 4 000.

### Ce qu'il REFUSE, et pourquoi c'est plus dur que ce que l'index tolère

`index-rulebook.py` *rapporte* une ligne de forme inattendue ; celui-ci **sort en erreur** quand
une ligne **numérotée** tombe hors de toute section. La différence est de nature : de la prose que
l'index n'indexe pas n'est pas une perte, une règle hors section serait une règle que le découpage
**perd en silence**, sous un répertoire d'apparence complète.

Mesuré sur les quatre documents numérotés du dépôt :

| Document | sections | lignes numérotées orphelines |
|---|---|---|
| `RiftboundCoreRules_en_EN.md` | **45** | 0 |
| `CyberpunkTCG_CoreRules_EN.md` (supprimé le 2026-09-03, plus lu par aucun test) | 51 | 0 |
| `RiftboundCoreRules_fr_FR.md` | 38 | 0 |
| `RiftboundTournamentRules_en_EN.md` | 49 | **24 → REFUS** |

Les règles du règlement de **tournoi** pendent directement sous une partie (`001.` sous `## 000.`),
donc vingt-quatre d'entre elles n'auraient aucun fichier. C'est une **troisième** raison de le
laisser dehors, à côté des deux que `.agent/roadmap.md` nomme déjà.

**Seul Riftbound est câblé**, exactement comme `rules-index` — un répertoire dérivé que personne
n'ouvre est un fichier de plus à garder d'accord avec sa source.

### Les trois propriétés qui rendent ce dérivé sûr

- **la perte est zéro, et elle est mesurée ligne par ligne** : les 2 332 lignes numérotées tombent
  dans **exactement un** fichier. Ce qui reste dehors est **nommé** — le titre du document, sa ligne
  de révision, et les quatre parties — plutôt que compté ;
- **le corps est VERBATIM** : le découpage choisit un intervalle de lignes et n'en réécrit aucune,
  donc la convention « une règle = une ligne » survit par construction et `grep -nE "^431\."` est
  aussi juste dans un fichier de section que dans le document ;
- **il RETIRE ce qu'il ne dérive plus**, et `--check` refuse un fichier **en trop** autant qu'un
  fichier périmé. Une section retirée du règlement laisserait sinon derrière elle un fichier qui se
  lit comme une section courante — le défaut que `riftbound:playbook:derive` a payé une fois.

Ce qu'il partage avec l'index — la grammaire des titres, la ligne de révision — est **importé** et
jamais recopié : deux motifs à tenir d'accord seraient deux vérités sur un même document.

---

<a id="qui-cite-quoi"></a>
## `cite-rulebook.py` — qui cite quoi, et la grammaire qui décide

`diff-rulebook.py` dit **ce qui a changé** dans le règlement. Ça ne devient une information que si
l'on sait **ce que ça touche** : « la 432 a bougé » est une question, pas une réponse, tant que
personne ne sait qui cite la 432.

**Mesuré le 2026-08-27**, sur `src/Plugin/Riftbound/`, `.agent/`, `docs/`, `tests/Plugin/Riftbound/`,
`tests/Api/` et le `CLAUDE.md` racine :

| | |
|---|---|
| Citations retenues | **15 695** |
| — structurelles (`.php` hors commentaire, dictionnaires) | 2 000 |
| — documentaires (docblocks, `.agent`, `docs`, `document/`) | 11 338 |
| — historiques (`docs/tasks/`) | 2 357 |
| Règles distinctes citées | **1 141** sur 2 381 |
| Fichiers citants | **490** |
| Citations vers un numéro **inexistant** | **94** |
| Candidats que la grammaire ne classe pas | 2 532 |

Le tableau complet, règle par règle, est le fichier **suivi** `docs/rules-citations.md`.

### La grammaire est MESURÉE, et ses refus sont comptés

Le point de départ est `grep -rnoE "\b[0-9]{3}(\.[0-9a-z]+)*\b"`, qui rend **49 825**
occurrences. Un `431` peut être une règle, un code HTTP, un compte de cartes (« 1 072 »), une
version de schéma (« 2.151 »), une largeur en pixels, ou le suffixe d'un identifiant de carte
(`ogn-431-298`). Tout le travail est de séparer les six, et chaque famille écartée porte un **nom
et un compte** — c'est ce qui rend le tri vérifiable plutôt que cru :

| Écarté sous | Occurrences | Ce que c'est |
|---|---|---|
| `carte` | **6 255** | `ogn-039-298`, `OGN-119a/298`, `sfd-235-star-221` — le suffixe est le numéro du SET |
| `tableau-de-mesure` | 1 508 | une cellule d'une ligne de tableau à **trois** nombres nus ou plus |
| `date` | 1 151 | `2026-08-27` |
| `millier` | 762 | « 1 072 cartes », « 13 630 pas » |
| `pas-un-numero-du-reglement` | 644 | un nombre hors de toute plage du règlement, sans preuve |
| `unite` | 74 | `992 px`, `220 ms`, `949 Mo` |
| `pourcentage` | 38 | `100 %` |
| `flottant` | 2 | `200.0` — **aucune** des 2 381 entrées ne porte un segment `0` |
| `code-http` | **56** | `assertResponseStatusCodeSame(422)` — le seul faux ami qui porte un numéro **réel** du règlement |

Un candidat n'est promu en citation que par une **preuve** nommée : un segment (`355.8`), un mot
annonceur (`rule`, `règle`, `See`, `§`, et **`la`/`sa`**), une parenthèse qui ne contient que des
numéros du règlement, une plage (`473-480`), une chaîne PHP ou JSON entière (`'117'`), ou une tête
de commentaire PHP suivie d'un séparateur (`// 434 —`).

**Trois de ces bornes ont été trouvées en mesurant, pas en réfléchissant :**

- **`la` et `sa` citent, `les` et `des` comptent.** Le dépôt écrit « *la 444* » et « *sa 117* »
  pour citer, « *les 165 coûts* » et « *de 182 à 190* » pour compter. Les deux articles singuliers
  rendent **835** citations que la grammaire rangeait en « ambigu » — dont la 117 et la 444, deux
  des cinq plus citées ; les pluriels en rendraient une soixantaine dont **aucune** n'est une
  citation ;
- **une parenthèse ne cite que si TOUS ses nombres sont des règles.** `(807/814)`, `(320/321)`,
  `(377/381)` et `(441/827)` sont des citations courantes ; `(617/617)` et `(615/617)` sont des
  rapports de mesure, et la forme est la **même**. Le prix est nommé : un `(830)` isolé — une
  coquille vers un numéro qui n'existe pas — redevient invisible ;
- **une tête de commentaire ne cite que si un séparateur suit.** `// 434 — le second sélecteur`
  annonce une règle, `* 576 parties, c'est-à-dire ~6 minutes` annonce un compte, et les deux
  commencent une ligne de commentaire par trois chiffres.

**Ce que la grammaire ne sait pas classer est LISTÉ**, jamais jeté : 2 532 nombres qui tombent
dans la plage du règlement sans qu'aucune preuve ne les accompagne. C'est presque toujours un
compte de mesure ; les publier est ce qui permet d'en juger.

<a id="ce-qui-est-suivi-ne-se-derive-que-du-suivi"></a>
### La borne la plus importante : un fichier suivi ne se dérive que de fichiers suivis

`Resources/Knowledge/` porte **deux sorties générées et gitignorées** à côté de ses dix
dictionnaires — les **1 180 artefacts** de `CardAst/` et `InteractionIndex.json`. Les compter
ferait dépendre `docs/rules-citations.md` d'une sortie que le dépôt ne porte pas, donc rendrait
`make rules-check` vert ou rouge **selon qu'on a lancé le pipeline**. Les deux fois où ce défaut
a été trouvé, c'est en copiant ces fichiers dans un worktree pour faire tourner `make test` ; un
test les tient dehors dans les deux sens.

Le **rapport lui-même** est dans le même cas et pour une raison plus retorse : `docs/` est dans le
périmètre, donc un rapport qui se lirait lui-même compterait ses propres tableaux comme des
citations, et chaque régénération changerait le compte qu'elle vient d'écrire. **Un recensement
qui ne converge pas ne dit plus rien.**

**Et `document/sections/` depuis le 2026-08-29**, pour une troisième variante de la même règle :
ce répertoire **est** le règlement, recopié verbatim par `split-rulebook.py`. C'est la seconde
colonne qui accuse plutôt que la première :

| | avec l'exclusion | sans |
|---|---|---|
| citations | **17 113** | 19 111 |
| **règles citées** | **1 152** | **2 234** |

Le compte de citations ne monte que de 1 998 — la grammaire est conservatrice et ne lit pas un
`431.2.` de tête de ligne comme une citation. Mais le fichier suivi affirmerait que ce dépôt
s'appuie sur **deux fois plus de règlement qu'il n'en lit**, dont 1 082 règles citées par
elles-mêmes. L'exclusion porte sur un **préfixe** et non sur les 45 noms du jour : une liste
nommée fichier par fichier se périmerait à la première section qu'un Set ajoutera, en silence.

### Les 94 citations vers un numéro que le règlement ne porte pas

Elles portent sur **33 numéros distincts**, et elles ne sont **pas corrigées ici** (⚖️ n°2 de la
task-47 : au-delà de vingt, on liste et on ouvre). Elles se lisent en une phrase : une **révision
antérieure** du règlement numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée.

| Famille | Occurrences | Ce qu'elle nommait |
|---|---|---|
| `472.x` | **20** | les **couches** — elles sont en 473-480 aujourd'hui, et 472 est la victoire |
| `741.x` | **12** | « *alone* » et « *in combat* » — la 740.2.a et la 741 les portent maintenant |
| `181.1`, `182.1.d`, `184.5` | 14 | l'état d'entrée d'un token, et les tokens Gold |
| `459.x` … `466.x` | 19 | le Combat |
| le reste | 19 | `169.10.c`, `355.2.a.1`, `478.3`, `480.5`, `118.1.a`, et cinq **démentis assumés** |

Les cinq derniers sont des citations qu'un texte accompagne de son propre démenti — « *les tailles
ne sont pas en 101.2 / 101.4, ces numéros n'existent pas* », « *`165. Rune Pools` n'a même pas de
`165.1.`* » — ou une notation (`363.x`), ou la règle synthétique `431.6` de ce rejeu. Les réécrire
effacerait ce que leur task avait mesuré.

<a id="l-impact"></a>
## `impact-rulebook.py` — ce que la révision touche

Le croisement du diff et du recensement, et rien d'autre : il ne juge pas, il **n'oublie pas**.
Les trois natures appellent trois travaux différents, et c'est la seule raison pour laquelle il
les sépare :

| Nature touchée | Ce qu'il produit |
|---|---|
| **documentaire** | le renommage mécanique, `sed` avec les **couples exacts**, **non appliqué** |
| **structurelle** | une ligne dans la task d'accompagnement du Set, dont il écrit le squelette |
| **historique** | une **note datée** à poser en tête du fichier — le texte ne bouge pas |

**Le `sed` proposé porte trois bornes que rien n'invente**, et chacune a coûté un défaut au rejeu à
blanc : il borne à gauche (`[^0-9.]`, donc il ne touche ni `1 432` ni `2.432` ni `ogn-432-298`), il
borne à droite (`432` ne renomme pas `4321`), et il **échappe le point** — un `485.7` non échappé
renomme aussi `485X7`. Il va du numéro le **plus haut au plus bas** quand le décalage est positif :
l'ordre inverse renommerait deux fois les mêmes lignes.

**Les citations STRUCTURELLES d'un bloc décalé sont exclues du `sed`** et listées à part : un
numéro qui vit dans un `match`, dans un enum ou dans un dictionnaire fermé se relit, il ne se
renomme pas de la même main qu'un docblock.

**`DATE` est obligatoire et jamais implicite** : le rapport s'appelle
`docs/rules-impact-AAAA-MM-JJ.md` et il est destiné à être suivi. Un `date.today()` ferait qu'un
même rejeu produise deux fichiers à deux jours d'écart — la discipline de `derivedAt` dans les
`.playbook.json`, appliquée à un rapport.

<a id="le-rejeu-a-blanc"></a>
### La répétition à blanc — mesurée

`tools/rules/riftbound/test_impact_rulebook.py` porte `synthesise()`, qui applique au `.md` suivi les
**quatre** gestes d'un Set : une règle insérée (`431.6`), un bloc décalé (`432 → 433`, et toute la
section avec), un texte réécrit (`819. Quick-Draw`) et une règle retirée (`829. Flow`).

    python3 -c "import sys; sys.path.insert(0, 'tools/rules/riftbound'); \
        import test_impact_rulebook as t; open('var/rulebook-set.md', 'w').write( \
        t.synthesise(open(t.RULEBOOK).read()))"
    make rules-diff NEW=var/rulebook-set.md
    make rules-impact NEW=var/rulebook-set.md DATE=2026-08-27 SET=Fixture \
        OUTPUT=var/rules-impact-2026-08-27.md

Le rapport obtenu (**64 Ko**) nomme les quatre familles : **417** numéros décalés dont **2 416**
citations (318 structurelles, 1 705 documentaires, 393 historiques), la **819** avec sa citation
structurelle dans `KeywordDictionary.json`, la **829** retirée et **21 fois** citée, et **225**
règles ajoutées à tarifer.

**La transformation est du CODE et non une fixture de 2 500 lignes**, et c'est une décision : un
règlement synthétique figé se périmerait au premier `make rules-convert`, alors que la
transformation se réapplique au document du jour. Ce que la fixture porte est le **dépôt**
(`fixtures/repo/`, six fichiers dont chaque ligne est un cas), qui n'a pas cette propriété.

---

<a id="rup5"></a>
## Une reconversion de plus : RUP5 (2026-10-09), ce qu'elle a coûté

Le PDF RUP5 **remplace** le PDF suivi, et la révision 2026-07-16 (`.pdf` et `.md` tels quels) part dans
`document/history/` — l'`OLD=` d'un prochain `make rules-diff` ; `cite-rulebook.py` ne lit pas ce répertoire.

Le premier PDF **nouveau** passé par ce chemin (task-216). Trois retouches manuelles au total. `make rules-convert` rend « *Forme OK* » : 130 séparateurs de
page retirés, 3 continuations recollées, 2 451 règles sur une ligne, l'index dérivé à 224 entrées. **Trois défauts
passent quand même**, et aucun garde ne les voit — ils se trouvent en lisant le diff et l'index :

| Défaut | Ce qu'il fait en silence | Traité |
|---|---|---|
| l'en-tête du PDF date la révision `2026-06-18`, la source officielle dit le 9 octobre | `game.rules_version` recevrait une date fausse | retouche manuelle de la ligne 3 |
| la 490.2 sort en titre `#### 490.2. …` | un numéro invisible à **tous** les lecteurs (`HEADING` veut un entier, `RULE` un début de ligne) : 2 493 numéros au lieu de 2 494, sans un mot | retouche manuelle : le `#### ` retiré |
| sept sous-sections des 400 (408, 447, 461, 465, 469, 475, 483) sortent en `NNN. (^) **Nom**` et non en titres | 45 → 38 sections, `360-abilities.md` à 1 885 lignes, la table « Actions de jeu » de l'index **vide** (34 → 0) | retouche manuelle, décision Raulnet (2026-10-10) : `#### NNN. Nom`, la forme de la révision précédente — 45 sections, 35 actions ([task-216 `#sept-sections`](../../../docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#sept-sections)) |

**Le diff, lui, a sous-compté les déplacements** : il apparie par numéro puis par texte identique, donc une règle
déplacée **et** retouchée d'un mot est « retirée » d'un côté, « ajoutée » de l'autre. Sur RUP5 : 707 numéros en blocs
décalés pour **818** numéros qui changent réellement, et trois des quatre « disparues » (413.4.b, 419.3.b, 419.4.b)
sont simplement renumérotées. La table complète s'obtient par un **alignement sur le texte** — publiée au dossier de la
task-216, `#correspondance`.

---

## Ce que `make rules-convert` refuse

- **sans `PDF=`** — il n'y a rien à convertir ;
- **un `OUT=` sous `document/`** — le diff de l'étape suivante a besoin des **deux** documents,
  donc écraser le `.md` suivi détruirait la moitié « avant » de la seule mesure qui compte. Le
  candidat vit dans `var/` jusqu'à ce que le diff soit lu ;
- **un document que `normalize --check` refuse** — il porte encore des règles coupées ;
- **une ligne de forme inattendue entre deux règles** (`index-rulebook --strict`) — la signature
  d'une mise en page qui a changé ;
- **un ORPHELIN** (`convert-rulebook.py`) — un faux numéro qui suit un titre, donc sans règle à
  qui le recoller. Le laisser passer ferait entrer une règle que personne n'a écrite.

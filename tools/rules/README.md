# `tools/rules/` — l'outillage du règlement

Cinq scripts, Python 3 de la **bibliothèque standard** (aucune dépendance, aucune base, aucun
conteneur) plus **un** fichier JavaScript qui ne fait qu'une chose : lire un PDF. Ils vivent hors
de `src/` parce qu'un règlement est un **fichier** et pas une donnée d'application — c'est aussi
pourquoi `make rules-index`, `rules-check` et `rules-diff` sont les seules cibles de ce `Makefile`
à tourner sur l'**hôte**.

| Fichier | Ce qu'il répond | Cible |
|---|---|---|
| `convert.mjs` | le PDF, en markdown **brut** | `make rules-convert` (étape 1) |
| `convert-rulebook.py` | les marques du convertisseur, **comptées** puis retirées | `make rules-convert` (étape 2) |
| `normalize-rulebook.py` | une règle = **une ligne** | `make rules-convert` (3-4), `make rules-check` |
| `index-rulebook.py` | l'index, par **numéro de règle** | `make rules-index`, `make rules-check` |
| `diff-rulebook.py` | quels **numéros** ont changé de sens | `make rules-diff` |

Le runbook qui les enchaîne — déposer, convertir, contrôler, diffuser, importer — est dans
`src/Plugin/Riftbound/CLAUDE.md`, § « Mettre à jour le règlement ». Ce fichier-ci dit d'où vient
le document suivi et **ce qu'une reconversion coûte**, mesuré.

---

## D'où vient `RiftboundCoreRules_en_EN.md` — l'historique, dit par Raulnet le 2026-08-26

Le `.md` suivi **n'a pas été produit par ce dépôt**. Il vient de l'outil **EN LIGNE**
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
  `tools/rules/package.json` et épinglé par `tools/rules/package-lock.json` — **cinq paquets**.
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
   `NumberedMarkdownRulebookParser` — « *Sections come at two heading levels, `###` and `####`,
   with no difference in meaning* ». Seul `##` distingue une Partie, et lui survit à la
   conversion ;
3. **l'index est IDENTIQUE**, mesuré : 227 entrées, 261 lignes, la même table à la ligne près —
   `index-rulebook.py` teste `level >= 3` et jamais une égalité.

**Une seule chose en dépendait, et c'était un défaut** : le motif de la ligne de révision de
`index-rulebook.py` exigeait `#### Last Updated:`. Il était le **troisième** lecteur de cette
ligne et le seul étroit — `NumberedMarkdownRulebookParser::VERSION` et `diff-rulebook.py`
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

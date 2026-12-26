# `tools/rules/cyberpunk/` — l'outillage du règlement CYBERPUNK TCG

Sept scripts et un module (`pdf_figures.py`), Python 3 de la **bibliothèque standard**, écrits pour **un seul document** : les
Comprehensive Rules officielles de Cyberpunk TCG (révision « NOV 17, 2026 »), dont le PDF suivi est
`src/Plugin/CyberpunkTCG/document/RULECyberpunkTCG_EN_2026-11-17.pdf` et la conversion
`src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md` (1 042 lignes).

**Ils n'importent rien de `tools/rules/riftbound/` ni de `tools/rules/onepiece/`, et réciproquement**
([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) — pas une
fonction, pas une regex, pas une constante. Ce qui se partage est le contrat `make … GAME=…`
(`../README.md`), et un test de frontière le tient dans les deux sens.

| Fichier | Ce qu'il répond | Cible |
|---|---|---|
| `convert-rulebook.py` | le PDF → le markdown, dans la forme que les trois autres lisent | `make rules-index GAME=cyberpunk`, `make rules-check` |
| `index-rulebook.py` | l'index — chapitres, sous-titres, termes, **renvois**, anomalies | idem |
| `split-rulebook.py` | le règlement **découpé**, un fichier par chapitre | idem |
| `diff-rulebook.py` | deux révisions comparées règle par règle, renumérotations suivies | à la main |
| `convert-faq.py` | le PDF de la FAQ officielle → `FAQ_Cyberpunk_TCG_EN.md`, une entrée `Qn`/`An` par question | `make rules-index GAME=cyberpunk`, `make rules-check` |
| `index-faq.py` | `FAQ_INDEX.md` : chaque section de carte rattachée au corpus, les questions générales par icône | idem |
| `check-values.py` | les règles que les **values** citent : même texte, même numéro ? ; `--print` donne l'empreinte d'une règle | `make rules-check` |
| `pdf_figures.py` | le **texte alternatif** de chaque `Figure`, lu dans le PDF lui-même dans l'ordre de l'arbre balisé, posé sur l'arbre de `pdfinfo -struct-text` ; importé par les deux conversions | — |
| `rules.mk` | la recette, chargée par le `Makefile` racine | — |

---

## La conversion — deux lectures du même PDF

Le PDF est la page officielle imprimée par un navigateur (57 pages). `convert-rulebook.py` le lit
deux fois, par **poppler** sur l'hôte, et chaque lecture sert à ce qu'elle sait faire ; le texte
alternatif des icônes, lui, est lu dans le PDF même :

| Lecture | Ce qu'elle donne | Ce qu'elle ne donne pas |
|---|---|---|
| `pdftotext -layout` | le **texte** et sa mise en page : le numéro dans sa colonne, le texte dans la sienne, les sous-titres en retrait, les espaces entre les mots | les **icônes**, qui sont des images : il reste un blanc à leur place |
| `pdfinfo -struct-text` | l'arbre **balisé** de la page : ses blocs, ses feuilles de texte, la place de chaque `Figure` | un texte fiable : les éléments `Strong`/`Em` y manquent (l'étiquette `EXAMPLE:`), les lignes y sont collées sans espace ; ni le texte alternatif d'une `Figure`, que la version de poppler imprime ou non |
| `pdf_figures.py` | le `/Alt` de chaque `/Figure`, lu dans les objets du PDF en parcourant l'arbre depuis `/StructTreeRoot`, la n-ième posée sur la n-ième `Figure` de l'arbre de `pdfinfo` | ce qu'un lecteur des PDF de Skia ne lit pas — table d'objets en flux, mise à jour incrémentale, `/Alt` hors ASCII sans marque UTF-16 — et qu'il **refuse** en le nommant |

**Un désaccord arrête la conversion** (sortie 2, `ÉCHEC : …`) : un nombre de `Figure` différent dans l'arbre de
`pdfinfo` et dans le PDF, un texte que poppler imprime encore et qui n'est pas celui du PDF, un objet introuvable.
Une icône perdue ou décalée ne s'écrit jamais en silence. Mesuré : 70 `Figure` au règlement (66 `/Alt` en chaîne
littérale, 4 en UTF-16BE hexadécimal — les quatre schémas), 166 à la FAQ, toutes avec leur `/Alt`
([ADR 0882](../../../docs/adr/0882-le-texte-alternatif-des-icones-cyberpunk-se-lit-dans-le-pdf.md)).

**Une icône est posée là où son contexte la désigne** : le texte de l'arbre qui la précède et celui
qui la suit sont contigus dans le texte de la mise en page, une fois les blancs retirés, et la
recherche avance dans l'ordre du document. Elle s'écrit `{ALT}` (`{ADRENALINE}`, `{Spend Icon}`),
avec l'espace que l'arbre lui donne. Un sous-titre numéroté qui n'est **qu'une** icône prend son
texte alternatif nu pour titre (`##### 11.27 ADRENALINE`) ; un sous-titre qui a son propre texte le
garde, et l'icône qui le précède est retirée (`##### 11.19 (SPEND ICON)`).

**Ce qui est retiré est compté** (`--report`) : en-têtes et pieds de page de l'impression, table des
matières, légendes des quatre figures, crédits. **Ce qui n'est pas rangé est listé**, jamais deviné :
une icône que son contexte ne retrouve pas, un sous-titre numéroté sans titre, une ligne qu'aucune
forme ne lit — écrite telle quelle, pour que l'index la publie en anomalie. Mesuré sur la révision
« NOV 17, 2026 » : 56 icônes posées, 8 sous-titres tirés d'une icône, 3 mots recollés après leur
trait d'union, 5 phrases sans numéro sous un sous-titre numéroté, **aucune** ligne non rangée.

**Le markdown est un DÉRIVÉ** : `rules-check` lance `convert-rulebook.py --check`, et une retouche à la
main du document le fait rougir. Sans `pdftotext` ou `pdfinfo`, `rules.mk` saute la conversion et le
dit ; les deux autres dérivés restent vérifiés.

## Ce que le document porte

| | Compte | Forme |
|---|---|---|
| révision | 1 | `## NOV 17, 2026` — la date que le PDF imprime sous `LAST UPDATED`, au même rang qu'un chapitre |
| chapitres | **11** | `## 01 GAME OVERVIEW` … `## 11 TERMS` ; le numéro du chapitre EST le premier segment de ses règles |
| sous-titres | **102** | tous `#####` — **61 numérotés**, **41 nus** |
| règles | **619** | `N.N[.N…]`, profondeur 2 à 6, **0 doublon** |
| renvois | **70** | **le numéro de la cible suivi de son nom** (« *See 11.8 Draw* »), deux par nom seul — **70 résolus**, **0 non** |
| glossaire | **28 termes en 5 groupes** | le chapitre `TERMS`, repéré par son TITRE et jamais par son numéro |
| anomalies | **5** | ce que la grammaire a vu sans pouvoir le ranger |

**Dans l'index, ces comptes se lisent 11 / 33 / 36 / 28** : les 28 termes et les 5 groupes du
glossaire quittent les deux premières tables pour leurs tables à eux.

## Ce que l'index publie, et ce qu'il refuse de fabriquer

Six tables, mécaniques, sans curation — « si une règle porte un nom, elle est dans l'index » :

- **Chapitres**, **Sous-titres numérotés**, **Sous-titres sans numéro**, chacun avec sa description
  tronquée à **120 caractères** ;
- **Termes**, une table par groupe nu, dans l'ordre du document ;
- **Renvois**, résolus vers le chapitre ou le sous-titre qu'ils désignent — et **les non résolus sont
  listés avec leur motif**, jamais tus ;
- **Anomalies**, avec leur ligne et leur motif.

**Un renvoi numéroté se résout par son numéro, et son nom doit être le titre que ce numéro porte.**
Un chapitre se cite sans son zéro (`See 10 EFFECTS`), un chemin descend dans le chapitre
(`See 9 ATTACK, FIGHT, AND STEAL > Ending an Attack`), et deux renvois réunis par un `and` suivi d'un
numéro sont deux renvois (`See 11.11 Pay and 11.20 X €$`). Un numéro et un nom en désaccord ne se
résolvent pas : choisir l'un des deux serait deviner.

**Un renvoi par nom seul se lit sans aucune souplesse sur le NOM** — ni pluriel, ni `&` pour `and`,
ni chapitre deviné, et un nom que deux titres portent reste non résolu. Ce qui n'est PAS refusé est
la ponctuation et l'espace autour du chevron (`GAME OVERVIEW >Lose Conditions`) : la casse et la
ponctuation ne portent aucune information, le reste si.

**Un sous-titre sans aucune règle le DIT** (`(aucune règle)`) plutôt que d'emprunter la description de
son voisin : `CARD DATA`, suivi directement de `3.9 NAME`, est dans ce cas, plus huit chapitres qui
s'ouvrent sur un sous-titre.

### La largeur d'une description est MESURÉE, et elle n'est pas celle de l'autre règlement

`DESCRIPTION_WIDTH = 120`, là où Riftbound publie 110. Le critère est la **première phrase** : dans ce
document une règle se définit dans sa première phrase (« *"Draw" is a game action in which you move
the top card of your deck to your hand.* ») et ce qui suit la précise. Mesurée sur la révision
« SEP 1, 2026 » ([task-108](../../../docs/tasks/task-108-index-et-guide-du-reglement-cyberpunk.md)),
la première phrase tenait entière à 90 % à 120 caractères, et aucun gain n'apparaissait à 125.

## Les anomalies — publiées, jamais corrigées

Le générateur **lit** `document/` et n'y écrit jamais, et le document ne se corrige pas à la main : il
est la conversion du PDF. Les **cinq** anomalies sont les phrases sans numéro qui suivent
`8.11 SELL FOR TURN` … `8.15 ATTACK` (`prose hors EXAMPLE/TIP`) : le PDF les imprime ainsi.

**`11.21` et `11.26` existent bel et bien comme RÈGLES** : ce sont les phrases d'introduction de
`TRIGGER KEYWORDS` et `EFFECT KEYWORDS`, deux groupes nus. Un test le tient.

**`--strict` existe et n'est PAS branché dans `make rules-check`** : il refuserait un document qui
porte ces anomalies, donc il rendrait la garde rouge en permanence pour un défaut que le générateur
n'a pas le droit de réparer.

## Le découpage : un fichier par CHAPITRE

⚖️ n°2 de la task-108, tranché option A. **11 fichiers**, `01-game-overview.md` … `11-terms.md` — et
`ls sections/` est la table des premiers segments de numéro, ce qu'aucun découpage par sous-titre ne
donnerait (41 des 102 n'ont pas de numéro).

Le motif est un **coût en tokens** et pas une insuffisance du `grep`, qui reste le premier accès :

| | lignes | octets | ~tokens |
|---|---|---|---|
| le document entier | 1 042 | 79 895 | **~20 000** |
| un chapitre, en médiane | 60 | 5 110 | **~1 300** |
| le plus gros (`11-terms.md`) | 266 | 21 794 | ~5 400 |
| le plus petit (`02-golden-rules.md`) | 50 | 3 532 | ~880 |
| l'index | 258 | 20 106 | ~5 000 |

**Les trois propriétés d'un dérivé sûr** sont écrites pour lui et non importées : le corps est
**verbatim** (un intervalle de lignes, aucune réécriture), il **retire** ce qu'il ne dérive plus et
`--check` refuse un fichier **en trop**, et une ligne numérotée hors de tout chapitre est un
**REFUS** — zéro orpheline sur ce document, mesuré.

## La FAQ officielle — `convert-faq.py` et `index-faq.py`

La FAQ (« Rules FAQ », révision « NOVEMBER 9, 2026 », 51 pages) a son PDF suivi
(`document/FAQ_Cyberpunk_TCG_EN_2026-11-09.pdf`) et deux dérivés. **Sa conversion prend les deux lectures dans
l'autre sens que le règlement** : l'arbre balisé y est propre (un `H2` par section, un `H3` par carte, un `LI` par
entrée, la question dans son `P`, la réponse après) et donne la structure et la place des icônes, leur texte
alternatif étant lu dans le PDF par `pdf_figures.py` comme au règlement ; la mise en page ne sert
qu'à rendre l'espace que l'arbre colle à chaque coupure de ligne. Une icône collée à son texte sur une coupure de
ligne reste collée et est listée — un navigateur coupe aussi contre une image sans espace. Mesuré : 310 questions,
141 sections de carte, 166 icônes, 5 icônes collées listées, rien de non rangé
([la fiche](../../../docs/tasks/cyberpunk/E0-reglement/1.2-la-faq-officielle-convertie-et-indexee-par-carte.md)).

**L'index lit aussi le corpus suivi** (`Cards/cards.json`) : une section se rattache à la carte dont `NOM: SOUS-TITRE`
est son titre, sans la casse ni la ponctuation ; zéro ou deux cartes, et elle reste non rattachée, avec les cartes de
même nom nommées. Un corpus qui renomme une carte fait donc rougir `rules-check`.

<a id="values"></a>
## Les règles que les values citent — `check-values.py`

La déclaration des values (`src/Plugin/CyberpunkTCG/Resources/Values/values.json`) porte, pour chaque règle citée, son
numéro, la révision où elle a été lue et l'**empreinte** (SHA-256) de son texte. La garde relit le règlement :

| Message | Ce qui s'est passé | Quoi faire |
|---|---|---|
| `RENUMÉROTÉE` | le même texte est sous un autre numéro, qu'elle donne | corriger l'adresse, dans le fichier et dans le dossier des values |
| `RÉÉCRITE` | un autre texte est sous ce numéro, qu'elle imprime | relire la déclaration, puis reposer l'empreinte |
| `DISPARUE` | ni le numéro ni le texte ne se retrouvent | relire la déclaration ; `diff-rulebook.py` rapproche les textes proches |
| `SANS EMPREINTE`, `SANS CITATION` | un numéro écrit dans le fichier ou dans `document/values/README.md` n'est pas dans `rules`, ou l'inverse | ajouter ou retirer l'entrée |

```bash
python3 tools/rules/cyberpunk/check-values.py src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md --print 8.6.4
```

- **Aucune option ne réécrit le fichier** : `--print` donne l'entrée à recopier, une fois la règle relue.
- **L'empreinte ignore** la typographie, les blancs et le numéro d'un renvoi (`See 11.8 Draw`) ; le nom de la cible compte.
- **Un numéro de sous-titre** (`8.11`) vaut pour toute sa section : son titre et tout ce qui est écrit dessous.
- **Les blocs `EXAMPLE:` et `TIP:` ne comptent pas** : un exemple réécrit ne fait pas rougir.
- **Une nouvelle révision seule ne fait pas rougir** : un texte inchangé reste vert, et `revision` dit où il a été lu.

## Le relevé de deux révisions — `diff-rulebook.py`

Un diff par numéro seul ne dit rien d'utile ici : la révision « NOV 17, 2026 » a renuméroté le
glossaire (`11.5 DRAW` est devenu `11.8 DRAW`). Le relevé classe chaque règle par numéro (identique,
renvoi ou icône seuls, texte changé), puis suit par le texte les numéros apparus et disparus
(renumérotée, renumérotée et reformulée, ajoutée, retirée). Il n'est branché dans aucune garde : il
compare deux fichiers qu'on lui donne, l'ancien se reprenant de l'historique git.

## Ce que cet outillage n'a PAS, et ce qui le débloquerait

- **pas d'`impact`** — il croise un diff avec un recensement de citations ; seules les values en ont une, gardée plus haut ;
- **pas de recensement** — rien dans `src/` ne cite un numéro de ce règlement.

Le jour où ils auront un occupant, ils s'écriront **ici**, pour ce format, et n'importeront rien d'un
autre plugin.

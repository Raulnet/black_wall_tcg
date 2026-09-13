# `tools/rules/cyberpunk/` — l'outillage du règlement CYBERPUNK TCG

Deux scripts, Python 3 de la **bibliothèque standard**, écrits pour **un seul document** :
`src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md`, les Comprehensive Rules
officielles (« SEP 1, 2026 », 1 005 lignes).

**Ils n'importent rien de `tools/rules/riftbound/`, et réciproquement**
([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md), décision
Raulnet du 2026-09-13) — pas une fonction, pas une regex, pas une constante. Ce qui se partage est
le contrat `make … GAME=…` (`../README.md`), et un test de frontière le tient dans les deux sens.

| Fichier | Ce qu'il répond | Cible |
|---|---|---|
| `index-rulebook.py` | l'index — chapitres, sous-titres, termes, **renvois**, anomalies | `make rules-index GAME=cyberpunk`, `make rules-check` |
| `split-rulebook.py` | le règlement **découpé**, un fichier par chapitre | idem |
| `rules.mk` | la recette, chargée par le `Makefile` racine | — |

---

## Pourquoi un générateur à lui — mesuré, jamais supposé

Aucun outil du dépôt ne savait lire ce document, et c'est une question de **grammaire** :

| Outil de Riftbound | Sur ce document | Pourquoi |
|---|---|---|
| `index-rulebook.py` | **0 entrée** | sa grammaire est `^(#+) (\d+)\. Titre` et `^(\d+(\.[0-9a-z]+)*)\. texte` — un numéro suivi d'un **POINT** ; ici `## 01 GAME OVERVIEW` et `1.4.1 The Official…`, un numéro suivi d'une **ESPACE** |
| `split-rulebook.py` | **0 section** | il importe la même grammaire de titres |
| `diff-rulebook.py` | — | même motif, même point requis |
| `normalize-rulebook.py` | — | « une règle = une ligne » n'est pas la forme de ce document : ses `EXAMPLE:` tiennent sur trois lignes, entre deux règles |
| `NumberedMarkdownRulebookParser` (PHP) | 0 règle | c'est le motif du débranchement de `cyberpunk:rules:import` (décision Raulnet, 2026-09-04) — **inchangé** |

Que ces cinq lignes soient rouges n'est pas un manque à combler : c'est la frontière entre deux
plugins, lue du bon côté.

## Ce que le document porte, mesuré le 2026-09-13

| | Compte | Forme |
|---|---|---|
| révision | 1 | `## SEP 1, 2026` — **aucun** `Last Updated:`, et elle est au même rang qu'un chapitre |
| chapitres | **11** | `## 01 GAME OVERVIEW` … `## 11 TERMS` ; le numéro du chapitre EST le premier segment de ses règles |
| sous-titres | **95** | `#####` ×85 et `####` ×10, sans différence de sens — **56 numérotés**, **39 nus** |
| règles | **603** | `N.N[.N…]`, profondeur 2 à 6, **0 doublon** |
| renvois | **63** | **par NOM** et jamais par numéro — **57 résolus**, **6 non** |
| glossaire | **24 termes en 5 groupes** | le chapitre `TERMS`, repéré par son TITRE et jamais par son numéro |
| anomalies | **14** | ce que la grammaire a vu sans pouvoir le ranger |

**56 numérotés et non 55** : le cadrage avait compté avant d'écrire la grammaire du numéro placé
**après** le titre (`##### DEFEATED 11.19`). C'est la grammaire qui décide du compte, et elle le
range avec les numérotés — en publiant l'anomalie à côté.

**Dans l'index, ces comptes se lisent 11 / 32 / 34 / 24** : les 24 termes et les 5 groupes du
glossaire quittent les deux premières tables pour leurs tables à eux.

## Ce que l'index publie, et ce qu'il refuse de fabriquer

Six tables, mécaniques, sans curation — « si une règle porte un nom, elle est dans l'index » :

- **Chapitres**, **Sous-titres numérotés**, **Sous-titres sans numéro**, chacun avec sa description
  tronquée à **120 caractères** ;
- **Termes**, une table par groupe nu, dans l'ordre du document ;
- **Renvois**, résolus vers le chapitre ou le sous-titre qui porte ce titre — et **les non résolus
  sont listés**, jamais tus. C'est la seule table que l'index de Riftbound n'a pas, ses renvois
  étant déjà des numéros ;
- **Anomalies**, avec leur ligne et leur motif.

**Un sous-titre sans aucune règle le DIT** (`(aucune règle)`) plutôt que d'emprunter la description
de son voisin : les 1.13-1.17 vivent sous `RESOLVE AS MUCH AS POSSIBLE` et non sous
`LOSE CONDITIONS`, qui les précède. Cinq sous-titres et trois groupes sont dans ce cas, plus quatre
chapitres qui s'ouvrent sur un sous-titre.

**Aucune souplesse n'est appliquée au NOM d'un renvoi** — ni pluriel, ni `&` pour `and`, ni
chapitre deviné. Les six non résolus sont des **défauts du document**, et les résoudre
approximativement les cacherait :

| Renvoi | Ce qu'il a | Ce que le document porte |
|---|---|---|
| `CARD TYPES > Gear` | un singulier | le sous-titre est `GEARS` |
| `EFFECTS > Valid & Invalid Effects` | une esperluette | le sous-titre est `VALID AND INVALID EFFECTS` |
| `GOLDEN RULES > Resolve as Much as Possible` | le mauvais chapitre | ce sous-titre est dans `01 GAME OVERVIEW` |
| `Pay and X €$` | **deux** cibles dans un renvoi | `11.8 PAY` et `11.16 X €$` |
| `Call a Legend` (9.8) | un nom **ambigu** | `8.12 CALL A LEGEND` **et** `11.11 CALL A LEGEND` — en choisir un serait deviner |
| `Hidden Areas` | — | aucun chapitre ni sous-titre ne porte ce titre |

**Ce qui n'est PAS refusé est l'espace autour du chevron** : `GAME OVERVIEW >Lose Conditions`
(ligne 538) se lit, parce qu'une espace perdue à la conversion n'est pas une information — le
chevron est le séparateur, la strictesse porte sur le nom.

### La largeur d'une description est MESURÉE, et elle n'est pas celle de l'autre règlement

`DESCRIPTION_WIDTH = 120`, là où Riftbound publie 110. Le critère est la **première phrase** :
dans ce document une règle se définit dans sa première phrase (« *"Draw" is a game action in which
you move the top card of your deck to your hand.* ») et ce qui suit la précise. Sur les 92
descriptions publiées, cette première phrase fait **77,5 caractères en médiane**, et la proportion
qui tient entière est de 77 % à 100, **83 % à 110**, **90 % à 120**, 90 % à 125 (aucun gain pour
cinq caractères de plus) et 92 % à 130. Le genou est à 120.

## Les quatre défauts de conversion — publiés, jamais corrigés

Le générateur **lit** `document/` et n'y écrit jamais. Une correction se fait dans le document, et
la régénération la fait disparaître de la table des anomalies :

1. un sous-titre porte son numéro **après** son titre — `##### DEFEATED 11.19` ;
2. **cinq** sous-titres nus n'ont aucune règle avant le suivant (`LOSE CONDITIONS`,
   `CARDS CAN BREAK RULES`, `“CAN'T” SUPERSEDES “CAN”`, `PLAYERS ACTIVATE WITH DISCRETION`,
   `RESPECT YOUR RIVAL`) ; **trois** des cinq groupes du glossaire sont dans le même cas
   (`GENERAL TERMS`, `GAME ACTIONS`, `ACTIVATION SHORTHAND`) ;
3. un **glyphe d'icône est tombé du PDF** — « *A Rival plays a Unit with , which allows it…* »
   (ligne 79), et six blocs `EXAMPLE:` ont leur corps **avant** leur étiquette ;
4. **`11.17` et `11.22` existent bel et bien comme RÈGLES** — le cadrage demandait de vérifier
   plutôt que de supposer. Ce sont les phrases d'introduction de `TRIGGER KEYWORDS` et
   `EFFECT KEYWORDS`, deux groupes nus : rien ne manque au document, c'est sa façon d'introduire
   un groupe. Un test le tient.

**`--strict` existe et n'est PAS branché dans `make rules-check`** : il refuserait un document qui
porte ces quatorze anomalies, donc il rendrait la garde rouge en permanence pour un défaut que le
générateur n'a pas le droit de réparer.

## Le découpage : un fichier par CHAPITRE

⚖️ n°2 de la task-108, tranché option A. **11 fichiers**, `01-game-overview.md` …
`11-terms.md` — et `ls sections/` est la table des premiers segments de numéro, ce qu'aucun
découpage par sous-titre ne donnerait (39 des 95 n'ont pas de numéro, cinq n'ont pas de règle).

Le motif est un **coût en tokens** et pas une insuffisance du `grep`, qui reste le premier accès :

| | lignes | octets | ~tokens |
|---|---|---|---|
| le document entier | 1 006 | 73 851 | **~18 500** |
| un chapitre, en médiane | 65 | 5 235 | **~1 300** |
| le plus gros (`11-terms.md`) | 211 | 14 505 | ~3 600 |
| le plus petit (`02-golden-rules.md`) | 59 | 3 450 | ~860 |
| l'index | 254 | 18 717 | ~4 700 |

**Les trois propriétés d'un dérivé sûr** sont écrites pour lui et non importées : le corps est
**verbatim** (un intervalle de lignes, aucune réécriture), il **retire** ce qu'il ne dérive plus et
`--check` refuse un fichier **en trop**, et une ligne numérotée hors de tout chapitre est un
**REFUS** — zéro orpheline sur ce document, mesuré.

## Ce que cet outillage n'a PAS, et ce qui le débloquerait

- **pas de `diff`** — aucune seconde révision n'existe, donc rien à comparer ;
- **pas d'`impact`** — il croise un diff avec un recensement de citations, et il n'y a ni l'un ni
  l'autre ;
- **pas de recensement** — rien dans `src/` ne cite un numéro de ce règlement : le plugin est
  « Règlement seul » (`.agent/plugin.md`) ;
- **pas de `convert`** — le PDF est dans `document/`, et personne ne l'a reconverti depuis ce
  dépôt.

Le jour où un PDF suivant arrivera, ils s'écriront **ici**, pour ce format, et n'importeront rien
d'un autre plugin.

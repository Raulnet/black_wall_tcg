# `tools/rules/` — le CONTRAT de l'outillage du règlement

Ce dossier ne porte **aucun outil**. Il porte un **contrat** et une **garde** :

| Fichier | Ce que c'est |
|---|---|
| `README.md` | ce fichier — ce qu'un dossier de plugin doit fournir |
| `test_boundary.py` | la garde de la frontière, lancée par `make rules-check` **avant** toute recette |
| `{plugin}/` | l'outillage d'un jeu, écrit pour SON format et pour lui seul |

**Un plugin ne partage aucun outil avec un autre**
([ADR 0064](../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md), décision
Raulnet du 2026-09-13) : ce qui se partage vit au Core, par une interface. Ici l'interface est le
contrat `make … GAME=…` ci-dessous, et **rien d'autre** — pas une fonction, pas une regex, pas une
constante. Deux plugins qui partageraient une fonction en partageraient la dérive.

Ce n'est pas une précaution en l'air : `tools/rules/*.py` a longtemps porté l'outillage de
Riftbound sous un nom générique, et son docstring affirmait lire « *les deux règlements numérotés
du dépôt* ». Ce qui le rendait vrai est que le document Cyberpunk d'alors — une restitution non
officielle — avait été **écrit dans le format de Riftbound**. Son remplacement par les
Comprehensive Rules officielles en a retiré la seule justification, et la task-108 a rangé chaque
outillage sous son nom.

---

## Le contrat : deux cibles, résolues par `GAME=`

| Commande | Ce qu'elle fait |
|---|---|
| `make rules-index GAME={plugin}` | régénère les dérivés du règlement de CE jeu |
| `make rules-check GAME={plugin}` | vérifie les dérivés de CE jeu |
| `make rules-check` | vérifie **tous** les plugins qui ont un outillage — la garde d'avant-merge |

`GAME ?= riftbound` garde son défaut, comme partout dans ce `Makefile` (`game-create`,
`rules-import`, `decks-import`). **Le `Makefile` racine n'énumère aucun jeu** : il boucle sur les
dossiers qui portent une recette, donc un `tools/rules/magic/` déposé demain entre dans
`make rules-check` sans qu'on écrive une ligne.

**Sans `GAME`, `rules-check` les vérifie TOUS**, et c'est délibéré : une garde par jeu à taper est
une garde qu'on oublie.

## Ce qu'un dossier de plugin doit fournir

**Un seul fichier est obligatoire** — `tools/rules/{plugin}/rules.mk`, chargé par `make -f` depuis
la racine du dépôt (les chemins y sont donc relatifs à la racine). Il déclare **deux** cibles :

```make
.PHONY: rules-index rules-check

rules-index:   # régénère les dérivés — ils dérivent du même document et se périment ensemble
rules-check:   # vérifie les dérivés, et lance les tests de l'outillage
```

Tout le reste est **libre, et c'est le point** : ce qu'une cible FAIT n'est pas le même d'un
plugin à l'autre, parce que ce n'est pas le même document.

| | Riftbound | Cyberpunk TCG | One Piece |
|---|---|---|---|
| dérivés écrits | **3** — index, sections, recensement des citations | **3** — le markdown converti du PDF, l'index, les chapitres | **3** — le markdown converti du PDF, l'index, les chapitres |
| gardes posées | **5** | **4** | **4** |
| ce qu'il a en plus | `diff`, `impact`, `convert`, `normalize` | `convert` (PDF → markdown, `pdftotext` et `pdfinfo`), `diff` (règle par règle, renumérotations suivies) | `convert` (PDF → une entrée par ligne, `pdftotext`) |
| ce qu'il n'a pas | — | recensement et `impact` (rien dans `src/` ne cite un numéro) | ni recensement, ni `diff`, ni `impact` (aucune seconde révision, rien dans `src/` ne cite un numéro) |

Ce que chaque dossier lit et refuse est dit au plus près de son document : `riftbound/README.md`,
`cyberpunk/README.md`, et pour One Piece le guide du plugin (`src/Plugin/OnePieceCardGame/CLAUDE.md`) et le docstring de
chacun de ses outils.

## La garde de la frontière — `test_boundary.py`

Elle tient l'ADR **dans les deux sens** et vit ici parce qu'elle n'appartient à aucun plugin :

- **aucun fichier de code d'un plugin ne nomme le dossier d'un autre** — lu sur les imports et les
  chaînes non-docstring d'un `.py`, sur les lignes non commentées d'un `.mk`. La **prose** est
  exclue : un docstring a le droit de nommer l'autre plugin pour dire qu'il n'en dépend pas, et
  c'est même ce qu'on lui demande ;
- **chaque dossier porte un `rules.mk`** déclarant les deux cibles du contrat. Un dossier sans
  recette est un outillage qu'aucune garde ne vérifie, ce qui est pire qu'un outillage absent ;
- **au moins deux plugins sont comparés**, sinon la garde serait verte par vacuité.

## Pourquoi ce dossier vit hors de `src/`

Un règlement est un **fichier**, pas une donnée d'application, et ces scripts sont du Python 3 de
la **bibliothèque standard** — aucune dépendance, aucune base, aucun corpus. C'est aussi pourquoi
les cibles du règlement sont les seules de ce `Makefile` à tourner sur l'**hôte** : le conteneur
`php` n'a pas d'interpréteur Python et n'a aucune raison d'en avoir un.

**Une exception, et une seule** : `make rules-convert` lit un **PDF**, ce que la bibliothèque
standard ne sait pas faire — elle passe par le conteneur `node`. C'est une cible de Riftbound,
déclarée dans sa recette.

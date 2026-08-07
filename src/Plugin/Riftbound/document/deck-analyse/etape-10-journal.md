# Étape 10 — journal de chantier

> **L'état officiel de l'étape est dans [`roadmap.md`](roadmap.md#etape-10)**, qui reste le seul
> endroit du dossier disant ce qui n'existe pas encore. Ce fichier porte le **chemin** — le
> découpage en tâches, ce que chacune vérifie et ce qu'elle a trouvé — et disparaît quand l'étape
> est livrée. Même contrat que [le journal de l'étape 6](etape-6-journal.md), et que celui de
> l'étape 11, replié dans la roadmap le 2026-08-07.
>
> Les quatre interdits de l'étape sont dans [`roadmap.md`](roadmap.md#etape-10) et ne sont pas
> recopiés ici.

**Objet : qu'une politique et un critère puissent nommer le plan qu'ils servent.** Le livrable est
la [table croisée](roadmap.md#etape-10-croise), pas la diagonale — une politique mesurée contre son
propre plan a raison par construction.

<a id="reprise"></a>
## Reprise — mesurer, pas se souvenir

```bash
make start && make test && make stan
make ast-report LIMIT=5     # unresolved 0, unparsed 0, gaps : 2 sites SILENT_DISCARD connus
git log --oneline -8
```

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Ce que le critère universel ne dit pas — mesuré | **fait** (2026-08-08) |
| [1](#t1) | Rendre le critère **séparable et nommé** — sans rien déplacer | à faire |
| [2](#t2) | Un **second critère**, celui que le corpus réclame | à faire |
| [3](#t3) | Le playbook **déclaré** — **une décision en ouverture** | à faire |
| [4](#t4) | La table croisée | à faire |
| [5](#t5) | Les gardes, et la remesure | à faire |

---

<a id="t0"></a>
## 0. Ce que le critère universel ne dit pas — **fait** (2026-08-08)

Le cadrage affirmait que le critère de l'étape 6 est universel alors que les decks ne le sont pas.
C'est une affirmation, et elle se mesure. `openingHandKeep.keepable` est distribué sur les 34 decks
du corpus, et il porte le critère `at_least_one_playable_card` — le seul qui existe.

```
min 0,502   q1 0,859   médiane 0,911   q3 0,941   max 0,986      (34 decks)
```

<a id="t0-sature"></a>
### Le critère **sature**, et il sature là où il faudrait qu'il parle

**20 decks sur 34 sont à 0,90 ou plus.** Pour les deux tiers du corpus, le critère répond « garde »
neuf fois sur dix ou davantage : il ne discrimine presque rien, donc l'optimiser ne peut presque
rien rapporter. C'est exactement ce que l'étape 6 avait mesuré sans l'expliquer — `keep` ne coûte
que **+0,1404** de jouabilité au tour 1 face à l'oracle, et le critère **sature dès le tour 2**.

Le classement dit mieux que la distribution. Voici les deux extrémités :

| Les plus bas | | Les plus hauts | |
|---|---|---|---|
| `Garen Proving Grounds` | 0,502 | `Rumble Mecha Zero Battering Ram` | 0,986 |
| `Lux Proving Grounds` | 0,667 | `Lux Infinite Combo` | **0,983** |
| `Vex Spiderlings` | 0,702 | `Endless Riches Jinx` | **0,982** |
| `Voilbear Dragon Storm` | 0,768 | `Best Of Ivern Rqutrecht` | **0,974** |
| `Orn Power Nexus 9 Seals` | 0,778 | `Lux Infinite 1` | **0,967** |

**Les quatre decks les mieux notés sont des decks combo.** C'est le résultat de la tâche, et il est
plus fort que « le critère est universel » : il est universel *et* il est le plus flatteur
précisément pour les decks dont le plan n'est pas le sien. Dire que `Lux Infinite Combo` garde sa
main 98,3 % du temps ne renseigne sur rien — cela dit que le deck est bon marché, pas que la main
sait exécuter la combo.

**Le sens de l'erreur est donc connu d'avance** : un critère par plan ne peut que faire *baisser*
ces chiffres-là, puisqu'il ajoute une exigence à une main qui satisfaisait déjà la seule qu'on lui
posait. Une valeur qui monterait serait un défaut, pas un raffinement — la même règle de direction
que l'[étape 11](roadmap.md#etape-11) s'était donnée, à l'envers.

<a id="t0-acquis"></a>
### Ce qui est acquis et n'a pas à être re-dérivé

| Fait | Où il est |
|---|---|
| `criterion` est un champ nommé qui ne prend qu'une valeur | `openingHandKeep`, 34 decks, tous `at_least_one_playable_card` |
| une politique est déjà nommée et résolue depuis son nom | `MulliganPolicy::name()`, `MulliganPolicyCatalog` |
| « les cartes qui comptent » est déjà une entrée déclarée | `targetCards`, `combos`, `roles` |
| la mesure est déjà découpée par **position** | 4 blocs : 2 sièges × 2 côtés ([étape 6](roadmap.md#etape-6)) |
| le prédicat de jouabilité est déjà partagé par trois appelants | `TurnOnePlayability`, une règle et trois approvisionnements |

<a id="t0-etape4"></a>
### L'étape 4 ne bloque pas celle-ci, et c'est une lecture à assumer

Le hors-périmètre de l'étape 11 disait que l'étape 10 « demande de trancher l'[étape 4](roadmap.md#etape-4)
d'abord ». À la relecture, ce que l'étape 10 emprunte à l'étape 4 est son **principe** — un
archétype est un prior déclaré, jamais un verdict — et non son livrable, qui est un classifieur
citant les KPI qui le produisent.

Or un playbook **déclaré** n'a pas besoin d'être classé : il est écrit par quelqu'un. L'étape 4
resterait bloquante si l'étape 10 voulait *deviner* le plan d'un deck, et c'est exactement son
premier interdit. Les deux étapes se rejoignent sur la règle, pas sur l'ordre.

---

<a id="t1"></a>
## 1. Rendre le critère séparable et nommé — à faire

**Cette tâche ne doit déplacer aucune valeur, et c'est ce qui la rend vérifiable.**

Le critère est aujourd'hui câblé en dur : `MulliganMeasurementRunner::handHoldsAPlay()` appelle
`TurnOnePlayability` directement, comme `ProjectedPlayability` pour le contrefactuel. Tant qu'il
n'a pas de nom ni d'interface, la table croisée de la tâche 4 ne peut pas exister — on ne peut pas
mesurer une politique contre un critère qu'on ne peut pas nommer à part.

- [ ] Une interface `MulliganCriterion` : un `name()` et une question sur une main, exactement le
      contrat que `MulliganPolicy` a déjà. **Le nom voyage avec la valeur**, sinon deux mesures
      sous deux plans se compareraient comme si elles répondaient à la même question (interdit 2).
- [ ] `at_least_one_playable_card` en est la première implémentation, et elle **enveloppe**
      `TurnOnePlayability` sans le réécrire : la règle de jouabilité est partagée par trois
      appelants et les trois doivent rester comparables.
- [ ] Vérifier le no-op : `make deck-remeasure` et `riftbound:mulligan:measure` à graine fixe
      doivent rendre les mêmes nombres qu'avant, au chiffre près.

---

<a id="t2"></a>
## 2. Un second critère, celui que le corpus réclame — à faire

La [tâche 0](#t0-sature) l'a désigné sans qu'on ait à choisir : les quatre decks que le critère
actuel note le plus haut sont des decks combo. Le second critère est donc **« la main tient les
pièces »**, et `combos` est déjà une entrée déclarée qui dit lesquelles.

- [ ] Nommé, comme le premier, et **jamais sommé avec lui** (interdit 3).
- [ ] Mesuré sur les **deux côtés** de l'ordre du tour (interdit 4).
- [ ] Attendu : il fait *baisser* `keepable` sur les decks combo. Une hausse serait un défaut.

---

<a id="t3"></a>
## 3. Le playbook déclaré — à faire

<a id="t3-decision"></a>
### La décision à prendre en ouverture

**Où vit un playbook déclaré, et sous quelle forme ?** Trois places ont un précédent dans ce
projet, et elles ne coûtent pas la même chose :

| | Précédent | Ce que ça implique |
|---|---|---|
| un fichier par deck, à côté de sa liste | `Resources/Decks/*.txt` | « quels decks ont un playbook » est un `ls` ; portée plugin, ce qui va au vocabulaire d'un jeu |
| un fichier suivi par jeu | `resources/deck-baseline/{slug}.json` | générique au Core, diffable ; mais un seul fichier pour 34 decks |
| une colonne saisie à la main | `card_legality`, `Card::$banned` | éditable par l'application ; mais non diffable, et le dossier prévient déjà qu'une donnée saisie en base se fait écraser |

À trancher avant d'écrire, pas pendant — et à poser une fois que les tâches 1 et 2 auront montré ce
qu'un playbook a réellement à porter.

---

<a id="t4"></a>
## 4. La table croisée — à faire

Le livrable de l'étape. Les deux cases utiles sont **hors diagonale**
([roadmap](roadmap.md#etape-10-croise)) : ce qu'un joueur générique coûte à un deck combo, et ce
que le plan coûte quand il se trompe.

---

<a id="t5"></a>
## 5. Les gardes, et la remesure — à faire

- [ ] Un balayage, pas une liste : tout critère déclaré passe le garde.
- [ ] Vérification **par mutation** — la discipline que l'étape 11 a payée six fois.
- [ ] `make deck-remeasure` puis `make deck-baseline`. Un diff qui n'est que `generatedAt` se jette
      ([la règle](corpus-baseline.md#diff-horodatage)).

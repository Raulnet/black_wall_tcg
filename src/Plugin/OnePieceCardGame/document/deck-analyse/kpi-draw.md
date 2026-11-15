# La famille Pioche

Cinq KPI, calculés par `Kpi/OnePieceDrawKpi` sur le seul `Hypergeometric` du Core, sans lire aucun texte d'effet.
Le modèle de jeu qu'ils appliquent est dans [`game-model.md`](game-model.md) ; chaque règle est citée par son numéro
dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="population"></a>
## La population, et le plafond

La population de tout tirage est le deck **tel qu'il est** (`OnePiecePopulation::size()`) : 50 pour un deck légal
(5.1.2), 49 pour un deck qui en compte 49 — la légalité est un autre KPI. Un tirage plus grand que le deck est plafonné
à la taille du deck : la probabilité vaut alors 1, sans erreur.

Les nombres sont publiés **bruts** (flottants non arrondis) et toutes les clefs sont triées ; deux calculs du même deck
rendent le même JSON.

<a id="groupes"></a>
## Les groupes

Un groupe est une colonne du corpus et rien d'autre (⚖️ E3-4) ; aucun rôle (« finisseur », « retrait ») n'est
inventé. `Kpi/OnePiecePopulationGroups` les construit, et les autres familles les reprennent.

| Clef | Lue sur | Exemple |
|---|---|---|
| `category:{valeur}` | la catégorie (2.2), sa valeur stable | `category:personnage` |
| `cost:{n}` | le coût imprimé (2.7), absent quand la carte n'en imprime pas | `cost:3` |
| `counter:{n}` | le (Symbole) Contre imprimé (2.10), absent quand la carte n'en imprime pas | `counter:1000` |
| `keyword:{identifiant}` | chaque mot-clef du dictionnaire fermé que la carte imprime | `keyword:blocker` |
| `type:{nom}` | chaque type imprimé (2.4), tel qu'il est stocké | `type:Équipage de Barbe Blanche` |

Un groupe pèse la **somme des exemplaires** des cartes qui le portent. Une carte porte une catégorie, au plus un coût
et un Contre, et autant de mots-clefs et de types qu'elle en imprime : les groupes d'une même dimension se recouvrent,
et ne partitionnent pas le deck. Les clefs sont triées dans l'ordre naturel (`cost:2` avant `cost:10`).

<a id="forme"></a>
## La forme des entrées, et la ligne de base

Les entrées **par carte** sont une **liste** `[{number, copies, …}]` triée par numéro ; les entrées **par groupe**
sont une **table** clefée par groupe. La ligne de base de corpus ([`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#ligne-de-base))
ne distribue jamais une liste (règle 3) et distribue une table : un groupe pose la même question à chaque deck, une
carte n'existe que dans le deck qui la joue (règle 2). Une table clefée par numéro ne serait écartée que pour un deck
qui joue l'impression de base, dont l'identifiant d'origine est le numéro, et serait distribuée sinon.

<a id="opening-hand"></a>
## `opening_hand` — la main de départ

**Mesure** : P(au moins un exemplaire) de chaque carte et de chaque groupe dans les 5 cartes de la main de départ.
**Règle** : 5.2.1.6. **Formule** : pour `k` exemplaires dans un deck de `N` cartes,
`1 − C(N − k, 5) / C(N, 5)`.

```json
{
  "cards": [
    {"copies": 4, "number": "OP16-002", "probability": 0.3530395136778115},
    {"copies": 2, "number": "OP16-003", "probability": 0.1918367346938774}
  ],
  "drawn": 5,
  "groups": {
    "counter:1000": {"copies": 26, "probability": 0.9799392097264438},
    "keyword:blocker": {"copies": 4, "probability": 0.3530395136778115}
  },
  "population": 50
}
```

<a id="mulligan-gain"></a>
## `mulligan_gain` — la repioche

**Mesure** : la probabilité d'avoir la carte (ou le groupe) dans **au moins une des deux mains possibles** — la main
de départ et celle de la repioche —, et l'écart avec la main de départ seule. Ce n'est pas une politique de
mulligan : le KPI ne dit pas quand repiocher, il dit ce que la repioche offre au mieux.
**Règle** : 5.2.1.6, 5.2.1.6.1 — toute la main retourne au deck, qui est remélangé, puis 5 cartes sont piochées : la
seconde main est un tirage **indépendant** de la première sur la même population.
**Formule** : avec `p` la valeur d'`opening_hand`, `with_mulligan = 1 − (1 − p)²` et `gain = with_mulligan − p`.

```json
{
  "cards": [
    {"copies": 4, "gain": 0.2284026154599459, "number": "OP16-002",
     "opening_hand": 0.3530395136778115, "with_mulligan": 0.5814421291377574}
  ],
  "drawn": 5,
  "groups": {
    "cost:1": {"copies": 16, "gain": 0.11408216981739228,
               "opening_hand": 0.8686703543582095, "with_mulligan": 0.9827525241756018}
  },
  "population": 50
}
```

<a id="seen-by-turn"></a>
## `seen_by_turn` — les cartes vues au tour T

**Mesure** : P(avoir vu au moins un exemplaire) de chaque carte et de chaque groupe à chacun des tours 1 à 10 du
siège mesuré, pour les deux sièges (⚖️ E3-5). **Règle** : 5.2.1.6, 6.3.1 — le premier joueur ne pioche pas à son
premier tour. **Formule** : `1 − C(N − k, n) / C(N, n)`, avec `n` les cartes vues ([table](game-model.md#tables)) :
5 + (T − 1) en premier, 5 + T en second. La Vie (5.2.1.7) est exclue des cartes vues ; ses cartes sont d'autres
positions du même mélange, donc les cartes vues restent un tirage uniforme du deck entier.

```json
{
  "first": {
    "cards": [
      {"by_turn": {"1": 0.3530395136778115, "2": 0.41054711246200604, "…": "…",
                   "10": 0.7442249240121581},
       "copies": 4, "number": "OP16-002"}
    ],
    "cards_seen": {"1": 5, "2": 6, "…": "…", "10": 14},
    "groups": {
      "keyword:blocker": {"by_turn": {"1": 0.3530395136778115, "…": "…", "10": 0.7442249240121581},
                          "copies": 4}
    }
  },
  "population": 50,
  "second": {"cards": ["…"], "cards_seen": {"1": 6, "…": "…", "10": 15}, "groups": {"…": "…"}}
}
```

<a id="redundancy"></a>
## `redundancy` — ce que valent 1 à 4 exemplaires

**Mesure** : pour 1, 2, 3 et 4 exemplaires d'un même numéro, P(au moins un) dans la main de départ et à chacun des
tours 1 à 10, pour les deux sièges, dans un deck de cette taille. C'est une table générique, pas une table par carte :
elle dit ce que coûte de jouer un exemplaire de moins. **Règle** : 5.1.2.3 — au plus 4 cartes d'un même numéro.
**Formule** : celle d'`opening_hand` et de `seen_by_turn`, avec `k` de 1 à 4.

```json
{
  "copies": {
    "1": {
      "opening_hand": 0.09999999999999998,
      "seen_by_turn": {
        "first": {"1": 0.09999999999999998, "2": 0.12, "…": "…", "10": 0.28},
        "second": {"1": 0.12, "2": 0.14, "…": "…", "10": 0.30000000000000004}
      }
    },
    "2": "…", "3": "…", "4": "…"
  },
  "population": 50
}
```

<a id="deck-exhaustion"></a>
## `deck_exhaustion` — le tour où le deck est vide

**Mesure** : le nombre de cartes du deck après la mise en place, et le tour du siège où le deck est vide, sans aucun
effet de pioche ni de retour au deck. **Règle** : 1.2.1.1.2 — un deck vide est une condition de défaite, constatée
dès qu'il est vide (9.2.1.2) ; 5.2.1.6, 5.2.1.7 pour la mise en place ; 6.3.1 pour la pioche.
**Formule** : `deck_after_setup = N − 5 − Vie` (plancher 0), `exhaustion_turn = deck_after_setup + 1` en premier,
`deck_after_setup` en second ([épuisement](game-model.md#epuisement)).

```json
{"deck_after_setup": 40, "exhaustion_turn": {"first": 41, "second": 40}, "life": 5, "population": 50}
```

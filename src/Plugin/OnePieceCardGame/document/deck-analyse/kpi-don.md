# La famille DON!! et coût

Quatre KPI, calculés par `Kpi/OnePieceDonKpi` sur le seul `Hypergeometric` du Core, sans lire aucun texte d'effet.
Le modèle de jeu qu'ils appliquent est dans [`game-model.md`](game-model.md) ([DON!!](game-model.md#don),
[coût](game-model.md#cout), [tables](game-model.md#tables)) ; chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="principe"></a>
## Ce qui change avec la ressource

La ressource ne se pioche pas : les DON!! d'un tour sont une table déterministe (6.4.1 à 6.4.3). Le seul tirage est
celui des cartes, et la question devient « ce que j'ai vu, mes DON!! de ce tour le paient-ils ? ». Jouer une carte
coûte son coût en DON!! redressées (2.7.1 à 2.7.4) ; on peut en jouer plusieurs, dans l'ordre de son choix, pendant la
phase Principale (6.5.3.1).

- **Rien n'est lu de ce que la carte fait** : un Événement compte par son coût, qu'il porte `[Principale]` ou
  `[Contre]`.
- **Une carte sans coût imprimé n'est jamais « jouable »** : seuls Personnages, Événements et Lieux ont un coût
  (2.7.5) ; une carte qui n'en imprime pas est comptée à part par `cost_curve`, jamais comme un coût de 0.
- **Ce qui n'est pas modélisé** : les DON!! gagnés, rendus ou donnés par un effet, `[DON!! −X]`, la réduction de coût
  (2.7.6).

La population de tout tirage est le deck tel qu'il est (`OnePiecePopulation::size()`), comme pour la
[famille Pioche](kpi-draw.md#population) ; les nombres sont publiés bruts, les clefs triées, la sortie déterministe.
Aucune entrée n'est par carte : toutes sont des tables, que la ligne de base distribue
([forme](kpi-draw.md#forme)). Les extraits ci-dessous sont la sortie réelle sur `demonstration-ace-rouge.txt`
(16 cartes de coût 1, 4 de coût 2, 8 de coût 3, 8 de coût 4, 7 de coût 5, 3 de coût 6, 2 de coût 7, 2 de coût 8) ;
`json_encode` y écrit `1.0` et `0.0` en `1` et `0`.

<a id="don-by-turn"></a>
## `don_by_turn` — les DON!! disponibles

**Mesure** : les DON!! disponibles à chacun des tours 1 à 10 du siège mesuré, pour les deux sièges (⚖️ E3-5) — la même
table pour tout deck. **Règle** : 6.4.1 — 2 DON!! par tour, 1 au premier tour du premier joueur ; 6.4.2, 6.4.3 — ce
qui reste du deck DON!!, de 10 cartes (5.1.2). **Formule** : `min(2T, 10)` en second, `min(2T − 1, 10)` en premier
([table](game-model.md#tables)).

```json
{"don_deck": 10,
 "first": {"1": 1, "2": 3, "3": 5, "4": 7, "5": 9, "6": 10, "7": 10, "8": 10, "9": 10, "10": 10},
 "second": {"1": 2, "2": 4, "3": 6, "4": 8, "5": 10, "6": 10, "7": 10, "8": 10, "9": 10, "10": 10}}
```

<a id="cost-curve"></a>
## `cost_curve` — le deck par coût

**Mesure** : les exemplaires du deck par coût imprimé (`by_cost`), et par coût dans chaque catégorie (`by_category`,
la valeur stable de la catégorie) ; les exemplaires des cartes sans coût imprimé (`without_cost`). Un coût que le deck
ne joue pas n'a pas de clef. Une carte sans catégorie ne pèse que dans `by_cost`. **Règle** : 2.7.1, 2.7.5.
**Formule** : une somme d'exemplaires, aucun tirage.

```json
{"by_category": {"evenement": {"1": 6}, "lieu": {"1": 2},
                 "personnage": {"1": 8, "2": 4, "3": 8, "4": 8, "5": 7, "6": 3, "7": 2, "8": 2}},
 "by_cost": {"1": 16, "2": 4, "3": 8, "4": 8, "5": 7, "6": 3, "7": 2, "8": 2},
 "population": 50,
 "without_cost": 0}
```

<a id="playability"></a>
## `playability` — une carte vue que les DON!! du tour paient

**Mesure** : par siège et à chacun des tours 1 à 10, parmi les cartes **vues** à ce tour, P(au moins une carte dont le
coût est au plus les DON!! du tour) (`playable`) et P(au moins une carte dont le coût est **exactement** les DON!! du
tour) (`exact`). **Vue** veut dire piochée à ce tour — main de départ comprise, selon la
[table des cartes vues](game-model.md#tables) : le KPI ne sait pas si la carte a déjà été jouée à un tour précédent,
ni si les DON!! du tour ont déjà payé autre chose. **Règle** : 2.7.1 à 2.7.4, 6.4.1 à 6.4.3, 6.5.3.1.
**Formule** : avec `k` les exemplaires qui satisfont la condition, `n = cardsSeen(T)` et `N` la taille du deck,
`1 − C(N − k, n) / C(N, n)` ; `k = 0` donne 0 (aucune carte de coût 10 en premier au tour 6).

```json
{"first": {
   "1": {"cards_seen": 5, "don": 1,
         "exact": {"copies": 16, "probability": 0.8686703543582095},
         "playable": {"copies": 16, "probability": 0.8686703543582095}},
   "2": {"cards_seen": 6, "don": 3,
         "exact": {"copies": 8, "probability": 0.6698832650544029},
         "playable": {"copies": 28, "probability": 0.9953046121316241}},
   "6": {"cards_seen": 10, "don": 10,
         "exact": {"copies": 0, "probability": 0}, "playable": {"copies": 50, "probability": 1}},
   "…": "…"},
 "population": 50,
 "second": {
   "1": {"cards_seen": 6, "don": 2,
         "exact": {"copies": 4, "probability": 0.41054711246200604},
         "playable": {"copies": 20, "probability": 0.962633804678208}},
   "…": "…"}}
```

<a id="dead-hand"></a>
## `dead_hand` — une main de départ qu'aucune DON!! ne paie

**Mesure** : par siège, P(aucune des 5 cartes de la main de départ n'a un coût au plus les DON!! du tour), aux tours
1, 2 et 3 — la main gardée, avant toute pioche. **Règle** : 5.2.1.6 (la main de 5 cartes), 2.7.1 à 2.7.4, 6.4.1.
**Formule** : avec `k` les exemplaires de coût au plus les DON!! du tour, `C(N − k, 5) / C(N, 5)`. Un deck sans carte
de coût 1 a une main morte au premier tour du premier joueur : la probabilité vaut 1.

```json
{"drawn": 5,
 "first": {"1": {"don": 1, "playable_copies": 16, "probability": 0.13132964564179048},
           "2": {"don": 3, "playable_copies": 28, "probability": 0.01242896788687723},
           "3": {"don": 5, "playable_copies": 43, "probability": 9.911457645037664e-6}},
 "population": 50,
 "second": {"1": {"don": 2, "playable_copies": 20, "probability": 0.0672591515792256},
            "2": {"don": 4, "playable_copies": 36, "probability": 0.0009448922954935906},
            "3": {"don": 6, "playable_copies": 46, "probability": 0}}}
```

# La famille Défense

Deux KPI, calculés par `Kpi/OnePieceDefenseKpi` sur le seul `Hypergeometric` du Core, sans lire aucun texte d'effet.
Le modèle de jeu qu'ils appliquent est dans [`game-model.md`](game-model.md) ([Contre](game-model.md#contre),
[tables](game-model.md#tables)) ; chaque règle est citée par son numéro dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="principe"></a>
## Ce que la défense d'un deck est, ici

La défense qu'un deck tient en main est un **tirage**. Le (Symbole) Contre augmente la puissance pendant l'étape de
Contre (2.10.1), seuls les Personnages en ont un (2.10.2), et le joueur attaqué l'active en **défaussant** de sa main
un Personnage qui le porte (7.1.3.1.1). Un Événement `[Contre]` se paie de son coût puis se défausse (7.1.3.1.2) ; le
mot-clef n'apparaît que sur des Événements et ne s'utilise que pendant l'étape de Contre de l'adversaire (10.2.4.1).
`[Bloqueur]` agit depuis le terrain : la carte s'épuise pendant l'étape de Blocage et prend la place de la carte
attaquée (10.1.4.1), donc il faut l'avoir vue **et** l'avoir payée.

- **Rien n'est lu de ce que la carte fait** : un Événement `[Contre]` est compté **à part**, jamais additionné aux
  symboles — ce que son effet donne n'est pas connu ici ; une carte qui imprimerait plusieurs symboles n'en a qu'une
  valeur en base, celle qui s'applique (2.10.4).
- **Vue veut dire piochée à ce tour**, main de départ comprise, selon la [table des cartes vues](game-model.md#tables) :
  le KPI ne sait pas ce qui a déjà été joué, défaussé pour un Contre ou posé sur le terrain.
- **Ce qui n'est pas modélisé** : la puissance réellement gagnée en combat, un Contre dont la valeur change par effet
  (2.10.3), ce que fait un Événement `[Contre]`.

La population de tout tirage est le deck tel qu'il est (`OnePiecePopulation::size()`), comme pour la
[famille Pioche](kpi-draw.md#population) ; les nombres sont publiés bruts, les clefs triées, la sortie déterministe.
Aucune entrée n'est par carte : toutes sont des tables, que la ligne de base distribue ([forme](kpi-draw.md#forme)).
Un deck sans Contre ou sans `[Bloqueur]` rend 0 sur les totaux et les probabilités, jamais une clef absente ; les
tables par valeur ou par coût suivent la convention de [`cost_curve`](kpi-don.md#cost-curve) : une valeur que le deck
ne joue pas n'a pas de clef. Les extraits ci-dessous sont la sortie réelle sur `demonstration-ace-rouge.txt`
(26 Personnages à Contre 1000, 10 à Contre 2000, 4 Événements `[Contre]`, 4 `[Bloqueur]` de coût 2), tours 1, 2 et
10 seulement ; `json_encode` y écrit `1.0` et `0.0` en `1` et `0`.

<a id="counter-density"></a>
## `counter_density` — le Contre tenu en main

**Mesure** : les exemplaires de Personnages par valeur de (Symbole) Contre imprimée, non nulle (`by_value`), leur
nombre (`copies`) et la somme de leurs valeurs (`total_value`) ; les exemplaires d'Événements `[Contre]`
(`event_copies`), à part. Puis, pour la main de départ (`opening_hand`, 5 cartes) et pour chaque siège à chacun des
tours 1 à 10 : la **valeur de Contre attendue** parmi les cartes vues (`expected_value`) et P(au moins k cartes à
(Symbole) Contre vues), k = 1, 2, 3 (`at_least`).
**Règle** : 2.10.1, 2.10.2, 2.10.4, 7.1.3.1.1 ; l'Événement : 7.1.3.1.2, 10.2.4.1.
**Formule** : avec `N` la taille du deck, `n = cardsSeen(T)` (5 pour la main de départ), `K = copies` et
`S = total_value` : par linéarité de l'espérance, `expected_value = n × S / N` ; et
`at_least[k] = 1 − Σ_{j<k} C(K, j) C(N − K, n − j) / C(N, n)`. `K = 0` donne 0 partout.

```json
{"by_value": {"1000": 26, "2000": 10},
 "copies": 36,
 "event_copies": 4,
 "first": {
   "1": {"at_least": {"1": 0.9990551077045063, "2": 0.9820470463856218, "3": 0.8738139289018104},
         "cards_seen": 5, "expected_value": 4600},
   "2": {"at_least": {"1": 0.9998110215409012, "2": 0.9952755385225321, "3": 0.9555900621118013},
         "cards_seen": 6, "expected_value": 5520},
   "10": {"at_least": {"1": 0.9999999999989337, "2": 0.9999999994615321, "3": 0.9999999383320703},
          "cards_seen": 14, "expected_value": 12880},
   "…": "…"},
 "opening_hand": {"at_least": {"1": 0.9990551077045063, "2": 0.9820470463856218, "3": 0.8738139289018104},
                  "cards_seen": 5, "expected_value": 4600},
 "population": 50,
 "second": {
   "1": {"at_least": {"1": 0.9998110215409012, "2": 0.9952755385225321, "3": 0.9555900621118013},
         "cards_seen": 6, "expected_value": 5520},
   "10": {"at_least": {"1": 1, "2": 0.9999999999840061, "3": 0.9999999960654509},
          "cards_seen": 15, "expected_value": 13800},
   "…": "…"},
 "total_value": 46000}
```

<a id="blocker-density"></a>
## `blocker_density` — un `[Bloqueur]` vu que les DON!! du tour paient

**Mesure** : les exemplaires de Personnages au mot-clef `[Bloqueur]` par coût imprimé (`by_cost`), ceux qui n'en
impriment pas à part (`without_cost`), et leur total (`copies`) ; par siège et à chacun des tours 1 à 10, P(au moins
un `[Bloqueur]` vu dont le coût est au plus les DON!! du tour) (`probability`), avec ces exemplaires (`copies`).
**Règle** : 10.1.4.1 ; le coût, 2.7.2 ; les DON!! du tour, 6.4.1.
**Formule** : avec `k` les exemplaires de `[Bloqueur]` de coût au plus les DON!! du tour, `n = cardsSeen(T)` et `N`
la taille du deck, `1 − C(N − k, n) / C(N, n)` ; `k = 0` donne 0 (aucun `[Bloqueur]` de coût 1 au premier tour du
premier joueur). Un `[Bloqueur]` sans coût imprimé n'est jamais payable.

```json
{"by_cost": {"2": 4},
 "copies": 4,
 "first": {
   "1": {"cards_seen": 5, "copies": 0, "don": 1, "probability": 0},
   "2": {"cards_seen": 6, "copies": 4, "don": 3, "probability": 0.41054711246200604},
   "10": {"cards_seen": 14, "copies": 4, "don": 10, "probability": 0.7442249240121581},
   "…": "…"},
 "population": 50,
 "second": {
   "1": {"cards_seen": 6, "copies": 4, "don": 2, "probability": 0.41054711246200604},
   "10": {"cards_seen": 15, "copies": 4, "don": 10, "probability": 0.772644376899696},
   "…": "…"},
 "without_cost": 0}
```

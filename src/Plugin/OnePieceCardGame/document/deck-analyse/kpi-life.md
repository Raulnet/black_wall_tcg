# La famille Vie

Un KPI, calculé par `Kpi/OnePieceLifeKpi` sur le seul `Hypergeometric` du Core, sans lire aucun texte d'effet. Le
modèle de jeu qu'il applique est dans [`game-model.md`](game-model.md) ([Vie](game-model.md#vie),
[Déclenchement](game-model.md#declenchement)) ; chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="principe"></a>
## Le tirage de la Vie

Après la repioche, chaque joueur pioche face cachée, du dessus du deck, autant de cartes que la valeur de Vie de son
Leader et les place dans sa zone de Vie (5.2.1.7, 2.9.2) ; seul le Leader a une Vie (2.9.3). Main et Vie viennent du
même mélange : l'ensemble est un tirage uniforme, donc les cartes de Vie sont un tirage sans remise de taille Vie sur le
deck entier (`OnePiecePopulation::size()`). Le tirage est plafonné par le deck.

- **Rien n'est lu de ce que fait le `[Déclenchement]`** : une carte compte dès qu'elle imprime un texte de
  Déclenchement (`OnePiecePopulationCard::$hasTrigger`, 2.11.1, 10.1.5.1), qu'il soit fort ou faible, et le KPI ignore
  que son propriétaire peut y renoncer (10.1.5.2).
- **Le `[Déclenchement]` se lit sur la face anglaise** de la carte, la langue de référence des cartes
  ([ADR 0328](../../../../../docs/adr/0328-le-kpi-vie-one-piece-lit-le-declenchement-sur-la-face-anglaise.md),
  [ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) :
  l'impression française du corpus fusionné peut porter son `[Déclenchement]` dans son texte et aucun texte de
  Déclenchement (`OP07-076`, `OP03-072`, `OP13-039`), ou un texte de Déclenchement qui est la fin d'un texte tronqué
  (`OP09-062`). Une carte sans face anglaise se lit sur son propre texte de Déclenchement.
- **Une Vie modifiée par un effet n'est pas modélisée** (2.9.4) : la Vie lue est celle imprimée sur le Leader.
- **Publié une fois** : ni tour ni siège — la Vie se pose avant le premier tour, identique pour les deux sièges.

<a id="life-triggers"></a>
## `life_triggers` — les `[Déclenchement]` parmi les cartes de Vie

**Mesure** : les exemplaires du deck qui portent `[Déclenchement]` (`trigger_copies`), par catégorie (`by_category`,
une table, pas de clef pour une catégorie absente) ; parmi les cartes de Vie, P(au moins un) (`at_least_one`),
P(exactement k) pour k de 0 à la Vie (`exactly`) et le nombre attendu (`expected`). Un deck sans `[Déclenchement]` rend
0 partout et P(exactement 0) = 1, jamais une clef absente. **Règle** : 5.2.1.7, 2.9.2, 2.9.3 ; quand le Leader subit un
dégât, la carte du dessus de la Vie rejoint la main ou active son `[Déclenchement]` (7.1.4.1.1.2, 2.11.1, 10.1.5.1,
10.1.5.2). **Formule** : avec `t` les exemplaires à `[Déclenchement]`, `V = min(Vie, N)` et `N` la taille du deck,
`P(k) = C(t, k) · C(N − t, V − k) / C(N, V)`, `at_least_one = 1 − P(0)`, `expected = V · t / N`.

Sortie réelle sur `demonstration-ace-rouge.txt` (2 exemplaires d'OP17-019, un Événement, Leader de Vie 5) ;
`json_encode` y écrit `0.0` en `0` :

```json
{"at_least_one": 0.1918367346938774, "by_category": {"evenement": 2}, "drawn": 5,
 "exactly": [0.8081632653061226, 0.1836734693877551, 0.00816326530612245, 0, 0, 0],
 "expected": 0.2, "life": 5, "population": 50, "trigger_copies": 2}
```

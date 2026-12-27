# Le budget de la recherche, mesuré

Ce que le comportement [`mcts`](README.md#mcts) prend de temps et gagne de parties à 50, 200, 1 000 et 5 000 tirages par décision, sur les neuf listes suivies. Mesuré le
2026-12-27 par la fiche [E15/4.1](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md).

**Contre `baseline`, `mcts` gagne 134 parties sur 360 à 50 tirages (37,2 %), 293 sur 360 à 200 (81,4 %), 84 sur 90 à 1 000 (93,3 %) et 35 sur 36 à 5 000 (97,2 %).** Une décision prend
en médiane 32 ms, 143 ms, 674 ms et 3,9 s, seule sur la machine. **Aucun budget n'est retenu ici** : Raulnet choisit celui du plateau et celui d'une campagne, et les deux clefs de
[`native_config.json`](native-config.md#clefs) restent `null` d'ici là.

Ce document s'écrit à la main depuis les tables de `make cyberpunk-budget-tables`. Un temps dépend de la machine, un taux non : les mêmes parties se rejouent partout où le moteur
et les listes sont les mêmes. Rien n'est un seuil.

<a id="taux"></a>
## Les parties gagnées

Le volume est celui de `budgetMeasure`, laissé à son défaut ([ADR 0920](../../../../../docs/adr/0920-le-volume-de-la-mesure-du-budget-est-un-reglage-de-native-config-moyen-par-defaut.md)) : **1 152 parties**, toutes jouées
jusqu'à leur fin. Réglages lus : `againstBaseline` 360, 360, 90, 36 ; `againstBudgetBelow` 180, 90, 36 ; `search.exploration` √2. Victoires, nulles et défaites sont celles du siège
étudié, au plus grand budget.

| Série (le siège étudié d'abord) | Réglé | Jouées | Victoires | Nulles | Défaites | Taux de victoire | Joué premier : victoires / parties | Joué second | Empreinte |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| `mcts` 50 contre `baseline` | 360 | 360 | 134 | 0 | 226 | 37,2 % | 56 / 143 | 78 / 217 | `b10c38c07dae` |
| `mcts` 200 contre `baseline` | 360 | 360 | 293 | 0 | 67 | 81,4 % | 130 / 169 | 163 / 191 | `deadff071318` |
| `mcts` 1 000 contre `baseline` | 90 | 90 | 84 | 0 | 6 | 93,3 % | 43 / 45 | 41 / 45 | `f94eb26afe75` |
| `mcts` 5 000 contre `baseline` | 36 | 36 | 35 | 0 | 1 | 97,2 % | 17 / 18 | 18 / 18 | `03d987b657e9` |
| `mcts` 200 contre `mcts` 50 | 180 | 180 | 159 | 0 | 21 | 88,3 % | 87 / 99 | 72 / 81 | `881b3a2ce5ed` |
| `mcts` 1 000 contre `mcts` 200 | 90 | 90 | 64 | 0 | 26 | 71,1 % | 37 / 46 | 27 / 44 | `e7ae40cd02b4` |
| `mcts` 5 000 contre `mcts` 1 000 | 36 | 36 | 24 | 0 | 12 | 66,7 % | 14 / 18 | 10 / 18 | `e4d9b191900d` |

- **Un taux sur 36 parties bouge de 2,8 points par partie**, sur 90 de 1,1, sur 360 de 0,3 : les séries n'ont pas la même finesse.
- **« Joué premier » n'est pas imposé** : qui gagne le jet choisit. `baseline` commence toujours ; `mcts` cherche cette réponse comme les autres. Les deux colonnes ne comparent donc pas
  deux positions tirées au hasard.
- L'empreinte est celle des parties de la série, dans l'ordre : la même mesure rend la même.

<a id="repartition"></a>
### Comment les parties sont réparties

Par blocs de 18, les mêmes dans toutes les séries ([le code](../../../../../native/cyberpunk/src/budget/mod.rs)) :

- **neuf paires de listes** : chaque liste est jouée une fois par le siège étudié et une fois par l'autre. Le premier bloc oppose chaque liste à la suivante dans l'ordre des noms de fichier, le
  deuxième à celle d'après, et le neuvième à elle-même : 162 parties jouent toutes les paires ordonnées ;
- **chaque paire deux fois, sièges échangés** : le siège étudié est le siège 0 puis le siège 1, à la même graine. Le jet du premier joueur est le même, donc chacun le gagne une fois ;
- **la graine** part de 11 et monte d'un par paire. Celle de chaque recherche en vient ([comment](README.md#mcts)).

Une série de 36 parties ne joue donc que deux adversaires par liste, une de 90 cinq, une de 360 les neuf au moins deux fois. Un volume qui n'est pas un multiple de 18 laisse un bloc entamé.

<a id="temps"></a>
## Le temps

**Une partie à la fois, sur un fil** : les 18 premières parties de chaque budget contre `baseline`, un bloc entier. Une décision est ce que `mcts` prend de l'état à sa réponse, là où il a au
moins deux actions ; une partie comprend les réponses de `baseline`, presque gratuites.

| Tirages | Parties, un fil | Décisions | Décision, médiane | 9 sur 10 sous | La plus lente | Au-delà de 10 s | Partie, médiane | La plus courte | La plus longue |
|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| 50 | 18 | 755 | 32 ms | 57 ms | 94 ms | 0 | 1,3 s | 889 ms | 2,4 s |
| 200 | 18 | 797 | 143 ms | 245 ms | 368 ms | 0 | 5,7 s | 2,9 s | 12,9 s |
| 1 000 | 18 | 853 | 674 ms | 1,2 s | 1,6 s | 0 | 31,1 s | 18,8 s | 80,9 s |
| 5 000 | 18 | 723 | 3,9 s | 7,1 s | 8,8 s | 0 | 154,5 s | 101,5 s | 322,5 s |

- « 9 sur 10 sous » : neuf décisions sur dix prennent moins.
- Contre un autre `mcts`, la partie paie aussi ses décisions à lui.

<a id="delai"></a>
### Le délai d'une session

Une session attend `decide` **dix secondes** (`cyberpunk.session.native_client`). Seule sur la machine, **aucune des 723 décisions à 5 000 tirages ne les dépasse, mais la plus lente en prend
8,8** ; à 1 000, la plus lente prend 1,6 s. Ces temps sont ceux de la recherche, sans la requête HTTP qui la porte.

**Quand la machine travaille, 5 000 ne tient plus** : avec huit parties à la fois, 798 des 2 493 décisions à ce budget dépassent dix secondes, et la plus lente en prend 23,5. À 1 000 tirages, la
plus lente en prend alors 4,7. Un plateau joué pendant une campagne est dans ce cas.

<a id="recherches"></a>
## Ce que les recherches ont fait

Toutes les décisions cherchées des 1 152 parties, des deux sièges, rangées par leur budget.

| Tirages | Décisions | Tirages joués | Sans fin | Exemplaires partagés | Autre action, réunis |
|---:|---:|---:|---:|---:|---:|
| 50 | 24 193 | 1 209 650 | 0 | 3 443 (14,2 %) | 2 445 (10,1 %) |
| 200 | 29 318 | 5 863 600 | 0 | 3 458 (11,8 %) | 2 358 (8,0 %) |
| 1 000 | 9 956 | 9 956 000 | 0 | 1 108 (11,1 %) | 655 (6,6 %) |
| 5 000 | 3 216 | 16 080 000 | 0 | 384 (11,9 %) | 184 (5,7 %) |

- **Sans fin** : un tirage qui dépasse 200 tours et compte pour une nulle. Aucun.
- **Exemplaires partagés** : les décisions où deux actions ne diffèrent que par l'exemplaire d'une même carte en main, qui se partagent donc les tirages au départ de l'arbre
  ([la clef](README.md#la-clef-d-une-action)). **Autre action, réunis** : celles où additionner leurs tirages aurait donné la première place à une autre action. Ce compte réunit après coup des tirages
  joués séparément ; une recherche qui les réunirait dès le départ les répartirait autrement. Ce que cela changerait aux parties gagnées n'est pas mesuré.

<a id="conditions"></a>
## Les conditions

Intel Core i7-1260P (4 cœurs rapides à deux fils, 8 cœurs lents), sur secteur, gouverneur `powersave`, Linux 6.8.0-124, Rust 1.100.1 (`lto = "fat"`, mimalloc, l'allocateur du service). Le
bureau et la pile principale restaient ouverts, sans être surveillés ; charge moyenne sur une minute de 1,9 avant les parties chronométrées à 200 tirages et plus.

- **2 h 48 en tout**, dont 1 h 02 pour les 72 parties sur un fil, puis 1 080 parties sur huit fils. Passes de quinze minutes, une minute de repos entre deux.
- Les parties à 50 tirages ont été jouées environ dix minutes avant les autres, par le même exécutable.
- **À huit à la fois, une partie dure environ deux fois plus longtemps** que seule : 14,2 s en moyenne à 200 tirages. Ces temps-là ne sont dans aucune table.

<a id="rejouer"></a>
## La rejouer

```bash
make cyberpunk-budget-play                                # tout ; reprend où elle s'est arrêtée
make cyberpunk-budget-play ARGS="--limit=18 --budget=200" # un bloc par série, jusqu'à 200 tirages
make cyberpunk-budget-tables                              # les tables ci-dessus, depuis les parties jouées
make cyberpunk-budget-replay                              # deux parties par série jusqu'à 200 tirages, rejouées et comparées
```

Ni base ni service. Chaque partie laisse une ligne dans `var/cyberpunk/search-budget/games.jsonl`, ignoré par git : la supprimer rejoue tout. Un moteur ou une constante d'exploration changés sont
refusés à la reprise, pour ne jamais mêler deux mesures ; des listes changées ne sont pas vues. Le volume se change dans [`native_config.json`](native-config.md#volume).

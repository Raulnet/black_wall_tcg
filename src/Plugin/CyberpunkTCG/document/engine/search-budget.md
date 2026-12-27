# Le budget de la recherche, mesuré

Ce que le comportement [`mcts`](README.md#mcts) prend de temps et gagne de parties à 50, 200, 1 000 et 5 000 tirages par décision, sur neuf listes. Mesuré le
2026-12-27 par la fiche [E15/4.4](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/4.4-les-exemplaires-reunis-et-les-budgets-retenus.md#mesures), qui garde aussi les nombres d'avant la
réunion des exemplaires.

**Ses neuf listes** sont `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr` et `yyr_river`, fixées dans
[le code de la mesure](../../../../../native/cyberpunk/src/budget/mod.rs) : une liste ajoutée depuis, comme `bbg_meta_2026`, n'y entre pas, et ses parties se rejouent telles quelles.

**Contre `baseline`, `mcts` gagne 129 parties sur 360 à 50 tirages (35,8 %), 296 sur 360 à 200 (82,2 %), 86 sur 90 à 1 000 (95,6 %) et 35 sur 36 à 5 000 (97,2 %).** Une décision prend
en médiane 33 ms, 142 ms, 734 ms et 3,5 s, seule sur la machine. **Raulnet a retenu 1 000 tirages au plateau et 200 en campagne** ([ADR 0921](../../../../../docs/adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md)), les
défauts de [`native_config.json`](native-config.md#clefs).

Ce document s'écrit à la main depuis les tables de `make cyberpunk-budget-tables`. Un temps dépend de la machine, un taux non : les mêmes parties se rejouent partout où le moteur
et les listes sont les mêmes. Rien n'est un seuil.

<a id="taux"></a>
## Les parties gagnées

Le volume est celui de `budgetMeasure`, laissé à son défaut ([ADR 0920](../../../../../docs/adr/0920-le-volume-de-la-mesure-du-budget-est-un-reglage-de-native-config-moyen-par-defaut.md)) : **1 152 parties**, toutes jouées
jusqu'à leur fin. Réglages lus : `againstBaseline` 360, 360, 90, 36 ; `againstBudgetBelow` 180, 90, 36 ; `search.exploration` √2. Victoires, nulles et défaites sont celles du siège
étudié, au plus grand budget.

| Série (le siège étudié d'abord) | Réglé | Jouées | Victoires | Nulles | Défaites | Taux de victoire | Joué premier : victoires / parties | Joué second | Empreinte |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---|
| `mcts` 50 contre `baseline` | 360 | 360 | 129 | 0 | 231 | 35,8 % | 47 / 140 | 82 / 220 | `8417bf42f118` |
| `mcts` 200 contre `baseline` | 360 | 360 | 296 | 0 | 64 | 82,2 % | 141 / 169 | 155 / 191 | `42303f97027f` |
| `mcts` 1 000 contre `baseline` | 90 | 90 | 86 | 0 | 4 | 95,6 % | 44 / 45 | 42 / 45 | `647a97ca6fec` |
| `mcts` 5 000 contre `baseline` | 36 | 36 | 35 | 0 | 1 | 97,2 % | 17 / 18 | 18 / 18 | `9087c77b35a8` |
| `mcts` 200 contre `mcts` 50 | 180 | 180 | 151 | 0 | 29 | 83,9 % | 86 / 100 | 65 / 80 | `36165e38ab50` |
| `mcts` 1 000 contre `mcts` 200 | 90 | 90 | 56 | 0 | 34 | 62,2 % | 33 / 47 | 23 / 43 | `d1954896ed58` |
| `mcts` 5 000 contre `mcts` 1 000 | 36 | 36 | 22 | 0 | 14 | 61,1 % | 12 / 18 | 10 / 18 | `f496044d8adc` |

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
| 50 | 18 | 814 | 33 ms | 59 ms | 85 ms | 0 | 1,4 s | 925 ms | 3,0 s |
| 200 | 18 | 835 | 142 ms | 230 ms | 337 ms | 0 | 6,1 s | 3,0 s | 14,6 s |
| 1 000 | 18 | 889 | 734 ms | 1,2 s | 1,7 s | 0 | 30,1 s | 14,1 s | 114,6 s |
| 5 000 | 18 | 661 | 3,5 s | 6,2 s | 8,0 s | 0 | 122,2 s | 68,4 s | 289,5 s |

- « 9 sur 10 sous » : neuf décisions sur dix prennent moins.
- Contre un autre `mcts`, la partie paie aussi ses décisions à lui.

<a id="delai"></a>
### Le délai d'une session

Une session attend `decide` **dix secondes** (`cyberpunk.session.native_client`). Seule sur la machine, **aucune des 661 décisions à 5 000 tirages ne les dépasse, mais la plus lente en prend
8,0** ; à 1 000, le budget du plateau, la plus lente prend 1,7 s. Ces temps sont ceux de la recherche, sans la requête HTTP qui la porte.

**Quand la machine travaille, 5 000 ne tient plus** : avec huit parties à la fois, 526 des 2 570 décisions à ce budget dépassent dix secondes, et la plus lente en prend 20,5. À 1 000 tirages, la
plus lente en prend alors 4,4. Un plateau joué pendant une campagne est dans ce cas.

<a id="delai-au-plateau"></a>
### Le délai vu du plateau

**À 1 000 tirages, le joueur attend une décision 1,4 s en médiane et 3,8 s au plus ; aucune des 59 ne dépasse dix secondes.** Deux parties entières jouées à l'écran, une décision à la fois, par le
service à un fil : chaque temps est celui de la requête `POST /advance` vue de la page, donc la recherche, la lecture de l'état, l'écriture en base et le HTTP. Mesuré le 2026-12-27 par la fiche
[E15/4.2](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/4.2-un-humain-contre-le-mcts.md#mesures).

| Graine | Décisions cherchées | Médiane | 9 sur 10 sous | La plus lente | Au-delà de 10 s |
|---:|---:|---:|---:|---:|---:|
| 16 | 25 | 1,5 s | 1,9 s | 2,4 s | 0 |
| 7 | 34 | 1,4 s | 2,2 s | 3,8 s | 0 |

- *Hanako Control BBG* au joueur, *Relic Smasher YYY* à `mcts`, qui gagne les deux parties : ce n'est pas un taux. Le joueur suit la politique écrite du parcours.
- **Un pas que rien ne cherche répond en 0,13 à 0,16 s** en médiane : le surcoût de la requête est de cet ordre. Le reste de l'écart avec [la table du temps](#temps) n'est pas expliqué : autres
  parties, autres decks, et une machine qui travaillait.
- La machine est [celle du rapport](#conditions), **chargée** : la pile d'un autre chantier tournait à côté, charge moyenne entre 3,8 et 6,7.

<a id="depassement"></a>
**Ce que le joueur voit quand une décision dépasse** : le dernier état reste à l'écran, une ligne dit que le moteur n'a pas servi la demande et qu'il travaille peut-être encore, et « Reprendre » la
repose. Rien n'est perdu, mais **la même recherche recommence** : même état, même graine, même budget. Essayé à 15 000 tirages : quatre reprises en deux minutes, la partie reste au même rang. Le
service à un fil finit d'abord la recherche abandonnée, et tout le reste attend derrière elle. Baisser `search.playouts` et relancer `engine` débloque la partie : le budget est relu à chaque demande.

<a id="recherches"></a>
## Ce que les recherches ont fait

Toutes les décisions cherchées des 1 152 parties, des deux sièges, rangées par leur budget.

| Tirages | Décisions | Tirages joués | Sans fin | Exemplaires partagés | Autre action, réunis |
|---:|---:|---:|---:|---:|---:|
| 50 | 24 233 | 1 211 650 | 0 | 4 | 1 |
| 200 | 28 784 | 5 756 800 | 0 | 6 | 2 |
| 1 000 | 9 921 | 9 921 000 | 0 | 0 | 0 |
| 5 000 | 3 231 | 16 155 000 | 0 | 0 | 0 |

- **Sans fin** : un tirage qui dépasse 200 tours et compte pour une nulle. Aucun.
- **Exemplaires partagés** : les décisions où deux exemplaires d'une même carte en main ont chacun des tirages, alors que [la recherche les réunit](README.md#les-exemplaires-reunis). **Autre
  action, réunis** : celles où additionner ces tirages donnerait la première place à une autre action. **Il en reste 10 sur 66 169, toutes au même effet** : *Rita Wheeler* (« draw 1, then discard 1 »). La carte
  que l'effet vient de piocher est liée à lui, donc distinguée de son double déjà en main.

<a id="conditions"></a>
## Les conditions

Intel Core i7-1260P (4 cœurs rapides à deux fils, 8 cœurs lents), sur secteur, gouverneur `powersave`, Linux 6.8.0-124, Rust 1.100.1 (`lto = "fat"`, mimalloc, l'allocateur du service). Le
bureau et la pile principale restaient ouverts, sans être surveillés ; charge moyenne sur une minute de 1,2 au lancement ; quelques commandes légères ont tourné pendant les parties chronométrées.

- **2 h 40 en tout**, repos compris, dont 57 minutes pour les 72 parties sur un fil, puis 1 080 parties sur huit fils. Passes de quinze minutes, une minute de repos entre deux.
- **À huit à la fois, une partie dure plus de deux fois plus longtemps** que seule : 17,3 s en moyenne à 200 tirages, contre 6,7 s. Ces temps-là ne sont dans aucune table.

<a id="rejouer"></a>
## La rejouer

```bash
make cyberpunk-budget-play                                # tout ; reprend où elle s'est arrêtée
make cyberpunk-budget-play ARGS="--limit=18 --budget=200" # un bloc par série, jusqu'à 200 tirages
make cyberpunk-budget-tables                              # les tables ci-dessus, depuis les parties jouées
make cyberpunk-budget-replay                              # deux parties par série jusqu'à 200 tirages, rejouées et comparées
make cyberpunk-board-delay SEED=16                        # le délai vu du plateau : une partie à l'écran, environ cinq minutes
```

Le dernier demande la pile démarrée et `make db-e2e`. Les autres : ni base ni service. Chaque partie laisse une ligne dans `var/cyberpunk/search-budget/games.jsonl`, ignoré par git : la supprimer rejoue tout. Un moteur ou une constante d'exploration changés sont
refusés à la reprise, pour ne jamais mêler deux mesures ; des listes changées ne sont pas vues. Le volume se change dans [`native_config.json`](native-config.md#volume).

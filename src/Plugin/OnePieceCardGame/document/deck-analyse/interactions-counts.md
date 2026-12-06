# Les comptes du graphe d'interaction One Piece

Écrit par `make onepiece-interactions-report ARGS="--format=markdown --output=…"` (one-piece E8/2.2) depuis les artefacts CardAst et le corpus suivi : ne pas éditer à la main. Ce que les colonnes veulent dire : [`interactions.md#comptes`](interactions.md#comptes).

<a id="corpus"></a>
## Le corpus suivi

3001 numéros (3001 exemplaires), 2925 lus par l'index ; hors index : partial 39, unread 37. Cartes qui demandent — propre 1709, sans côté 168, sur soi 438, adverse 538 ; qui fournissent par leur texte 2517 ; ni demande ni fourniture par le texte 317.

<a id="corpus-formes"></a>
## Le corpus suivi — par forme

| Forme | Famille | Demandent : propre / sans côté / sur soi / adverse | Fournissent : texte / caract. / Leader | Règles |
|---|---|---|---|---|
| `name` | characteristic | 173 / 5 / 0 / 0 | 9 / 2925 / 0 |  |
| `type` | characteristic | 543 / 15 / 0 / 0 | 0 / 2925 / 0 |  |
| `attribute` | characteristic | 6 / 2 / 0 / 0 | 0 / 2444 / 0 |  |
| `color` | characteristic | 46 / 0 / 0 / 0 | 0 / 2925 / 0 |  |
| `category` | characteristic | 36 / 5 / 0 / 0 | 0 / 2925 / 0 |  |
| `bound` | characteristic | 147 / 128 / 0 / 0 | 0 / 2900 / 0 |  |
| `keyword` | keyword | 31 / 0 / 0 / 0 | 2446 / 0 / 0 |  |
| `leader_condition` | leader | 440 / 0 / 0 / 0 | 0 / 0 / 138 |  |
| `don_field` | don | 465 / 0 / 0 / 0 | 217 / 0 / 0 | 6.4.1 |
| `don_given` | don | 0 / 0 / 223 / 0 | 117 / 0 / 0 | 6.5.5.1 |
| `don_returned` | don | 19 / 1 / 0 / 0 | 199 / 0 / 0 |  |
| `life_taken` | life | 123 / 9 / 0 / 0 | 108 / 0 / 0 | 2.9.2 |
| `life_low` | life | 88 / 0 / 0 / 0 | 132 / 0 / 0 | 4.6.2.1 |
| `life_high` | life | 16 / 0 / 0 / 0 | 108 / 0 / 0 | 2.9.2 |
| `trash` | trash | 190 / 0 / 0 / 0 | 567 / 0 / 0 | 3.5.1 |
| `rested` | rested | 28 / 2 / 15 / 0 | 274 / 0 / 0 | 7.1.1.1 |
| `ko` | ko | 18 / 2 / 209 / 0 | 26 / 0 / 0 | 7.1.4.1.2 |
| `opponent_rested` | opponent | 0 / 0 / 0 / 81 | 160 / 0 / 0 | 7.1.1.1 |
| `opponent_bound` | opponent | 0 / 0 / 0 / 475 | 222 / 0 / 0 |  |
| `opponent_life_low` | opponent | 0 / 0 / 0 / 20 | 27 / 0 / 0 | 4.6.2.1 |
| `opponent_ko` | opponent | 0 / 0 / 0 / 6 | 292 / 0 / 0 | 7.1.4.1.2 |
| `opponent_trash` | opponent | 0 / 0 / 0 / 6 | 333 / 0 / 0 | 3.5.1 |
| `opponent_don_field` | opponent | 0 / 0 / 0 / 17 | 0 / 0 / 0 | 6.4.1 |
| `opponent_don_given` | opponent | 0 / 0 / 0 / 5 | 8 / 0 / 0 | 6.5.5.1 |

<a id="corpus-familles"></a>
## Le corpus suivi — par famille

| Famille | Formes | Demandent : propre / sans côté / sur soi / adverse | Fournissent : texte / caract. / Leader |
|---|---|---|---|
| `characteristic` | 6 | 912 / 155 / 0 / 0 | 9 / 2925 / 0 |
| `keyword` | 1 | 31 / 0 / 0 / 0 | 2446 / 0 / 0 |
| `leader` | 1 | 440 / 0 / 0 / 0 | 0 / 0 / 138 |
| `don` | 3 | 483 / 1 / 223 / 0 | 498 / 0 / 0 |
| `life` | 3 | 219 / 9 / 0 / 0 | 205 / 0 / 0 |
| `trash` | 1 | 190 / 0 / 0 / 0 | 567 / 0 / 0 |
| `rested` | 1 | 28 / 2 / 15 / 0 | 274 / 0 / 0 |
| `ko` | 1 | 18 / 2 / 209 / 0 | 26 / 0 / 0 |
| `opponent` | 7 | 0 / 0 / 0 / 538 | 706 / 0 / 0 |

<a id="corpus-non-lus"></a>
## Le corpus suivi — ce que l'index ne lit pas

| Raison | Cartes | Par forme (cartes) |
|---|---|---|
| `absence` | 14 | `description` 14 |
| `description_unread` | 129 | `type` 71, `bound` 39, `name` 15, `attribute` 3, `color` 2 |
| `leader_condition_unread` | 10 | `leader_condition` 10 |
| `opponent_characteristic` | 17 | `category` 10, `keyword` 4, `type` 2, `attribute` 1 |
| `outside_vocabulary` | 22 | `state` 13, `opponent_life_high` 8, `given_don` 2 |

<a id="listes"></a>
## Les listes de Resources/Decks

| Liste | Nom | Numéros | Exemplaires | Lus | Hors index |
|---|---|---|---|---|---|
| black_teach_sabotee_yp_11_08_2026 | black_teach_sabotee_yp_11_08_2026 | 17 | 51 | 17 | aucune |
| demonstration-ace-rouge | Démonstration — Portgas D. Ace, rouge | 16 | 51 | 16 | aucune |
| demonstration-luffy-vert-bleu | Démonstration — Monkey D. Luffy, vert et bleu | 15 | 51 | 15 | aucune |
| koala_hand_cream_11_10_2026 | koala_hand_cream_11_10_2026 | 16 | 51 | 16 | aucune |
| purple_kaido_shimomon_11_12_2026 | purple_kaido_shimomon_11_12_2026 | 15 | 51 | 15 | aucune |
| robin_dalen_11_12_2026 | robin_dalen_11_12_2026 | 17 | 51 | 17 | aucune |

<a id="listes-formes"></a>
## Les listes — par forme

Une cellule : cartes qui demandent la forme (tout côté) / cartes qui la fournissent (toute origine), en numéros ; la règle n'appartient à aucune carte.

| Forme | black_teach_sabotee_yp_11_08_2026 | demonstration-ace-rouge | demonstration-luffy-vert-bleu | koala_hand_cream_11_10_2026 | purple_kaido_shimomon_11_12_2026 | robin_dalen_11_12_2026 |
|---|---|---|---|---|---|---|
| `name` | 0 / 17 | 2 / 16 | 4 / 15 | 0 / 16 | 1 / 15 | 0 / 17 |
| `type` | 5 / 17 | 5 / 16 | 4 / 15 | 4 / 16 | 1 / 15 | 1 / 17 |
| `attribute` | 0 / 14 | 0 / 13 | 0 / 13 | 0 / 15 | 0 / 12 | 3 / 15 |
| `color` | 1 / 17 | 0 / 16 | 0 / 15 | 0 / 16 | 0 / 15 | 0 / 17 |
| `category` | 0 / 17 | 0 / 16 | 0 / 15 | 0 / 16 | 0 / 15 | 0 / 17 |
| `bound` | 1 / 17 | 5 / 16 | 3 / 15 | 11 / 16 | 0 / 14 | 0 / 16 |
| `keyword` | 0 / 16 | 0 / 15 | 0 / 12 | 0 / 14 | 0 / 15 | 5 / 17 |
| `leader_condition` | 6 / 1 | 2 / 1 | 2 / 1 | 1 / 1 | 8 / 1 | 4 / 1 |
| `don_field` | 1 / 0 | 1 / 0 | 2 / 1 | 1 / 0 | 10 / 8 | 2 / 1 |
| `don_given` | 0 / 0 | 0 / 1 | 2 / 1 | 0 / 0 | 0 / 0 | 0 / 1 |
| `don_returned` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 10 | 0 / 0 |
| `life_taken` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 1 | 0 / 1 | 0 / 6 |
| `life_low` | 0 / 0 | 0 / 0 | 0 / 0 | 1 / 0 | 0 / 0 | 4 / 0 |
| `life_high` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 1 | 0 / 1 | 1 / 6 |
| `trash` | 5 / 8 | 1 / 3 | 0 / 0 | 5 / 7 | 0 / 6 | 0 / 6 |
| `rested` | 0 / 5 | 0 / 0 | 0 / 1 | 0 / 0 | 0 / 4 | 0 / 1 |
| `ko` | 5 / 1 | 3 / 1 | 0 / 0 | 0 / 0 | 2 / 2 | 1 / 0 |
| `opponent_rested` | 0 / 0 | 1 / 0 | 0 / 1 | 0 / 0 | 0 / 3 | 1 / 2 |
| `opponent_bound` | 4 / 3 | 4 / 3 | 1 / 0 | 1 / 1 | 2 / 1 | 3 / 1 |
| `opponent_life_low` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 1 | 0 / 0 | 1 / 1 |
| `opponent_ko` | 0 / 3 | 0 / 3 | 0 / 0 | 0 / 2 | 0 / 0 | 0 / 2 |
| `opponent_trash` | 0 / 3 | 0 / 3 | 0 / 0 | 0 / 2 | 0 / 0 | 0 / 2 |
| `opponent_don_field` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| `opponent_don_given` | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |

<a id="listes-non-lus"></a>
## Les listes — ce que l'index ne lit pas

| Raison | black_teach_sabotee_yp_11_08_2026 | demonstration-ace-rouge | demonstration-luffy-vert-bleu | koala_hand_cream_11_10_2026 | purple_kaido_shimomon_11_12_2026 | robin_dalen_11_12_2026 |
|---|---|---|---|---|---|---|
| `absence` | 0 | 0 | 0 | 0 | 2 | 0 |
| `description_unread` | 0 | 1 | 0 | 0 | 0 | 2 |

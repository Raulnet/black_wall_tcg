# La mise en place mesurée — palier A

Généré par `cyberpunk:game:measure --write` — **ne pas éditer à la main** : `make cyberpunk-game-measure-check` rougit quand il ne correspond plus au moteur. Ce que chaque colonne compte : [`SetupRun`](../../Game/Measure/SetupRun.php#les-mesures) ; les paires et leurs graines : [`SetupCampaign`](../../Game/Measure/SetupCampaign.php#la-campagne) ; le rejeu à l'octet : [`SetupMeasure`](../../Game/Measure/SetupMeasure.php#le-rejeu) ; les plans : [`SetupPlan`](../../Game/Measure/SetupPlan.php#deux-sortes).

Listes (8) : `gig_control`, `hanako_control`, `ideal_blue_mono`, `ola_rrg`, `ola_rry`, `rare_totem_s_yyr`, `relic_smasher`, `yyr`. Paires ordonnées : 64, une liste contre elle-même comprise ; graine de la paire `(i, j)` : `8·i + j`. Tailles en octets de `json_encode()`.

<a id="baseline"></a>
## `baseline` contre `baseline`

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 5 | 261 |
| lancers des deux d20 | 1 | 2 | 69 |
| demandes servies | 3 | 3 | 192 |
| faits | 3 | 3 | 192 |
| tirages | 6 | 8 | 394 |
| états écrits (snapshots) | 8 | 9 | 517 |
| état d'origine (octets) | 10 522 | 11 603 | 700 390 |
| état d'arrivée (octets) | 10 517 | 11 598 | 700 070 |
| suite des faits (octets) | 273 | 273 | 17 472 |
| tous les états (octets) | 84 227 | 101 580 | 5 661 421 |

**Rejeu à l'octet : 64 sur 64.** Empreinte : `380fc1b17f908fb6ef1e5076d3394dc775758947e158a2d71d75dee5f22816f3`.

<a id="plans"></a>
## Les huit plans écrits

Les réponses écrites d'avance, pour traverser le mulligan et le second joueur que `baseline` n'atteint jamais : premier ou second, puis le mulligan du premier joueur, puis celui du second.

| Mesure | Min | Max | Total |
|---|---:|---:|---:|
| pas imposés | 4 | 7 | 2 600 |
| lancers des deux d20 | 1 | 2 | 552 |
| demandes servies | 3 | 3 | 1 536 |
| faits | 3 | 3 | 1 536 |
| tirages | 6 | 10 | 3 664 |
| états écrits (snapshots) | 8 | 11 | 4 648 |
| état d'origine (octets) | 10 522 | 11 603 | 5 603 120 |
| état d'arrivée (octets) | 10 517 | 11 598 | 5 600 570 |
| suite des faits (octets) | 273 | 287 | 143 360 |
| tous les états (octets) | 84 227 | 124 137 | 50 892 470 |

**Rejeu à l'octet : 512 sur 512.** Empreinte : `1a30256830812689294e2ba277ac48915cee2bee61db0156fe16586cd8fc5513`.

| Plan | Mises en place | Pas | Tirages | Faits | Rejeu à l'octet |
|---|---:|---|---|---:|---:|
| `go_first/keep/keep` | 64 | 4 → 5 | 6 → 8 | 192 | 64 |
| `go_first/keep/mulligan` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_first/mulligan/keep` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_first/mulligan/mulligan` | 64 | 6 → 7 | 8 → 10 | 192 | 64 |
| `go_second/keep/keep` | 64 | 4 → 5 | 6 → 8 | 192 | 64 |
| `go_second/keep/mulligan` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_second/mulligan/keep` | 64 | 5 → 6 | 7 → 9 | 192 | 64 |
| `go_second/mulligan/mulligan` | 64 | 6 → 7 | 8 → 10 | 192 | 64 |

<a id="paires"></a>
## Paire par paire, `baseline`

| Siège 0 | Siège 1 | Graine | Pas | Lancers | Demandes | Faits | Tirages | États | Origine | Arrivée | Faits (o) | États (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 4 | 1 | 3 | 3 | 6 | 8 | 10 522 | 10 517 | 273 | 84 227 | `3f41826d07b8` | oui |
| `gig_control` | `hanako_control` | 1 | 4 | 1 | 3 | 3 | 6 | 8 | 10 573 | 10 568 | 273 | 84 635 | `998d4c7f85b1` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 4 | 1 | 3 | 3 | 6 | 8 | 11 062 | 11 057 | 273 | 88 547 | `59f3d604aa5a` | oui |
| `gig_control` | `ola_rrg` | 3 | 4 | 1 | 3 | 3 | 6 | 8 | 10 651 | 10 646 | 273 | 85 259 | `d72bb8a80cb3` | oui |
| `gig_control` | `ola_rry` | 4 | 4 | 1 | 3 | 3 | 6 | 8 | 10 645 | 10 640 | 273 | 85 211 | `f0f0c14f15bd` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 4 | 1 | 3 | 3 | 6 | 8 | 10 740 | 10 735 | 273 | 85 971 | `b3f9b82ef62c` | oui |
| `gig_control` | `relic_smasher` | 6 | 4 | 1 | 3 | 3 | 6 | 8 | 10 923 | 10 918 | 273 | 87 435 | `ed165d932fd5` | oui |
| `gig_control` | `yyr` | 7 | 4 | 1 | 3 | 3 | 6 | 8 | 10 743 | 10 738 | 273 | 85 995 | `7722b0350e80` | oui |
| `hanako_control` | `gig_control` | 8 | 4 | 1 | 3 | 3 | 6 | 8 | 10 573 | 10 568 | 273 | 84 635 | `2b8911937052` | oui |
| `hanako_control` | `hanako_control` | 9 | 4 | 1 | 3 | 3 | 6 | 8 | 10 624 | 10 619 | 273 | 85 043 | `607aa5ba6d2a` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 4 | 1 | 3 | 3 | 6 | 8 | 11 114 | 11 109 | 273 | 88 963 | `2397b02a46f4` | oui |
| `hanako_control` | `ola_rrg` | 11 | 4 | 1 | 3 | 3 | 6 | 8 | 10 703 | 10 698 | 273 | 85 675 | `2b85452a6849` | oui |
| `hanako_control` | `ola_rry` | 12 | 4 | 1 | 3 | 3 | 6 | 8 | 10 697 | 10 692 | 273 | 85 627 | `ffcd43ade4ae` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 4 | 1 | 3 | 3 | 6 | 8 | 10 792 | 10 787 | 273 | 86 387 | `de0a63f63853` | oui |
| `hanako_control` | `relic_smasher` | 14 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `38cf4c00d169` | oui |
| `hanako_control` | `yyr` | 15 | 4 | 1 | 3 | 3 | 6 | 8 | 10 795 | 10 790 | 273 | 86 411 | `99eefeab5504` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 4 | 1 | 3 | 3 | 6 | 8 | 11 063 | 11 058 | 273 | 88 555 | `6c40aa062bd9` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 4 | 1 | 3 | 3 | 6 | 8 | 11 114 | 11 109 | 273 | 88 963 | `4f08ca37b455` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 4 | 1 | 3 | 3 | 6 | 8 | 11 603 | 11 598 | 273 | 92 875 | `5de7b7757079` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `def0f6498238` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 4 | 1 | 3 | 3 | 6 | 8 | 11 186 | 11 181 | 273 | 89 539 | `f02f5121f795` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 4 | 1 | 3 | 3 | 6 | 8 | 11 281 | 11 276 | 273 | 90 299 | `9be98ee562cd` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `2310cdc0de2c` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `c05ed28b9e3e` | oui |
| `ola_rrg` | `gig_control` | 24 | 4 | 1 | 3 | 3 | 6 | 8 | 10 652 | 10 647 | 273 | 85 267 | `847d9f59ff33` | oui |
| `ola_rrg` | `hanako_control` | 25 | 4 | 1 | 3 | 3 | 6 | 8 | 10 703 | 10 698 | 273 | 85 675 | `a342122aec9b` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 4 | 1 | 3 | 3 | 6 | 8 | 11 192 | 11 187 | 273 | 89 587 | `478c2e140deb` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 4 | 1 | 3 | 3 | 6 | 8 | 10 781 | 10 776 | 273 | 86 299 | `051d50b52059` | oui |
| `ola_rrg` | `ola_rry` | 28 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `badb295ee65b` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 4 | 1 | 3 | 3 | 6 | 8 | 10 870 | 10 865 | 273 | 87 011 | `3d7a34526d24` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 4 | 1 | 3 | 3 | 6 | 8 | 11 053 | 11 048 | 273 | 88 475 | `8afa2a0fd160` | oui |
| `ola_rrg` | `yyr` | 31 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `28e623ca4428` | oui |
| `ola_rry` | `gig_control` | 32 | 4 | 1 | 3 | 3 | 6 | 8 | 10 646 | 10 641 | 273 | 85 219 | `27a541d60a57` | oui |
| `ola_rry` | `hanako_control` | 33 | 5 | 2 | 3 | 3 | 8 | 9 | 10 697 | 10 692 | 273 | 96 324 | `473e82e79496` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 4 | 1 | 3 | 3 | 6 | 8 | 11 186 | 11 181 | 273 | 89 539 | `2dc9dfa929bc` | oui |
| `ola_rry` | `ola_rrg` | 35 | 4 | 1 | 3 | 3 | 6 | 8 | 10 775 | 10 770 | 273 | 86 251 | `9af5b4c92512` | oui |
| `ola_rry` | `ola_rry` | 36 | 4 | 1 | 3 | 3 | 6 | 8 | 10 769 | 10 764 | 273 | 86 203 | `ce3fdcb5f8bc` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 4 | 1 | 3 | 3 | 6 | 8 | 10 864 | 10 859 | 273 | 86 963 | `01f6521f8d8f` | oui |
| `ola_rry` | `relic_smasher` | 38 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `b5ee52525ec9` | oui |
| `ola_rry` | `yyr` | 39 | 4 | 1 | 3 | 3 | 6 | 8 | 10 867 | 10 862 | 273 | 86 987 | `0a2c77c2cbb9` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 4 | 1 | 3 | 3 | 6 | 8 | 10 741 | 10 736 | 273 | 85 979 | `28db6a777a12` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 4 | 1 | 3 | 3 | 6 | 8 | 10 792 | 10 787 | 273 | 86 387 | `346ed35444e5` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 5 | 2 | 3 | 3 | 8 | 9 | 11 281 | 11 276 | 273 | 101 580 | `b6a4647eed65` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 4 | 1 | 3 | 3 | 6 | 8 | 10 870 | 10 865 | 273 | 87 011 | `f2aea1095c9d` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 5 | 2 | 3 | 3 | 8 | 9 | 10 864 | 10 859 | 273 | 97 827 | `8370d57696b3` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 4 | 1 | 3 | 3 | 6 | 8 | 10 959 | 10 954 | 273 | 87 723 | `75e8583cb5de` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 5 | 2 | 3 | 3 | 8 | 9 | 11 142 | 11 137 | 273 | 100 329 | `ea612ed80a5a` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 4 | 1 | 3 | 3 | 6 | 8 | 10 962 | 10 957 | 273 | 87 747 | `b169983cd129` | oui |
| `relic_smasher` | `gig_control` | 48 | 4 | 1 | 3 | 3 | 6 | 8 | 10 924 | 10 919 | 273 | 87 443 | `239e09783f8f` | oui |
| `relic_smasher` | `hanako_control` | 49 | 4 | 1 | 3 | 3 | 6 | 8 | 10 975 | 10 970 | 273 | 87 851 | `2829c9cd456e` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 4 | 1 | 3 | 3 | 6 | 8 | 11 464 | 11 459 | 273 | 91 763 | `42ab0a9e52b5` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 5 | 2 | 3 | 3 | 8 | 9 | 11 053 | 11 048 | 273 | 99 528 | `67db2ea87f2a` | oui |
| `relic_smasher` | `ola_rry` | 52 | 4 | 1 | 3 | 3 | 6 | 8 | 11 047 | 11 042 | 273 | 88 427 | `9ea8ad3bdf0c` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 4 | 1 | 3 | 3 | 6 | 8 | 11 142 | 11 137 | 273 | 89 187 | `5255af5d73e4` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 4 | 1 | 3 | 3 | 6 | 8 | 11 325 | 11 320 | 273 | 90 651 | `4796de97e2eb` | oui |
| `relic_smasher` | `yyr` | 55 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `f44e3044a08e` | oui |
| `yyr` | `gig_control` | 56 | 4 | 1 | 3 | 3 | 6 | 8 | 10 744 | 10 739 | 273 | 86 003 | `7dba24e79553` | oui |
| `yyr` | `hanako_control` | 57 | 4 | 1 | 3 | 3 | 6 | 8 | 10 795 | 10 790 | 273 | 86 411 | `a436e763fc79` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 4 | 1 | 3 | 3 | 6 | 8 | 11 284 | 11 279 | 273 | 90 323 | `ab36b60039c0` | oui |
| `yyr` | `ola_rrg` | 59 | 4 | 1 | 3 | 3 | 6 | 8 | 10 873 | 10 868 | 273 | 87 035 | `063c5b6c3100` | oui |
| `yyr` | `ola_rry` | 60 | 4 | 1 | 3 | 3 | 6 | 8 | 10 867 | 10 862 | 273 | 86 987 | `9f49587cc37b` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 4 | 1 | 3 | 3 | 6 | 8 | 10 962 | 10 957 | 273 | 87 747 | `6d66369cf290` | oui |
| `yyr` | `relic_smasher` | 62 | 4 | 1 | 3 | 3 | 6 | 8 | 11 145 | 11 140 | 273 | 89 211 | `755a955d22b7` | oui |
| `yyr` | `yyr` | 63 | 4 | 1 | 3 | 3 | 6 | 8 | 10 965 | 10 960 | 273 | 87 771 | `b59365ee239f` | oui |

<a id="partie-entiere"></a>
# La partie entière mesurée — palier B

Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`](../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` jusqu'à une fin, sans effet de carte (ADR 0692). Ce que chaque colonne compte : [`GameRun`](../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l'octet et la borne de 200 tours : [`GameMeasure`](../../Game/Measure/GameMeasure.php#le-rejeu).

**Parties : 64, toutes finies. Rejeu à l'octet : 64 sur 64.** Empreinte : `d1968bc43cd13d4807e6d382fa90abfdc72e8a48dbcca409fc762bbbd00626f3`.

<a id="issues"></a>
## Les issues

| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |
|---|---|---:|---:|---:|---:|
| `seven_gigs` | 1.10 | 25 | 14 | 0 | 39 |
| `overtime` | 1.11 | 10 | 15 | 0 | 25 |
| `empty_deck` | 1.14 | 0 | 0 | 0 | 0 |
| `concession` | 1.16 | 0 | 0 | 0 | 0 |

Le premier joueur (7.5.2) gagne **31 parties sur 64** ; le siège 0 joue premier dans 40.

<a id="durees"></a>
## Les durées

| Mesure | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| tour de fin | 9 | 13 | 15 | 820 |
| faits (réponses acceptées) | 47 | 118,5 | 177 | 7 614 |
| pas imposés | 88 | 187 | 252 | 11 699 |
| Gigs volés | 3 | 21,5 | 40 | 1 414 |
| effets sautés | 4 | 9,5 | 23 | 673 |
| état final (octets) | 10 605 | 10 973,5 | 11 692 | 705 238 |
| suite des faits (octets) | 4 864 | 12 224,5 | 18 283 | 785 893 |

<a id="actions"></a>
## Les actions et les pas de l'attaque

| Action ou pas | Min | Médiane | Max | Total |
|---|---:|---:|---:|---:|
| `go_first` | 1 | 1 | 1 | 64 |
| `go_second` | 0 | 0 | 0 | 0 |
| `keep_hand` | 2 | 2 | 2 | 128 |
| `use_mulligan` | 0 | 0 | 0 | 0 |
| `roll_gig` | 8 | 12 | 12 | 722 |
| `sell_for_turn` | 7 | 10 | 14 | 676 |
| `call_legend` | 0 | 0 | 0 | 0 |
| `play_unit` | 3 | 9 | 14 | 566 |
| `play_gear` | 0 | 1 | 3 | 51 |
| `play_program` | 0 | 3 | 10 | 204 |
| `play_legend` | 0 | 0 | 0 | 0 |
| `attack` | 4 | 24 | 42 | 1 506 |
| `pass_turn` | 8 | 12 | 14 | 777 |
| `react_call_legend` | 0 | 0 | 0 | 0 |
| `end_react_step` | 4 | 24 | 42 | 1 506 |
| `steal_gig` | 3 | 21,5 | 40 | 1 414 |
| pas `open_react_step` | 4 | 24 | 42 | 1 506 |
| pas `fight` | 0 | 0 | 3 | 17 |
| pas `open_steal_step` | 3 | 20 | 40 | 1 370 |
| pas `steal` | 4 | 24 | 42 | 1 489 |
| pas `begin_overtime` | 0 | 0 | 1 | 25 |

<a id="effets-sautes"></a>
## Les effets sautés, par genre

| Genre | Règle | Effets sautés | Parties | Cartes |
|---|---|---:|---:|---:|
| `call` | 11.14.1.4 | 0 | 0 | 0 |
| `play` | 11.24.1 | 176 | 60 | 15 |
| `program` | 4.14 | 204 | 62 | 25 |
| `equip` | 11.9.4 | 51 | 35 | 12 |
| `attack` | 11.25.2 | 226 | 42 | 6 |
| `fight` | 11.4.2.2.1 | 1 | 1 | 1 |
| `defeated` | 11.23.2 | 0 | 0 | 0 |
| `steal` | 11.5.1.7 | 15 | 5 | 1 |

<a id="effets-sautes-par-carte"></a>
## Les effets sautés, par carte

Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le backlog du palier C.

| Carte | Effets sautés | Par genre |
|---|---:|---|
| `pepe-najarro-working-doubles` | 87 | `attack` 87 |
| `dexter-deshawn-one-last-chance` | 80 | `attack` 59, `play` 21 |
| `sketchy-ripper` | 54 | `attack` 54 |
| `maman-brigitte-spirit-of-death` | 27 | `play` 27 |
| `synapse-burnout` | 24 | `program` 24 |
| `lizzy-wizzy-delicate-weapon` | 21 | `play` 21 |
| `maxtac-av` | 21 | `play` 21 |
| `gorilla-arms` | 20 | `equip` 5, `steal` 15 |
| `yorinobu-arasaka-steel-dragon` | 20 | `play` 20 |
| `industrial-assembly` | 18 | `program` 18 |
| `memory-relapse` | 18 | `program` 18 |
| `placide-voodoo-sentinel` | 18 | `attack` 8, `play` 10 |
| `bonnie-and-clyde` | 15 | `program` 15 |
| `bootleg-black-sapphire-show` | 15 | `program` 15 |
| `live-with-the-aftermath` | 14 | `program` 14 |
| `peace-offering` | 14 | `program` 14 |
| `zetatech-faceplate` | 14 | `equip` 14 |
| `jackie-welles-ride-or-die-choom` | 13 | `attack` 13 |
| `mox-inciters` | 11 | `play` 11 |
| `satori-sword-of-saburo` | 11 | `equip` 10, `fight` 1 |
| `sandayu-oda-hanako-s-guardian` | 10 | `play` 10 |
| `hanako-arasaka-in-a-gilded-cage` | 9 | `play` 9 |
| `the-heist` | 9 | `program` 9 |
| `pyramid-song` | 8 | `program` 8 |
| `trust-no-one` | 8 | `program` 8 |
| `adrenaline-converter` | 7 | `equip` 7 |
| `afterparty-at-lizzie-s` | 7 | `program` 7 |
| `offduty-malfini` | 7 | `play` 7 |
| `take-control` | 7 | `program` 7 |
| `three-mouths-one-desire` | 7 | `program` 7 |
| `caliber-totentanz-s-top-dog` | 6 | `play` 6 |
| `carnage-at-the-colosseum` | 6 | `program` 6 |
| `dying-night-v-s-pistol` | 6 | `attack` 5, `equip` 1 |
| `heywood-ripperdoc` | 6 | `play` 6 |
| `les-e-le-mens` | 5 | `program` 5 |
| `over-the-edge` | 5 | `program` 5 |
| `all-is-lost` | 4 | `program` 4 |
| `nocturne-op55-n1` | 4 | `program` 4 |
| `reboot-optics` | 4 | `program` 4 |
| `royce-don-t-call-me-simon` | 4 | `play` 4 |
| `sandevistan` | 4 | `equip` 4 |
| `arasaka-emergency-radioport` | 3 | `equip` 3 |
| `floor-it` | 3 | `program` 3 |
| `towerfall` | 3 | `program` 3 |
| `mantis-blades` | 2 | `equip` 2 |
| `minotaur` | 2 | `play` 2 |
| `riot-shield` | 2 | `equip` 2 |
| `safety-override` | 2 | `program` 2 |
| `unlikely-bond` | 2 | `program` 2 |
| `adam-smasher-metal-over-meat` | 1 | `play` 1 |
| `chrome-reverie` | 1 | `program` 1 |
| `cyberpsychosis` | 1 | `program` 1 |
| `mandibular-upgrade` | 1 | `equip` 1 |
| `netwatch-netdriver` | 1 | `equip` 1 |
| `the-relic-experimental-biochip` | 1 | `equip` 1 |

<a id="parties"></a>
## Partie par partie

| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights | Effets sautés | État final (o) | Empreinte | Rejeu |
|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| `gig_control` | `gig_control` | 0 | 1 | 0 | `overtime` | 14 | 175 | 250 | 40 | 0 | 7 | 10 605 | `ec2093caca90` | oui |
| `gig_control` | `hanako_control` | 1 | 0 | 0 | `seven_gigs` | 11 | 72 | 122 | 9 | 0 | 9 | 10 643 | `9185b41c9469` | oui |
| `gig_control` | `ideal_blue_mono` | 2 | 1 | 0 | `overtime` | 14 | 163 | 238 | 36 | 0 | 6 | 11 150 | `54c76b4c2607` | oui |
| `gig_control` | `ola_rrg` | 3 | 0 | 0 | `seven_gigs` | 11 | 79 | 131 | 12 | 0 | 8 | 10 712 | `e3912aeca861` | oui |
| `gig_control` | `ola_rry` | 4 | 1 | 0 | `overtime` | 14 | 145 | 220 | 30 | 0 | 9 | 10 725 | `a0c897d8a769` | oui |
| `gig_control` | `rare_totem_s_yyr` | 5 | 0 | 0 | `seven_gigs` | 13 | 132 | 194 | 25 | 1 | 23 | 10 814 | `0654aaacf888` | oui |
| `gig_control` | `relic_smasher` | 6 | 1 | 1 | `seven_gigs` | 13 | 115 | 180 | 19 | 0 | 8 | 10 996 | `6afdca78c25d` | oui |
| `gig_control` | `yyr` | 7 | 1 | 0 | `overtime` | 14 | 154 | 229 | 33 | 0 | 4 | 10 832 | `fd417311b143` | oui |
| `hanako_control` | `gig_control` | 8 | 0 | 1 | `seven_gigs` | 14 | 137 | 206 | 28 | 0 | 10 | 10 659 | `a829cc1e0bb8` | oui |
| `hanako_control` | `hanako_control` | 9 | 1 | 1 | `overtime` | 14 | 145 | 220 | 30 | 0 | 21 | 10 696 | `13e8ebc1693a` | oui |
| `hanako_control` | `ideal_blue_mono` | 10 | 0 | 1 | `overtime` | 14 | 163 | 238 | 36 | 0 | 15 | 11 196 | `4b6c7d664c4c` | oui |
| `hanako_control` | `ola_rrg` | 11 | 0 | 1 | `overtime` | 14 | 122 | 198 | 20 | 0 | 19 | 10 769 | `f669b1fb6117` | oui |
| `hanako_control` | `ola_rry` | 12 | 0 | 0 | `seven_gigs` | 13 | 112 | 173 | 21 | 3 | 7 | 10 766 | `91377bee6267` | oui |
| `hanako_control` | `rare_totem_s_yyr` | 13 | 0 | 0 | `seven_gigs` | 13 | 137 | 199 | 20 | 1 | 13 | 10 872 | `c1c87b4f9830` | oui |
| `hanako_control` | `relic_smasher` | 14 | 0 | 0 | `seven_gigs` | 11 | 74 | 127 | 8 | 3 | 6 | 11 040 | `39fe238382db` | oui |
| `hanako_control` | `yyr` | 15 | 0 | 0 | `overtime` | 15 | 135 | 215 | 25 | 1 | 19 | 10 873 | `7d79f34e7c12` | oui |
| `ideal_blue_mono` | `gig_control` | 16 | 0 | 1 | `overtime` | 14 | 151 | 229 | 33 | 0 | 10 | 11 136 | `30d5678c0e8a` | oui |
| `ideal_blue_mono` | `hanako_control` | 17 | 0 | 1 | `overtime` | 14 | 145 | 220 | 30 | 0 | 12 | 11 187 | `cd08152781df` | oui |
| `ideal_blue_mono` | `ideal_blue_mono` | 18 | 0 | 1 | `seven_gigs` | 14 | 136 | 203 | 29 | 0 | 12 | 11 692 | `2a301f567a1b` | oui |
| `ideal_blue_mono` | `ola_rrg` | 19 | 1 | 0 | `seven_gigs` | 14 | 144 | 212 | 31 | 0 | 21 | 11 275 | `fcdecacff7d9` | oui |
| `ideal_blue_mono` | `ola_rry` | 20 | 0 | 1 | `overtime` | 14 | 149 | 220 | 36 | 0 | 6 | 11 263 | `c00b7ff28505` | oui |
| `ideal_blue_mono` | `rare_totem_s_yyr` | 21 | 0 | 1 | `overtime` | 14 | 156 | 229 | 35 | 0 | 17 | 11 364 | `a8fc5a961e4f` | oui |
| `ideal_blue_mono` | `relic_smasher` | 22 | 1 | 0 | `overtime` | 14 | 163 | 238 | 36 | 0 | 6 | 11 553 | `60bc5d485dcc` | oui |
| `ideal_blue_mono` | `yyr` | 23 | 0 | 1 | `overtime` | 14 | 129 | 202 | 22 | 0 | 16 | 11 358 | `9815bb8371e1` | oui |
| `ola_rrg` | `gig_control` | 24 | 0 | 1 | `seven_gigs` | 14 | 131 | 200 | 26 | 0 | 11 | 10 736 | `c3b99e1fb02a` | oui |
| `ola_rrg` | `hanako_control` | 25 | 0 | 0 | `seven_gigs` | 13 | 102 | 164 | 17 | 0 | 13 | 10 775 | `9ed6f5cefc18` | oui |
| `ola_rrg` | `ideal_blue_mono` | 26 | 0 | 0 | `seven_gigs` | 11 | 65 | 119 | 8 | 0 | 9 | 11 253 | `8d2b42ded9bc` | oui |
| `ola_rrg` | `ola_rrg` | 27 | 0 | 0 | `seven_gigs` | 11 | 57 | 107 | 4 | 0 | 10 | 10 835 | `238c3b810d99` | oui |
| `ola_rrg` | `ola_rry` | 28 | 1 | 1 | `seven_gigs` | 11 | 83 | 131 | 14 | 0 | 7 | 10 842 | `1e93b3441322` | oui |
| `ola_rrg` | `rare_totem_s_yyr` | 29 | 1 | 1 | `seven_gigs` | 13 | 102 | 161 | 19 | 0 | 17 | 10 948 | `cb2ffc976006` | oui |
| `ola_rrg` | `relic_smasher` | 30 | 1 | 0 | `seven_gigs` | 12 | 91 | 147 | 11 | 0 | 12 | 11 121 | `0ad292038e5e` | oui |
| `ola_rrg` | `yyr` | 31 | 1 | 1 | `seven_gigs` | 9 | 47 | 88 | 3 | 0 | 9 | 10 936 | `6989454c9d39` | oui |
| `ola_rry` | `gig_control` | 32 | 0 | 0 | `seven_gigs` | 13 | 113 | 173 | 23 | 0 | 7 | 10 718 | `7ee780b41cda` | oui |
| `ola_rry` | `hanako_control` | 33 | 1 | 1 | `seven_gigs` | 13 | 101 | 162 | 19 | 0 | 14 | 10 767 | `6450ec4701e0` | oui |
| `ola_rry` | `ideal_blue_mono` | 34 | 0 | 0 | `seven_gigs` | 13 | 102 | 164 | 17 | 0 | 14 | 11 263 | `b3a0b3156e80` | oui |
| `ola_rry` | `ola_rrg` | 35 | 0 | 0 | `seven_gigs` | 13 | 99 | 159 | 17 | 0 | 10 | 10 855 | `671fef9a447a` | oui |
| `ola_rry` | `ola_rry` | 36 | 1 | 0 | `seven_gigs` | 12 | 105 | 160 | 20 | 1 | 4 | 10 845 | `d8de001382d5` | oui |
| `ola_rry` | `rare_totem_s_yyr` | 37 | 1 | 1 | `overtime` | 15 | 159 | 239 | 31 | 0 | 17 | 10 942 | `c8bcf47ac2b1` | oui |
| `ola_rry` | `relic_smasher` | 38 | 1 | 1 | `overtime` | 15 | 149 | 229 | 31 | 0 | 6 | 11 121 | `31a6369e8363` | oui |
| `ola_rry` | `yyr` | 39 | 0 | 0 | `seven_gigs` | 13 | 113 | 173 | 22 | 0 | 11 | 10 951 | `6997e1bbe0ae` | oui |
| `rare_totem_s_yyr` | `gig_control` | 40 | 1 | 0 | `seven_gigs` | 10 | 63 | 109 | 7 | 1 | 9 | 10 803 | `aeb2e75627c8` | oui |
| `rare_totem_s_yyr` | `hanako_control` | 41 | 1 | 1 | `seven_gigs` | 11 | 95 | 141 | 18 | 1 | 12 | 10 871 | `6a1244e82d6e` | oui |
| `rare_totem_s_yyr` | `ideal_blue_mono` | 42 | 1 | 0 | `overtime` | 14 | 162 | 239 | 36 | 0 | 17 | 11 368 | `425a73ad5f06` | oui |
| `rare_totem_s_yyr` | `ola_rrg` | 43 | 0 | 0 | `seven_gigs` | 11 | 65 | 118 | 7 | 1 | 5 | 10 931 | `f7f820bd273f` | oui |
| `rare_totem_s_yyr` | `ola_rry` | 44 | 0 | 0 | `seven_gigs` | 11 | 86 | 138 | 12 | 0 | 7 | 10 938 | `1332de37a32e` | oui |
| `rare_totem_s_yyr` | `rare_totem_s_yyr` | 45 | 1 | 0 | `seven_gigs` | 14 | 140 | 209 | 29 | 0 | 6 | 11 046 | `5213c5b84ac6` | oui |
| `rare_totem_s_yyr` | `relic_smasher` | 46 | 0 | 1 | `overtime` | 14 | 175 | 251 | 36 | 0 | 4 | 11 234 | `e3aeb5671885` | oui |
| `rare_totem_s_yyr` | `yyr` | 47 | 1 | 1 | `seven_gigs` | 11 | 103 | 153 | 16 | 0 | 11 | 11 043 | `7c7d3c3c2ee7` | oui |
| `relic_smasher` | `gig_control` | 48 | 0 | 1 | `overtime` | 14 | 174 | 250 | 36 | 0 | 8 | 11 009 | `db24dce848eb` | oui |
| `relic_smasher` | `hanako_control` | 49 | 1 | 0 | `seven_gigs` | 12 | 100 | 158 | 18 | 0 | 10 | 11 053 | `58185dabdb0d` | oui |
| `relic_smasher` | `ideal_blue_mono` | 50 | 0 | 0 | `seven_gigs` | 11 | 68 | 120 | 7 | 1 | 5 | 11 527 | `8b26d349880e` | oui |
| `relic_smasher` | `ola_rrg` | 51 | 0 | 0 | `seven_gigs` | 11 | 73 | 126 | 10 | 0 | 7 | 11 118 | `854222b17d84` | oui |
| `relic_smasher` | `ola_rry` | 52 | 0 | 1 | `seven_gigs` | 10 | 66 | 113 | 9 | 0 | 5 | 11 110 | `fe461ff2d20a` | oui |
| `relic_smasher` | `rare_totem_s_yyr` | 53 | 0 | 1 | `seven_gigs` | 12 | 101 | 158 | 16 | 1 | 5 | 11 223 | `2fd1473891b6` | oui |
| `relic_smasher` | `relic_smasher` | 54 | 0 | 0 | `overtime` | 15 | 164 | 245 | 31 | 0 | 9 | 11 404 | `c4f216bea145` | oui |
| `relic_smasher` | `yyr` | 55 | 0 | 1 | `seven_gigs` | 12 | 101 | 158 | 18 | 0 | 15 | 11 227 | `49bed9c1ad1e` | oui |
| `yyr` | `gig_control` | 56 | 0 | 1 | `overtime` | 14 | 168 | 243 | 33 | 0 | 5 | 10 825 | `24dc61bc59d3` | oui |
| `yyr` | `hanako_control` | 57 | 1 | 0 | `overtime` | 14 | 146 | 221 | 25 | 1 | 13 | 10 871 | `e4f4cbddee0c` | oui |
| `yyr` | `ideal_blue_mono` | 58 | 0 | 1 | `overtime` | 14 | 177 | 252 | 40 | 0 | 4 | 11 374 | `37b42b291ae8` | oui |
| `yyr` | `ola_rrg` | 59 | 0 | 0 | `seven_gigs` | 9 | 48 | 90 | 3 | 0 | 9 | 10 930 | `7659ad48453f` | oui |
| `yyr` | `ola_rry` | 60 | 0 | 1 | `overtime` | 14 | 155 | 226 | 26 | 0 | 16 | 10 941 | `1fcf2ac7cb7c` | oui |
| `yyr` | `rare_totem_s_yyr` | 61 | 0 | 1 | `seven_gigs` | 12 | 100 | 156 | 14 | 1 | 12 | 11 040 | `8ed70927c1ad` | oui |
| `yyr` | `relic_smasher` | 62 | 1 | 0 | `overtime` | 14 | 152 | 227 | 31 | 0 | 9 | 11 228 | `f2b685763f0e` | oui |
| `yyr` | `yyr` | 63 | 0 | 0 | `seven_gigs` | 11 | 80 | 129 | 10 | 0 | 15 | 11 040 | `66e89b0b6014` | oui |
